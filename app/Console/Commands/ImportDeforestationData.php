<?php

namespace App\Console\Commands;

use App\Services\CSVImportService;
use Illuminate\Console\Command;

class ImportDeforestationData extends Command
{
    protected $signature = 'deforestation:import {file?}';
    protected $description = 'Import deforestation data from CSV file';

    protected $csvImportService;

    public function __construct(CSVImportService $csvImportService)
    {
        parent::__construct();
        $this->csvImportService = $csvImportService;
    }

    public function handle()
    {
        $filePath = $this->argument('file') ?? storage_path('app/data.csv');

        if (!file_exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");
            $this->info("\nLetakkan file CSV Anda di: storage/app/data.csv");
            $this->info("Atau jalankan: php artisan deforestation:import /path/to/file.csv");
            return 1;
        }

        $this->info("Mulai import dari: {$filePath}");
        $this->info("Proses ini mungkin memerlukan waktu beberapa menit...\n");

        $bar = $this->output->createProgressBar();
        $bar->start();

        try {
            $result = $this->csvImportService->importFromFile($filePath);
            $bar->finish();

            $this->newLine(2);
            $this->info("✅ Import selesai!");
            $this->table(
                ['Keterangan', 'Jumlah'],
                [
                    ['Data berhasil diimport', number_format($result['imported'])],
                    ['Data dilewati', number_format($result['skipped'])],
                    ['Total baris dibaca', number_format($result['total'])],
                ]
            );

            // Generate projections
            $this->info("\n🔮 Generate proyeksi...");
            $projectionsCount = $this->csvImportService->generateProjections();
            $this->info("✅ Berhasil generate " . number_format($projectionsCount) . " data proyeksi\n");

            return 0;

        } catch (\Exception $e) {
            $bar->finish();
            $this->newLine(2);
            $this->error("❌ Error: " . $e->getMessage());
            return 1;
        }
    }
}
