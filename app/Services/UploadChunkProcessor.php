<?php
// app/Services/UploadChunkProcessor.php

namespace App\Services;

use App\Models\Produk;
use App\Models\PenjualanTransaksi;
use App\Models\PenjualanTransaksiDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * UploadChunkProcessor — OPTIMIZED
 *
 * Perubahan dari versi sebelumnya:
 * - Bulk INSERT transaksi baru (bukan create() satu per satu)
 * - getExistingOrders() difilter by id_perusahaan (hindari full-table scan)
 * - buildDetail() helper untuk DRY
 *
 * Query per chunk (200 transaksi):
 *   SEBELUM: 1 + 2 + 200 (create) + N/500 = ~205 queries
 *   SESUDAH: 1 + 2 + 1 (bulk insert) + 1 (fetch ids) + N/500 = ~7 queries
 */
class UploadChunkProcessor
{
    private const CHUNK_SIZE = 200;

    public function process(array $transactions, int $idBatchUpload): array
    {
        $totalSuccess = 0;
        $totalFailed  = 0;
        $allErrors    = [];

        foreach (array_chunk($transactions, self::CHUNK_SIZE) as $chunkIndex => $chunk) {
            try {
                $result        = $this->processChunk($chunk, $idBatchUpload);
                $totalSuccess += $result['success'];
                $totalFailed  += $result['failed'];
                if (!empty($result['errors'])) {
                    $allErrors = array_merge($allErrors, $result['errors']);
                }
            } catch (\Throwable $e) {
                $totalFailed += count($chunk);
                Log::error('Chunk gagal total', [
                    'chunk_index'     => $chunkIndex,
                    'chunk_size'      => count($chunk),
                    'id_batch_upload' => $idBatchUpload,
                    'error'           => $e->getMessage(),
                ]);
                foreach ($chunk as $t) {
                    $allErrors[] = "Pesanan {$t['header']['order_id']}: Chunk gagal diproses.";
                }
            }
        }

        return ['success' => $totalSuccess, 'failed' => $totalFailed, 'errors' => $allErrors];
    }

    /**
     * Dipakai oleh ProcessUploadJob saat parseChunked() —
     * transaksi sudah dalam batch kecil dari parser, langsung proses tanpa re-chunk
     */
    public function processChunkDirect(array $transactions, int $idBatchUpload): array
    {
        try {
            return $this->processChunk($transactions, $idBatchUpload);
        } catch (\Throwable $e) {
            Log::error('processChunkDirect gagal total', [
                'id_batch_upload' => $idBatchUpload,
                'error'           => $e->getMessage(),
            ]);
            return [
                'success' => 0,
                'failed'  => count($transactions),
                'errors'  => array_map(
                    fn($t) => "Pesanan {$t['header']['order_id']}: Chunk gagal diproses.",
                    $transactions
                ),
            ];
        }
    }

    // -------------------------------------------------------------------------

    private function processChunk(array $chunk, int $idBatchUpload): array
    {
        $success         = 0;
        $failed          = 0;
        $errors          = [];
        $detailsToInsert = [];

        $idPerusahaan = $chunk[0]['header']['id_perusahaan'] ?? null;

        DB::beginTransaction();

        try {
            // ── STEP 1: Bulk-fetch transaksi yang sudah ada ──────────────────
            $orderIds       = array_map(fn($t) => $t['header']['order_id'], $chunk);
            $existingOrders = $this->getExistingOrders($orderIds, $idPerusahaan);

            // ── STEP 2: Bulk-resolve semua SKU ───────────────────────────────
            $produkBySkuId = $this->resolveProduks($this->collectSkus($chunk));

            // ── STEP 3: Pisahkan baru vs existing ────────────────────────────
            $toInsert = [];
            $toUpdate = [];

            foreach ($chunk as $transaction) {
                $header = $transaction['header'];
                $mapKey = $header['id_perusahaan'] . '|' . $header['order_id'] . '|' . $header['id_marketplace'];

                if (isset($existingOrders[$mapKey])) {
                    $toUpdate[] = [
                        'model'  => $existingOrders[$mapKey],
                        'header' => $header,
                        'items'  => $transaction['items'],
                    ];
                } else {
                    $toInsert[] = $transaction;
                }
            }

            // ── STEP 4: Bulk insert transaksi BARU (1 query) ─────────────────
            if (!empty($toInsert)) {
                $now  = now();
                $rows = array_map(fn($t) => array_merge($t['header'], [
                    'id_batch_upload' => $idBatchUpload,
                    'dibuat_pada'     => $now,
                    'diperbarui_pada' => $now,
                ]), $toInsert);

                PenjualanTransaksi::insert($rows);

                // Ambil ID transaksi yang baru diinsert (1 query)
                $insertedIds = PenjualanTransaksi::where('id_perusahaan', $idPerusahaan)
                    ->where('id_batch_upload', $idBatchUpload)
                    ->whereIn('order_id', array_map(fn($t) => $t['header']['order_id'], $toInsert))
                    ->pluck('id_transaksi', 'order_id');

                foreach ($toInsert as $transaction) {
                    $header      = $transaction['header'];
                    $idTransaksi = $insertedIds[$header['order_id']] ?? null;

                    if (!$idTransaksi) {
                        $failed++;
                        $errors[] = "Pesanan {$header['order_id']}: Gagal mendapatkan ID transaksi.";
                        continue;
                    }

                    foreach ($transaction['items'] as $item) {
                        $skuKey            = $header['id_perusahaan'] . '|' . ($item['sku'] ?? '');
                        $detailsToInsert[] = $this->buildDetail($idTransaksi, $item, $produkBySkuId[$skuKey] ?? null);
                    }

                    $success++;
                }
            }

            // ── STEP 5: Update transaksi EXISTING ────────────────────────────
            foreach ($toUpdate as $entry) {
                try {
                    $entry['model']->fill(array_merge($entry['header'], ['id_batch_upload' => $idBatchUpload]));
                    $entry['model']->save();
                    $idTransaksi = $entry['model']->id_transaksi;

                    foreach ($entry['items'] as $item) {
                        $skuKey            = $entry['header']['id_perusahaan'] . '|' . ($item['sku'] ?? '');
                        $detailsToInsert[] = $this->buildDetail($idTransaksi, $item, $produkBySkuId[$skuKey] ?? null);
                    }

                    $success++;

                } catch (\Throwable $e) {
                    $failed++;
                    $errors[] = "Pesanan {$entry['header']['order_id']}: " . $this->friendlyError($e);
                    Log::warning('Transaksi gagal dalam chunk', [
                        'order_id' => $entry['header']['order_id'],
                        'error'    => $e->getMessage(),
                    ]);
                }
            }

            // ── STEP 6: Batch insert semua detail sekaligus ──────────────────
            if (!empty($detailsToInsert)) {
                foreach (array_chunk($detailsToInsert, 500) as $detailChunk) {
                    PenjualanTransaksiDetail::insert($detailChunk);
                }
            }

            DB::commit();

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return compact('success', 'failed', 'errors');
    }

    // -------------------------------------------------------------------------

    private function buildDetail(int $idTransaksi, array $item, ?int $idProduk): array
    {
        return [
            'id_transaksi' => $idTransaksi,
            'id_produk'    => $idProduk,
            'sku'          => $item['sku'] ?? null,
            'nama_produk'  => $item['nama_produk'] ?? null,
            'variasi'      => $item['variasi'] ?? null,
            'quantity'     => $item['quantity'],
            'harga_satuan' => $item['harga_satuan'],
            'subtotal'     => $item['subtotal'],
            'dibuat_pada'  => now(),
        ];
    }

    private function getExistingOrders(array $orderIds, ?int $idPerusahaan = null): array
    {
        if (empty($orderIds)) return [];

        $query = PenjualanTransaksi::whereIn('order_id', array_unique($orderIds));

        if ($idPerusahaan) {
            $query->where('id_perusahaan', $idPerusahaan);
        }

        $map = [];
        foreach ($query->get() as $transaksi) {
            $key       = $transaksi->id_perusahaan . '|' . $transaksi->order_id . '|' . $transaksi->id_marketplace;
            $map[$key] = $transaksi;
        }

        return $map;
    }

    private function collectSkus(array $chunk): array
    {
        $skus = [];

        foreach ($chunk as $transaction) {
            $idPerusahaan = $transaction['header']['id_perusahaan'];
            foreach ($transaction['items'] as $item) {
                $sku = $item['sku'] ?? null;
                if ($sku) {
                    $key = $idPerusahaan . '|' . $sku;
                    if (!isset($skus[$key])) {
                        $skus[$key] = [
                            'id_perusahaan' => $idPerusahaan,
                            'sku'           => $sku,
                            'nama_produk'   => $item['nama_produk'] ?? null,
                            'harga_dasar'   => $item['harga_satuan'] ?? 0,
                        ];
                    }
                }
            }
        }

        return array_values($skus);
    }

    private function resolveProduks(array $skus): array
    {
        if (empty($skus)) return [];

        $allSkuValues    = array_column($skus, 'sku');
        $allIdPerusahaan = array_unique(array_column($skus, 'id_perusahaan'));

        $map = [];
        foreach (
            Produk::whereIn('id_perusahaan', $allIdPerusahaan)
                ->whereIn('sku', $allSkuValues)
                ->get(['id_produk', 'id_perusahaan', 'sku']) as $produk
        ) {
            $map[$produk->id_perusahaan . '|' . $produk->sku] = $produk->id_produk;
        }

        $newProduks = [];
        foreach ($skus as $skuData) {
            $key = $skuData['id_perusahaan'] . '|' . $skuData['sku'];
            if (!isset($map[$key])) {
                $newProduks[] = [
                    'id_perusahaan'  => $skuData['id_perusahaan'],
                    'sku'            => $skuData['sku'],
                    'nama_produk'    => $skuData['nama_produk'],
                    'harga_dasar'    => $skuData['harga_dasar'],
                    'dibuat_pada'    => now(),
                    'diperbarui_pada'=> now(),
                ];
            }
        }

        if (!empty($newProduks)) {
            Produk::insertOrIgnore($newProduks);

            foreach (
                Produk::whereIn('id_perusahaan', $allIdPerusahaan)
                    ->whereIn('sku', array_column($newProduks, 'sku'))
                    ->get(['id_produk', 'id_perusahaan', 'sku']) as $produk
            ) {
                $map[$produk->id_perusahaan . '|' . $produk->sku] = $produk->id_produk;
            }
        }

        return $map;
    }

    private function friendlyError(\Throwable $e): string
    {
        $msg = $e->getMessage();

        if (str_contains($msg, 'Quantity harus lebih besar dari 0')) {
            return 'Jumlah produk tidak valid (harus lebih dari 0)';
        }
        if (str_contains($msg, 'Total pesanan harus lebih besar dari 0')) {
            return 'Total pesanan tidak valid (harus lebih dari 0)';
        }
        if (str_contains($msg, 'SQLSTATE')) {
            return 'Gagal diproses. Silakan hubungi administrator.';
        }

        return 'Gagal diproses. Silakan hubungi administrator.';
    }
}