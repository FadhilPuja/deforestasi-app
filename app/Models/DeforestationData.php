<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeforestationData extends Model
{
    use HasFactory;

    protected $table = 'deforestation_data';

    protected $fillable = [
        'country',
        'year',
        'forest_loss_area_km2',
        'co2_emission_mt',
        'is_projection'
    ];

    protected $casts = [
        'year' => 'integer',
        'forest_loss_area_km2' => 'decimal:2',
        'co2_emission_mt' => 'decimal:2',
        'is_projection' => 'boolean',
    ];

    // Scope untuk data aktual
    public function scopeActual($query)
    {
        return $query->where('is_projection', false);
    }

    // Scope untuk proyeksi
    public function scopeProjection($query)
    {
        return $query->where('is_projection', true);
    }

    // Scope untuk negara tertentu
    public function scopeCountry($query, $country)
    {
        if ($country && $country !== 'all') {
            return $query->where('country', $country);
        }
        return $query;
    }

    // Scope untuk tahun tertentu
    public function scopeYear($query, $year)
    {
        if ($year) {
            return $query->where('year', $year);
        }
        return $query;
    }

    // Get semua negara unik
    public static function getAllCountries()
    {
        return self::select('country')
            ->distinct()
            ->orderBy('country')
            ->pluck('country');
    }

    // Get semua tahun unik
    public static function getAllYears()
    {
        return self::select('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');
    }

    // Get statistik global
    public static function getGlobalStats()
    {
        $actualData = self::actual()->get();

        return [
            'total_records' => $actualData->count(),
            'total_countries' => self::actual()->distinct('country')->count(),
            'total_forest_loss' => $actualData->sum('forest_loss_area_km2'),
            'total_co2' => $actualData->sum('co2_emission_mt'),
            'avg_forest_loss' => $actualData->avg('forest_loss_area_km2'),
            'avg_co2' => $actualData->avg('co2_emission_mt'),
        ];
    }

    // Get top countries by deforestation
    public static function getTopCountries($limit = 5)
    {
        return self::actual()
            ->selectRaw('country, SUM(forest_loss_area_km2) as total_forest_loss')
            ->groupBy('country')
            ->orderBy('total_forest_loss', 'desc')
            ->limit($limit)
            ->get();
    }

    // Get data terbaru per negara
    public static function getLatestByCountry()
    {
        return self::actual()
            ->selectRaw('country, MAX(year) as latest_year')
            ->groupBy('country')
            ->get()
            ->mapWithKeys(function ($item) {
                $data = self::where('country', $item->country)
                    ->where('year', $item->latest_year)
                    ->first();
                return [$item->country => $data];
            });
    }
}
