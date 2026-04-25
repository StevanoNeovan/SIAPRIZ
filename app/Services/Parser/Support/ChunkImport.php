<?php
// app/Services/Parser/Support/ChunkImport.php

namespace App\Services\Parser\Support;

use App\Services\Parser\AbstractParser;
use App\Services\Parser\Contracts\ColumnMapperInterface;
use App\Services\Parser\Contracts\StatusMapperInterface;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;

/**
 * ChunkImport — Maatwebsite Excel v3 chunked reader.
 *
 * TIDAK pakai WithHeadingRow agar nama kolom asli tidak diubah
 * (Maatwebsite mengubah heading jadi lowercase_underscore yang
 * menyebabkan getColumnValue() tidak bisa match nama kolom asli).
 *
 * Baris pertama ditangkap manual sebagai header, baris berikutnya
 * diproses sebagai data dengan array index sesuai posisi kolom.
 */
class ChunkImport implements WithChunkReading, OnEachRow
{
    private AbstractParser        $parser;
    private ColumnMapperInterface $columnMapper;
    private StatusMapperInterface $statusMapper;
    private $callback;
    private int $chunkSize;
    private int $totalRows;
    private int $totalSkipped;

    private array $buffer        = [];
    private bool  $headerParsed  = false;

    public function __construct(
        AbstractParser        $parser,
        ColumnMapperInterface $columnMapper,
        StatusMapperInterface $statusMapper,
        callable              $callback,
        int                   $chunkSize,
        int                   &$totalRows,
        int                   &$totalSkipped,
    ) {
        $this->parser       = $parser;
        $this->columnMapper = $columnMapper;
        $this->statusMapper = $statusMapper;
        $this->callback     = $callback;
        $this->chunkSize    = $chunkSize;
        $this->totalRows    = &$totalRows;
        $this->totalSkipped = &$totalSkipped;
    }

    public function chunkSize(): int
    {
        return $this->chunkSize;
    }

    public function onRow(Row $row)
    {
        // toArray() tanpa heading → indexed array, nama kolom asli terjaga
        $rowArray = $row->toArray(null, true); // preserve_keys=false, calculate=true

        // Baris pertama = header, simpan ke parser
        if (!$this->headerParsed) {
            // Filter null dari trailing empty cells
            $this->parser->header = array_values(
                array_map(fn($v) => (string) ($v ?? ''), $rowArray)
            );
            $this->headerParsed = true;
            return;
        }

        // Skip baris kosong
        if (empty(array_filter($rowArray, fn($v) => $v !== null && $v !== ''))) {
            return;
        }

        $this->buffer[] = array_values($rowArray);
        $this->totalRows++;

        // Flush setiap chunkSize baris
        if (count($this->buffer) >= $this->chunkSize) {
            $this->flushBuffer();
        }
    }

    public function flushBuffer(): void
    {
        if (empty($this->buffer)) {
            return;
        }

        [$transactions, $skipped] = $this->parser->processRowBufferPublic(
            $this->buffer,
            $this->columnMapper,
            $this->statusMapper,
        );

        $this->totalSkipped += count($skipped);
        $this->buffer        = [];

        if (!empty($transactions)) {
            ($this->callback)($transactions, $skipped);
        }
    }
}