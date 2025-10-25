<?php

namespace App\Services\ProductImport\Validators;

class EncodingValidator implements ImportValidatorInterface
{
    private string $error = '';
    private array $supportedEncodings = [
        'UTF-8',
        'ASCII',
        'ISO-8859-1',
        'Windows-1252',
        'Windows-1251',
    ];

    public function validate(string $path): bool
    {
        if (!file_exists($path)) {
            $this->error = "File does not exist";
            return false;
        }

        // Read sample from file (first 10KB should be enough)
        $sample = file_get_contents($path, false, null, 0, 10240);

        if ($sample === false) {
            $this->error = "Cannot read file content";
            return false;
        }

        // Check if file has BOM (Byte Order Mark)
        $bom = $this->detectBOM($sample);
        if ($bom && !in_array($bom, ['UTF-8', 'UTF-16LE', 'UTF-16BE'])) {
            $this->error = "Unsupported BOM encoding: {$bom}";
            return false;
        }

        // Detect encoding
        $detectedEncoding = $this->detectEncoding($sample);

        if ($detectedEncoding === null) {
            $this->error = "Cannot detect file encoding. File may contain invalid characters";
            return false;
        }

        // Check if encoding is supported
        if (!in_array($detectedEncoding, $this->supportedEncodings)) {
            $this->error = "Unsupported encoding: {$detectedEncoding}. Supported: " . implode(', ', $this->supportedEncodings);
            return false;
        }

        // Check for NULL bytes (binary file)
        if (strpos($sample, "\0") !== false) {
            $this->error = "File appears to be binary, not text";
            return false;
        }

        return true;
    }

    public function getError(): string
    {
        return $this->error;
    }

    /**
     * Detect BOM (Byte Order Mark)
     */
    private function detectBOM(string $content): ?string
    {
        // UTF-8 BOM
        if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
            return 'UTF-8';
        }

        // UTF-16 BE BOM
        if (substr($content, 0, 2) === "\xFE\xFF") {
            return 'UTF-16BE';
        }

        // UTF-16 LE BOM
        if (substr($content, 0, 2) === "\xFF\xFE") {
            return 'UTF-16LE';
        }

        // UTF-32 BE BOM
        if (substr($content, 0, 4) === "\x00\x00\xFE\xFF") {
            return 'UTF-32BE';
        }

        // UTF-32 LE BOM
        if (substr($content, 0, 4) === "\xFF\xFE\x00\x00") {
            return 'UTF-32LE';
        }

        return null;
    }

    /**
     * Detect content encoding
     */
    private function detectEncoding(string $content): ?string
    {
        // Try mb_detect_encoding first
        if (function_exists('mb_detect_encoding')) {
            $encoding = mb_detect_encoding(
                $content,
                $this->supportedEncodings,
                true // Strict mode
            );

            if ($encoding !== false) {
                return $encoding;
            }
        }

        // Fallback: check each encoding manually
        foreach ($this->supportedEncodings as $encoding) {
            if ($this->isValidEncoding($content, $encoding)) {
                return $encoding;
            }
        }

        return null;
    }

    /**
     * Check if content is valid for given encoding
     */
    private function isValidEncoding(string $content, string $encoding): bool
    {
        if (function_exists('mb_check_encoding')) {
            return mb_check_encoding($content, $encoding);
        }

        // Fallback: try to convert and compare
        $converted = @iconv($encoding, $encoding, $content);
        return $converted !== false && $converted === $content;
    }
}