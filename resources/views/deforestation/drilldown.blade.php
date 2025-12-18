<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Interactive Drilldown - Deforestation Analysis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script src="https://code.highcharts.com/modules/drilldown.js"></script>
    <script src="https://code.highcharts.com/modules/exporting.js"></script>
</head>
<body class="bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100 min-h-screen">
    <div class="container mx-auto p-8 max-w-7xl">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('deforestation.index') }}" class="text-teal-600 hover:text-teal-800 text-xl font-bold inline-flex items-center gap-2">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali ke Dashboard
            </a>
        </div>

        <!-- Title Section -->
        <div class="text-center mb-12">
            <h1 class="text-6xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-emerald-600 to-teal-600 mb-4">
                🌍 INTERACTIVE DRILLDOWN
            </h1>
            <p class="text-2xl text-gray-700 font-medium">
                Analisis Deforestasi Multi-Level: Negara → Tahun → Detail Indikator
            </p>
        </div>

        <!-- Breadcrumb Navigation -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-8">
            <div class="flex items-center gap-3 text-lg">
                <span class="font-semibold text-gray-700">Current Level:</span>
                <div id="breadcrumb" class="flex items-center gap-2">
                    <span class="px-4 py-2 bg-emerald-100 text-emerald-800 rounded-full font-bold">
                        🌍 Countries
                    </span>
                </div>
            </div>
        </div>

        <!-- Main Chart Container -->
        <div class="bg-white rounded-3xl shadow-2xl p-10 mb-8">
            <div id="drilldown-container" style="height: 600px;"></div>
        </div>

        <!-- Detail Panel (Hidden by default) -->
        <div id="detail-panel" class="hidden bg-white rounded-3xl shadow-2xl p-10">
            <h2 class="text-4xl font-bold text-center mb-8 text-teal-800">
                📊 Detail Indikator
            </h2>
            <div id="detail-content" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Content will be populated by JavaScript -->
            </div>

            <!-- Additional Info Section -->
            <div id="additional-info" class="mt-10 pt-8 border-t-2 border-gray-200">
                <h3 class="text-2xl font-bold mb-6 text-gray-800">📋 Informasi Tambahan</h3>
                <div id="additional-content" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Content will be populated by JavaScript -->
                </div>
            </div>
        </div>

        <!-- Instructions -->
        <!-- <div class="bg-gradient-to-r from-teal-50 to-emerald-50 rounded-2xl shadow-lg p-8 mt-8">
            <h3 class="text-2xl font-bold mb-4 text-teal-800">💡 Cara Menggunakan:</h3>
            <ul class="space-y-3 text-lg text-gray-700">
                <li class="flex items-start gap-3">
                    <span class="text-2xl">1️⃣</span>
                    <span><strong>Level 1 - Countries:</strong> Klik pada bar negara untuk melihat tren tahunan</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="text-2xl">2️⃣</span>
                    <span><strong>Level 2 - Years:</strong> Klik pada bar tahun untuk melihat detail indikator</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="text-2xl">3️⃣</span>
                    <span><strong>Level 3 - Details:</strong> Lihat semua indikator deforestasi secara lengkap</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="text-2xl">🔙</span>
                    <span>Gunakan tombol "Back" pada chart atau breadcrumb untuk kembali ke level sebelumnya</span>
                </li>
            </ul>
        </div> -->
    </div>

    <script>
        // Global variables
        let currentChart = null;
        let currentLevel = 'countries';
        let breadcrumbData = [];

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadLevel1Countries();
        });

        /**
         * LEVEL 1: Load Countries Data
         */
        async function loadLevel1Countries() {
            try {
                const response = await fetch('/api/deforestation/countries');
                const data = await response.json();

                currentLevel = 'countries';
                breadcrumbData = [];
                updateBreadcrumb();
                hideDetailPanel();

                renderChart({
                    chart: {
                        type: 'column',
                        events: {
                            drilldown: function(e) {
                                if (e.seriesOptions) return;

                                const country = e.point.drilldown;
                                loadLevel2Years(country);
                            }
                        }
                    },
                    title: {
                        text: '🌍 Total Forest Loss by Country',
                        style: { fontSize: '28px', fontWeight: 'bold', color: '#0f766e' }
                    },
                    subtitle: {
                        text: 'Click on a country to see yearly trends',
                        style: { fontSize: '16px', color: '#64748b' }
                    },
                    xAxis: {
                        type: 'category',
                        labels: { style: { fontSize: '14px', fontWeight: 'bold' } }
                    },
                    yAxis: {
                        title: {
                            text: 'Total Forest Loss (km²)',
                            style: { fontSize: '16px', fontWeight: 'bold' }
                        }
                    },
                    legend: { enabled: false },
                    plotOptions: {
                        column: {
                            colorByPoint: true,
                            dataLabels: {
                                enabled: true,
                                format: '{point.y:,.0f} km²',
                                style: { fontSize: '13px', fontWeight: 'bold' }
                            }
                        }
                    },
                    colors: ['#dc2626', '#ea580c', '#ca8a04', '#16a34a', '#2563eb', '#7c3aed', '#db2777'],
                    series: [{
                        name: 'Total Forest Loss',
                        data: data
                    }],
                    drilldown: {
                        breadcrumbs: {
                            position: { align: 'left' },
                            style: { fontSize: '14px' }
                        }
                    }
                });

            } catch (error) {
                console.error('Error loading countries:', error);
                alert('Gagal memuat data negara. Pastikan API berjalan dengan baik.');
            }
        }

        /**
         * LEVEL 2: Load Years Data for Country
         */
        async function loadLevel2Years(country) {
            try {
                const response = await fetch(`/api/deforestation/${country}/years`);
                const data = await response.json();

                currentLevel = 'years';
                breadcrumbData = [country];
                updateBreadcrumb();
                hideDetailPanel();

                renderChart({
                    chart: {
                        type: 'line',
                        events: {
                            drilldown: function(e) {
                                if (e.seriesOptions) return;

                                const [countryName, year] = e.point.drilldown.split('-');
                                loadLevel3Detail(countryName, year);
                            }
                        }
                    },
                    title: {
                        text: `📈 ${country} - Yearly Forest Loss Trends`,
                        style: { fontSize: '28px', fontWeight: 'bold', color: '#0f766e' }
                    },
                    subtitle: {
                        text: 'Click on a year to see detailed indicators',
                        style: { fontSize: '16px', color: '#64748b' }
                    },
                    xAxis: {
                        type: 'category',
                        labels: { style: { fontSize: '14px', fontWeight: 'bold' } }
                    },
                    yAxis: {
                        title: {
                            text: 'Forest Loss (km²)',
                            style: { fontSize: '16px', fontWeight: 'bold' }
                        }
                    },
                    legend: { enabled: false },
                    plotOptions: {
                        line: {
                            dataLabels: {
                                enabled: true,
                                format: '{point.y:,.0f}',
                                style: { fontSize: '12px', fontWeight: 'bold' }
                            },
                            marker: {
                                enabled: true,
                                radius: 6
                            }
                        }
                    },
                    series: [{
                        name: 'Forest Loss',
                        data: data.data,
                        color: '#dc2626',
                        lineWidth: 4
                    }],
                    drilldown: {
                        breadcrumbs: {
                            position: { align: 'left' },
                            style: { fontSize: '14px' },
                            events: {
                                click: function(e) {
                                    if (e.newLevel === 0) {
                                        e.preventDefault();
                                        loadLevel1Countries();
                                    }
                                }
                            }
                        }
                    }
                });

            } catch (error) {
                console.error('Error loading years:', error);
                alert('Gagal memuat data tahun.');
            }
        }

        /**
         * LEVEL 3: Load Detail Data for Year
         */
        async function loadLevel3Detail(country, year) {
            try {
                const response = await fetch(`/api/deforestation/${country}/${year}/detail`);
                const data = await response.json();

                currentLevel = 'detail';
                breadcrumbData = [country, year];
                updateBreadcrumb();

                // Hide chart, show detail panel
                document.getElementById('drilldown-container').style.display = 'none';
                showDetailPanel(data);

            } catch (error) {
                console.error('Error loading detail:', error);
                alert('Gagal memuat detail data.');
            }
        }

        /**
         * Render Highcharts
         */
        function renderChart(options) {
            document.getElementById('drilldown-container').style.display = 'block';

            const defaultOptions = {
                credits: { enabled: false },
                exporting: { enabled: true },
                tooltip: {
                    style: { fontSize: '14px' }
                }
            };

            currentChart = Highcharts.chart('drilldown-container', {
                ...defaultOptions,
                ...options
            });
        }

        /**
         * Show Detail Panel (Level 3)
         */
        function showDetailPanel(data) {
            const panel = document.getElementById('detail-panel');
            const content = document.getElementById('detail-content');
            const additionalContent = document.getElementById('additional-content');

            // Clear previous content
            content.innerHTML = '';
            additionalContent.innerHTML = '';

            // Title
            const title = document.querySelector('#detail-panel h2');
            title.textContent = `📊 Detail Indikator: ${data.country} - ${data.year}`;

            // Main Indicators
            data.indicators.forEach(indicator => {
                const card = `
                    <div class="bg-gradient-to-br from-white to-gray-50 rounded-2xl shadow-lg p-6 border-l-4" style="border-color: ${indicator.color}">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-4xl">${indicator.icon}</span>
                            <span class="text-3xl font-bold" style="color: ${indicator.color}">
                                ${formatNumber(indicator.value)}
                            </span>
                        </div>
                        <div class="text-sm font-semibold text-gray-700">${indicator.name}</div>
                    </div>
                `;
                content.innerHTML += card;
            });

            // Additional Information
            const additionalInfo = [
                { label: 'Rainfall', value: data.full_data.rainfall_mm, unit: 'mm', icon: '🌧️', color: '#3b82f6' },
                { label: 'Population', value: data.full_data.population, unit: '', icon: '👥', color: '#8b5cf6' },
                { label: 'GDP', value: data.full_data.gdp_billion_usd, unit: 'B USD', icon: '💰', color: '#10b981' },
                { label: 'Policy Strictness', value: data.full_data.policy_strictness, unit: '/10', icon: '⚖️', color: '#f59e0b' },
                { label: 'Corruption Index', value: data.full_data.corruption_index, unit: '', icon: '🔍', color: '#ef4444' },
                { label: 'International Aid', value: data.full_data.international_aid, unit: 'M USD', icon: '🤝', color: '#06b6d4' }
            ];

            additionalInfo.forEach(info => {
                const card = `
                    <div class="bg-white rounded-xl shadow-md p-5 border-2 border-gray-100 hover:shadow-lg transition-shadow">
                        <div class="flex items-center gap-3 mb-2">
                            <span class="text-3xl">${info.icon}</span>
                            <span class="text-2xl font-bold" style="color: ${info.color}">
                                ${formatNumber(info.value)}${info.unit}
                            </span>
                        </div>
                        <div class="text-sm font-medium text-gray-600">${info.label}</div>
                    </div>
                `;
                additionalContent.innerHTML += card;
            });

            panel.classList.remove('hidden');
        }

        /**
         * Hide Detail Panel
         */
        function hideDetailPanel() {
            document.getElementById('detail-panel').classList.add('hidden');
        }

        /**
         * Update Breadcrumb Navigation
         */
        function updateBreadcrumb() {
            const breadcrumb = document.getElementById('breadcrumb');

            let html = `
                <span class="px-4 py-2 ${currentLevel === 'countries' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600 cursor-pointer hover:bg-emerald-50'} rounded-full font-bold transition-colors" onclick="loadLevel1Countries()">
                    🌍 Countries
                </span>
            `;

            if (breadcrumbData.length >= 1) {
                html += `
                    <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                    </svg>
                    <span class="px-4 py-2 ${currentLevel === 'years' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-600 cursor-pointer hover:bg-blue-50'} rounded-full font-bold transition-colors" onclick="loadLevel2Years('${breadcrumbData[0]}')">
                        📅 ${breadcrumbData[0]}
                    </span>
                `;
            }

            if (breadcrumbData.length >= 2) {
                html += `
                    <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                    </svg>
                    <span class="px-4 py-2 bg-purple-100 text-purple-800 rounded-full font-bold">
                        📊 ${breadcrumbData[1]}
                    </span>
                `;
            }

            breadcrumb.innerHTML = html;
        }

        /**
         * Format Number with Thousand Separator
         */
        function formatNumber(value) {
            if (value >= 1000000) {
                return (value / 1000000).toFixed(2) + 'M';
            } else if (value >= 1000) {
                return (value / 1000).toFixed(1) + 'K';
            }
            return parseFloat(value).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        }
    </script>
</body>
</html>
