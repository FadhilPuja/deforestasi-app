<?php

use App\Http\Controllers\DeforestationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DeforestationController::class, 'index'])->name('deforestation.index');
Route::post('/import', [DeforestationController::class, 'import'])->name('deforestation.import');
Route::get('/refresh-projections', [DeforestationController::class, 'refreshProjections'])->name('deforestation.refresh-projections');

// DRILLDOWN - Original (detail per negara)
Route::get('/drilldown/{country}', [DeforestationController::class, 'drilldown'])->name('deforestation.drilldown');

// DRILLDOWN - Interactive Highcharts (3 Level)
Route::get('/drilldown-interactive', [DeforestationController::class, 'drilldownPage'])->name('deforestation.drilldown.interactive');

// WHAT-IF ANALYSIS
Route::get('/what-if', [DeforestationController::class, 'whatIf'])->name('deforestation.whatif');

// COMPARE COUNTRIES
Route::get('/compare', [DeforestationController::class, 'compare'])->name('deforestation.compare');

// API Routes
Route::prefix('api')->group(function () {
    Route::get('/data', [DeforestationController::class, 'apiData'])->name('api.deforestation.data');

    // API untuk Drilldown Highcharts
    Route::get('/deforestation/countries', [DeforestationController::class, 'apiCountries'])->name('api.deforestation.countries');
    Route::get('/deforestation/{country}/years', [DeforestationController::class, 'apiCountryYears'])->name('api.deforestation.years');
    Route::get('/deforestation/{country}/{year}/detail', [DeforestationController::class, 'apiYearDetail'])->name('api.deforestation.detail');
});
