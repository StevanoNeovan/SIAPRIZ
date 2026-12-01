<?php
// app/Http/Controllers/UploadPenjualanController.php
// REFACTORED: handle async queue response + status polling endpoint

namespace App\Http\Controllers;

use App\Http\Requests\UploadPenjualanRequest;
use App\Services\UploadService;
use App\Services\TemplateService;
use App\Models\Marketplace;
use App\Models\LogUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadPenjualanController extends Controller
{
    public function __construct(
        protected UploadService   $uploadService,
        protected TemplateService $templateService,
    ) {}

    /**
     * Show upload form
     */
    public function index()
    {
        $marketplaces = Marketplace::getAllActive();
        $history      = $this->uploadService->getUploadHistory(
            auth()->user()->id_perusahaan,
            10
        );

        return view('penjualan.upload', [
            'marketplaces' => $marketplaces,
            'history'      => $history,
        ]);
    }

    /**
     * Download template Excel
     */
    public function downloadTemplate()
    {
        $filepath = $this->templateService->generateTemplate();

        return response()->download($filepath)->deleteFileAfterSend(true);
    }

    /**
     * Process file upload → dispatch ke queue
     */
    public function store(UploadPenjualanRequest $request)
    {
        if (!$request->id_marketplace) {
            return redirect()
                ->route('penjualan.upload')
                ->with('error', 'Silakan pilih marketplace terlebih dahulu.');
        }

        $useTemplate = $request->input('upload_type', 'template') === 'template';

        $result = $this->uploadService->processUpload(
            file:           $request->file('file'),
            idPerusahaan:   auth()->user()->id_perusahaan,
            idPengguna:     auth()->user()->id_pengguna,
            idMarketplace:  (int) $request->input('id_marketplace'),
            useTemplate:    $useTemplate,
        );

        if (!$result['success']) {
            return redirect()
                ->route('penjualan.upload')
                ->with('error', $result['error']);
        }

        // Simpan log_id ke session permanen agar toast polling tetap muncul
        // meski user navigasi ke halaman lain lalu balik ke halaman upload
        session(['active_upload_log_id' => $result['log_id']]);

        return redirect()
            ->route('penjualan.upload')
            ->with('success', $result['message']);
    }

    /**
     * Polling endpoint: cek status upload (JSON)
     * Route: GET /penjualan/upload/{id}/status
     */
    public function status(int $id)
    {
        $status = $this->uploadService->getUploadStatus(
            idLogUpload:  $id,
            idPerusahaan: auth()->user()->id_perusahaan,
        );

        if (!$status['found']) {
            return response()->json(['error' => 'Log tidak ditemukan'], 404);
        }

        // Hapus session saat job sudah selesai atau gagal
        // agar toast tidak muncul lagi saat user refresh berikutnya
        if (in_array($status['status'], ['selesai', 'gagal'])) {
            session()->forget('active_upload_log_id');
        }

        return response()->json($status);
    }

    /**
     * Show upload history detail
     */
    public function show(int $id)
    {
        $log = LogUpload::with(['marketplace', 'pengguna', 'transaksi'])
            ->where('id_perusahaan', auth()->user()->id_perusahaan)
            ->findOrFail($id);

        return view('penjualan.upload-detail', [
            'log' => $log,
        ]);
    }

    /**
     * Download uploaded file
     */
    public function downloadFile(int $id)
    {
        $log = LogUpload::where('id_perusahaan', auth()->user()->id_perusahaan)
            ->findOrFail($id);

        if (!$log->hasFile()) {
            return redirect()
                ->route('penjualan.upload')
                ->with('error', 'File tidak ditemukan.');
        }

        return Storage::disk('public')->download($log->file_path, $log->nama_file);
    }

    /**
     * Delete upload log + semua transaksi terkait
     * Route: DELETE /penjualan/upload/{id}
     */
    public function destroy(int $id)
    {
        $log = LogUpload::where('id_perusahaan', auth()->user()->id_perusahaan)
            ->findOrFail($id);

        // Tolak hapus jika masih dalam antrian/proses
        if (in_array($log->status_upload, ['antrian', 'proses'])) {
            return redirect()
                ->route('penjualan.upload')
                ->with('error', 'Upload masih diproses, tidak dapat dihapus sekarang.');
        }

        if ($log->hasFile()) {
            Storage::disk('public')->delete($log->file_path);
        }

        \App\Models\PenjualanTransaksi::where('id_batch_upload', $id)->delete();
        $log->delete();

        return redirect()
            ->route('penjualan.upload')
            ->with('success', 'Upload beserta data transaksinya berhasil dihapus.');
    }

    public function clearSession()
    {
        session()->forget('active_upload_log_id');
        return response()->json(['ok' => true]);
    }
}