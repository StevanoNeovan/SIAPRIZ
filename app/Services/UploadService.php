<?php
// app/Services/UploadService.php
// REFACTORED: dispatch ke queue, tidak lagi proses synchronous

namespace App\Services;

use App\Jobs\ProcessUploadJob;
use App\Models\LogUpload;
use App\Models\Marketplace;
use Illuminate\Support\Facades\Log;

class UploadService
{
    /**
     * Terima file, simpan, buat log, lalu dispatch ke queue.
     * HTTP request selesai dalam <1 detik — pemrosesan berjalan di background.
     */
    public function processUpload(
        $file,
        int  $idPerusahaan,
        int  $idPengguna,
        int  $idMarketplace,
        bool $useTemplate = true
    ): array {
        try {
            // 1. Simpan file ke storage
            $filename = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('uploads', $filename, 'public');

            // 2. Buat log upload dengan status 'antrian'
            $logUpload = LogUpload::create([
                'id_perusahaan'  => $idPerusahaan,
                'id_marketplace' => $idMarketplace,
                'id_pengguna'    => $idPengguna,
                'nama_file'      => $file->getClientOriginalName(),
                'file_path'      => $filePath,
                'ukuran_file'    => $file->getSize(),
                'status_upload'  => 'antrian',   // ← status baru: menunggu diproses worker
            ]);

            // 3. Dispatch job ke queue (proses di background)
            ProcessUploadJob::dispatch(
                idLogUpload:      $logUpload->id_upload,
                idPerusahaan:     $idPerusahaan,
                idMarketplace:    $idMarketplace,
                useTemplate:      $useTemplate,
                storedFilePath:   $filePath,
                originalFilename: $file->getClientOriginalName(),
                idPengguna:       $idPengguna,   // ← pass untuk trigger audit
            )->onQueue('uploads');

            Log::info('Upload di-queue', [
                'log_id'     => $logUpload->id_upload,
                'file'       => $file->getClientOriginalName(),
                'user'       => $idPengguna,
                'perusahaan' => $idPerusahaan,
            ]);

            return [
                'success'      => true,
                'queued'       => true,
                'log_id'       => $logUpload->id_upload,
                'total_orders' => null, // belum diketahui, proses di background
                'total_failed' => null,
                'errors'       => [],
                'message'      => 'File berhasil diunggah dan sedang diproses. Silakan cek status di riwayat upload.',
            ];

        } catch (\Throwable $e) {
            Log::error('Upload dispatch gagal', [
                'file'  => $file->getClientOriginalName(),
                'user'  => $idPengguna,
                'error' => $e->getMessage(),
            ]);

            if (isset($logUpload)) {
                $logUpload->update([
                    'status_upload' => 'gagal',
                    'pesan_error'   => $e->getMessage(),
                ]);
            }

            return [
                'success' => false,
                'queued'  => false,
                'error'   => 'Gagal mengunggah file: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Cek status upload log (untuk polling dari frontend)
     */
    public function getUploadStatus(int $idLogUpload, int $idPerusahaan): array
    {
        $log = LogUpload::where('id_upload', $idLogUpload)
            ->where('id_perusahaan', $idPerusahaan)
            ->first();

        if (!$log) {
            return ['found' => false];
        }

        return [
            'found'        => true,
            'status'       => $log->status_upload,   // antrian | proses | selesai | gagal
            'total_baris'  => $log->total_baris,
            'baris_sukses' => $log->baris_sukses,
            'baris_gagal'  => $log->baris_gagal,
            'pesan_error'  => $log->pesan_error,
        ];
    }

    /**
     * Get upload history
     */
    public function getUploadHistory(int $idPerusahaan, int $limit = 20)
    {
        return LogUpload::where('id_perusahaan', $idPerusahaan)
            ->with(['marketplace', 'pengguna'])
            ->orderBy('tanggal_upload', 'desc')
            ->limit($limit)
            ->get();
    }
}