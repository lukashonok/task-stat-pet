<?php

namespace App\Services\ProductImport\Readers;

use Exception;

class CsvReader implements ReaderInterface
{
    private string $delimiter = ',';
    private string $enclosure = '"';
    private string $escape = '\\';
    private ?string $encoding = null;

    /**
     * Read and parse CSV file
     * 
     * @param string $filePath
     * @return array
     * @throws Exception
     */
    public function read(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }

        if (!is_readable($filePath)) {
            throw new Exception("File is not readable: {$filePath}");
        }

        $rows = [];
        $headers = [];
        $lineNumber = 0;

        // Detect encoding if needed
        $this->detectEncoding($filePath);

        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new Exception("Cannot open file: {$filePath}");
        }

        try {
            while (($data = fgetcsv($handle, 0, $this->delimiter, $this->enclosure, $this->escape)) !== false) {
                $lineNumber++;

                // Skip empty lines
                if ($this->isEmptyRow($data)) {
                    continue;
                }

                // First line is header
                if ($lineNumber === 1) {
                    $headers = $this->normalizeHeaders($data);
                    continue;
                }

                // Convert encoding if needed
                if ($this->encoding && $this->encoding !== 'UTF-8') {
                    $data = $this->convertEncoding($data);
                }

                // Map data to headers
                $row = $this->mapDataToHeaders($headers, $data, $lineNumber);
                
                // Normalize data (trim, etc)
                $row = $this->normalizeRow($row);

                $rows[] = $row;
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    /**
     * Set CSV delimiter
     */
    public function setDelimiter(string $delimiter): self
    {
        $this->delimiter = $delimiter;
        return $this;
    }

    /**
     * Set CSV enclosure
     */
    public function setEnclosure(string $enclosure): self
    {
        $this->enclosure = $enclosure;
        return $this;
    }

    /**
     * Detect file encoding
     */
    private function detectEncoding(string $filePath): void
    {
        $sample = file_get_contents($filePath, false, null, 0, 10000);
        
        $encodings = ['UTF-8', 'Windows-1251', 'Windows-1252', 'ISO-8859-1'];
        
        foreach ($encodings as $encoding) {
            if (mb_check_encoding($sample, $encoding)) {
                $this->encoding = $encoding;
                break;
            }
        }

        // Fallback to UTF-8
        if ($this->encoding === null) {
            $this->encoding = 'UTF-8';
        }
    }

    /**
     * Convert encoding to UTF-8
     */
    private function convertEncoding(array $data): array
    {
        return array_map(function ($value) {
            if (!is_string($value)) {
                return $value;
            }
            return mb_convert_encoding($value, 'UTF-8', $this->encoding);
        }, $data);
    }

    /**
     * Check if row is empty
     */
    private function isEmptyRow(array $data): bool
    {
        // If only one column and it's empty
        if (count($data) === 1 && empty(trim($data[0]))) {
            return true;
        }

        // If all columns are empty
        foreach ($data as $value) {
            if (!empty(trim($value))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Normalize headers (lowercase, trim, remove special chars)
     */
    private function normalizeHeaders(array $headers): array
    {
        return array_map(function ($header) {
            // Convert to lowercase, trim spaces
            $normalized = strtolower(trim($header));
            
            // Remove special characters, replace spaces with underscores
            $normalized = preg_replace('/[^a-z0-9_]/', '_', $normalized);
            
            // Remove multiple underscores
            $normalized = preg_replace('/_+/', '_', $normalized);
            
            // Remove leading/trailing underscores
            return trim($normalized, '_');
        }, $headers);
    }

    /**
     * Map CSV data to associative array using headers
     */
    private function mapDataToHeaders(array $headers, array $data, int $lineNumber): array
    {
        $row = [];

        // Handle mismatch between headers and data columns
        $headerCount = count($headers);
        $dataCount = count($data);

        if ($dataCount > $headerCount) {
            // More data than headers - log warning and use available headers
            // In production, you might want to log this
            $data = array_slice($data, 0, $headerCount);
        } elseif ($dataCount < $headerCount) {
            // Less data than headers - pad with nulls
            $data = array_pad($data, $headerCount, null);
        }

        foreach ($headers as $index => $header) {
            $row[$header] = $data[$index] ?? null;
        }

        return $row;
    }

    /**
     * Normalize row data (trim whitespace, convert types)
     */
    private function normalizeRow(array $row): array
    {
        return array_map(function ($value) {
            if ($value === null) {
                return null;
            }

            // Trim whitespace
            $value = trim($value);

            // Convert empty strings to null
            if ($value === '') {
                return null;
            }

            // Convert numeric strings to numbers
            if (is_numeric($value)) {
                return strpos($value, '.') !== false 
                    ? (float) $value 
                    : (int) $value;
            }

            // Convert boolean-like strings
            $lower = strtolower($value);
            if (in_array($lower, ['yes', 'true', '1'])) {
                return true;
            }
            if (in_array($lower, ['no', 'false', '0'])) {
                return false;
            }

            return $value;
        }, $row);
    }

    /**
     * Get detected encoding
     */
    public function getDetectedEncoding(): ?string
    {
        return $this->encoding;
    }
}