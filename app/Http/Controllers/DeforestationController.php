<?php

namespace App\Http\Controllers;

use App\Models\DeforestationData;
use App\Services\CSVImportService;
use Illuminate\Http\Request;

class DeforestationController extends Controller
{
    protected $csvImportService;

    public function __construct(CSVImportService $csvImportService)
    {
        $this->csvImportService = $csvImportService;
    }

    public function index(Request $request)
    {
        // Get filter parameters
        $countryFilter = $request->get('country', 'all');
        $yearFilter = $request->get('tahun', '');

        // Get all countries and years for dropdown
        $countries = DeforestationData::getAllCountries();
        $years = DeforestationData::getAllYears();

        // Get filtered data
        $query = DeforestationData::query();

        if ($countryFilter !== 'all') {
            $query->where('country', $countryFilter);
        }

        if ($yearFilter) {
            $query->where('year', $yearFilter);
        }

        $displayData = $query->orderBy('year', 'desc')
            ->orderBy('country')
            ->paginate(50);

        // Get statistics
        $stats = DeforestationData::getGlobalStats();

        // Get top countries
        $topCountries = DeforestationData::getTopCountries(5);

        // Get chart data
        $chartData = $this->getChartData($countryFilter);

        return view('deforestation.index', compact(
            'displayData',
            'countries',
            'years',
            'countryFilter',
            'yearFilter',
            'stats',
            'topCountries',
            'chartData'
        ));
    }

    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:102400' // Max 100MB
        ]);

        try {
            $file = $request->file('csv_file');
            $filePath = $file->getRealPath();

            $result = $this->csvImportService->importFromFile($filePath);

            // Generate projections
            $projectionsCount = $this->csvImportService->generateProjections();

            return redirect()->route('deforestation.index')
                ->with('success', "Berhasil import {$result['imported']} data! Dilewati: {$result['skipped']}. Proyeksi dibuat: {$projectionsCount}");

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    public function refreshProjections()
    {
        try {
            $count = $this->csvImportService->generateProjections();

            return redirect()->back()
                ->with('success', "Berhasil generate {$count} data proyeksi!");

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal generate proyeksi: ' . $e->getMessage());
        }
    }

    public function apiData(Request $request)
    {
        $countryFilter = $request->get('country', 'all');
        $yearFilter = $request->get('year', '');

        $query = DeforestationData::query();

        if ($countryFilter !== 'all') {
            $query->where('country', $countryFilter);
        }

        if ($yearFilter) {
            $query->where('year', $yearFilter);
        }

        $data = $query->orderBy('year', 'desc')
            ->orderBy('country')
            ->get();

        return response()->json($data);
    }

        /**
     * Drilldown - Detail per negara
     */
    public function drilldown($country)
    {
        $data = DeforestationData::where('country', $country)
            ->orderBy('year', 'desc')
            ->get();

        $stats = [
            'country' => $country,
            'total_records' => $data->where('is_projection', false)->count(),
            'projection_records' => $data->where('is_projection', true)->count(),
            'total_forest_loss' => $data->where('is_projection', false)->sum('forest_loss_area_km2'),
            'total_co2' => $data->where('is_projection', false)->sum('co2_emission_mt'),
            'avg_forest_loss' => $data->where('is_projection', false)->avg('forest_loss_area_km2'),
            'avg_co2' => $data->where('is_projection', false)->avg('co2_emission_mt'),
            'first_year' => $data->where('is_projection', false)->min('year'),
            'last_year' => $data->where('is_projection', false)->max('year'),
            'peak_year' => $data->where('is_projection', false)->sortByDesc('forest_loss_area_km2')->first(),
        ];

        // Yearly trend
        $yearlyTrend = $data->groupBy('year')->map(function($items) {
            return [
                'year' => $items->first()->year,
                'forest_loss' => $items->sum('forest_loss_area_km2'),
                'co2' => $items->sum('co2_emission_mt'),
                'is_projection' => $items->first()->is_projection
            ];
        })->values();

        // Chart data
        $chartData = $this->getChartData($country);

        return view('deforestation.drilldown', compact('data', 'stats', 'yearlyTrend', 'chartData', 'country'));
    }

    /**
     * ========================================
     * DRILLDOWN INTERACTIVE - HIGHCHARTS
     * ========================================
     */

    /**
     * Show interactive drilldown page
     */
    public function drilldownPage()
    {
        return view('deforestation.drilldown');
    }

    /**
     * LEVEL 1: API - Get all countries with total forest loss
     * Endpoint: /api/deforestation/countries
     */
    public function apiCountries()
    {
        $countries = DeforestationData::selectRaw('country, SUM(forest_loss_area_km2) as total_forest_loss')
            ->where('is_projection', false)
            ->groupBy('country')
            ->orderByDesc('total_forest_loss')
            ->get()
            ->map(function($item) {
                return [
                    'name' => $item->country,
                    'y' => (float) $item->total_forest_loss,
                    'drilldown' => $item->country
                ];
            });

        return response()->json($countries);
    }

    /**
     * LEVEL 2: API - Get yearly data for specific country
     * Endpoint: /api/deforestation/{country}/years
     */
    public function apiCountryYears($country)
    {
        $years = DeforestationData::select('year', 'forest_loss_area_km2')
            ->where('country', $country)
            ->where('is_projection', false)
            ->orderBy('year')
            ->get()
            ->map(function($item) use ($country) {
                return [
                    'name' => (string) $item->year,
                    'y' => (float) $item->forest_loss_area_km2,
                    'drilldown' => $country . '-' . $item->year
                ];
            });

        return response()->json([
            'id' => $country,
            'name' => $country . ' - Yearly Trends',
            'data' => $years
        ]);
    }

    /**
     * LEVEL 3: API - Get detailed data for specific country and year
     * Endpoint: /api/deforestation/{country}/{year}/detail
     */
    public function apiYearDetail($country, $year)
    {
        $detail = DeforestationData::where('country', $country)
            ->where('year', $year)
            ->where('is_projection', false)
            ->first();

        if (!$detail) {
            return response()->json(['error' => 'Data not found'], 404);
        }

        $indicators = [
            [
                'name' => 'Forest Loss Area (km²)',
                'value' => (float) $detail->forest_loss_area_km2,
                'color' => '#dc2626',
                'icon' => '🌳'
            ],
            [
                'name' => 'Tree Cover Loss (%)',
                'value' => (float) ($detail->tree_cover_loss_percent ?? 0),
                'color' => '#ea580c',
                'icon' => '🌲'
            ],
            [
                'name' => 'CO₂ Emission (Mt)',
                'value' => (float) ($detail->co2_emission_mt ?? 0),
                'color' => '#ca8a04',
                'icon' => '☁️'
            ],
            [
                'name' => 'Agriculture Land (%)',
                'value' => (float) ($detail->agriculture_land_percent ?? 0),
                'color' => '#16a34a',
                'icon' => '🌾'
            ],
            [
                'name' => 'Illegal Lumbering Incidents',
                'value' => (int) ($detail->illegal_lumbering_incidents ?? 0),
                'color' => '#dc2626',
                'icon' => '🪓'
            ],
            [
                'name' => 'Protected Areas (%)',
                'value' => (float) ($detail->protected_areas_percent ?? 0),
                'color' => '#059669',
                'icon' => '🛡️'
            ]
        ];

        return response()->json([
            'id' => $country . '-' . $year,
            'country' => $country,
            'year' => $year,
            'indicators' => $indicators,
            'full_data' => [
                'rainfall_mm' => (float) ($detail->rainfall_mm ?? 0),
                'population' => (int) ($detail->population ?? 0),
                'gdp_billion_usd' => (float) ($detail->gdp_billion_usd ?? 0),
                'policy_strictness' => (int) ($detail->deforestation_policy_strictness ?? 0),
                'corruption_index' => (float) ($detail->corruption_index ?? 0),
                'international_aid' => (float) ($detail->international_aid_million_usd ?? 0)
            ]
        ]);
    }

    /**
    /**
     * What-If Analysis - Fully Customizable Scenarios
     */
    public function whatIf(Request $request)
    {
        $country = $request->get('country', 'Indonesia');

        // Get latest data for reference
        $latestData = DeforestationData::where('country', $country)
            ->where('is_projection', false)
            ->orderBy('year', 'desc')
            ->first();

        if (!$latestData) {
            return redirect()->route('deforestation.index')
                ->with('error', 'Data untuk negara ' . $country . ' tidak ditemukan');
        }

        // Default base parameters (can be overridden)
        $baseParams = [
            'forest_area' => $request->get('forest_area', $latestData->forest_loss_area_km2 * 100), // Convert to ha
            'deforestation_rate' => $request->get('deforestation_rate', $latestData->forest_loss_area_km2 * 100 * 0.015),
            'co2_factor' => $request->get('co2_factor', 500), // tCO2/ha
            'simulation_years' => $request->get('simulation_years', 10),
            'economic_value' => $request->get('economic_value', 50000000), // Rp 50 juta per ha
        ];

        // Get custom scenarios from request
        $customScenarios = $request->get('scenarios', []);

        $allScenarios = [];
        $hasScenarios = false;

        if (!empty($customScenarios)) {
            foreach ($customScenarios as $index => $scenario) {
                if (!empty($scenario['name']) && isset($scenario['intervention'])) {
                    $allScenarios[] = [
                        'name' => $scenario['name'],
                        'description' => $scenario['description'] ?? '',
                        'intervention' => (float)($scenario['intervention'] ?? 0), // % reduction
                        'color' => $scenario['color'] ?? $this->getColorByIndex($index),
                        'icon' => $scenario['icon'] ?? '⚙️'
                    ];
                    $hasScenarios = true;
                }
            }
        }

        // If no scenarios, show form only
        if (!$hasScenarios) {
            $countries = DeforestationData::getAllCountries();

            return view('deforestation.whatif', compact(
                'country',
                'countries',
                'latestData',
                'baseParams'
            ));
        }

        // Generate projections for all scenarios
        $projections = [];
        $impacts = [];
        $years = (int)$baseParams['simulation_years'];

        foreach ($allScenarios as $index => $scenario) {
            $scenarioKey = 'scenario_' . $index;

            // Calculate adjusted deforestation rate with intervention
            $interventionFactor = 1 - ($scenario['intervention'] / 100);
            $adjustedRate = $baseParams['deforestation_rate'] * $interventionFactor;

            $projections[$scenarioKey] = [
                'name' => $scenario['name'],
                'description' => $scenario['description'],
                'color' => $scenario['color'],
                'icon' => $scenario['icon'],
                'intervention' => $scenario['intervention'],
                'data' => []
            ];

            $currentForestArea = $baseParams['forest_area'];
            $totalForestLoss = 0;
            $totalCo2 = 0;
            $totalEconomicLoss = 0;

            for ($i = 1; $i <= $years; $i++) {
                // Calculate yearly forest loss
                $yearlyForestLoss = min($adjustedRate, $currentForestArea);
                $currentForestArea -= $yearlyForestLoss;

                // Calculate CO2 emission
                $yearlyCo2 = $yearlyForestLoss * $baseParams['co2_factor'];

                // Calculate economic loss
                $yearlyEconomicLoss = $yearlyForestLoss * $baseParams['economic_value'];

                $totalForestLoss += $yearlyForestLoss;
                $totalCo2 += $yearlyCo2;
                $totalEconomicLoss += $yearlyEconomicLoss;

                $projections[$scenarioKey]['data'][] = [
                    'year' => $latestData->year + $i,
                    'forest_loss' => round($yearlyForestLoss, 2),
                    'cumulative_forest_loss' => round($totalForestLoss, 2),
                    'remaining_forest' => round($currentForestArea, 2),
                    'co2_emission' => round($yearlyCo2, 2),
                    'cumulative_co2' => round($totalCo2, 2),
                    'economic_loss' => round($yearlyEconomicLoss, 2),
                    'cumulative_economic_loss' => round($totalEconomicLoss, 2),
                ];
            }

            $impacts[$scenarioKey] = [
                'name' => $scenario['name'],
                'intervention' => $scenario['intervention'],
                'total_forest_loss' => round($totalForestLoss, 2),
                'total_co2' => round($totalCo2, 2),
                'total_economic_loss' => round($totalEconomicLoss, 2),
                'avg_yearly_forest_loss' => round($totalForestLoss / $years, 2),
                'avg_yearly_co2' => round($totalCo2 / $years, 2),
                'avg_yearly_economic_loss' => round($totalEconomicLoss / $years, 2),
                'final_forest_area' => round($currentForestArea, 2),
                'forest_loss_percentage' => round(($totalForestLoss / $baseParams['forest_area']) * 100, 2),
                'color' => $scenario['color'],
                'icon' => $scenario['icon']
            ];
        }

        // Generate chart data
        $chartData = $this->getWhatIfChartDataCustom($latestData, $projections, $years, $baseParams);

        // Calculate comparison
        $comparison = $this->calculateComparisonCustom($impacts);

        $countries = DeforestationData::getAllCountries();

        return view('deforestation.whatif', compact(
            'country',
            'countries',
            'projections',
            'chartData',
            'impacts',
            'latestData',
            'baseParams',
            'allScenarios',
            'comparison'
        ));
    }

    /**
     * Generate chart data for custom what-if
     */
    protected function getWhatIfChartDataCustom($latestData, $projections, $years, $baseParams)
    {
        $labels = [];
        $lastYear = $latestData->year;

        for ($i = 1; $i <= $years; $i++) {
            $labels[] = $lastYear + $i;
        }

        $charts = [
            'forest_loss' => [
                'labels' => $labels,
                'datasets' => []
            ],
            'co2_emission' => [
                'labels' => $labels,
                'datasets' => []
            ],
            'economic_loss' => [
                'labels' => $labels,
                'datasets' => []
            ],
            'cumulative_forest' => [
                'labels' => $labels,
                'datasets' => []
            ]
        ];

        foreach ($projections as $scenarioKey => $scenario) {
            // Forest Loss Chart
            $forestValues = [];
            $co2Values = [];
            $economicValues = [];
            $cumulativeForestValues = [];

            foreach ($scenario['data'] as $item) {
                $forestValues[] = (float)$item['forest_loss'];
                $co2Values[] = (float)$item['co2_emission'];
                $economicValues[] = (float)$item['economic_loss'] / 1000000000; // Convert to billions
                $cumulativeForestValues[] = (float)$item['cumulative_forest_loss'];
            }

            $datasetConfig = [
                'label' => $scenario['icon'] . ' ' . $scenario['name'],
                'borderColor' => $scenario['color'],
                'backgroundColor' => $scenario['color'] . '20',
                'borderWidth' => 3,
                'tension' => 0.4,
                'pointRadius' => 5,
                'fill' => true
            ];

            $charts['forest_loss']['datasets'][] = array_merge($datasetConfig, ['data' => $forestValues]);
            $charts['co2_emission']['datasets'][] = array_merge($datasetConfig, ['data' => $co2Values]);
            $charts['economic_loss']['datasets'][] = array_merge($datasetConfig, ['data' => $economicValues]);
            $charts['cumulative_forest']['datasets'][] = array_merge($datasetConfig, ['data' => $cumulativeForestValues]);
        }

        return $charts;
    }

    /**
     * Calculate comparison between scenarios
     */
    protected function calculateComparisonCustom($impacts)
    {
        $scenarioKeys = array_keys($impacts);

        if (count($scenarioKeys) < 2) {
            return [];
        }

        // Use scenario with highest intervention as baseline (best case)
        $baselineKey = collect($impacts)->sortByDesc('intervention')->keys()->first();
        $baseline = $impacts[$baselineKey];

        $comparisons = [];

        foreach ($scenarioKeys as $key) {
            if ($key === $baselineKey) continue;

            $scenario = $impacts[$key];
            $forestDiff = $scenario['total_forest_loss'] - $baseline['total_forest_loss'];
            $co2Diff = $scenario['total_co2'] - $baseline['total_co2'];
            $economicDiff = $scenario['total_economic_loss'] - $baseline['total_economic_loss'];

            $forestPercent = $baseline['total_forest_loss'] > 0 ?
                ($forestDiff / $baseline['total_forest_loss']) * 100 : 0;
            $co2Percent = $baseline['total_co2'] > 0 ?
                ($co2Diff / $baseline['total_co2']) * 100 : 0;
            $economicPercent = $baseline['total_economic_loss'] > 0 ?
                ($economicDiff / $baseline['total_economic_loss']) * 100 : 0;

            $comparisons[$key] = [
                'name' => $scenario['name'],
                'intervention' => $scenario['intervention'],
                'forest_diff' => round($forestDiff, 2),
                'co2_diff' => round($co2Diff, 2),
                'economic_diff' => round($economicDiff, 2),
                'forest_percent' => round($forestPercent, 2),
                'co2_percent' => round($co2Percent, 2),
                'economic_percent' => round($economicPercent, 2),
                'is_better' => $forestDiff < 0,
                'color' => $scenario['color'],
                'icon' => $scenario['icon']
            ];
        }

        return [
            'baseline' => $baseline,
            'comparisons' => $comparisons
        ];
    }

    /**
     * Get color by index
     */
    protected function getColorByIndex($index)
    {
        $colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316'];
        return $colors[$index % count($colors)];
    }

    /**
     * Compare multiple countries
     */
    public function compare(Request $request)
    {
        $selectedCountries = $request->get('countries', []);

        if (empty($selectedCountries)) {
            $selectedCountries = DeforestationData::getTopCountries(3)
                ->pluck('country')
                ->toArray();
        }

        $allCountries = DeforestationData::getAllCountries();

        $compareData = [];
        foreach ($selectedCountries as $country) {
            $data = DeforestationData::where('country', $country)
                ->actual()
                ->orderBy('year')
                ->get();

            if ($data->isNotEmpty()) {
                $compareData[$country] = [
                    'data' => $data,
                    'total_forest' => $data->sum('forest_loss_area_km2'),
                    'total_co2' => $data->sum('co2_emission_mt'),
                    'avg_forest' => $data->avg('forest_loss_area_km2'),
                    'avg_co2' => $data->avg('co2_emission_mt'),
                    'trend' => $this->calculateTrend($data),
                ];
            }
        }

        // Chart data
        $chartData = $this->getCompareChartData($selectedCountries);

        return view('deforestation.compare', compact('compareData', 'allCountries', 'selectedCountries', 'chartData'));
    }

    /**
     * Calculate trend (increasing/decreasing)
     */
    protected function calculateTrend($data)
    {
        if ($data->count() < 2) return 'insufficient_data';

        $first = $data->first()->forest_loss_area_km2;
        $last = $data->last()->forest_loss_area_km2;

        $change = (($last - $first) / $first) * 100;

        return [
            'direction' => $change >= 0 ? 'increasing' : 'decreasing',
            'percentage' => round(abs($change), 2)
        ];
    }

    /**
     * Chart data untuk compare
     */
    protected function getCompareChartData($countries)
    {
        $colors = ['#dc2626', '#ea580c', '#16a34a', '#2563eb', '#a855f7'];

        $datasets = [];
        $allYears = [];

        foreach ($countries as $index => $country) {
            $data = DeforestationData::where('country', $country)
                ->orderBy('year')
                ->get();

            if ($data->isEmpty()) continue;

            $years = $data->pluck('year')->toArray();
            $values = $data->pluck('forest_loss_area_km2')->toArray();

            $allYears = array_merge($allYears, $years);

            $datasets[] = [
                'label' => $country,
                'data' => array_combine($years, $values),
                'borderColor' => $colors[$index % count($colors)],
                'backgroundColor' => $colors[$index % count($colors)],
                'tension' => 0.4,
                'borderWidth' => 3,
                'pointRadius' => 5,
            ];
        }

        $allYears = array_unique($allYears);
        sort($allYears);

        // Normalize data for all years
        foreach ($datasets as &$dataset) {
            $normalizedData = [];
            foreach ($allYears as $year) {
                $normalizedData[] = $dataset['data'][$year] ?? null;
            }
            $dataset['data'] = $normalizedData;
        }

        return [
            'labels' => $allYears,
            'datasets' => $datasets
        ];
    }

    protected function getChartData($countryFilter)
    {
        $chartData = [
            'labels' => [],
            'datasets' => []
        ];

        if ($countryFilter === 'all') {
            // Top 5 countries
            $topCountries = DeforestationData::getTopCountries(5);
            $colors = ['#dc2626', '#ea580c', '#ca8a04', '#16a34a', '#2563eb'];

            foreach ($topCountries as $index => $country) {
                $countryName = $country->country;

                // Get actual data
                $actualData = DeforestationData::where('country', $countryName)
                    ->actual()
                    ->orderBy('year')
                    ->get();

                // Get projection data
                $projectionData = DeforestationData::where('country', $countryName)
                    ->projection()
                    ->orderBy('year')
                    ->get();

                $allYears = $actualData->pluck('year')
                    ->merge($projectionData->pluck('year'))
                    ->unique()
                    ->sort()
                    ->values();

                if (empty($chartData['labels'])) {
                    $chartData['labels'] = $allYears->toArray();
                }

                // Actual dataset
                $actualValues = [];
                foreach ($allYears as $year) {
                    $item = $actualData->firstWhere('year', $year);
                    $actualValues[] = $item ? (float)$item->forest_loss_area_km2 : null;
                }

                $chartData['datasets'][] = [
                    'label' => $countryName . ' (Aktual)',
                    'data' => $actualValues,
                    'borderColor' => $colors[$index],
                    'backgroundColor' => $colors[$index],
                    'tension' => 0.4,
                    'borderWidth' => 3,
                    'pointRadius' => 6
                ];

                // Projection dataset
                if ($projectionData->isNotEmpty()) {
                    $projValues = [];
                    foreach ($allYears as $year) {
                        $item = $projectionData->firstWhere('year', $year);
                        $projValues[] = $item ? (float)$item->forest_loss_area_km2 : null;
                    }

                    $chartData['datasets'][] = [
                        'label' => $countryName . ' (Proyeksi)',
                        'data' => $projValues,
                        'borderColor' => $colors[$index],
                        'backgroundColor' => $colors[$index] . '40',
                        'borderDash' => [10, 5],
                        'tension' => 0.4,
                        'borderWidth' => 3,
                        'pointRadius' => 4
                    ];
                }
            }
        } else {
            // Single country
            $actualData = DeforestationData::where('country', $countryFilter)
                ->actual()
                ->orderBy('year')
                ->get();

            $projectionData = DeforestationData::where('country', $countryFilter)
                ->projection()
                ->orderBy('year')
                ->get();

            $allYears = $actualData->pluck('year')
                ->merge($projectionData->pluck('year'))
                ->unique()
                ->sort()
                ->values();

            $chartData['labels'] = $allYears->toArray();

            // Actual values
            $actualValues = [];
            foreach ($allYears as $year) {
                $item = $actualData->firstWhere('year', $year);
                $actualValues[] = $item ? (float)$item->forest_loss_area_km2 : null;
            }

            $chartData['datasets'][] = [
                'label' => 'Data Aktual',
                'data' => $actualValues,
                'borderColor' => '#dc2626',
                'backgroundColor' => '#dc2626',
                'tension' => 0.4,
                'borderWidth' => 6,
                'pointRadius' => 8
            ];

            // Projection values
            if ($projectionData->isNotEmpty()) {
                $projValues = [];
                foreach ($allYears as $year) {
                    $item = $projectionData->firstWhere('year', $year);
                    $projValues[] = $item ? (float)$item->forest_loss_area_km2 : null;
                }

                $chartData['datasets'][] = [
                    'label' => 'Proyeksi',
                    'data' => $projValues,
                    'borderColor' => '#f97316',
                    'backgroundColor' => '#f9731640',
                    'borderDash' => [12, 6],
                    'tension' => 0.4,
                    'borderWidth' => 6,
                    'pointRadius' => 6
                ];
            }
        }

        return $chartData;
    }
}
