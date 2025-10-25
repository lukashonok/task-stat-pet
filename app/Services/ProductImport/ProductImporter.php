<?php

namespace App\Services\ProductImport;

use App\Models\ProductData;
use App\Services\ProductImport\Readers\CsvReader;
use App\Services\ProductImport\Readers\ReaderInterface;
use App\Services\ProductImport\Rules\DiscontinuedRule;
use App\Services\ProductImport\Rules\ImportRuleInterface;
use App\Services\ProductImport\Rules\RangeRule;
use App\Services\ProductImport\Validators\CsvFormatValidator;
use App\Services\ProductImport\Validators\EncodingValidator;
use App\Services\ProductImport\Validators\ImportValidatorInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductImporter
{
    const SNAPSHOT_CSV_STOCK = 'SNAPSHOT_CSV_STOCK';

    private ReaderInterface $reader;
    /**
     * @var ImportValidatorInterface[]
     */
    private array $validators;
    /**
     * @var ImportRuleInterface[]
     */
    private array $rules;
    /**
     * 'file_field' => 'db_field'
     */
    private array $map;

    public function __construct(
        ReaderInterface $reader,
        array $validators = [],
        array $rules = [],
        array $map = [],
    ) {
        $this->reader = $reader;
        $this->validators = $validators;
        $this->rules = $rules;
        $this->map = $map;
    }

    public function import(string $filePath, bool $testMode = false, bool $force = false): ImportResult
    {
        $result = new ImportResult();

        // 1. File Validation
        foreach ($this->validators as $validator) {
            if (!$validator->validate($filePath)) {
                $result->addError(-1, $validator->getError());
                return $result;
            }
        }

        // 2. Read and line processing
        $rows = $this->reader->read($filePath);


        DB::beginTransaction();

        foreach ($rows as $index => $row_raw) {
            $row = $this->mapRow($row_raw);
            $result->processed++;

            try {
                // Apply rules
                $shouldImport = true;
                $modifiedRow = $row;

                foreach ($this->rules as $rule) {
                    if (!$rule->shouldImport($row)) {
                        $result->addSkip($index, $rule->getSkipReason($row));
                        $shouldImport = false;
                        break;
                    }
                    $modifiedRow = $rule->transform($modifiedRow);
                }

                // Insert in DB (if not test mode)
                if ($shouldImport && !$testMode) {
                    $this->insertProduct($modifiedRow);
                }

                if ($shouldImport) {
                    $result->successful++;
                }

            } catch (\Exception $e) {
                $result->addError($index + 2, $e->getMessage()); // +2 for header
            }
        }

        if ($result->hasErrors() && !$force) {
            DB::rollBack();
        } else {
            DB::commit();
        }

        return $result;
    }

    private function insertProduct(array $data): void
    {
        ProductData::create([
            'strProductName'  => $data['strProductName'],
            'strProductDesc'  => $data['strProductDesc'],
            'strProductCode'  => $data['strProductCode'],
            'decPrice'        => $data['decPrice'],
            'intStockLevel'   => $data['intStockLevel'] ?? 0,
            'dtmAdded'        => now(),
            'dtmDiscontinued' => $data['dtmDiscontinued'] ?? null,
        ]);
    }

    private function mapRow(array $row) : array {
        $mapped_row = [];
        foreach ($this->map as $file_field => $row_field) {
            if (array_key_exists($file_field, $row)) {
                $mapped_row[$row_field] = $row[$file_field];
            }
        }
        return $mapped_row;
    }

    public static function getSnapshot(string $type) {
        return match ($type) {
            static::SNAPSHOT_CSV_STOCK => new ProductImporter(
                new CsvReader(),
                validators: [
                    new CsvFormatValidator(),
                    new EncodingValidator(),
                ],
                rules: [
                    new DiscontinuedRule(),

                    // Rule 1: price < $5 AND stock < 10 = skip
                    // import if (price >= 5 OR stock >= 10)
                    (new RangeRule())
                        ->addRange('decPrice', min: 5, max: null)
                        ->addRange('intStockLevel', min: 10, max: null)
                        ->setLogic('OR'),

                    // Rule 2: price > $1000 = skip
                    (new RangeRule())
                        ->addRange('decPrice', min: null, max: 1000),
                ],
                map: [
                    'product_code'        => 'strProductName',
                    'product_name'        => 'strProductDesc',
                    'product_description' => 'strProductCode',
                    'stock'               => 'intStockLevel',
                    'cost_in_gbp'         => 'decPrice',
                    'discontinued'        => 'dtmDiscontinued'
                ]
            ),
            default => throw new InvalidArgumentException("Can't find snapshot by provided type '$type'")
        };
    }
}