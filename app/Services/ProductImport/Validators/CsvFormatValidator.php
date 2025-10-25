<?php

namespace App\Services\ProductImport\Validators;

class CsvFormatValidator implements ImportValidatorInterface
{
    private string $error = '';

    public function validate(string $path): bool
    {
        // Check file exists
        if (!file_exists($path)) {
            $this->error = "File does not exist: {$path}";
            return false;
        }

        // Check file is readable
        if (!is_readable($path)) {
            $this->error = "File is not readable: {$path}";
            return false;
        }

        // Check file extension
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'txt'])) {
            $this->error = "Invalid file extension. Expected .csv or .txt, got .{$extension}";
            return false;
        }

        // Check if file is empty
        if (filesize($path) === 0) {
            $this->error = "File is empty";
            return false;
        }

        // Try to open and read first line
        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->error = "Cannot open file for reading";
            return false;
        }

        // Read first line (headers)
        $headers = fgetcsv($handle);
        
        if ($headers === false) {
            fclose($handle);
            $this->error = "Cannot read CSV headers. File may not be in valid CSV format";
            return false;
        }

        // Check if we have at least one column
        if (empty($headers) || (count($headers) === 1 && empty(trim($headers[0])))) {
            fclose($handle);
            $this->error = "CSV file has no valid columns";
            return false;
        }

        // Try to read second line (data)
        $firstRow = fgetcsv($handle);
        fclose($handle);

        if ($firstRow === false) {
            $this->error = "CSV file has headers but no data rows";
            return false;
        }

        // Check column count consistency
        if (count($firstRow) !== count($headers)) {
            $this->error = sprintf(
                "Column count mismatch. Headers: %d, First row: %d",
                count($headers),
                count($firstRow)
            );
            return false;
        }

        return true;
    }

    public function getError(): string
    {
        return $this->error;
    }
}