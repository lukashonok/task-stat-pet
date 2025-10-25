<?php

namespace App\Services\ProductImport;

class ImportResult
{
    public int $processed = 0;
    public int $successful = 0;
    public array $errors = [];
    public array $skips = [];

    public function addError(int $row, string $reason): void
    {
        $this->errors[] = ['row' => $row, 'reason' => $reason];
    }

    public function addSkip(int $row, string $reason): void
    {
        $this->skips[] = ['row' => $row, 'reason' => $reason];
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    public function hasSkips(): bool
    {
        return count($this->skips) > 0;
    }
}