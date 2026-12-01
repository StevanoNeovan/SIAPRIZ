<?php
// app/Services/Parser/ChunkableParser.php

namespace App\Services\Parser;

/**
 * ChunkableParser
 *
 * Menggantikan AbstractParser::parse() yang load semua baris ke RAM.
 * Dengan interface ini, parser membaca file per chunk (500 baris),
 * sehingga memory usage konstan ~O(chunk_size) bukan O(total_baris).
 *
 * Untuk 50.000 baris dengan chunk 500:
 *   SEBELUM: ~500MB RAM (semua baris di Collection)
 *   SESUDAH: ~5MB RAM (hanya 500 baris aktif)
 */
interface ChunkableParser
{
    /**
     * Baca file dan proses per chunk.
     * Callback dipanggil setiap CHUNK_SIZE baris dengan array transactions.
     *
     * @param callable $callback  fn(array $transactions, array $skipped): void
     * @return array ['total_rows' => int, 'total_skipped' => int]
     */
    public function parseChunked(callable $callback): array;
}