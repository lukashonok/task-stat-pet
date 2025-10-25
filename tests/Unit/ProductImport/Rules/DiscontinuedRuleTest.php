<?php

namespace Tests\Unit\ProductImport\Rules;

use Tests\TestCase;
use App\Services\ProductImport\Rules\DiscontinuedRule;

class DiscontinuedRuleTest extends TestCase
{
    private DiscontinuedRule $rule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rule = new DiscontinuedRule();
    }

    /** @test */
    public function it_always_allows_import()
    {
        $this->assertTrue($this->rule->shouldImport(['discontinued' => 'yes']));
        $this->assertTrue($this->rule->shouldImport(['discontinued' => 'no']));
        $this->assertTrue($this->rule->shouldImport([]));
    }

    /** @test */
    public function it_does_not_set_date_for_no_value()
    {
        $row = ['discontinued' => 'no', 'name' => 'Product'];

        $result = $this->rule->transform($row);

        $this->assertEquals(null, $result['dtmDiscontinued']);
    }


    /** @test */
    public function it_handles_missing_discontinued_field()
    {
        $row = ['name' => 'Product'];

        $result = $this->rule->transform($row);

        $this->assertEquals($result['dtmDiscontinued'], null);
    }
}