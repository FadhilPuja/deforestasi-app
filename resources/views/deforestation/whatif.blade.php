<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>What-If Analysis - SIE Deforestasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .chart-container {
            position: relative;
            height: 400px;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto p-6 max-w-7xl">
        <!-- Header -->
        <div class="mb-6">
            <a href="{{ route('deforestation.index') }}" class="text-blue-600 hover:text-blue-800 text-lg font-semibold">
                ← Kembali ke Dashboard
            </a>
        </div>

        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-gray-800 mb-2">What-If Analysis</h1>
            <p class="text-xl text-gray-600">Simulasi Skenario Deforestasi dengan Parameter Custom</p>
        </div>

        <!-- Control Panel -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">⚙️ Pengaturan Simulasi</h2>
            <form method="GET" action="{{ route('deforestation.whatif') }}" id="whatIfForm">

                <!-- Base Parameters -->
                <div class="bg-blue-50 rounded-lg p-4 mb-6">
                    <h3 class="text-lg font-bold mb-3 text-blue-800">📊 Parameter Dasar</h3>
                    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold mb-2">Pilih Negara</label>
                            <select name="country" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @foreach($countries as $c)
                                    <option value="{{ $c }}" {{ $country == $c ? 'selected' : '' }}>{{ $c }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">1️⃣ Luas Hutan Awal (ha)</label>
                            <input type="number" name="forest_area" value="{{ $baseParams['forest_area'] }}" step="0.01" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-gray-600">Luas hutan yang tersisa saat ini</span>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">2️⃣ Laju Deforestasi (ha/tahun)</label>
                            <input type="number" name="deforestation_rate" value="{{ $baseParams['deforestation_rate'] }}" step="0.01" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-gray-600">Kehilangan hutan per tahun tanpa intervensi</span>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">3️⃣ Faktor Emisi CO₂ (tCO₂/ha)</label>
                            <input type="number" name="co2_factor" value="{{ $baseParams['co2_factor'] }}" step="0.01" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-gray-600">Emisi CO₂ per hektar hutan yang hilang</span>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">4️⃣ Tahun Simulasi (1-20)</label>
                            <input type="number" name="simulation_years" value="{{ $baseParams['simulation_years'] }}" min="1" max="20" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-gray-600">Periode proyeksi yang akan disimulasi</span>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2">6️⃣ Nilai Ekonomi (Rp/ha)</label>
                            <input type="number" name="economic_value" value="{{ $baseParams['economic_value'] }}" step="1000000" required
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-gray-600">Nilai ekonomi per hektar hutan</span>
                        </div>
                    </div>
                </div>

                <!-- Custom Scenarios -->
                <div class="border-t pt-6">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-800">5️⃣ Skenario Intervensi Custom</h3>
                            <p class="text-sm text-gray-600">Buat beberapa skenario dengan tingkat intervensi berbeda</p>
                        </div>
                        <button type="button" onclick="addScenario()"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                            + Tambah Skenario
                        </button>
                    </div>

                    <div id="customScenariosContainer" class="space-y-4">
                        <!-- Scenarios will be added here -->
                    </div>

                    <div class="mt-4 bg-yellow-50 border border-yellow-300 rounded-lg p-4">
                        <p class="text-sm text-gray-700">
                            <strong>💡 Tips:</strong> Buat minimal 2 skenario untuk membandingkan hasil.
                            Contoh: Skenario "Tanpa Intervensi" (0%), "Konservasi Moderat" (30%), "Konservasi Agresif" (60%)
                        </p>
                    </div>
                </div>

                <div class="text-center mt-6">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-lg text-lg font-bold">
                        🚀 Jalankan Simulasi
                    </button>
                </div>
            </form>
        </div>

        @if(isset($projections))
        <!-- Current Data Reference -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-gray-800">📍 Data Referensi {{ $country }}</h2>
            <div class="grid md:grid-cols-5 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-gray-600 text-sm mb-1">Tahun Terakhir</div>
                    <div class="text-2xl font-bold text-blue-600">{{ $latestData->year }}</div>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-gray-600 text-sm mb-1">Luas Hutan Awal</div>
                    <div class="text-xl font-bold text-green-600">{{ number_format($baseParams['forest_area']) }} ha</div>
                </div>
                <div class="bg-red-50 p-4 rounded-lg">
                    <div class="text-gray-600 text-sm mb-1">Laju Deforestasi</div>
                    <div class="text-xl font-bold text-red-600">{{ number_format($baseParams['deforestation_rate']) }} ha/th</div>
                </div>
                <div class="bg-orange-50 p-4 rounded-lg">
                    <div class="text-gray-600 text-sm mb-1">Faktor CO₂</div>
                    <div class="text-xl font-bold text-orange-600">{{ number_format($baseParams['co2_factor']) }} tCO₂/ha</div>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <div class="text-gray-600 text-sm mb-1">Nilai Ekonomi</div>
                    <div class="text-xl font-bold text-purple-600">Rp {{ number_format($baseParams['economic_value']/1000000) }}jt/ha</div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="grid md:grid-cols-2 gap-6 mb-6">
            <!-- Forest Loss Chart -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-center mb-4 text-gray-800">🌳 Proyeksi Kehilangan Hutan</h3>
                <div class="chart-container">
                    <canvas id="forestLossChart"></canvas>
                </div>
            </div>

            <!-- CO2 Emission Chart -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-center mb-4 text-gray-800">☁️ Proyeksi Emisi CO₂</h3>
                <div class="chart-container">
                    <canvas id="co2Chart"></canvas>
                </div>
            </div>

            <!-- Economic Loss Chart -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-center mb-4 text-gray-800">💰 Proyeksi Kerugian Ekonomi</h3>
                <div class="chart-container">
                    <canvas id="economicChart"></canvas>
                </div>
            </div>

            <!-- Cumulative Forest Loss Chart -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-center mb-4 text-gray-800">📉 Akumulasi Kehilangan Hutan</h3>
                <div class="chart-container">
                    <canvas id="cumulativeChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Scenario Impacts Grid -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-2xl font-bold text-center mb-6 text-gray-800">📊 Ringkasan Dampak Per Skenario</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($impacts as $scenarioKey => $impact)
                <div class="border-2 rounded-lg p-4" style="border-color: {{ $impact['color'] }};">
                    <div class="text-center mb-3">
                        <div class="text-3xl mb-1">{{ $impact['icon'] }}</div>
                        <div class="text-sm font-bold mb-1" style="color: {{ $impact['color'] }};">
                            {{ $impact['name'] }}
                        </div>
                        <div class="text-xs bg-gray-100 rounded px-2 py-1 inline-block">
                            Intervensi: {{ $impact['intervention'] }}%
                        </div>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="border-t pt-2">
                            <div class="text-gray-600 text-xs">Total Kehilangan Hutan</div>
                            <div class="text-lg font-bold text-red-600">
                                {{ number_format($impact['total_forest_loss']) }} ha
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ $impact['forest_loss_percentage'] }}% dari luas awal
                            </div>
                        </div>
                        <div class="border-t pt-2">
                            <div class="text-gray-600 text-xs">Total Emisi CO₂</div>
                            <div class="text-lg font-bold text-orange-600">
                                {{ number_format($impact['total_co2']) }} tCO₂
                            </div>
                        </div>
                        <div class="border-t pt-2">
                            <div class="text-gray-600 text-xs">Total Kerugian Ekonomi</div>
                            <div class="text-lg font-bold text-purple-600">
                                Rp {{ number_format($impact['total_economic_loss']/1000000000, 2) }} M
                            </div>
                        </div>
                        <div class="border-t pt-2">
                            <div class="text-gray-600 text-xs">Sisa Hutan Akhir</div>
                            <div class="text-sm font-bold text-green-600">
                                {{ number_format($impact['final_forest_area']) }} ha
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Comparison Analysis -->
        @if(!empty($comparison))
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-gray-800">🔍 Analisis Perbandingan Skenario</h2>
            <div class="mb-4 p-4 bg-blue-50 rounded-lg border-2 border-blue-500">
                <div class="text-sm font-bold mb-2">
                    🏆 Baseline (Skenario Terbaik): {{ $comparison['baseline']['icon'] }} {{ $comparison['baseline']['name'] }}
                </div>
                <div class="text-sm text-gray-700 mb-1">
                    Intervensi: <span class="font-bold text-blue-600">{{ $comparison['baseline']['intervention'] }}%</span>
                </div>
                <div class="grid md:grid-cols-3 gap-3 text-sm mt-2">
                    <div>
                        <div class="text-xs text-gray-600">Total Kehilangan Hutan</div>
                        <div class="font-bold">{{ number_format($comparison['baseline']['total_forest_loss']) }} ha</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-600">Total Emisi CO₂</div>
                        <div class="font-bold">{{ number_format($comparison['baseline']['total_co2']) }} tCO₂</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-600">Total Kerugian Ekonomi</div>
                        <div class="font-bold">Rp {{ number_format($comparison['baseline']['total_economic_loss']/1000000000, 2) }} M</div>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                @foreach($comparison['comparisons'] as $key => $comp)
                <div class="p-4 rounded-lg border-2 {{ $comp['is_better'] ? 'bg-green-50 border-green-500' : 'bg-red-50 border-red-500' }}">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <div class="text-sm font-bold mb-2" style="color: {{ $comp['color'] }};">
                                {{ $comp['icon'] }} {{ $comp['name'] }}
                                <span class="text-xs bg-white rounded px-2 py-1 ml-2">Intervensi: {{ $comp['intervention'] }}%</span>
                            </div>
                            <div class="grid md:grid-cols-3 gap-3 text-sm">
                                <div>
                                    <div class="text-xs text-gray-600">Selisih Kehilangan Hutan</div>
                                    <div class="font-bold {{ $comp['is_better'] ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $comp['forest_diff'] > 0 ? '+' : '' }}{{ number_format($comp['forest_diff']) }} ha
                                        <span class="text-xs">({{ $comp['forest_percent'] > 0 ? '+' : '' }}{{ $comp['forest_percent'] }}%)</span>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-600">Selisih Emisi CO₂</div>
                                    <div class="font-bold {{ $comp['is_better'] ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $comp['co2_diff'] > 0 ? '+' : '' }}{{ number_format($comp['co2_diff']) }} tCO₂
                                        <span class="text-xs">({{ $comp['co2_percent'] > 0 ? '+' : '' }}{{ $comp['co2_percent'] }}%)</span>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-600">Selisih Kerugian Ekonomi</div>
                                    <div class="font-bold {{ $comp['is_better'] ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $comp['economic_diff'] > 0 ? '+' : '' }}Rp {{ number_format($comp['economic_diff']/1000000000, 2) }} M
                                        <span class="text-xs">({{ $comp['economic_percent'] > 0 ? '+' : '' }}{{ $comp['economic_percent'] }}%)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-3xl ml-3">
                            {{ $comp['is_better'] ? '✅' : '⚠️' }}
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Detailed Projections Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
            <div class="bg-blue-600 text-white p-4 text-xl font-bold text-center">
                📋 Proyeksi Detail Per Tahun
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-3 text-left">Tahun</th>
                            @foreach($projections as $scenarioKey => $scenario)
                            <th class="px-4 py-3 text-center" style="color: {{ $scenario['color'] }};">
                                {{ $scenario['icon'] }} {{ $scenario['name'] }}<br>
                                <span class="text-xs">(Kehilangan Hutan - ha)</span>
                            </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @for($i = 0; $i < count(reset($projections)['data']); $i++)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3 font-bold">
                                {{ reset($projections)['data'][$i]['year'] }}
                            </td>
                            @foreach($projections as $scenario)
                            <td class="px-4 py-3 text-center">
                                <div class="font-semibold" style="color: {{ $scenario['color'] }};">
                                    {{ number_format($scenario['data'][$i]['forest_loss']) }}
                                </div>
                                <div class="text-xs text-gray-600">
                                    CO₂: {{ number_format($scenario['data'][$i]['co2_emission']) }} tCO₂
                                </div>
                            </td>
                            @endforeach
                        </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Instructions -->
        <!-- <div class="bg-gradient-to-r from-blue-50 to-green-50 rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4 text-gray-800">💡 Panduan Penggunaan</h2>
            <div class="space-y-2 text-sm">
                <p><strong>1. Atur Parameter Dasar:</strong> Masukkan luas hutan awal, laju deforestasi, faktor CO₂, periode simulasi, dan nilai ekonomi.</p>
                <p><strong>2. Buat Skenario:</strong> Klik "Tambah Skenario" untuk membuat berbagai skenario intervensi (0-100%).</p>
                <p><strong>3. Pengurangan Deforestasi:</strong> Persentase intervensi menunjukkan seberapa efektif program konservasi mengurangi deforestasi.</p>
                <p><strong>4. Contoh Skenario:</strong></p>
                <ul class="list-disc list-inside ml-4 space-y-1">
                    <li><strong>0%</strong> - Business as Usual (tanpa intervensi)</li>
                    <li><strong>30%</strong> - Konservasi Moderat (program standar)</li>
                    <li><strong>60%</strong> - Konservasi Agresif (program intensif)</li>
                    <li><strong>90%</strong> - Konservasi Maksimal (moratorium penebangan)</li>
                </ul>
                <p><strong>5. Interpretasi Hasil:</strong> Lihat 4 grafik untuk memahami dampak di berbagai dimensi, bandingkan antar skenario di tabel ringkasan.</p>
            </div>
        </div> -->
    </div>

    <script>
        let scenarioCount = 0;
        const colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316'];
        const icons = ['🌱', '🌳', '🌲', '🎯', '⚡', '🛡️', '🏆', '💪', '⭐', '🔥'];

        function addScenario() {
            const container = document.getElementById('customScenariosContainer');
            const colorIndex = scenarioCount % colors.length;
            const iconIndex = scenarioCount % icons.length;

            const scenarioHTML = `
                <div class="scenario-card bg-gray-50 p-4 rounded-lg border-2 border-gray-300 relative">
                    <button type="button" onclick="removeScenario(this)"
                            class="absolute top-2 right-2 bg-red-500 hover:bg-red-600 text-white w-8 h-8 rounded-full text-lg font-bold">
                        ×
                    </button>
                    <h4 class="text-lg font-bold mb-3 text-gray-800">Skenario #${scenarioCount + 1}</h4>
                    <div class="grid md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-semibold mb-1">Nama Skenario *</label>
                            <input type="text" name="scenarios[${scenarioCount}][name]" required
                                   placeholder="Contoh: Konservasi Moderat"
                                   class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">% Pengurangan Deforestasi *</label>
                            <input type="number" name="scenarios[${scenarioCount}][intervention]"
                                   min="0" max="100" step="1" value="30" required
                                   class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-gray-600">0% = tanpa intervensi, 100% = moratorium</span>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold mb-1">Deskripsi</label>
                            <input type="text" name="scenarios[${scenarioCount}][description]"
                                   placeholder="Jelaskan strategi intervensi..."
                                   class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Warna</label>
                            <input type="color" name="scenarios[${scenarioCount}][color]" value="${colors[colorIndex]}"
                                   class="w-full h-10 border rounded-lg cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1">Icon</label>
                            <select name="scenarios[${scenarioCount}][icon]"
                                    class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                ${icons.map((icon, idx) => `<option value="${icon}" ${idx === iconIndex ? 'selected' : ''}>${icon} ${icon}</option>`).join('')}
                            </select>
                        </div>
                    </div>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', scenarioHTML);
            scenarioCount++;
        }

        function removeScenario(button) {
            button.closest('.scenario-card').remove();
        }

        // Initialize Charts
        @if(isset($chartData))
        const chartDataRaw = '{!! json_encode($chartData) !!}';
        const chartData = JSON.parse(chartDataRaw);

        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 800 },
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        font: { size: 11 },
                        padding: 8,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 10
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: { size: 10 },
                        callback: function(value) {
                            return new Intl.NumberFormat('id-ID', {
                                notation: 'compact',
                                compactDisplay: 'short'
                            }).format(value);
                        }
                    }
                },
                x: {
                    ticks: { font: { size: 10 } }
                }
            }
        };

        // Forest Loss Chart
        new Chart(document.getElementById('forestLossChart').getContext('2d'), {
            type: 'line',
            data: chartData.forest_loss,
            options: {
                ...commonOptions,
                plugins: {
                    ...commonOptions.plugins,
                    tooltip: {
                        ...commonOptions.plugins.tooltip,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' +
                                    new Intl.NumberFormat('id-ID').format(context.parsed.y) + ' ha';
                            }
                        }
                    }
                }
            }
        });

        // CO2 Chart
        new Chart(document.getElementById('co2Chart').getContext('2d'), {
            type: 'line',
            data: chartData.co2_emission,
            options: {
                ...commonOptions,
                plugins: {
                    ...commonOptions.plugins,
                    tooltip: {
                        ...commonOptions.plugins.tooltip,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' +
                                    new Intl.NumberFormat('id-ID').format(context.parsed.y) + ' tCO₂';
                            }
                        }
                    }
                }
            }
        });

        // Economic Loss Chart
        new Chart(document.getElementById('economicChart').getContext('2d'), {
            type: 'line',
            data: chartData.economic_loss,
            options: {
                ...commonOptions,
                plugins: {
                    ...commonOptions.plugins,
                    tooltip: {
                        ...commonOptions.plugins.tooltip,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': Rp ' +
                                    new Intl.NumberFormat('id-ID').format(context.parsed.y) + ' M';
                            }
                        }
                    }
                }
            }
        });

        // Cumulative Forest Loss Chart
        new Chart(document.getElementById('cumulativeChart').getContext('2d'), {
            type: 'line',
            data: chartData.cumulative_forest,
            options: {
                ...commonOptions,
                plugins: {
                    ...commonOptions.plugins,
                    tooltip: {
                        ...commonOptions.plugins.tooltip,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' +
                                    new Intl.NumberFormat('id-ID').format(context.parsed.y) + ' ha';
                            }
                        }
                    }
                }
            }
        });
        @endif

        // Form validation
        document.getElementById('whatIfForm').addEventListener('submit', function(e) {
            const scenarios = document.querySelectorAll('.scenario-card').length;
            if (scenarios < 2) {
                e.preventDefault();
                alert('Minimal buat 2 skenario untuk perbandingan!');
                return false;
            }
        });

        // Auto-add 3 default scenarios on page load
        window.addEventListener('DOMContentLoaded', function() {
            if (document.querySelectorAll('.scenario-card').length === 0) {
                const defaultScenarios = [
                    { name: 'Tanpa Intervensi', intervention: 0, description: 'Business as usual, tidak ada program konservasi', icon: '🔥' },
                    { name: 'Konservasi Moderat', intervention: 30, description: 'Program konservasi standar, monitoring rutin', icon: '🌱' },
                    { name: 'Konservasi Agresif', intervention: 60, description: 'Program konservasi intensif, penegakan hukum kuat', icon: '🛡️' }
                ];

                defaultScenarios.forEach((scenario, index) => {
                    addScenario();
                    const lastCard = document.querySelector('.scenario-card:last-child');
                    lastCard.querySelector('input[name*="[name]"]').value = scenario.name;
                    lastCard.querySelector('input[name*="[intervention]"]').value = scenario.intervention;
                    lastCard.querySelector('input[name*="[description]"]').value = scenario.description;
                    lastCard.querySelector('select[name*="[icon]"]').value = scenario.icon;
                });
            }
        });
    </script>
</body>
</html>
