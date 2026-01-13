<?php

// ==========================================
// FILE: app/Services/MrtgChartDataService.php
// ==========================================

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class MrtgChartDataService
{
    private $scraperService;
    private $baseUrl = 'https://mrtg.iconpln.co.id';
    
    public function __construct(MrtgScraperService $scraperService)
    {
        $this->scraperService = $scraperService;
    }
    
    public function getChartData($serviceId)
    {
        try {
            
            $html = $this->fetchRawHtmlFromMrtg($serviceId);
            
            if (!$html) {
                Log::error("No HTML returned");
                return null;
            }
            
            if (stripos($html, 'Sign into your account') !== false) {
                Log::error("Session expired, re-logging in");
                Cache::forget('mrtg_session_cookies_v2');
                $this->scraperService->forceRelogin();
                $html = $this->fetchRawHtmlFromMrtg($serviceId);
                
                if (!$html || stripos($html, 'Sign into your account') !== false) {
                    return null;
                }
            }
            
            Storage::put("mrtg_html_debug/{$serviceId}.html", $html);
            
            if (stripos($html, 'google.charts') === false) {
                Log::error("No chart data in response");
                return null;
            }
            
            $chartData = $this->parseChartDataFromHtml($html);
            
            if ($chartData) {
                Log::info("✅ Chart parsed");
                return $chartData;
            }
            
            return null;
            
        } catch (\Exception $e) {
            Log::error("Exception: " . $e->getMessage());
            return null;
        }
    }
    
    private function fetchRawHtmlFromMrtg($serviceId)
    {
        $cachedCookies = Cache::get('mrtg_session_cookies_v2');
        
        if (!$cachedCookies) {
            $this->scraperService->forceRelogin();
            $cachedCookies = Cache::get('mrtg_session_cookies_v2');
            if (!$cachedCookies) return null;
        }
        
        $client = new Client([
            'verify' => false,
            'timeout' => 60,
            'http_errors' => false,
        ]);
        
        $cookieJar = new CookieJar(false, $cachedCookies);
        
        $response = $client->get("{$this->baseUrl}/graph/draw/{$serviceId}", [
            'cookies' => $cookieJar,
            'headers' => ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'],
        ]);
        
        return $response->getBody()->getContents();
    }
    
    private function parseChartDataFromHtml($html)
    {
        try {
            preg_match('/title:\s*["\'](.+?)["\']/s', $html, $titleMatch);
            $title = $titleMatch[1] ?? 'Traffic Graph';
            
            preg_match('/Time Period:\s*["\'].*?\+\s*["\'](.+?)["\'].*?\+\s*["\'](.+?)["\']/s', $html, $periodMatch);
            $startPeriod = $periodMatch[1] ?? '';
            $endPeriod = $periodMatch[2] ?? '';
            
            preg_match_all('/data\.addColumn\(["\']number["\']\s*,\s*["\']([^"\']+)["\']\)/i', $html, $columnMatches);
            $rxLabel = $columnMatches[1][0] ?? 'Bits Received';
            $txLabel = $columnMatches[1][1] ?? 'Bits Transmitted';
            
            if (!preg_match('/<script[^>]*>\s*(.*?google\.charts\.load.*?)<\/script>/is', $html, $scriptMatch)) {
                return null;
            }
            
            $scriptContent = $scriptMatch[1];
            
            preg_match_all('/data\.addRows\(\s*\[(.*?)\]\s*\);/is', $scriptContent, $dataMatches);
            
            if (count($dataMatches[1]) < 2) {
                Log::error("Not enough addRows found: " . count($dataMatches[1]));
                return null;
            }
            
            $rxData = $this->parseDataRows($dataMatches[1][0], 1);
            $txData = $this->parseDataRows($dataMatches[1][1], 2);
            
            $statistics = $this->parseStatistics($html);
            
            return [
                'title' => trim($title),
                'period' => [
                    'start' => trim($startPeriod),
                    'end' => trim($endPeriod)
                ],
                'labels' => [
                    'rx' => trim($rxLabel),
                    'tx' => trim($txLabel)
                ],
                'data' => [
                    'rx' => $rxData,
                    'tx' => $txData
                ],
                'statistics' => $statistics
            ];
            
        } catch (\Exception $e) {
            Log::error("Parse exception: " . $e->getMessage());
            return null;
        }
    }
    
    private function parseDataRows($dataString, $columnIndex)
    {
        $rows = [];
        
        preg_match_all('/\[\[(\d+),(\d+),(\d+)\]\s*,\s*([\d.]+|null)\s*,\s*([\d.]+|null)\]/i', $dataString, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $hour = str_pad($match[1], 2, '0', STR_PAD_LEFT);
            $minute = str_pad($match[2], 2, '0', STR_PAD_LEFT);
            $second = str_pad($match[3], 2, '0', STR_PAD_LEFT);
            $time = "{$hour}:{$minute}:{$second}";
            
            $value = ($columnIndex == 1) 
                ? ($match[4] === 'null' ? 0 : (float) $match[4])
                : ($match[5] === 'null' ? 0 : (float) $match[5]);
            
            $rows[] = ['time' => $time, 'value' => $value];
        }
        
        return $rows;
    }
    
    private function parseStatistics($html)
    {
        $stats = [
            'rx' => ['max' => 0, 'min' => 0, 'avg' => 0],
            'tx' => ['max' => 0, 'min' => 0, 'avg' => 0]
        ];
        
        if (preg_match('/<tr[^>]*>.*?<td>Bits Received<\/td>.*?<td>(.*?)<\/td>.*?<td>(.*?)<\/td>.*?<td>(.*?)<\/td>.*?<\/tr>/is', $html, $rxMatch)) {
            $stats['rx']['max'] = $this->parseTrafficValue($rxMatch[1]);
            $stats['rx']['min'] = $this->parseTrafficValue($rxMatch[2]);
            $stats['rx']['avg'] = $this->parseTrafficValue($rxMatch[3]);
        }
        
        if (preg_match('/<tr[^>]*>.*?<td>Bits Transmit<\/td>.*?<td>(.*?)<\/td>.*?<td>(.*?)<\/td>.*?<td>(.*?)<\/td>.*?<\/tr>/is', $html, $txMatch)) {
            $stats['tx']['max'] = $this->parseTrafficValue($txMatch[1]);
            $stats['tx']['min'] = $this->parseTrafficValue($txMatch[2]);
            $stats['tx']['avg'] = $this->parseTrafficValue($txMatch[3]);
        }
        
        return $stats;
    }
    
    private function parseTrafficValue($valueStr)
    {
        if (preg_match('/([\d.]+)\s*(Mbps|Kbps|Gbps)/i', $valueStr, $match)) {
            $value = (float) $match[1];
            $unit = strtolower($match[2]);
            
            switch ($unit) {
                case 'gbps': return $value * 1000000;
                case 'mbps': return $value * 1000;
                case 'kbps': return $value;
                default: return $value;
            }
        }
        return 0;
    }
    
    public function getCachedChartData($serviceId, $forceRefresh = false)
    {
        $cacheKey = "chart_data_{$serviceId}";
        $cacheDuration = 300;
        
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }
        
        return Cache::remember($cacheKey, $cacheDuration, function () use ($serviceId) {
            return $this->getChartData($serviceId);
        });
    }
}
