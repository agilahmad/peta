<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\ServiceMonitoring;
use Illuminate\Support\Facades\Artisan;

class MrtgScraperService
{
    private $baseUrl = 'https://mrtg.iconpln.co.id';
    private $loginUrl = '/login';
    private $loginActionUrl = '/login/dologin';
    private $sidUrl = '/sid';
    private $logActivityUrl = '/graph/get_log_activity';
    private $cookieJar = null;
    private $client = null;
    private $timeout = 60;
    private $userAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    public function __construct()
    {
        $this->client = new Client([
            'verify' => false,
            'timeout' => $this->timeout,
            'connect_timeout' => 30,
            'http_errors' => false,
            'allow_redirects' => true,
        ]);

        $this->ensureAuthenticated();
    }

    private function ensureAuthenticated()
    {
        $cachedCookies = Cache::get('mrtg_session_cookies_v2');

        if ($cachedCookies) {
            $this->cookieJar = new CookieJar(false, $cachedCookies);

            if ($this->validateSession()) {
                return true;
            }
        }

        return $this->login();
    }

    private function validateSession()
    {
        try {
            $response = $this->client->get($this->baseUrl . '/sid', [
                'cookies' => $this->cookieJar,
                'headers' => ['User-Agent' => $this->userAgent],
                'timeout' => 10
            ]);

            $html = $response->getBody()->getContents();

            $isValid = stripos($html, 'Sign into your account') === false &&
                stripos($html, 'form-login') === false;

            return $isValid;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function login()
    {
        try {
            $username = env('MRTG_USERNAME');
            $password = env('MRTG_PASSWORD');

            if (!$username || !$password) {
                return false;
            }

            $this->cookieJar = new CookieJar();

            $loginPageResponse = $this->client->get($this->baseUrl . $this->loginUrl, [
                'cookies' => $this->cookieJar,
                'headers' => [
                    'User-Agent' => $this->userAgent,
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ]
            ]);

            $loginPageHtml = $loginPageResponse->getBody()->getContents();

            if (stripos($loginPageHtml, 'form-login') === false) {
                return false;
            }

            $loginResponse = $this->client->post($this->baseUrl . $this->loginActionUrl, [
                'cookies' => $this->cookieJar,
                'form_params' => [
                    'username' => $username,
                    'password' => $password,
                ],
                'headers' => [
                    'User-Agent' => $this->userAgent,
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'Origin' => $this->baseUrl,
                    'Referer' => $this->baseUrl . $this->loginUrl,
                ]
            ]);

            $afterLoginHtml = $loginResponse->getBody()->getContents();

            if (stripos($afterLoginHtml, 'Sign into your account') !== false) {
                return false;
            }

            $cookies = $this->cookieJar->toArray();

            if (count($cookies) === 0) {
                return false;
            }

            Cache::put('mrtg_session_cookies_v2', $cookies, now()->addHours(3));

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

     public function scrapeAndStoreAllServices()
    {
        $result = [
            'success' => 0,
            'failed' => 0,
            'total' => 0,
            'errors' => []
        ];

        try {
            if (!$this->cookieJar) {
                if (!$this->login()) {
                    throw new \Exception('Failed to authenticate');
                }
            }

            DB::table('service_monitoring')->truncate();

            $sidList = $this->fetchAllSidFromSidPage();
            $result['total'] = count($sidList);

            foreach ($sidList as $index => $sidNumber) {
                try {
                    $serviceData = $this->fetchServiceDetails($sidNumber);

                    if (!$serviceData) {
                        $result['failed']++;
                        continue;
                    }

                    DB::beginTransaction();

                    ServiceMonitoring::updateOrCreate(
                        ['service_id' => $serviceData['service_id']],
                        $serviceData
                    );

                    DB::commit();
                    $result['success']++;

                    usleep(500000);
                } catch (\Exception $e) {
                    DB::rollBack();
                    $result['failed']++;
                    $result['errors'][] = [
                        'sid_number' => $sidNumber,
                        'error' => $e->getMessage()
                    ];
                }
            }

            $this->seedCoordinates();
        } catch (\Exception $e) {
            $result['errors'][] = ['global' => $e->getMessage()];
        }

        return $result;
    }

    private function seedCoordinates()
    {
        Artisan::call('db:seed', [
            '--class' => 'ServiceMonitoringCoordinatesSeeder'
        ]);
    }

    private function fetchAllSidFromSidPage()
    {
        $sidList = [];

        try {
            $response = $this->client->get($this->baseUrl . $this->sidUrl, [
                'cookies' => $this->cookieJar,
                'headers' => [
                    'User-Agent' => $this->userAgent,
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ]
            ]);

            $html = $response->getBody()->getContents();
            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                throw new \Exception("HTTP {$statusCode} received from /sid");
            }

            $dom = new \DOMDocument();
            @$dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($dom);

            $links = $xpath->query("//a[contains(@href, '/graph/draw/')]");

            foreach ($links as $link) {
                if ($link instanceof \DOMElement) {
                    $href = $link->getAttribute('href');

                    if (preg_match('/\/graph\/draw\/([^\/\?]+)/', $href, $matches)) {
                        $sidNumber = $matches[1];
                        if (!in_array($sidNumber, $sidList)) {
                            $sidList[] = $sidNumber;
                        }
                    }
                }
            }

            if (empty($sidList)) {
                $rows = $xpath->query("//table//tr[td]");

                foreach ($rows as $row) {
                    $cells = $xpath->query(".//td", $row);
                    if ($cells->length > 0) {
                        $sidNumber = $this->cleanText($cells->item(0)->textContent);
                        if (!empty($sidNumber) && preg_match('/^[0-9]+$/', $sidNumber)) {
                            $sidList[] = $sidNumber;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }

        return $sidList;
    }

    private function fetchServiceDetails($sidNumber)
    {
        try {
            $url = $this->baseUrl . $this->logActivityUrl . '?sid=' . $sidNumber;

            $response = $this->client->get($url, [
                'cookies' => $this->cookieJar,
                'headers' => [
                    'User-Agent' => $this->userAgent,
                    'Accept' => 'application/json, text/javascript, */*; q=0.01',
                    'X-Requested-With' => 'XMLHttpRequest',
                ]
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode !== 200) {
                return null;
            }

            $jsonResponse = $response->getBody()->getContents();
            $data = json_decode($jsonResponse, true);

            if (!$data || !isset($data['log']) || empty($data['log'])) {
                return null;
            }

            $serviceData = $this->parseServiceDataFromJson($data, $sidNumber);

            return $serviceData;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function parseServiceDataFromJson($data, $sidNumber)
    {
        $logMessage = $data['log'][0]['log_message'] ?? null;

        if (!$logMessage) {
            return null;
        }

        $serviceData = [
            'service_id' => $logMessage['sid_number'] ?? $sidNumber,
            'sid_id' => $data['sid_id'] ?? null,
            'customer_name' => $logMessage['sid_customer'] ?? null,
            'description' => $logMessage['sid_description'] ?? null,
            'circuit_id' => $logMessage['sid_circuit_id'] ?? null,
            'rx_hostname' => $logMessage['rx_hostname'] ?? null,
            'tx_hostname' => $logMessage['tx_hostname'] ?? null,
            'rx_name' => $logMessage['rx_name'] ?? null,
            'tx_name' => $logMessage['tx_name'] ?? null,
            'rx_interface' => $logMessage['sid_int_recv'] ?? null,
            'tx_interface' => $logMessage['sid_int_sent'] ?? null,
            'rx_kbps' => 0,
            'tx_kbps' => 0,
            'item_pooler' => isset($logMessage['item_pooler']) ? (int)$logMessage['item_pooler'] : null,
            'clock' => isset($logMessage['clock']) ? (int)$logMessage['clock'] : null,
            'latitude' => null,
            'longitude' => null,
            'scraped_at' => now(),
        ];

        return $serviceData;
    }

    private function cleanText($text)
    {
        if (empty($text)) {
            return null;
        }

        $text = trim($text);
        $text = preg_replace('/\s+/', ' ', $text);

        return $text !== '' ? $text : null;
    }

    public function getGraphHtml($serviceId)
    {
        if (!$this->cookieJar) {
            if (!$this->login()) {
                return $this->createErrorHtml("Authentication failed", $serviceId);
            }
        }

        $proxyUrl = url("/mrtg-proxy/{$serviceId}");

        return $this->createIframeHtml($proxyUrl, $serviceId);
    }

    private function createIframeHtml($proxyUrl, $serviceId)
    {
        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>MRTG Graph - ' . htmlspecialchars($serviceId) . '</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { overflow: hidden; background: #f5f5f5; }
        iframe { width: 100%; height: 100vh; border: none; display: none; }
        .loading {
            position: fixed; top: 0; left: 0; width: 100%; height: 100vh;
            display: flex; align-items: center; justify-content: center; flex-direction: column;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: white;
        }
        .spinner {
            border: 4px solid rgba(255,255,255,0.3); border-top: 4px solid white;
            border-radius: 50%; width: 50px; height: 50px;
            animation: spin 1s linear infinite; margin-bottom: 20px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="loading" id="loading">
        <div class="spinner"></div>
        <div>Loading MRTG Graph...</div>
    </div>
    <iframe id="graph-frame" src="' . htmlspecialchars($proxyUrl) . '"></iframe>
    <script>
        const iframe = document.getElementById("graph-frame");
        iframe.onload = () => {
            document.getElementById("loading").style.display = "none";
            iframe.style.display = "block";
        };
    </script>
</body>
</html>';
    }

    private function createErrorHtml($message, $serviceId)
    {
        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Error</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            display: flex; align-items: center; justify-content: center; min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .container {
            background: white; padding: 40px; border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2); text-align: center; max-width: 500px;
        }
        .icon { font-size: 4rem; margin-bottom: 20px; }
        .title { font-size: 1.5rem; font-weight: 700; color: #333; margin-bottom: 10px; }
        .message { font-size: 1rem; color: #666; }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; border: none; padding: 12px 30px; border-radius: 6px;
            font-weight: 600; cursor: pointer; margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">🔐</div>
        <div class="title">Authentication Required</div>
        <div class="message">' . htmlspecialchars($message) . '</div>
        <button class="btn" onclick="window.location.reload()">Retry</button>
    </div>
</body>
</html>';
    }

    public function forceRelogin()
    {
        Cache::forget('mrtg_session_cookies_v2');
        $this->cookieJar = null;
        return $this->login();
    }
}
