<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ProductImport\ProductImporter;
use Illuminate\Support\Facades\Storage;

class ImportProductsCommand extends Command
{
    protected $signature = 'product:import 
                            {file : Path to CSV file}
                            {--test : Run in test mode without database insertion}
                            {--force : Run in force mode without transaction rollback on error}';

    protected $description = 'Import products from CSV file';

    public function handle(ProductImporter $importer)
    {
        $filePath = $this->argument('file');
        $testMode = $this->option('test');
        $forceMode = $this->option('force');

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return 1;
        }

        $this->info($testMode ? 'Running in TEST mode...' : 'Starting import...');

        $result = $importer->import($filePath, $testMode, $forceMode);

        if ($result->hasErrors()) {
            $this->error("\nFailed items:");
            foreach ($result->errors as $error) {
                $this->line("Row {$error['row']}: {$error['reason']}");
            }
        }

        if ($result->hasSkips()) {
            $this->warn("\nSkipped items:");
            foreach ($result->skips as $skip) {
                $this->line("Row {$skip['row']}: {$skip['reason']}");
            }
        }

        $this->info("Processed: {$result->processed}");
        $this->info("Successful: {$result->successful}");
        $this->warn("Skipped: " . count($result->skips));

        return 0;
    }
}