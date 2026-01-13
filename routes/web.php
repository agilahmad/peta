<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/api/chart-data/{serviceId}', [DashboardController::class, 'getChartData'])->name('chart.data');
Route::get('/api/stats-data', [DashboardController::class, 'getStatsDataApi']);
Route::post('/api/scrape', [DashboardController::class, 'triggerScrape']);
Route::get('/proxy/graph/{serviceId}', [DashboardController::class, 'proxyGraph']);
Route::post('/api/chart-data/{serviceId}/refresh', [DashboardController::class, 'forceRefreshChart']);
