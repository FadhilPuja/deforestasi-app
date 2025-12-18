<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIE Deforestasi Global - Laravel 11</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gradient-to-br from-teal-50 via-emerald-50 to-cyan-100 min-h-screen">
    <div class="container mx-auto p-8 max-w-7xl">
        <!-- Header -->
        <div class="text-center my-12">
            <h1 class="text-7xl font-extrabold text-green-800 mb-4">🌍 SIE DEFORESTASI GLOBAL</h1>
            <p class="text-5xl font-bold text-green-700">Dashboard</p>

            <div class="grid md:grid-cols-3 gap-6 mt-10">
                <div class="bg-gradient-to-r from-green-500 to-emerald-600 text-white px-8 py-6 rounded-3xl shadow-2xl">
                    <div class="text-6xl font-bold">{{ number_format($stats['total_records']) }}</div>
                    <div class="text-2xl mt-2">Baris Data Valid</div>
                </div>
                <div class="bg-gradient-to-r from-blue-500 to-cyan-600 text-white px-8 py-6 rounded-3xl shadow-2xl">
                    <div class="text-6xl font-bold">{{ $stats['total_countries'] }}</div>
                    <div class="text-2xl mt-2">Negara Tercatat</div>
                </div>
                <div class="bg-gradient-to-r from-purple-500 to-pink-600 text-white px-8 py-6 rounded-3xl shadow-2xl">
                    <div class="text-6xl font-bold">{{ number_format($displayData->total()) }}</div>
                    <div class="text-2xl mt-2">Data Ditampilkan</div>
                </div>
            </div>
        </div>

        <!-- Alert Messages -->
        @if(session('success'))
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-6 mb-6 rounded-lg text-xl">
            <strong>✅ Sukses!</strong> {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-6 mb-6 rounded-lg text-xl">
            <strong>❌ Error!</strong> {{ session('error') }}
        </div>
        @endif

        @if ($errors->any())
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-6 mb-6 rounded-lg text-xl">
            <strong>❌ Error!</strong>
            <ul class="mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Import Section -->
        <div class="bg-white rounded-3xl shadow-2xl p-10 mb-12">
            <h2 class="text-3xl font-bold mb-6 text-gray-800">📤 Import Data CSV</h2>
            <form action="{{ route('deforestation.import') }}" method="POST" enctype="multipart/form-data" class="flex gap-4 items-end flex-wrap">
                @csrf
                <div class="flex-1 min-w-[300px]">
                    <label class="block text-xl font-bold mb-3">Pilih File CSV</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                           class="w-full px-6 py-4 text-xl rounded-2xl border-4 border-green-600 focus:outline-none focus:ring-4 focus:ring-green-300">
                </div>
                <button type="submit" class="bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-10 py-6 rounded-3xl text-2xl font-bold shadow-2xl transition-all transform hover:scale-105">
                    📤 Import
                </button>
                <a href="{{ route('deforestation.refresh-projections') }}"
                   class="bg-gradient-to-r from-orange-600 to-red-600 hover:from-orange-700 hover:to-red-700 text-white px-10 py-6 rounded-3xl text-2xl font-bold shadow-2xl transition-all transform hover:scale-105 inline-block text-center">
                    🔮 Refresh Proyeksi
                </a>
            </form>
        </div>

        <!-- Statistik Global -->
        <div class="bg-white rounded-3xl shadow-2xl p-10 mb-12">
            <h2 class="text-4xl font-bold text-center mb-8 text-gray-800">📊 Statistik Global</h2>
            <div class="grid md:grid-cols-2 gap-8">
                <div class="text-center p-6 bg-red-50 rounded-2xl">
                    <div class="text-5xl font-bold text-red-600">{{ number_format($stats['total_forest_loss']) }} km²</div>
                    <div class="text-2xl text-gray-700 mt-2">Total Kehilangan Hutan</div>
                </div>
                <div class="text-center p-6 bg-orange-50 rounded-2xl">
                    <div class="text-5xl font-bold text-orange-600">{{ number_format($stats['total_co2']) }} Mt</div>
                    <div class="text-2xl text-gray-700 mt-2">Total Emisi CO₂</div>
                </div>
            </div>
        </div>

        <!-- Filter -->
        <div class="bg-white rounded-3xl shadow-2xl p-10 mb-12">
            <h2 class="text-3xl font-bold mb-6 text-gray-800">🔍 Filter Data</h2>
            <form method="GET" action="{{ route('deforestation.index') }}" class="grid md:grid-cols-3 gap-8 items-end">
                <div>
                    <label class="block text-2xl font-bold mb-3">Negara</label>
                    <select name="country" onchange="this.form.submit()" class="w-full px-8 py-6 text-2xl rounded-2xl border-4 border-green-600 focus:outline-none focus:ring-4 focus:ring-green-300">
                        <option value="all" {{ $countryFilter == 'all' ? 'selected' : '' }}>🌐 SEMUA NEGARA</option>
                        @foreach($countries as $country)
                            <option value="{{ $country }}" {{ $countryFilter == $country ? 'selected' : '' }}>{{ $country }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-2xl font-bold mb-3">Tahun</label>
                    <select name="tahun" onchange="this.form.submit()" class="w-full px-8 py-6 text-2xl rounded-2xl border-4 border-green-600 focus:outline-none focus:ring-4 focus:ring-green-300">
                        <option value="">📅 Semua Tahun</option>
                        @foreach($years as $year)
                            <option value="{{ $year }}" {{ $yearFilter == $year ? 'selected' : '' }}>
                                {{ $year }} {{ $year > date('Y') ? '🔮' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="text-center">
                    <button type="submit" class="bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-12 py-8 rounded-3xl text-3xl font-bold shadow-2xl transition-all transform hover:scale-105 w-full md:w-auto">
                        🔄 REFRESH
                    </button>
                </div>
            </form>
        </div>

        <!-- Grafik -->
        <div class="bg-white rounded-3xl shadow-2xl p-12 mb-12">
            <h2 class="text-5xl font-bold text-center mb-10 text-green-800">
                📈 Tren Deforestasi: {{ $countryFilter === 'all' ? '5 Negara Teratas' : $countryFilter }}
            </h2>
            <canvas id="chart" height="120"></canvas>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-3xl shadow-2xl p-10 mb-12">
            <h2 class="text-3xl font-bold text-center mb-8 text-gray-800">🚀 Fitur Analisis Lanjutan</h2>
            <div class="grid md:grid-cols-3 gap-8">
                <a href="{{ route('deforestation.drilldown.interactive') }}"
                    class="bg-gradient-to-r from-teal-500 to-emerald-600 hover:from-teal-600 hover:to-emerald-700 text-white p-10 rounded-3xl text-center shadow-xl transition-all transform hover:scale-105">
                    <div class="text-6xl mb-4">📊</div>
                    <div class="text-3xl font-bold mb-2">INTERACTIVE DRILLDOWN</div>
                    <div class="text-lg">Eksplorasi Countries → Years → Detail</div>
                </a>

                <a href="{{ route('deforestation.whatif') }}"
                class="bg-gradient-to-r from-purple-500 to-pink-600 hover:from-purple-600 hover:to-pink-700 text-white p-10 rounded-3xl text-center shadow-xl transition-all transform hover:scale-105">
                    <div class="text-6xl mb-4">🔮</div>
                    <div class="text-3xl font-bold mb-2">WHAT-IF</div>
                    <div class="text-lg">Simulasi skenario masa depan</div>
                </a>

                <a href="{{ route('deforestation.compare') }}"
                class="bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 text-white p-10 rounded-3xl text-center shadow-xl transition-all transform hover:scale-105">
                    <div class="text-6xl mb-4">🔄</div>
                    <div class="text-3xl font-bold mb-2">COMPARE</div>
                    <div class="text-lg">Bandingkan antar negara</div>
                </a>
            </div>
        </div>

        <!-- Tabel -->
        <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-600 to-teal-700 text-white p-10 text-5xl font-bold text-center">
                📋 MENAMPILKAN {{ number_format($displayData->total()) }} BARIS DATA
            </div>
            <div class="overflow-x-auto" style="max-height: 600px;">
                <table class="w-full text-xl">
                    <thead class="bg-gray-200 sticky top-0 z-10">
                        <tr>
                            <th class="px-10 py-6 text-left">🌏 Negara</th>
                            <th class="px-10 py-6 text-left">📅 Tahun</th>
                            <th class="px-10 py-6 text-right text-red-600 font-bold">🌲 Kehilangan Hutan (km²)</th>
                            <th class="px-10 py-6 text-right">☁️ Emisi CO₂ (Mt)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($displayData as $data)
                        <tr class="border-b {{ $data->is_projection ? 'bg-yellow-50 font-semibold' : 'hover:bg-gray-50' }}">
                            <td class="px-10 py-6">
                                {{ $data->country }}
                                @if($data->is_projection)
                                    <span class="text-orange-600">🔮</span>
                                @endif
                            </td>
                            <td class="px-10 py-6 text-3xl {{ $data->is_projection ? 'text-orange-600' : 'text-gray-800' }} font-bold">
                                {{ $data->year }}
                            </td>
                            <td class="px-10 py-6 text-red-600 font-bold text-4xl text-right">
                                {{ number_format($data->forest_loss_area_km2) }}
                            </td>
                            <td class="px-10 py-6 text-2xl text-right text-gray-700">
                                {{ number_format($data->co2_emission_mt) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-20 text-3xl text-gray-500">
                                📭 Tidak ada data. Silakan import file CSV terlebih dahulu.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="p-6 bg-gray-50">
                {{ $displayData->appends(['country' => $countryFilter, 'tahun' => $yearFilter])->links() }}
            </div>
        </div>

        <!-- Footer Info -->
        <div class="text-center mt-10 text-gray-600 text-lg">
            <p>✅ Sistem menampilkan <strong>{{ number_format($displayData->total()) }}</strong> dari <strong>{{ number_format($stats['total_records']) }}</strong> data valid</p>
            <p class="mt-2">🔮 Laravel 11 - Built with ❤️</p>
        </div>
    </div>

    <script id="chart-data" type="application/json">
        {!! json_encode($chartData, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}
    </script>

    <script>
        // ambil JSON aman dari elemen <script type="application/json">
        const chartDataEl = document.getElementById('chart-data');
        const chartData = chartDataEl ? JSON.parse(chartDataEl.textContent) : {};

        const ctx = document.getElementById('chart');
        new Chart(ctx, {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        labels: { font: { size: 16 }, padding: 15 }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleFont: { size: 16 },
                        bodyFont: { size: 14 },
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('id-ID').format(context.parsed.y) + ' km²';
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: { size: 14 },
                            callback: function(value) {
                                return new Intl.NumberFormat('id-ID').format(value);
                            }
                        }
                    },
                    x: {
                        ticks: { font: { size: 14 } }
                    }
                }
            }
        });
    </script>
</body>
</html>
