<?php
// app/Jobs/ProcessUploadJob.php

namespace App\Jobs;

use App\Models\LogUpload;
use App\Models\Marketplace;
use App\Services\Parser\GenericParser;
use App\Services\Parser\ShopeeParser;
use App\Services\Parser\TokopediaParser;
use App\Services\Parser\LazadaParser;
use App\Services\UploadChunkProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Jumlah maksimal retry jika job gagal
     */
    public int $tries = 3;

    /**
     * Timeout per job (detik) — 10 menit cukup untuk 15.000 baris
     */
    public int $timeout = 600;

    /**
     * Backoff antar retry (detik)
     */
    public array $backoff = [30, 60, 120];

    public function __construct(
        private readonly int    $idLogUpload,
        private readonly int    $idPerusahaan,
        private readonly int    $idMarketplace,
        private readonly bool   $useTemplate,
        private readonly string $storedFilePath,
        private readonly string $originalFilename,
        private readonly int    $idPengguna,        // ← untuk trigger audit
    ) {}

    public function handle(UploadChunkProcessor $processor): void
    {
        $logUpload = LogUpload::findOrFail($this->idLogUpload);

        try {
            // Set @current_user_id untuk trigger trg_audit_penjualan_insert/update
            // Queue worker tidak punya session HTTP, jadi harus di-set manual
            \Illuminate\Support\Facades\DB::statement(
                'SET @current_user_id = ?', [$this->idPengguna]
            );

            // Ambil file dari storage → buat SplFileInfo sementara
            $absolutePath = Storage::disk('public')->path($this->storedFilePath);

            if (!file_exists($absolutePath)) {
                throw new \RuntimeException("File tidak ditemukan: {$absolutePath}");
            }

            // Buat objek file-like agar parser tetap bisa dipakai
            $splFile = new \SplFileInfo($absolutePath);

            // Pilih parser
            $parser = $this->resolveParser($splFile);

            if (!$this->useTemplate && !$parser->validate()) {
                throw new \RuntimeException('Format file tidak sesuai dengan ' . $parser->getMarketplaceCode());
            }

            // Parse + proses per chunk — tidak load semua baris ke RAM
            $totalSuccess = 0;
            $totalFailed  = 0;
            $allErrors    = [];
            $allSkipped   = [];
            $idBatchUpload = $this->idLogUpload; // ← extract dulu, $this tidak bisa masuk use()

            $summary = $parser->parseChunked(function (array $transactions, array $skipped) use (
                $processor, $idBatchUpload, &$totalSuccess, &$totalFailed, &$allErrors, &$allSkipped
            ) {
                $result = $processor->processChunkDirect($transactions, $idBatchUpload);

                $totalSuccess += $result['success'];
                $totalFailed  += $result['failed'];
                
                $allErrors     = array_merge($allErrors, $result['errors']);
                $allSkipped    = array_merge($allSkipped, $skipped);
            });

            // Update log → selesai
            $logUpload->update([
                'total_baris'   => $summary['total_rows'],
                'baris_sukses'  => $totalSuccess,
                'baris_gagal'   => $totalFailed,
                'baris_dilewati' => $summary['total_skipped'],
                'status_upload' => 'selesai',
                'pesan_error'   => !empty($allErrors)
                    ? implode("\n", array_slice($allErrors, 0, 10))
                    : null,
            ]);

            Log::info('ProcessUploadJob selesai', [
                'log_id'  => $this->idLogUpload,
                'success' => $totalSuccess,
                'failed'  => $totalFailed,
            ]);

        } catch (\Throwable $e) {
            Log::error('ProcessUploadJob gagal', [
                'log_id' => $this->idLogUpload,
                'error'  => $e->getMessage(),
            ]);

            $logUpload->update([
                'status_upload' => 'gagal',
                'pesan_error'   => $e->getMessage(),
            ]);

            // Re-throw agar Laravel Queue tahu job ini gagal (untuk retry)
            throw $e;
        }
    }

    // -------------------------------------------------------------------------

    private function resolveParser(\SplFileInfo $splFile): mixed
    {
        if ($this->useTemplate) {
            return new GenericParser($splFile, $this->idPerusahaan, $this->idMarketplace);
        }

        $marketplace = Marketplace::findOrFail($this->idMarketplace);

        $map = [
            'SHOPEE'    => ShopeeParser::class,
            'TOKOPEDIA' => TokopediaParser::class,
            'LAZADA'    => LazadaParser::class,
        ];

        $parserClass = $map[$marketplace->kode_marketplace] ?? null;

        if (!$parserClass) {
            throw new \RuntimeException(
                'Parser untuk marketplace ini belum tersedia. Gunakan template SIAPRIZ.'
            );
        }

        return new $parserClass($splFile, $this->idPerusahaan, $this->idMarketplace);
    }
}