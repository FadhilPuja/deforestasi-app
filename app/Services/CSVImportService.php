<?php

namespace App\Services;

use App\Models\DeforestationData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CSVImportService
{
    protected $batchSize = 1000;

    public function importFromFile($filePath)
    {
        ini_set('memory_limit', '2048M');
        ini_set('max_execution_time', 600);

        if (!file_exists($filePath)) {
            throw new \Exception("File tidak ditemukan: {$filePath}");
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \Exception("Gagal membuka file");
        }

        // Deteksi delimiter
        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = $this->detectDelimiter($firstLine);

        // Baca header
        $header = fgetcsv($handle, 0, $delimiter);
        $header = array_map('trim', $header);

        // Mapping kolom
        $colMap = $this->mapColumns($header);

        $imported = 0;
        $skipped = 0;
        $batch = [];

        DB::beginTransaction();

        try {
            // Kosongkan data lama yang bukan proyeksi
            DeforestationData::where('is_projection', false)->delete();

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $row = array_map('trim', $row);

                // Skip baris kosong
                if (count($row) < 2 || empty(array_filter($row))) {
                    $skipped++;
                    continue;
                }

                $data = $this->parseRow($row, $colMap);

                if ($data && $this->validateData($data)) {
                    $batch[] = $data;

                    // Insert batch
                    if (count($batch) >= $this->batchSize) {
                        DeforestationData::insert($batch);
                        $imported += count($batch);
                        $batch = [];
                    }
                } else {
                    $skipped++;
                }
            }

            // Insert sisa batch
            if (!empty($batch)) {
                DeforestationData::insert($batch);
                $imported += count($batch);
            }

            DB::commit();
            fclose($handle);

            return [
                'success' => true,
                'imported' => $imported,
                'skipped' => $skipped,
                'total' => $imported + $skipped
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            fclose($handle);
            Log::error('CSV Import Error: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function detectDelimiter($line)
    {
        $delimiters = [',', ';', "\t"];
        $counts = [];

        foreach ($delimiters as $delimiter) {
            $counts[$delimiter] = substr_count($line, $delimiter);
        }

        arsort($counts);
        return array_key_first($counts);
    }

    protected function mapColumns($header)
    {
        $colMap = [
            'country' => -1,
            'year' => -1,
            'forest' => -1,
            'co2' => -1
        ];

        foreach ($header as $i => $col) {
            $col_lower = strtolower(str_replace([' ', '_', '-'], '', $col));

            if (strpos($col_lower, 'country') !== false || strpos($col_lower, 'negara') !== false) {
                $colMap['country'] = $i;
            }
            if (strpos($col_lower, 'year') !== false || strpos($col_lower, 'tahun') !== false) {
                $colMap['year'] = $i;
            }
            if (strpos($col_lower, 'forest') !== false ||
                strpos($col_lower, 'loss') !== false ||
                strpos($col_lower, 'deforest') !== false ||
                strpos($col_lower, 'hutan') !== false) {
                $colMap['forest'] = $i;
            }
            if (strpos($col_lower, 'co2') !== false ||
                strpos($col_lower, 'emission') !== false ||
                strpos($col_lower, 'emisi') !== false ||
                strpos($col_lower, 'carbon') !== false) {
                $colMap['co2'] = $i;
            }
        }

        return $colMap;
    }

    protected function parseRow($row, $colMap)
    {
        $country = 'Unknown';
        $year = 0;
        $forest = 0;
        $co2 = 0;

        if ($colMap['country'] >= 0 && isset($row[$colMap['country']])) {
            $country = $row[$colMap['country']] ?: 'Unknown';
        }
        if ($colMap['year'] >= 0 && isset($row[$colMap['year']])) {
            $year = (int)preg_replace('/\D/', '', $row[$colMap['year']]);
        }
        if ($colMap['forest'] >= 0 && isset($row[$colMap['forest']])) {
            $forest = (float)preg_replace('/[^\d.]/', '', $row[$colMap['forest']]);
        }
        if ($colMap['co2'] >= 0 && isset($row[$colMap['co2']])) {
            $co2 = (float)preg_replace('/[^\d.]/', '', $row[$colMap['co2']]);
        }

        return [
            'country' => $country,
            'year' => $year,
            'forest_loss_area_km2' => round($forest, 2),
            'co2_emission_mt' => round($co2, 2),
            'is_projection' => false,
            'created_at' => now(),
            'updated_at' => now()
        ];
    }

    protected function validateData($data)
    {
        // Validasi tahun
        if ($data['year'] < 1900 || $data['year'] > 2100) {
            return false;
        }

        // Validasi country tidak kosong
        if (empty($data['country']) || $data['country'] === 'Unknown') {
            return false;
        }

        return true;
    }

    public function generateProjections()
    {
        $latestData = DeforestationData::getLatestByCountry();
        $projections = [];

        foreach ($latestData as $country => $lastData) {
            if (!$lastData) continue;

            $base = max($lastData->forest_loss_area_km2, 100);
            $baseCo2 = max($lastData->co2_emission_mt, 10);
            $lastYear = $lastData->year;

            $growthForest = 1.015; // 1.5% per tahun
            $growthCo2 = 1.012;    // 1.2% per tahun

            for ($i = 1; $i <= 11; $i++) {
                $nextYear = $lastYear + $i;
                $base = round($base * $growthForest, 2);
                $baseCo2 = round($baseCo2 * $growthCo2, 2);

                $projections[] = [
                    'country' => $country,
                    'year' => $nextYear,
                    'forest_loss_area_km2' => $base,
                    'co2_emission_mt' => $baseCo2,
                    'is_projection' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
        }

        // Hapus proyeksi lama
        DeforestationData::where('is_projection', true)->delete();

        // Insert proyeksi baru
        if (!empty($projections)) {
            foreach (array_chunk($projections, $this->batchSize) as $chunk) {
                DeforestationData::insert($chunk);
            }
        }

        return count($projections);
    }
}
