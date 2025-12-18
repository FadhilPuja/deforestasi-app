<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compare Countries - SIE Deforestasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gradient-to-br from-cyan-50 via-blue-50 to-indigo-100 min-h-screen">
    <div class="container mx-auto p-8 max-w-7xl">
        <!-- Header -->
        <div class="mb-8">
            <a href="{{ route('deforestation.index') }}" class="text-blue-600 hover:text-blue-800 text-xl font-bold">
                ← Kembali ke Dashboard
            </a>
        </div>

        <div class="text-center mb-12">
            <h1 class="text-7xl font-extrabold text-blue-800 mb-4">🔄 COMPARE COUNTRIES</h1>
            <p class="text-4xl font-bold text-blue-600">Bandingkan Data Antar Negara</p>
        </div>

        <!-- Country Selector -->
        <div class="bg-white rounded-3xl shadow-2xl p-10 mb-12">
            <h2 class="text-3xl font-bold mb-6 text-gray-800">🌍 Pilih Negara untuk Dibandingkan</h2>
            <form method="GET" action="{{ route('deforestation.compare') }}">
                <div class="mb-6">
                    <label class="block text-xl font-bold mb-3">Pilih minimal 2 negara (maksimal 5)</label>
                    <div class="grid md:grid-cols-3 gap-4">
                        @foreach($allCountries as $c)
                        <label class="flex items-center space-x-3 p-4 border-2 rounded-xl hover:bg-blue-50 cursor-pointer {{ in_array($c, $selectedCountries) ? 'bg-blue-100 border-blue-600' : 'border-gray-300' }}">
                            <input type="checkbox" name="countries[]" value="{{ $c }}"
                                   {{ in_array($c, $selectedCountries) ? 'checked' : '' }}
                                   class="w-6 h-6 text-blue-600">
                            <span class="text-lg font-semibold">{{ $c }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="text-center">
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-700 hover:to-cyan-700 text-white px-16 py-6 rounded-3xl text-3xl font-bold shadow-2xl transition-all transform hover:scale-105">
                        🔄 BANDINGKAN
                    </button>
                </div>
            </form>
        </div>

        @if(!empty($compareData))
        <!-- Comparison Chart -->
        <div class="bg-white rounded-3xl shadow-2xl p-12 mb-12">
            <h2 class="text-4xl font-bold text-center mb-10 text-blue-800">
                📊 Perbandingan Tren Deforestasi
            </h2>
            <canvas id="compareChart" height="100"></canvas>
        </div>

        <!-- Summary Comparison -->
        <div class="grid md:grid-cols-{{ count($compareData) > 3 ? '4' : count($compareData) }} gap-6 mb-12">
            @foreach($compareData as $country => $stats)
            <div class="bg-white rounded-3xl shadow-xl p-8">
                <h3 class="text-3xl font-bold text-center mb-6 text-blue-700">{{ $country }}</h3>
                <div class="space-y-4">
                    <div class="bg-red-50 p-4 rounded-xl">
                        <div class="text-gray-600 text-sm">Total Forest Loss</div>
                        <div class="text-3xl font-bold text-red-600">
                            {{ number_format($stats['total_forest']) }} km²
                        </div>
                    </div>
                    <div class="bg-orange-50 p-4 rounded-xl">
                        <div class="text-gray-600 text-sm">Total CO₂</div>
                        <div class="text-3xl font-bold text-orange-600">
                            {{ number_format($stats['total_co2']) }} Mt
                        </div>
                    </div>
                    <div class="bg-blue-50 p-4 rounded-xl">
                        <div class="text-gray-600 text-sm">Rata-rata Forest Loss</div>
                        <div class="text-2xl font-bold text-blue-600">
                            {{ number_format($stats['avg_forest'], 2) }} km²
                        </div>
                    </div>
                    <div class="bg-green-50 p-4 rounded-xl">
                        <div class="text-gray-600 text-sm">Tren</div>
                        @if($stats['trend']['direction'] == 'increasing')
                            <div class="text-xl font-bold text-red-600">
                                ↗️ Meningkat {{ $stats['trend']['percentage'] }}%
                            </div>
                        @else
                            <div class="text-xl font-bold text-green-600">
                                ↘️ Menurun {{ $stats['trend']['percentage'] }}%
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Detailed Comparison Table -->
        <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-cyan-700 text-white p-10 text-4xl font-bold text-center">
                📋 PERBANDINGAN DETAIL
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-lg">
                    <thead class="bg-gray-200 sticky top-0">
                        <tr>
                            <th class="px-6 py-4 text-left">Metrik</th>
                            @foreach($compareData as $country => $stats)
                            <th class="px-6 py-4 text-center">{{ $country }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-6 py-4 font-bold">📊 Jumlah Data</td>
                            @foreach($compareData as $stats)
                            <td class="px-6 py-4 text-center text-2xl font-bold text-blue-600">
                                {{ $stats['data']->count() }}
                            </td>
                            @endforeach
                        </tr>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-6 py-4 font-bold">🌲 Total Forest Loss (km²)</td>
                            @foreach($compareData as $stats)
                            <td class="px-6 py-4 text-center text-2xl font-bold text-red-600">
                                {{ number_format($stats['total_forest']) }}
                            </td>
                            @endforeach
                        </tr>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-6 py-4 font-bold">☁️ Total CO₂ (Mt)</td>
                            @foreach($compareData as $stats)
                            <td class="px-6 py-4 text-center text-2xl font-bold text-orange-600">
                                {{ number_format($stats['total_co2']) }}
                            </td>
                            @endforeach
                        </tr>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-6 py-4 font-bold">📈 Rata-rata Forest Loss</td>
                            @foreach($compareData as $stats)
                            <td class="px-6 py-4 text-center text-xl font-bold text-gray-700">
                                {{ number_format($stats['avg_forest'], 2) }}
                            </td>
                            @endforeach
                        </tr>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-6 py-4 font-bold">📉 Tren</td>
                            @foreach($compareData as $stats)
                            <td class="px-6 py-4 text-center">
                                @if($stats['trend']['direction'] == 'increasing')
                                    <span class="text-red-600 font-bold text-xl">
                                        ↗️ +{{ $stats['trend']['percentage'] }}%
                                    </span>
                                @else
                                    <span class="text-green-600 font-bold text-xl">
                                        ↘️ -{{ $stats['trend']['percentage'] }}%
                                    </span>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Insights -->
        <div class="bg-gradient-to-r from-blue-100 to-cyan-100 rounded-3xl shadow-xl p-10 mt-12">
            <h2 class="text-3xl font-bold mb-6 text-gray-800">💡 Analisis Perbandingan</h2>
            <div class="space-y-4 text-xl">
                @php
                    $highest = collect($compareData)->sortByDesc('total_forest')->first();
                    $highestCountry = collect($compareData)->sortByDesc('total_forest')->keys()->first();
                    $lowest = collect($compareData)->sortBy('total_forest')->first();
                    $lowestCountry = collect($compareData)->sortBy('total_forest')->keys()->first();
                @endphp
                <p class="flex items-start">
                    <span class="text-3xl mr-4">🔴</span>
                    <span><strong>Deforestasi Tertinggi:</strong> {{ $highestCountry }} dengan total {{ number_format($highest['total_forest']) }} km² kehilangan hutan.</span>
                </p>
                <p class="flex items-start">
                    <span class="text-3xl mr-4">🟢</span>
                    <span><strong>Deforestasi Terendah:</strong> {{ $lowestCountry }} dengan total {{ number_format($lowest['total_forest']) }} km² kehilangan hutan.</span>
                </p>
                <p class="flex items-start">
                    <span class="text-3xl mr-4">📊</span>
                    <span><strong>Selisih:</strong> Perbedaan deforestasi antara negara tertinggi dan terendah mencapai {{ number_format($highest['total_forest'] - $lowest['total_forest']) }} km².</span>
                </p>
            </div>
        </div>
        @else
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-8 rounded-lg text-center text-2xl">
            📭 Pilih minimal 2 negara untuk membandingkan data.
        </div>
        @endif
    </div>

    @if(!empty($compareData))
    <script id="chart-data" type="application/json">
        {!! json_encode($chartData) !!}
    </script>

    <script>
        const chartData = JSON.parse(
            document.getElementById("chart-data").textContent
        );

        const ctx = document.getElementById('compareChart');

        new Chart(ctx, {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        labels: { font: { size: 18 }, padding: 20 }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleFont: { size: 16 },
                        bodyFont: { size: 14 },
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                if (context.parsed.y === null) return null;
                                return context.dataset.label + ': ' +
                                    new Intl.NumberFormat('id-ID').format(context.parsed.y) + ' km²';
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
                    x: { ticks: { font: { size: 14 } } }
                }
            }
        });
    </script>
    @endif
</body>
</html>
