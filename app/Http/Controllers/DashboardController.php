<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ServiceMonitoring;
use App\Services\MrtgScraperService;
use App\Services\MrtgChartDataService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    private $scraperService;
    private $chartDataService;

    public function __construct(
        MrtgScraperService $scraperService,
        MrtgChartDataService $chartDataService
    ) {
        $this->scraperService = $scraperService;
        $this->chartDataService = $chartDataService;
    }

    public function index()
    {
        $services = ServiceMonitoring::all();
        
        $mapData = ServiceMonitoring::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0)
            ->get()
            ->filter(function ($service) {
                $lat = (float) $service->latitude;
                $lng = (float) $service->longitude;
                return $lat >= -11 && $lat <= 6 && $lng >= 95 && $lng <= 141;
            })
            ->map(function ($service) {
                $status = $this->checkServiceStatus($service->service_id);
                
                return [
                    'id' => $service->id,
                    'service_id' => $service->service_id,
                    'nama_univ' => $service->description ?? 'Unknown',
                    'customer_name' => $service->customer_name ?? 'Unknown',
                    'description' => $service->description ?? 'No Description',
                    'latitude' => (float) $service->latitude,
                    'longitude' => (float) $service->longitude,
                    'is_active' => $status['is_active'],
                    'rx_kbps' => $status['rx_kbps'],
                    'tx_kbps' => $status['tx_kbps'],
                    'circuit_id' => $service->circuit_id,
                ];
            })
            ->values();

        $stats = $this->getStats($mapData);
        
        $realtimeStats = [
            'total_services' => ServiceMonitoring::count(),
            'active_services' => $mapData->where('is_active', true)->count(),
        ];

        $topServices = ServiceMonitoring::latest('created_at')
            ->limit(5)
            ->get()
            ->map(function ($service) {
                return [
                    'description' => $service->description ?? 'No Description',
                    'service_id' => $service->service_id,
                    'customer_name' => $service->customer_name ?? 'Unknown',
                    'circuit_id' => $service->circuit_id,
                ];
            });

        return view('dashboard', compact(
            'services',
            'mapData',
            'stats',
            'realtimeStats',
            'topServices'
        ));
    }

    private function checkServiceStatus($serviceId)
    {
        try {
            $cacheKey = "service_realtime_status_{$serviceId}";
            
            return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($serviceId) {
                $chartData = $this->chartDataService->getChartData($serviceId);
                
                if (!$chartData || !isset($chartData['data'])) {
                    return [
                        'is_active' => false,
                        'rx_kbps' => 0,
                        'tx_kbps' => 0,
                    ];
                }
                
                $rxData = $chartData['data']['rx'] ?? [];
                $txData = $chartData['data']['tx'] ?? [];
                
                $latestRx = 0;
                $latestTx = 0;
                
                if (!empty($rxData)) {
                    $latestRxPoint = end($rxData);
                    $latestRx = $latestRxPoint['value'] ?? 0;
                }
                
                if (!empty($txData)) {
                    $latestTxPoint = end($txData);
                    $latestTx = $latestTxPoint['value'] ?? 0;
                }
                
                return [
                    'is_active' => ($latestRx > 0 || $latestTx > 0),
                    'rx_kbps' => round($latestRx, 2),
                    'tx_kbps' => round($latestTx, 2),
                ];
            });
        } catch (\Exception $e) {
            Log::error("Error checking service status for {$serviceId}: {$e->getMessage()}");
            return [
                'is_active' => false,
                'rx_kbps' => 0,
                'tx_kbps' => 0,
            ];
        }
    }

    private function getStats($mapData = null)
    {
        $totalServices = ServiceMonitoring::count();
        
        if ($mapData) {
            $activeCount = $mapData->where('is_active', true)->count();
        } else {
            $services = ServiceMonitoring::all();
            $activeCount = 0;
            foreach ($services as $service) {
                $status = $this->checkServiceStatus($service->service_id);
                if ($status['is_active']) {
                    $activeCount++;
                }
            }
        }

        return [
            'active_services' => $activeCount,
            'total_services' => $totalServices,
            'inactive_services' => $totalServices - $activeCount,
        ];
    }

    public function getStatsDataApi(Request $request)
    {
        return response()->json($this->getStats());
    }

    public function getChartData($serviceId)
    {
        try {
            $chartData = $this->chartDataService->getCachedChartData($serviceId);
            
            if (!$chartData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to retrieve chart data'
                ], 202);
            }
            
            return response()->json([
                'success' => true,
                'data' => $chartData
            ]);
            
        } catch (\Exception $e) {
            Log::error("Error in getChartData: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error'
            ], 500);
        }
    }

    public function forceRefreshChart($serviceId)
    {
        try {
            Cache::forget("chart_data_{$serviceId}");
            $chartData = $this->chartDataService->getChartData($serviceId);
            
            if (!$chartData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to retrieve fresh chart data'
                ], 202);
            }
            
            return response()->json([
                'success' => true,
                'data' => $chartData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
