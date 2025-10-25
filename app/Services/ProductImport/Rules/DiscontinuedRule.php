<?php

namespace App\Services\ProductImport\Rules;

class DiscontinuedRule implements ImportRuleInterface
{
    public function shouldImport(array $row): bool
    {
        return true;
    }

    public function transform(array $row): array
    {
        if (!empty($row['dtmDiscontinued']) && $row['dtmDiscontinued'] == 1) {
            $row['dtmDiscontinued'] = date('Y-m-d H:i:s');
        } else {
            $row['dtmDiscontinued'] = null;
        }

        return $row;
    }

    public function getSkipReason(array $row) : string
    {
        return "Must be imported everytime";
    }
}