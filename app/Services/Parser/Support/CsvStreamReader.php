<?php
// app/Services/Parser/Support/CsvStreamReader.php

namespace App\Services\Parser\Support;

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
            throw new \RuntimeException("Tidak bisa membuka file: {$this->filePath}");
        }

        // Hapus UTF-8 BOM
        $bom = fread($this->handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($this->handle);
        }

        $firstLine = fgets($this->handle);
        if ($bom === "\xEF\xBB\xBF") {
            fseek($this->handle, 3);
        } else {
            rewind($this->handle);
        }

        $delimiter = $this->detectDelimiter($firstLine);

        while (!feof($this->handle)) {
            $rawLine = fgets($this->handle);
            if ($rawLine === false) break;

            $cleanLine = $this->fixLine($rawLine);

            $row = str_getcsv($cleanLine, $delimiter, '"');

            $cleaned = array_map(function ($v) {
                return $v !== null ? trim(str_replace("\r", '', $v)) : null;
            }, $row);

            if (empty(array_filter($cleaned, fn($v) => $v !== null && $v !== ''))) {
                continue;
            }

            yield array_values($cleaned);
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

    private function fixLine(string $line): string
    {
        // 1. Strip tab — artefak export Tokopedia/TikTok
        $line = str_replace("\t", '', $line);

        // 2. Strip carriage return
        $line = str_replace("\r", '', $line);

        // 3. Normalize """" → "" (TikTok format untuk empty string)
        $line = str_replace('""""', '""', $line);

        // 4. Fix leading quote pada Order ID TikTok
        //    Pattern: "581430304468928356\t,Dibatalkan,...
        //    Order ID diawali quote tapi tidak ditutup sebelum koma pertama
        //    Fix: ganti "ANGKA, → ANGKA, (hapus quote, biarkan nilai lain tetap quoted)
        if (isset($line[0]) && $line[0] === '"' && isset($line[1]) && ctype_digit($line[1])) {
            // Cari koma pertama setelah order ID
            $firstComma = strpos($line, ',');
            if ($firstComma !== false) {
                $orderId = substr($line, 1, $firstComma - 1); // tanpa leading quote
                $rest    = substr($line, $firstComma);         // mulai dari koma
                $line    = $orderId . $rest;
            }
        }

        return $line;
    }

    private function detectDelimiter(string $line): string
    {
        $line      = ltrim($line, "\xEF\xBB\xBF");
        $lineClean = $this->fixLine($line);

        $candidates = [',', ';', "\t", '|'];
        $best       = ',';
        $maxCols    = 0;

        foreach ($candidates as $d) {
            $cols = str_getcsv($lineClean, $d, '"');
            if (count($cols) > $maxCols) {
                $maxCols = count($cols);
                $best    = $d;
            }
        }

        return $best;
    }
}