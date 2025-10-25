<?php

namespace App\Services\ProductImport\Rules;

class RangeRule implements ImportRuleInterface
{
    private array $conditions = [];
    private string $logic = 'AND'; // 'AND' or 'OR'

    /**
     * Add range condition
     */
    public function addRange(string $field, float|int|null $min, float|int|null $max): self
    {
        $this->conditions[] = compact('field', 'min', 'max');
        return $this;
    }

    /**
     * Set logic between conditions
     */
    public function setLogic(string $logic): self
    {
        $this->logic = strtoupper($logic);
        return $this;
    }

    public function shouldImport(array $row): bool
    {
        if (empty($this->conditions)) {
            return true;
        }

        if ($this->logic === 'OR') {
            // At least one condition must pass
            foreach ($this->conditions as $condition) {
                if ($this->checkCondition($row, $condition)) {
                    return true;
                }
            }
            return false;
        }

        // AND logic: all conditions must pass
        foreach ($this->conditions as $condition) {
            if (!$this->checkCondition($row, $condition)) {
                return false;
            }
        }

        return true;
    }

    public function transform(array $row): array
    {
        return $row;
    }

    private function checkCondition(array $row, array $condition): bool
    {
        $field = $condition['field'];
        $min = $condition['min'];
        $max = $condition['max'];

        if (!isset($row[$field]) || !is_numeric($row[$field])) {
            return false;
        }

        $value = (float) $row[$field];

        if ($min !== null && $value < $min) {
            return false;
        }

        if ($max !== null && $value > $max) {
            return false;
        }

        return true;
    }

    public function getSkipReason(array $row) : string
    {
        return "obj: " . json_encode($row) . ", rule: " . json_encode($this->conditions);
    }
}