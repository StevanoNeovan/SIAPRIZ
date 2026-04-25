<?php
// app/Services/Parser/Support/CsvStreamReader.php

namespace App\Services\Parser\Support;

/**
 * CsvStreamReader
 *
 * Baca CSV baris per baris menggunakan fgets() — paling hemat memory.
 * Memory usage: O(1) — hanya 1 baris di memory setiap saat.
 */
class CsvStreamReader
{
    private string $filePath;
    private $handle = null;

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    public function rows(): \Generator
    {
        $this->handle = fopen($this->filePath, 'r');

        if (!$this->handle) {
            throw new \RuntimeException("Tidak bisa membuka file CSV: {$this->filePath}");
        }

        // Deteksi delimiter otomatis dari baris pertama
        $firstLine = fgets($this->handle);
        rewind($this->handle);

        $delimiter = $this->detectDelimiter($firstLine);

        while (($row = fgetcsv($this->handle, 0, $delimiter)) !== false) {
            if (!empty(array_filter($row, fn($v) => $v !== null && $v !== ''))) {
                yield array_values($row);
            }
        }

        fclose($this->handle);
        $this->handle = null;
    }

    public function close(): void
    {
        if ($this->handle) {
            fclose($this->handle);
            $this->handle = null;
        }
    }

    private function detectDelimiter(string $line): string
    {
        $delimiters = [',', ';', "\t", '|'];
        $counts     = [];

        foreach ($delimiters as $d) {
            $counts[$d] = substr_count($line, $d);
        }

        arsort($counts);
        return array_key_first($counts) ?: ',';
    }
}