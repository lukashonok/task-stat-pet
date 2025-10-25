<?php

namespace Tests\Feature\ProductImport;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductImportCommandTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_runs_import_command_successfully()
    {
        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,25.50,100,no\n";

        $path = $this->createTempCsv($csv);

        $this->artisan('product:import', ['file' => $path])
            ->expectsOutput('Starting import...')
            ->assertExitCode(0);
        

        $this->assertDatabaseCount('tblProductData', 1);
    }

    /** @test */
    public function it_runs_in_test_mode()
    {
        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,25.50,100,no\n";

        $path = $this->createTempCsv($csv);

        $this->artisan('product:import', [
            'file' => $path,
            '--test' => true
        ])
            ->expectsOutput('Running in TEST mode...')
            ->assertExitCode(0);

        $this->assertDatabaseCount('tblProductData', 0);
    }

    /** @test */
    public function it_fails_for_non_existent_file()
    {
        $this->artisan('product:import', ['file' => '/nonexistent.csv'])
            ->expectsOutput('File not found: /nonexistent.csv')
            ->assertExitCode(1);
    }

    private function createTempCsv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test_') . '.csv';
        file_put_contents($path, $content);
        return $path;
    }
}