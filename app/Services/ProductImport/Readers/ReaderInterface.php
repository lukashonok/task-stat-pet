<?php

namespace App\Services\ProductImport\Readers;

interface ReaderInterface {
    public function read(string $filePath): array;
    public function getDetectedEncoding(): ?string;
}