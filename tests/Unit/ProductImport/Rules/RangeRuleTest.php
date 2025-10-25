<?php

namespace Tests\Unit\ProductImport\Rules;

use Tests\TestCase;
use App\Services\ProductImport\Rules\RangeRule;

class RangeRuleTest extends TestCase
{
    /** @test */
    public function it_validates_single_range_with_min_and_max()
    {
        $rule = (new RangeRule())->addRange('price', min: 5, max: 100);

        $this->assertTrue($rule->shouldImport(['price' => 50]));
        $this->assertTrue($rule->shouldImport(['price' => 5]));
        $this->assertTrue($rule->shouldImport(['price' => 100]));
        $this->assertFalse($rule->shouldImport(['price' => 4.99]));
        $this->assertFalse($rule->shouldImport(['price' => 100.01]));
    }

    /** @test */
    public function it_validates_with_only_minimum()
    {
        $rule = (new RangeRule())->addRange('price', min: 5, max: null);

        $this->assertTrue($rule->shouldImport(['price' => 5]));
        $this->assertTrue($rule->shouldImport(['price' => 1000]));
        $this->assertFalse($rule->shouldImport(['price' => 4.99]));
    }

    /** @test */
    public function it_validates_with_only_maximum()
    {
        $rule = (new RangeRule())->addRange('price', min: null, max: 1000);

        $this->assertTrue($rule->shouldImport(['price' => 1000]));
        $this->assertTrue($rule->shouldImport(['price' => 0]));
        $this->assertFalse($rule->shouldImport(['price' => 1000.01]));
    }

    /** @test */
    public function it_validates_multiple_conditions_with_and_logic()
    {
        $rule = (new RangeRule())
            ->addRange('price', min: 5, max: 100)
            ->addRange('stock', min: 10, max: 1000)
            ->setLogic('AND');

        $this->assertTrue($rule->shouldImport(['price' => 50, 'stock' => 100]));
        $this->assertFalse($rule->shouldImport(['price' => 3, 'stock' => 100]));
        $this->assertFalse($rule->shouldImport(['price' => 50, 'stock' => 5]));
    }

    /** @test */
    public function it_validates_multiple_conditions_with_or_logic()
    {
        $rule = (new RangeRule())
            ->addRange('price', min: 5, max: null)
            ->addRange('stock', min: 10, max: null)
            ->setLogic('OR');

        $this->assertTrue($rule->shouldImport(['price' => 10, 'stock' => 5]));
        $this->assertTrue($rule->shouldImport(['price' => 3, 'stock' => 15]));
        $this->assertFalse($rule->shouldImport(['price' => 3, 'stock' => 5]));
    }

    /** @test */
    public function it_implements_task_business_rule()
    {
        // "price < $5 AND stock < 10" should be skipped
        // So we import if (price >= 5 OR stock >= 10)
        $rule = (new RangeRule())
            ->addRange('price', min: 5, max: null)
            ->addRange('stock', min: 10, max: null)
            ->setLogic('OR');

        // Should skip
        $this->assertFalse($rule->shouldImport(['price' => 3, 'stock' => 5]));
        
        // Should import
        $this->assertTrue($rule->shouldImport(['price' => 10, 'stock' => 5]));
        $this->assertTrue($rule->shouldImport(['price' => 3, 'stock' => 15]));
        $this->assertTrue($rule->shouldImport(['price' => 10, 'stock' => 15]));
    }

    /** @test */
    public function it_rejects_missing_field()
    {
        $rule = (new RangeRule())->addRange('price', min: 5, max: 100);

        $this->assertFalse($rule->shouldImport(['name' => 'Product']));
    }

    /** @test */
    public function it_rejects_non_numeric_values()
    {
        $rule = (new RangeRule())->addRange('price', min: 5, max: 100);

        $this->assertFalse($rule->shouldImport(['price' => 'abc']));
        $this->assertFalse($rule->shouldImport(['price' => '']));
    }

    /** @test */
    public function it_provides_skip_reason()
    {
        $rule = (new RangeRule())->addRange('price', min: 5, max: 1000);

        $reason = $rule->getSkipReason(['price' => 3]);

        $this->assertStringContainsString('price', $reason);
    }
}