<!-- resources/views/penjualan/upload.blade.php -->
@extends('layouts.app')

@section('title', 'Upload Penjualan')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Upload Data Penjualan</h2>
            <p class="mt-1 text-sm text-gray-600">
                Upload menggunakan template atau langsung dari Excel marketplace
            </p>
        </div>
        
        <!-- Download Template Button -->
        <a href="{{ route('penjualan.template') }}" 
           class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Download Template Excel
        </a>
    </div>

    <!-- Upload Form -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-5 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Upload File</h3>
        </div>
        
        <form action="{{ route('penjualan.upload.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf
            
            <!-- Upload Type Selection -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-3">
                    Tipe Upload <span class="text-red-500">*</span>
                </label>
                <div class="space-y-3">
                    <label id="label-template"
                          class="flex items-start p-4 border-2 border-indigo-500 bg-indigo-50 rounded-lg cursor-pointer transition">
                        <input type="radio" name="upload_type" value="template" class="mt-1" checked>
                        <div class="ml-3">
                            <div class="font-medium text-gray-900">Template SIAPRIZ (Recommended)</div>
                            <div class="text-sm text-gray-600">Upload menggunakan template Excel yang sudah disediakan. Format konsisten untuk semua marketplace.</div>
                        </div>
                    </label>
                    
                    <label id="label-direct"
                        class="flex items-start p-4 border-2 border-gray-300 rounded-lg cursor-pointer transition">
                        <input type="radio" name="upload_type" value="direct" class="mt-1">
                        <div class="ml-3">
                            <div class="font-medium text-gray-900">Excel Langsung dari Marketplace</div>
                            <div class="text-sm text-gray-600">Upload file Excel langsung dari Shopee, Tokopedia, atau Lazada (format asli marketplace).</div>
                        </div>
                    </label>
                </div>
            </div>
            
            <!-- Marketplace Selection -->
            <div>
                <label for="id_marketplace" class="block text-sm font-medium text-gray-700 mb-2">
                    Marketplace <span class="text-red-500">*</span>
                </label>
                <select name="id_marketplace" id="id_marketplace" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- Pilih Marketplace --</option>
                    @foreach($marketplaces as $marketplace)
                        <option value="{{ $marketplace->id_marketplace }}">{{ $marketplace->nama_marketplace }}</option>
                    @endforeach
                </select>
                @error('id_marketplace')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- File Upload -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    File Excel <span class="text-red-500">*</span>
                </label>

                <!-- Drop Zone -->
                <div id="drop-zone"
                     class="relative mt-1 flex flex-col items-center justify-center px-6 py-10 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer transition-all duration-200 hover:border-indigo-400 hover:bg-indigo-50 bg-gray-50"
                     onclick="document.getElementById('file').click()">

                    <!-- Icon -->
                    <div id="dz-icon" class="transition-transform duration-200">
                        <svg class="mx-auto h-14 w-14 text-gray-300" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>

                    <!-- Default state text -->
                    <div id="dz-default" class="mt-3 text-center">
                        <p class="text-sm font-medium text-indigo-600">Klik untuk pilih file</p>
                        <p class="text-sm text-gray-500 mt-1">atau drag & drop file ke sini</p>
                        <p class="text-xs text-gray-400 mt-2">XLSX, XLS — maksimal 10MB</p>
                    </div>

                    <!-- Selected state — hidden by default -->
                    <div id="dz-selected" class="hidden mt-3 text-center w-full">
                        <div class="flex items-center justify-center gap-3 bg-white border border-indigo-200 rounded-lg px-4 py-3 mx-auto max-w-sm shadow-sm">
                            <!-- File icon -->
                            <svg class="w-8 h-8 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <div class="text-left min-w-0">
                                <p id="dz-filename" class="text-sm font-semibold text-gray-800 truncate"></p>
                                <p id="dz-filesize" class="text-xs text-gray-500 mt-0.5"></p>
                            </div>
                            <!-- Checkmark -->
                            <svg class="w-5 h-5 text-green-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <p class="text-xs text-gray-400 mt-2">Klik untuk ganti file</p>
                    </div>

                    <input id="file" name="file" type="file" class="sr-only" accept=".xlsx,.xls" required>
                </div>

                @error('file')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Info Box -->
            <div id="info-template" class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded">
                <div class="flex">
                    <svg class="h-5 w-5 text-blue-400 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                    <div class="ml-3 text-sm text-blue-700">
                        <p class="font-semibold mb-2">Cara Upload dengan Template:</p>
                        <ol class="list-decimal ml-5 space-y-1">
                            <li>Klik tombol "Download Template Excel"</li>
                            <li>Buka file template, isi data sesuai instruksi</li>
                            <li>Pilih marketplace yang sesuai</li>
                            <li>Upload file yang sudah diisi</li>
                        </ol>
                    </div>
                </div>
            </div>
            
            <div id="info-direct" class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded hidden">
                <div class="flex">
                    <svg class="h-5 w-5 text-yellow-400 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <div class="ml-3 text-sm text-yellow-700">
                        <p class="font-semibold mb-2">Upload CSV Langsung:</p>
                        <ul class="list-disc ml-5 space-y-1">
                            <li>File harus format asli dari marketplace (jangan diubah)</li>
                            <li>Pastikan pilih marketplace yang sesuai</li>
                            <li>Format harus sesuai dengan yang didukung sistem</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition">
                    Upload & Proses
                </button>
            </div>
        </form>
    </div>

    <!-- Upload History -->
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-5 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Riwayat Upload</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">File</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Marketplace</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status Upload</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hasil</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($history as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $log->tanggal_upload->format('d M Y H:i') }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <div class="flex items-center">
                                    <span class="truncate max-w-xs">{{ $log->nama_file }}</span>
                                    @if($log->hasFile())
                                        <a href="{{ route('penjualan.download', $log->id_upload) }}" 
                                           class="ml-2 text-indigo-600 hover:text-indigo-900" 
                                           title="Download file">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $log->marketplace->nama_marketplace }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($log->status_upload === 'selesai')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Selesai
                                    </span>
                                @elseif($log->status_upload === 'antrian')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        Antrian
                                    </span>
                                @elseif($log->status_upload === 'proses')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        Proses
                                    </span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        Gagal
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div>Sukses: {{ $log->baris_sukses }}</div>
                                @if($log->baris_gagal > 0)
                                    <div class="text-red-600">Gagal: {{ $log->baris_gagal }}</div>
                                @endif
                                @if(($log->baris_dilewati ?? 0) > 0)
                                    <div class="text-yellow-600 text-xs">Dibatalkan: {{ $log->baris_dilewati }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                <a href="{{ route('penjualan.upload-detail', $log->id_upload) }}" 
                                   class="text-indigo-600 hover:text-indigo-900">
                                    Detail
                                </a>
                                
                                @if($log->canBeDeleted())
                                    <button 
                                        onclick="confirmDelete({{ $log->id_upload }}, '{{ $log->nama_file }}', {{ $log->getTransactionCount() }})"
                                        class="text-red-600 hover:text-red-900">
                                        Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                Belum ada riwayat upload
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <!-- Icon Warning -->
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            
            <div class="mt-2 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Hapus Upload?</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">
                        Anda akan menghapus upload:
                    </p>
                    <p class="text-sm font-semibold text-gray-900 mt-2" id="deleteFileName"></p>
                    <p class="text-sm text-red-600 font-medium mt-3" id="deleteImpact"></p>
                    <p class="text-xs text-gray-500 mt-2">
                        Data tidak akan benar-benar terhapus, hanya dinonaktifkan dari sistem.
                    </p>
                </div>
            </div>
            
            <div class="items-center px-4 py-3 flex gap-3">
                <button 
                    onclick="closeDeleteModal()"
                    class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 transition">
                    Batal
                </button>
                <form id="deleteForm" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button 
                        type="submit"
                        class="w-full px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // ===== Upload type UI toggle =====
    const uploadTypeRadios = document.querySelectorAll('input[name="upload_type"]');
    const labelTemplate = document.getElementById('label-template');
    const labelDirect = document.getElementById('label-direct');
    const infoTemplate = document.getElementById('info-template');
    const infoDirect = document.getElementById('info-direct');

    function setActiveLabel(type) {
        // reset
        [labelTemplate, labelDirect].forEach(label => {
            label.classList.remove('border-indigo-500', 'bg-indigo-50');
            label.classList.add('border-gray-300', 'bg-white');
        });

        // active
        if (type === 'template') {
            labelTemplate.classList.add('border-indigo-500', 'bg-indigo-50');
            labelTemplate.classList.remove('border-gray-300');
        } else {
            labelDirect.classList.add('border-indigo-500', 'bg-indigo-50');
            labelDirect.classList.remove('border-gray-300');
        }
    }

    uploadTypeRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            setActiveLabel(this.value);

            // reset file display
            const fileInput = document.getElementById('file');
            const fileNameEl = document.getElementById('file-name');
            fileInput.value = '';
            fileNameEl.classList.add('hidden');
            fileNameEl.textContent = '';

            // info box toggle
            if (this.value === 'template') {
                infoTemplate.classList.remove('hidden');
                infoDirect.classList.add('hidden');
            } else {
                infoTemplate.classList.add('hidden');
                infoDirect.classList.remove('hidden');
            }
        });
    });

    // ===== Drag & Drop + File Preview =====
    const fileInput   = document.getElementById('file');
    const dropZone    = document.getElementById('drop-zone');
    const dzDefault   = document.getElementById('dz-default');
    const dzSelected  = document.getElementById('dz-selected');
    const dzFilename  = document.getElementById('dz-filename');
    const dzFilesize  = document.getElementById('dz-filesize');
    const dzIcon      = document.getElementById('dz-icon');

    function formatBytes(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
        if (bytes >= 1024)    return (bytes / 1024).toFixed(0) + ' KB';
        return bytes + ' bytes';
    }

    function showFileSelected(file) {
        dzDefault.classList.add('hidden');
        dzSelected.classList.remove('hidden');
        dzFilename.textContent = file.name;
        dzFilesize.textContent = formatBytes(file.size);
        dropZone.classList.add('border-indigo-400', 'bg-indigo-50');
        dropZone.classList.remove('border-gray-300', 'bg-gray-50');
    }

    function resetDropZone() {
        dzDefault.classList.remove('hidden');
        dzSelected.classList.add('hidden');
        dropZone.classList.remove('border-indigo-400', 'bg-indigo-50');
        dropZone.classList.add('border-gray-300', 'bg-gray-50');
    }

    // File input change
    fileInput.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            showFileSelected(this.files[0]);
        }
    });

    // Drag over — highlight zone
    dropZone.addEventListener('dragover', function (e) {
        e.preventDefault();
        e.stopPropagation();
        this.classList.add('border-indigo-500', 'bg-indigo-100', 'scale-[1.01]');
    });

    // Drag leave — remove highlight
    dropZone.addEventListener('dragleave', function (e) {
        e.stopPropagation();
        this.classList.remove('border-indigo-500', 'bg-indigo-100', 'scale-[1.01]');
    });

    // Drop — assign file to input
    dropZone.addEventListener('drop', function (e) {
        e.preventDefault();
        e.stopPropagation();
        this.classList.remove('border-indigo-500', 'bg-indigo-100', 'scale-[1.01]');

        const files = e.dataTransfer.files;
        if (!files.length) return;

        const file = files[0];
        const allowed = ['.xlsx', '.xls'];
        const ext = '.' + file.name.split('.').pop().toLowerCase();

        if (!allowed.includes(ext)) {
            alert('Format tidak didukung. Gunakan XLSX atau XLS.');
            return;
        }

        // Assign ke input file
        const dt = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;

        showFileSelected(file);
    });

    // Reset saat upload type berubah (sudah ada di atas, tambahkan reset dropzone)
    uploadTypeRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            fileInput.value = '';
            resetDropZone();
        });
    });

    // ===== Delete Modal =====
    function confirmDelete(uploadId, fileName, transactionCount) {
        const modal = document.getElementById('deleteModal');
        const form = document.getElementById('deleteForm');
        const fileNameEl = document.getElementById('deleteFileName');
        const impactEl = document.getElementById('deleteImpact');
        
        // Set form action
        form.action = `/penjualan/upload/${uploadId}`;
        
        // Set file name
        fileNameEl.textContent = fileName;
        
        // Set impact message
        impactEl.textContent = `${transactionCount} transaksi akan dinonaktifkan dari dashboard`;
        
        // Show modal
        modal.classList.remove('hidden');
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }

    // Close modal when clicking outside
    document.getElementById('deleteModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeleteModal();
        }
    });

    // ===== Toast Notification =====
    function showToast(message, type = 'success') {
        const existing = document.getElementById('upload-toast');
        if (existing) existing.remove();

        const colors = {
            success: { bg: 'bg-green-600', icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>' },
            error:   { bg: 'bg-red-600',   icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>' },
            loading: { bg: 'bg-indigo-600', icon: '' },
        };

        const c = colors[type] || colors.success;

        const toast = document.createElement('div');
        toast.id = 'upload-toast';
        toast.className = `fixed bottom-6 right-6 z-50 flex items-center gap-3 px-5 py-4 rounded-xl shadow-2xl text-white text-sm font-medium ${c.bg} transition-all duration-300 opacity-0 translate-y-4`;

        if (type === 'loading') {
            toast.innerHTML = `
                <svg class="w-5 h-5 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                <span>${message}</span>`;
        } else {
            toast.innerHTML = `
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">${c.icon}</svg>
                <span>${message}</span>
                <button onclick="this.parentElement.remove()" class="ml-2 opacity-70 hover:opacity-100 text-lg leading-none">&times;</button>`;
        }

        document.body.appendChild(toast);

        // Animate in
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                toast.classList.remove('opacity-0', 'translate-y-4');
            });
        });

        // Auto dismiss setelah 6 detik (kecuali loading)
        if (type !== 'loading') {
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-y-4');
                setTimeout(() => toast.remove(), 300);
            }, 6000);
        }
    }

    // ===== Polling Status Upload =====
    const logId = {{ session('active_upload_log_id', 'null') }};

    function stopPolling(interval) {
        clearInterval(interval);
        // Clear session di server agar toast tidak muncul lagi
        fetch(`/penjualan/upload/clear-session`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
        }).catch(() => {});
    }

    function removeLoadingToast() {
        const t = document.getElementById('upload-toast');
        if (t) t.remove();
    }

    if (logId) {
        showToast('Sedang memproses upload...', 'loading');

        let failCount = 0;

        const interval = setInterval(async () => {
            try {
                const res = await fetch(`/penjualan/upload/${logId}/status`);

                // Log tidak ditemukan (sudah dihapus) — stop polling
                if (res.status === 404) {
                    stopPolling(interval);
                    removeLoadingToast();
                    return;
                }

                const data = await res.json();
                failCount  = 0; // reset error count kalau berhasil

                if (data.status === 'selesai') {
                    stopPolling(interval);
                    removeLoadingToast();

                    const sukses = data.baris_sukses ?? 0;
                    const gagal  = data.baris_gagal  ?? 0;

                    if (gagal > 0) {
                        showToast(`Upload selesai: ${sukses} berhasil, ${gagal} gagal diproses.`, 'error');
                    } else {
                        showToast(`Upload selesai! ${sukses} transaksi berhasil diproses.`, 'success');
                    }

                    setTimeout(() => location.reload(), 1500);

                } else if (data.status === 'gagal') {
                    stopPolling(interval);
                    removeLoadingToast();
                    showToast('Upload gagal diproses. Cek detail untuk informasi error.', 'error');
                    setTimeout(() => location.reload(), 2000);
                }
                // status 'antrian' atau 'proses' → lanjut polling

            } catch (e) {
                // Koneksi error — toleransi sampai 5x berturut-turut baru stop
                failCount++;
                if (failCount >= 5) {
                    stopPolling(interval);
                    removeLoadingToast();
                }
            }
        }, 4000);
    }
</script>

@endsection