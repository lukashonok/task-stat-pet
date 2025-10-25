<?php

namespace Tests\Feature\ProductImport;

use Tests\TestCase;
use App\Models\ProductData;
use App\Services\ProductImport\ProductImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductImportIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_imports_valid_products_successfully()
    {
        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,25.50,100,no\n";
        $csv .= "Product 2,Desc 2,SKU002,15.00,50,no\n";

        $path = $this->createTempCsv($csv);

        $importer = ProductImporter::getSnapshot(ProductImporter::SNAPSHOT_CSV_STOCK);
        $result = $importer->import($path);

        $this->assertEquals(2, $result->processed);
        $this->assertEquals(2, $result->successful);
        $this->assertEquals(0, count($result->skips));
        
        $this->assertDatabaseCount('tblProductData', 2);
        $this->assertDatabaseHas('tblProductData', [
            'strProductCode' => 'SKU001',
            'decPrice' => 100.00,
        ]);
    }

    /** @test */
    public function it_skips_products_below_price_and_stock_threshold()
    {
        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,5,3.0,no\n"; // price < 5 AND stock < 10

        $path = $this->createTempCsv($csv);

        $importer = ProductImporter::getSnapshot(ProductImporter::SNAPSHOT_CSV_STOCK);
        $result = $importer->import($path);

        $this->assertEquals(1, $result->processed);
        $this->assertEquals(0, $result->successful);
        $this->assertEquals(1, count($result->skips));
        
        $this->assertDatabaseCount('tblProductData', 0);
    }

    /** @test */
    public function it_skips_products_over_price_threshold()
    {
        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,100,1500.00,no\n"; // price > 1000

        $path = $this->createTempCsv($csv);

        $importer = ProductImporter::getSnapshot(ProductImporter::SNAPSHOT_CSV_STOCK);
        $result = $importer->import($path);

        $this->assertEquals(1, count($result->skips));
        $this->assertDatabaseCount('tblProductData', 0);
    }

    /** @test */
    public function it_sets_discontinued_date_for_discontinued_products()
    {
        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,25.50,100,yes\n";

        $path = $this->createTempCsv($csv);

        $importer = ProductImporter::getSnapshot(ProductImporter::SNAPSHOT_CSV_STOCK);
        $result = $importer->import($path);

        $this->assertEquals(1, $result->successful);
        
        $product = ProductData::first();
        $this->assertNotNull($product->dtmDiscontinued);
    }

    /** @test */
    public function it_prevents_duplicate_sku_import()
    {
        ProductData::create([
            'strProductName' => 'Existing',
            'strProductDesc' => 'Desc',
            'strProductCode' => 'SKU001',
            'decPrice' => 10,
            'intStockLevel' => 5,
            'dtmAdded' => now(),
        ]);

        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,25.50,100,no\n";

        $path = $this->createTempCsv($csv);

        $importer = ProductImporter::getSnapshot(ProductImporter::SNAPSHOT_CSV_STOCK);
        $result = $importer->import($path);

        $this->assertCount(1, $result->errors);
        $this->assertStringContainsString('Integrity constraint violation', $result->errors[0]['reason']);
        $this->assertDatabaseCount('tblProductData', 1);
    }

    /** @test */
    public function it_runs_in_test_mode_without_inserting()
    {
        $csv = "Product Code,Product Name,Product Description,Stock,Cost in GBP,Discontinued\n";
        $csv .= "Product 1,Desc 1,SKU001,25.50,100,no\n";

        $path = $this->createTempCsv($csv);

        $importer = ProductImporter::getSnapshot(ProductImporter::SNAPSHOT_CSV_STOCK);
        $result = $importer->import($path, testMode: true);

        $this->assertEquals(1, $result->successful);
        $this->assertDatabaseCount('tblProductData', 0); // Nothing inserted
    }

    private function createTempCsv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test_') . '.csv';
        file_put_contents($path, $content);
        return $path;
    }
}