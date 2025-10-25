<?php

namespace App\Services\ProductImport\Rules;

interface ImportRuleInterface
{
    public function shouldImport(array $row): bool;
    public function transform(array $row): array;
    public function getSkipReason(array $row): string;
}