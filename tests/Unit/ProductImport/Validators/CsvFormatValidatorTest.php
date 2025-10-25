<?php

namespace Tests\Unit\ProductImport\Validators;

use Tests\TestCase;
use App\Services\ProductImport\Validators\CsvFormatValidator;

class CsvFormatValidatorTest extends TestCase
{
    private CsvFormatValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CsvFormatValidator();
    }

    /** @test */
    public function it_validates_correct_csv()
    {
        $csv = "name,sku,price\nProduct,SKU001,10\n";
        $path = $this->createTempFile($csv, 'csv');

        $this->assertTrue($this->validator->validate($path));
    }

    /** @test */
    public function it_rejects_non_existent_file()
    {
        $this->assertFalse($this->validator->validate('/nonexistent.csv'));
        $this->assertStringContainsString('does not exist', $this->validator->getError());
    }

    /** @test */
    public function it_rejects_invalid_extension()
    {
        $path = $this->createTempFile('data', 'xlsx');

        $this->assertFalse($this->validator->validate($path));
        $this->assertStringContainsString('Invalid file extension', $this->validator->getError());
    }

    /** @test */
    public function it_rejects_empty_file()
    {
        $path = $this->createTempFile('', 'csv');

        $this->assertFalse($this->validator->validate($path));
        $this->assertStringContainsString('empty', $this->validator->getError());
    }

    /** @test */
    public function it_rejects_file_with_only_headers()
    {
        $csv = "name,sku,price\n";
        $path = $this->createTempFile($csv, 'csv');

        $this->assertFalse($this->validator->validate($path));
        $this->assertStringContainsString('no data rows', $this->validator->getError());
    }

    /** @test */
    public function it_rejects_column_count_mismatch()
    {
        $csv = "name,sku,price\nProduct,SKU001\n";
        $path = $this->createTempFile($csv, 'csv');

        $this->assertFalse($this->validator->validate($path));
        $this->assertStringContainsString('Column count mismatch', $this->validator->getError());
    }

    /** @test */
    public function it_accepts_txt_extension()
    {
        $csv = "name,sku\nProduct,SKU001\n";
        $path = $this->createTempFile($csv, 'txt');

        $this->assertTrue($this->validator->validate($path));
    }

    private function createTempFile(string $content, string $extension): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test_') . '.' . $extension;
        file_put_contents($path, $content);
        return $path;
    }
}