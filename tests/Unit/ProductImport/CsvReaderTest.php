<?php

namespace Tests\Unit\ProductImport;

use App\Services\ProductImport\Readers\CsvReader;
use Tests\TestCase;

class CsvReaderTest extends TestCase
{
    private CsvReader $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reader = new CsvReader();
    }

    /** @test */
    public function it_reads_valid_csv_file()
    {
        $csv = "name,sku,price,stock\n";
        $csv .= "Product 1,SKU001,10.50,100\n";
        $csv .= "Product 2,SKU002,25.00,50\n";

        $path = $this->createTempCsv($csv);
        $result = $this->reader->read($path);

        $this->assertCount(2, $result);
        $this->assertEquals('Product 1', $result[0]['name']);
        $this->assertEquals(10.5, $result[0]['price']);
        $this->assertEquals(100, $result[0]['stock']);
    }

    /** @test */
    public function it_skips_empty_lines()
    {
        $csv = "name,sku,price\n";
        $csv .= "Product 1,SKU001,10.50\n";
        $csv .= "\n";
        $csv .= "Product 2,SKU002,25.00\n";

        $path = $this->createTempCsv($csv);
        $result = $this->reader->read($path);

        $this->assertCount(2, $result);
    }

    /** @test */
    public function it_normalizes_headers_to_snake_case()
    {
        $csv = "Product Name,SKU Code,Unit Price\n";
        $csv .= "Test,SKU001,15.99\n";

        $path = $this->createTempCsv($csv);
        $result = $this->reader->read($path);

        $this->assertArrayHasKey('product_name', $result[0]);
        $this->assertArrayHasKey('sku_code', $result[0]);
        $this->assertArrayHasKey('unit_price', $result[0]);
    }

    /** @test */
    public function it_converts_numeric_strings_to_numbers()
    {
        $csv = "name,price,stock\n";
        $csv .= "Product,10.50,100\n";

        $path = $this->createTempCsv($csv);
        $result = $this->reader->read($path);

        $this->assertIsFloat($result[0]['price']);
        $this->assertIsInt($result[0]['stock']);
    }

    /** @test */
    public function it_converts_boolean_strings()
    {
        $csv = "name,discontinued\n";
        $csv .= "Product 1,yes\n";
        $csv .= "Product 2,no\n";

        $path = $this->createTempCsv($csv);
        $result = $this->reader->read($path);

        $this->assertTrue($result[0]['discontinued']);
        $this->assertFalse($result[1]['discontinued']);
    }

    /** @test */
    public function it_throws_exception_for_non_existent_file()
    {
        $this->expectException(\Exception::class);
        $this->reader->read('/path/to/nonexistent.csv');
    }

    private function createTempCsv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'csv_test_');
        file_put_contents($path, $content);
        return $path;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}