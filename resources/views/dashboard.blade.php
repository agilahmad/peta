@extends('layouts.app')

@section('title', 'Dashboard Monitoring')

@section('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            overflow: hidden;
            background: #f0f2f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dashboard-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .dashboard-content {
            flex: 1;
            display: grid;
            grid-template-columns: 2fr 1fr;
            grid-template-rows: 1fr 1fr;
            gap: 16px;
            padding: 16px;
            overflow: hidden;
        }

        .card-box {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #e0e0e0;
        }

        .card-header {
            background: #1a73e8;
            color: white;
            padding: 14px 20px;
            font-weight: 600;
            font-size: 0.95rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
            border-bottom: 1px solid #1557b0;
        }

        .card-header i {
            margin-right: 8px;
        }

        .card-body {
            flex: 1;
            overflow: auto;
            position: relative;
        }

        .card-body.with-padding {
            padding: 20px;
        }

        #map {
            height: 100%;
            width: 100%;
        }

        .filter-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .filter-select {
            background: white;
            color: #333;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 0.85rem;
            outline: none;
            cursor: pointer;
            min-width: 250px;
        }

        .filter-select:focus {
            border-color: #fff;
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.2);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 18px;
            border-radius: 6px;
            border-left: 4px solid;
            transition: all 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .stat-card.total {
            border-left-color: #1a73e8;
        }

        .stat-card.active {
            border-left-color: #34a853;
        }

        .stat-card.inactive {
            border-left-color: #ea4335;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #5f6368;
            margin-bottom: 8px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stat-value.total {
            color: #1a73e8;
        }

        .stat-value.active {
            color: #34a853;
        }

        .stat-value.inactive {
            color: #ea4335;
        }

        .stat-icon {
            font-size: 1.2rem;
            opacity: 0.7;
        }

        .traffic-stats-panel {
            background: #f8f9fa;
            padding: 18px;
            border-radius: 6px;
            margin-bottom: 16px;
            border: 1px solid #e0e0e0;
        }

        .traffic-stats-header {
            font-size: 0.9rem;
            font-weight: 600;
            color: #202124;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .traffic-stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e8eaed;
        }

        .traffic-stat-row:last-child {
            border-bottom: none;
        }

        .traffic-stat-label {
            font-size: 0.85rem;
            color: #5f6368;
            font-weight: 500;
        }

        .traffic-stat-value {
            font-size: 0.95rem;
            font-weight: 700;
        }

        .traffic-stat-value.rx {
            color: #ea4335;
        }

        .traffic-stat-value.tx {
            color: #34a853;
        }

        .service-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .service-item {
            background: #f8f9fa;
            padding: 14px 16px;
            border-radius: 6px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 3px solid #1a73e8;
            transition: all 0.2s ease;
            border: 1px solid #e0e0e0;
        }

        .service-item:hover {
            transform: translateX(4px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .service-number {
            background: #1a73e8;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .graph-container {
            position: relative;
            height: 100%;
            width: 100%;
            background: #fafafa;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        #trafficChart {
            max-height: 100%;
            width: 100%;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #1a73e8;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        .empty-state {
            text-align: center;
            color: #5f6368;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 16px;
            color: #dadce0;
        }

        .empty-state-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .empty-state-subtitle {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .btn-primary {
            background: #1a73e8;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background: #1557b0;
            box-shadow: 0 2px 8px rgba(26, 115, 232, 0.3);
        }

        .map-pane {
            grid-row: 1;
            grid-column: 1 / -1;
        }
    </style>
@endsection

@section('content')
    <div class="dashboard-container">
        <div class="dashboard-content">
            <div class="card-box map-pane">
                <div class="card-header">
                    <span><i class="bi bi-map"></i> Network Monitoring Map</span>
                </div>
                <div class="card-body">
                    <div id="map"></div>
                </div>
            </div>

            <div class="card-box">
                <div class="card-header">
                    <span><i class="bi bi-graph-up"></i> Traffic Graph</span>
                    <div class="filter-controls">
                        <select id="serviceFilter" class="filter-select">
                            <option value="">Select Service</option>
                            @foreach ($services->sortBy('description') as $service)
                                @if ($service->description)
                                    <option value="{{ $service->service_id }}" data-name="{{ $service->description }}">
                                        {{ $service->description }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="card-body">
                    <div class="graph-container" id="graphContainer">
                        <div class="empty-state">
                            <i class="bi bi-bar-chart-line"></i>
                            <div class="empty-state-title">Select a service to view traffic graph</div>
                            <div class="empty-state-subtitle">Traffic data will be displayed here</div>
                        </div>
                        <canvas id="trafficChart" style="display: none;"></canvas>
                    </div>
                </div>
            </div>

            <div class="card-box">
                <div class="card-header">
                    <span><i class="bi bi-speedometer2"></i> System Statistics</span>
                </div>
                <div class="card-body with-padding">
                    <div class="stats-grid">
                        <div class="stat-card total">
                            <div class="stat-label">
                                <i class="bi bi-database stat-icon"></i> Total Services
                            </div>
                            <div class="stat-value total" id="totalServiceStat">
                                {{ $realtimeStats['total_services'] }}
                            </div>
                        </div>
                        <div class="stat-card active">
                            <div class="stat-label">
                                <i class="bi bi-check-circle stat-icon"></i> Active
                            </div>
                            <div class="stat-value active" id="activeServiceStat">
                                {{ $realtimeStats['active_services'] }}
                            </div>
                        </div>
                        <div class="stat-card inactive">
                            <div class="stat-label">
                                <i class="bi bi-x-circle stat-icon"></i> Inactive
                            </div>
                            <div class="stat-value inactive" id="inactiveServiceStat">
                                {{ $stats['inactive_services'] }}
                            </div>
                        </div>
                    </div>

                    <div class="traffic-stats-panel" id="trafficStatsPanel" style="display: none;">
                        <div class="traffic-stats-header">
                            <i class="bi bi-activity"></i>
                            <span id="selectedServiceName">Service Traffic</span>
                        </div>
                        <div class="traffic-stat-row">
                            <span class="traffic-stat-label">Max RX</span>
                            <span class="traffic-stat-value rx" id="maxRxValue">-</span>
                        </div>
                        <div class="traffic-stat-row">
                            <span class="traffic-stat-label">Avg RX</span>
                            <span class="traffic-stat-value rx" id="avgRxValue">-</span>
                        </div>
                        <div class="traffic-stat-row">
                            <span class="traffic-stat-label">Max TX</span>
                            <span class="traffic-stat-value tx" id="maxTxValue">-</span>
                        </div>
                        <div class="traffic-stat-row">
                            <span class="traffic-stat-label">Avg TX</span>
                            <span class="traffic-stat-value tx" id="avgTxValue">-</span>
                        </div>
                    </div>

                    <div style="margin-top: 20px;">
                        <h6 style="font-weight: 600; margin-bottom: 12px; color: #202124; font-size: 0.9rem;">
                            <i class="bi bi-list-ol"></i> Recent Services
                        </h6>
                        <ul class="service-list">
                            @foreach ($topServices as $index => $service)
                                <li class="service-item">
                                    <div style="display: flex; align-items: center;">
                                        <span class="service-number">{{ $index + 1 }}</span>
                                        <div>
                                            <div
                                                style="font-weight: 600; font-size: 0.9rem; margin-bottom: 2px; color: #202124;">
                                                {{ $service['description'] }}
                                            </div>
                                            <small style="color: #5f6368; font-size: 0.75rem;">
                                                {{ $service['circuit_id'] ?? $service['service_id'] }}
                                            </small>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <script>
        let mapData = @json($mapData);
        let trafficChartInstance = null;
        let markersLayer = L.layerGroup();
        let pulseIntervals = [];
        let currentSelectedService = null;

        const map = L.map('map').setView([-2.5, 118], 5);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 19
        }).addTo(map);

        markersLayer.addTo(map);

        setTimeout(() => map.invalidateSize(), 100);

        function initializeMarkers() {
            markersLayer.clearLayers();

            pulseIntervals.forEach(interval => clearInterval(interval));
            pulseIntervals = [];

            mapData.forEach(function(service) {
                const color = service.is_active ? '#34a853' : '#ea4335';

                if (service.is_active) {
                    const pulseMarker = L.circleMarker([service.latitude, service.longitude], {
                        radius: 8,
                        fillColor: color,
                        color: color,
                        weight: 0,
                        opacity: 0.6,
                        fillOpacity: 0.3,
                        interactive: false
                    }).addTo(markersLayer);

                    let currentRadius = 8;
                    let currentOpacity = 0.3;

                    const pulseInterval = setInterval(() => {
                        currentRadius += 0.5;
                        currentOpacity -= 0.015;

                        if (currentRadius >= 20) {
                            currentRadius = 8;
                            currentOpacity = 0.3;
                        }

                        pulseMarker.setRadius(currentRadius);
                        pulseMarker.setStyle({
                            fillOpacity: currentOpacity
                        });
                    }, 30);

                    pulseIntervals.push(pulseInterval);
                }

                const marker = L.circleMarker([service.latitude, service.longitude], {
                    radius: 8,
                    fillColor: color,
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.9
                }).addTo(markersLayer);

                const statusBadge = service.is_active ?
                    '<span style="display: inline-block; padding: 4px 10px; background: #34a853; color: white; border-radius: 12px; font-size: 0.75rem; font-weight: 600;">Active</span>' :
                    '<span style="display: inline-block; padding: 4px 10px; background: #ea4335; color: white; border-radius: 12px; font-size: 0.75rem; font-weight: 600;">Inactive</span>';

                const popupContent = `
            <div style="padding: 14px; min-width: 240px; font-family: 'Segoe UI', sans-serif;">
                <h5 style="margin: 0 0 12px 0; font-size: 1.05rem; color: #202124; font-weight: 600;">${service.customer_name}</h5>
                <div style="margin: 8px 0; font-size: 0.85rem; color: #5f6368;"><strong>Description:</strong> ${service.description}</div>
                <div style="margin: 8px 0; font-size: 0.85rem; color: #5f6368;"><strong>Service ID:</strong> ${service.service_id}</div>
                <div style="margin: 8px 0; font-size: 0.85rem; color: #5f6368;"><strong>Circuit:</strong> ${service.circuit_id || 'N/A'}</div>
                <div style="margin: 8px 0; font-size: 0.85rem;"><strong>Status:</strong> ${statusBadge}</div>
                <div style="margin: 8px 0; font-size: 0.85rem; color: #5f6368;"><strong>RX:</strong> ${formatTraffic(service.rx_kbps)}</div>
                <div style="margin: 8px 0; font-size: 0.85rem; color: #5f6368;"><strong>TX:</strong> ${formatTraffic(service.tx_kbps)}</div>
                <button onclick="loadServiceChart('${service.service_id}', '${service.description.replace(/'/g, "\\'")}')" 
                        style="margin-top: 12px; padding: 8px 16px; background: #1a73e8; color: white; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 0.85rem; font-weight: 600;">
                    <i class="bi bi-graph-up"></i> View Traffic Graph
                </button>
            </div>
        `;

                marker.bindPopup(popupContent, {
                    maxWidth: 300
                });
            });
        }

        initializeMarkers();

        document.getElementById('serviceFilter').addEventListener('change', function() {
            const serviceId = this.value;
            if (serviceId) {
                const serviceName = this.options[this.selectedIndex].getAttribute('data-name');
                loadServiceChart(serviceId, serviceName);
            } else {
                resetGraphContainer();
            }
        });

        function resetGraphContainer() {
            if (trafficChartInstance) {
                trafficChartInstance.destroy();
                trafficChartInstance = null;
            }

            currentSelectedService = null;
            document.getElementById('trafficChart').style.display = 'none';
            document.getElementById('trafficStatsPanel').style.display = 'none';
            document.getElementById('graphContainer').innerHTML = `
        <div class="empty-state">
            <i class="bi bi-bar-chart-line"></i>
            <div class="empty-state-title">Select a service to view traffic graph</div>
            <div class="empty-state-subtitle">Traffic data will be displayed here</div>
        </div>
        <canvas id="trafficChart" style="display: none;"></canvas>
    `;
        }

        window.loadServiceChart = function(serviceId, serviceName) {
            const displayName = serviceName || serviceId;
            currentSelectedService = serviceId;

            if (trafficChartInstance) {
                trafficChartInstance.destroy();
                trafficChartInstance = null;
            }

            document.getElementById('graphContainer').innerHTML = `
        <div style="text-align: center; color: #5f6368;">
            <div class="spinner"></div>
            <div style="font-size: 1rem; font-weight: 600;">Loading chart for ${displayName}...</div>
            <div style="font-size: 0.85rem; margin-top: 8px; opacity: 0.8;">Please wait</div>
        </div>
        <canvas id="trafficChart" style="display: none;"></canvas>
    `;

            fetch(`/api/chart-data/${serviceId}`)
                .then(response => response.json())
                .then(result => {
                    if (result.success && result.data) {
                        if (!result.data.data || !result.data.data.rx || !result.data.data.tx) {
                            throw new Error('Invalid data structure');
                        }

                        if (result.data.data.rx.length === 0 && result.data.data.tx.length === 0) {
                            showError('No traffic data available for this period');
                            return;
                        }

                        renderChart(result.data, displayName);
                        updateTrafficStats(result.data, displayName);
                    } else {
                        showError(result.message || 'Chart data not available');
                    }
                })
                .catch(error => {
                    showError('Failed to load chart data: ' + error.message);
                });

            document.getElementById('serviceFilter').value = serviceId;

            const service = mapData.find(s => s.service_id === serviceId);
            if (service) {
                map.setView([service.latitude, service.longitude], 8);
            }
        };

        function updateTrafficStats(chartData, serviceName) {
            const statsPanel = document.getElementById('trafficStatsPanel');
            const stats = chartData.statistics;

            document.getElementById('selectedServiceName').textContent = serviceName;
            document.getElementById('maxRxValue').textContent = formatTraffic(stats.rx.max);
            document.getElementById('avgRxValue').textContent = formatTraffic(stats.rx.avg);
            document.getElementById('maxTxValue').textContent = formatTraffic(stats.tx.max);
            document.getElementById('avgTxValue').textContent = formatTraffic(stats.tx.avg);

            statsPanel.style.display = 'block';
        }

        function formatTraffic(kbps) {
            if (kbps >= 1000000) return (kbps / 1000000).toFixed(2) + ' Gbps';
            if (kbps >= 1000) return (kbps / 1000).toFixed(2) + ' Mbps';
            return kbps.toFixed(2) + ' Kbps';
        }

        function formatTimeLabel(timeString) {
            const parts = timeString.split(':');
            if (parts.length >= 1) {
                return `${parts[0]}:00`;
            }
            return timeString;
        }

        function renderChart(chartData, serviceName) {
            document.getElementById('graphContainer').innerHTML = '<canvas id="trafficChart"></canvas>';
            const canvas = document.getElementById('trafficChart');
            canvas.style.display = 'block';

            const ctx = canvas.getContext('2d');

            const allTimes = [...new Set([
                ...chartData.data.rx.map(item => item.time),
                ...chartData.data.tx.map(item => item.time)
            ])].sort();

            const rxMap = new Map(chartData.data.rx.map(item => [item.time, item.value]));
            const txMap = new Map(chartData.data.tx.map(item => [item.time, item.value]));

            const rxData = allTimes.map(time => rxMap.get(time) || 0);
            const txData = allTimes.map(time => txMap.get(time) || 0);

            const periodStart = chartData.period && chartData.period.start ? chartData.period.start : 'N/A';
            const periodEnd = allTimes.length > 0 ? allTimes[allTimes.length - 1] : 'N/A';

            const timeLabels = allTimes.map(time => formatTimeLabel(time));

            trafficChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: timeLabels,
                    datasets: [{
                            label: chartData.labels.rx,
                            data: rxData,
                            borderColor: '#ea4335',
                            backgroundColor: 'rgba(234, 67, 53, 0.1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 0,
                            pointHoverRadius: 4
                        },
                        {
                            label: chartData.labels.tx,
                            data: txData,
                            borderColor: '#34a853',
                            backgroundColor: 'rgba(52, 168, 83, 0.1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true,
                            pointRadius: 0,
                            pointHoverRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: `${serviceName} - Traffic Graph`,
                            font: {
                                size: 14,
                                weight: '600'
                            },
                            padding: {
                                top: 10,
                                bottom: 10
                            }
                        },
                        subtitle: {
                            display: true,
                            text: `Period: ${periodStart} - ${periodEnd}`,
                            font: {
                                size: 11
                            },
                            color: '#5f6368',
                            padding: {
                                bottom: 10
                            }
                        },
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                usePointStyle: true,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                title: function(context) {
                                    return allTimes[context[0].dataIndex];
                                },
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    if (context.parsed.y !== null) {
                                        label += formatTraffic(context.parsed.y);
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            display: true,
                            title: {
                                display: true,
                                text: 'Time',
                                font: {
                                    weight: '600',
                                    size: 12
                                }
                            },
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45,
                                autoSkip: true,
                                maxTicksLimit: 24,
                                font: {
                                    size: 10
                                }
                            },
                            grid: {
                                display: true,
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        y: {
                            display: true,
                            title: {
                                display: true,
                                text: 'Kbps',
                                font: {
                                    weight: '600',
                                    size: 12
                                }
                            },
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatTraffic(value);
                                },
                                font: {
                                    size: 10
                                }
                            },
                            grid: {
                                display: true,
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    }
                }
            });
        }

        function showError(message) {
            document.getElementById('trafficStatsPanel').style.display = 'none';
            document.getElementById('graphContainer').innerHTML = `
        <div style="text-align: center; color: #ea4335;">
            <i class="bi bi-exclamation-triangle" style="font-size: 3rem; margin-bottom: 16px;"></i>
            <div style="font-size: 1.1rem; font-weight: 600; margin-bottom: 8px;">${message}</div>
            <div style="font-size: 0.9rem; margin-bottom: 20px; opacity: 0.8;">Please try again or select another service</div>
            <button onclick="resetGraphContainer()" class="btn-primary">
                <i class="bi bi-arrow-left"></i> Back
            </button>
        </div>
        <canvas id="trafficChart" style="display: none;"></canvas>
    `;
        }

        function updateRealtimeData() {
            fetch('/api/stats-data')
                .then(response => response.json())
                .then(data => {
                    if (data.active_services !== undefined) {
                        document.getElementById('activeServiceStat').textContent = data.active_services;
                        document.getElementById('inactiveServiceStat').textContent = data.inactive_services;
                        document.getElementById('totalServiceStat').textContent = data.total_services;
                    }
                })
                .catch(error => console.error('Error updating stats:', error));

            fetch('/api/map-data')
                .then(response => response.json())
                .then(data => {
                    if (data && Array.isArray(data)) {
                        mapData = data;
                        initializeMarkers();

                        if (currentSelectedService) {
                            const service = mapData.find(s => s.service_id === currentSelectedService);
                            if (service) {
                                const serviceName = service.description || currentSelectedService;
                                loadServiceChart(currentSelectedService, serviceName);
                            }
                        }
                    }
                })
                .catch(error => console.error('Error updating map:', error));
        }
        setInterval(updateRealtimeData, 60000);
    </script>
@endsection
