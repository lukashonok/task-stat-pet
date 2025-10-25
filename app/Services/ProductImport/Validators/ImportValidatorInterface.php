<?php

namespace App\Services\ProductImport\Validators;

interface ImportValidatorInterface
{
    /**
     * Validate the file at given path
     * 
     * @param string $path
     * @return bool
     */
    public function validate(string $path): bool;

    /**
     * Get validation error message
     * 
     * @return string
     */
    public function getError(): string;
}