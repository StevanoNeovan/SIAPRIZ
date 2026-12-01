<!-- resources/views/dashboard.blade.php -->
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Filter Periode & Download Button -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" action="{{ route('dashboard') }}" id="filterForm" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-[200px]">
                <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Mulai</label>
                <input 
                    type="date" 
                    id="tanggal_mulai" 
                    name="tanggal_mulai" 
                    value="{{ request('tanggal_mulai', $periode['mulai']) }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>
            <div class="flex-1 min-w-[200px]">
                <label for="tanggal_akhir" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Akhir</label>
                <input 
                    type="date" 
                    id="tanggal_akhir" 
                    name="tanggal_akhir" 
                    value="{{ request('tanggal_akhir', $periode['akhir']) }}"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>
            <div class="flex gap-2">
                <button 
                    type="submit" 
                    class="px-6 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    Filter
                </button>
                <button 
                    type="button"
                    onclick="downloadReport()"
                    class="px-6 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 flex items-center gap-2"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Download Laporan
                </button>
            </div>
        </form>
    </div>

    <!-- Empty State Banner (hanya muncul jika belum ada data) -->
    @if(($summary['total_order'] ?? 0) == 0)
        <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-6 flex flex-col sm:flex-row items-center gap-4">
            <div class="flex-shrink-0 bg-indigo-100 rounded-full p-4">
                <svg class="w-8 h-8 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div class="flex-1 text-center sm:text-left">
                <h3 class="text-base font-semibold text-indigo-900">Selamat datang di SIAPRIZ! 👋</h3>
                <p class="mt-1 text-sm text-indigo-700">
                    Belum ada data penjualan yang tersedia. Mulai dengan mengupload laporan penjualan dari marketplace Anda
                    untuk melihat dashboard analitik yang lengkap.
                </p>
            </div>
            @if(auth()->user()->isAdministrator())
                <a href="{{ route('penjualan.upload') }}"
                    class="flex-shrink-0 inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    Upload Data Sekarang
                </a>
            @endif
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Order</p>
                    <p class="text-2xl font-bold text-gray-900 mt-2">{{ number_format($summary['total_order']) }}</p>
                </div>
                <div class="bg-blue-100 rounded-full p-3">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Pendapatan</p>
                    <p class="text-2xl font-bold text-gray-900 mt-2">Rp {{ $summary['total_pendapatan'] }}</p>
                </div>
                <div class="bg-green-100 rounded-full p-3">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Item Terjual</p>
                    <p class="text-2xl font-bold text-gray-900 mt-2">{{ number_format($summary['total_item']) }}</p>
                </div>
                <div class="bg-yellow-100 rounded-full p-3">
                    <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Rata-rata Order</p>
                    <p class="text-2xl font-bold text-gray-900 mt-2">Rp {{ $summary['rata_rata_order'] }}</p>
                </div>
                <div class="bg-purple-100 rounded-full p-3">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Sales Trend Chart -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Tren Penjualan Harian</h3>
            <div class="relative h-64">
                <canvas id="salesTrendChart"></canvas>
            </div>
        </div>

        <!-- Marketplace Performance Chart -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                Performa Per Marketplace
            </h3>
            <div class="relative h-64">
                <canvas id="marketplaceChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Requirement 1: Kinerja Penjualan Per Marketplace (Detail Table) -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">
                Detail Kinerja Per Marketplace
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Marketplace</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Order</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Item Terjual</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pendapatan Kotor</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($marketplace as $mp)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $mp['nama'] }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($mp['total_order']) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($mp['item_terjual']) }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-600">{{ $mp['pendapatan_formatted'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data marketplace</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Requirement 3: Top Products (Kinerja Total Per Produk) dengan Pagination -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">
                    Produk Terlaris - Total Semua Marketplace
                </h3>
                <p class="text-sm text-gray-500 mt-1" id="topProductsInfo"></p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ranking</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Produk</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Terjual</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pendapatan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Transaksi</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody id="topProductsTableBody" class="bg-white divide-y divide-gray-200">
                    {{-- Diisi oleh JavaScript --}}
                </tbody>
            </table>
        </div>
        <!-- Pagination Top Products -->
        <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-500" id="topProductsPaginationInfo"></div>
            <div id="topProductsPagination" class="flex items-center gap-1"></div>
        </div>
    </div>

    <!-- Requirement 2: Kinerja Produk Per Marketplace dengan Pagination -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">
                Kinerja Produk Per Marketplace
            </h3>
            <p class="text-sm text-gray-600 mt-1">Detail penjualan produk di setiap marketplace</p>
        </div>
        <div class="p-6" id="productPerMarketplaceContainer">
            {{-- Diisi oleh JavaScript --}}
        </div>
    </div>
</div>

<!-- Modal Detail Transaksi Produk -->
<div id="productDetailModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center pb-3 border-b">
            <h3 class="text-lg font-semibold text-gray-900" id="modalProductName">Detail Transaksi Produk</h3>
            <button onclick="closeProductDetail()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="mt-4">
            <div id="modalLoading" class="text-center py-8">
                <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
                <p class="mt-2 text-gray-600">Memuat data...</p>
            </div>
            <div id="modalContent" class="hidden overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Customer</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alamat</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Marketplace</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Qty</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Harga</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pembayaran</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Variasi</th>
                        </tr>
                    </thead>
                    <tbody id="modalTableBody" class="bg-white divide-y divide-gray-200">
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
    /* =====================================================
       DATA FROM BLADE (PHP → JS)
    ====================================================== */
    const topProductsRaw   = @json($top_products);
    const productPerMpRaw  = @json($product_per_marketplace);
    const salesData        = @json($chart_data);
    const marketplaceData  = @json($marketplace_chart_data);

    /* =====================================================
       PAGINATION — Event Delegation (fix: no callback serialization)
       Semua tombol pakai data-table + data-page attribute.
       Satu listener di document menangani semua klik.
    ====================================================== */
    const ROWS_PER_PAGE = 10;

    // Registry: { tableKey: renderFn }
    // renderFn(page) akan dipanggil saat tombol diklik
    const paginationRegistry = {};

    /** Daftarkan tabel ke registry */
    function registerTable(tableKey, renderFn) {
        paginationRegistry[tableKey] = renderFn;
    }

    // Satu global listener — tangkap semua klik tombol pagination
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-pagination-btn]');
        if (!btn || btn.disabled) return;

        const tableKey = btn.dataset.table;
        const page     = parseInt(btn.dataset.page, 10);

        if (paginationRegistry[tableKey]) {
            paginationRegistry[tableKey](page);
        }
    });

    /**
     * Render pagination controls.
     * Tombol memakai data-table & data-page — tidak ada onclick string.
     */
    function renderPagination(containerId, infoId, tableKey, currentPage, totalItems) {
        const totalPages = Math.ceil(totalItems / ROWS_PER_PAGE);
        const container  = document.getElementById(containerId);
        const infoEl     = document.getElementById(infoId);

        // Info teks
        if (infoEl) {
            const from = Math.min((currentPage - 1) * ROWS_PER_PAGE + 1, totalItems);
            const to   = Math.min(currentPage * ROWS_PER_PAGE, totalItems);
            infoEl.textContent = totalItems > 0
                ? `Menampilkan ${from}–${to} dari ${totalItems} produk`
                : 'Tidak ada data';
        }

        if (!container || totalPages <= 1) {
            if (container) container.innerHTML = '';
            return;
        }

        // Range nomor halaman (maks 5 di tengah)
        let startPage = Math.max(1, currentPage - 2);
        let endPage   = Math.min(totalPages, startPage + 4);
        if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);

        const prevDisabled = currentPage === 1;
        const nextDisabled = currentPage === totalPages;

        let html = '';

        // Tombol Previous
        html += `
            <button data-pagination-btn data-table="${tableKey}" data-page="${currentPage - 1}"
                ${prevDisabled ? 'disabled' : ''}
                class="flex items-center gap-1 px-3 py-1.5 text-sm font-medium rounded-md border
                       ${prevDisabled ? 'text-gray-300 border-gray-200 cursor-not-allowed' : 'text-gray-600 border-gray-300 hover:bg-gray-50 cursor-pointer'}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Sebelumnya
            </button>`;

        // Ellipsis kiri
        if (startPage > 1) {
            html += pageBtn(tableKey, 1, currentPage);
            if (startPage > 2) html += `<span class="px-2 py-1.5 text-gray-400 text-sm">...</span>`;
        }

        // Nomor halaman
        for (let p = startPage; p <= endPage; p++) {
            html += pageBtn(tableKey, p, currentPage);
        }

        // Ellipsis kanan
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) html += `<span class="px-2 py-1.5 text-gray-400 text-sm">...</span>`;
            html += pageBtn(tableKey, totalPages, currentPage);
        }

        // Tombol Next
        html += `
            <button data-pagination-btn data-table="${tableKey}" data-page="${currentPage + 1}"
                ${nextDisabled ? 'disabled' : ''}
                class="flex items-center gap-1 px-3 py-1.5 text-sm font-medium rounded-md border
                       ${nextDisabled ? 'text-gray-300 border-gray-200 cursor-not-allowed' : 'text-gray-600 border-gray-300 hover:bg-gray-50 cursor-pointer'}">
                Berikutnya
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </button>`;

        container.innerHTML = html;
    }

    /** Buat satu tombol nomor halaman */
    function pageBtn(tableKey, page, currentPage) {
        const isActive = page === currentPage;
        return `
            <button data-pagination-btn data-table="${tableKey}" data-page="${page}"
                class="w-9 h-9 flex items-center justify-center text-sm font-medium rounded-md border
                       ${isActive ? 'bg-indigo-600 text-white border-indigo-600' : 'text-gray-600 border-gray-300 hover:bg-gray-50 cursor-pointer'}">
                ${page}
            </button>`;
    }

    /* =====================================================
       TABEL 1: PRODUK TERLARIS (dengan pagination)
    ====================================================== */
    function renderTopProducts(page) {
        const start = (page - 1) * ROWS_PER_PAGE;
        const slice = topProductsRaw.slice(start, start + ROWS_PER_PAGE);
        const tbody = document.getElementById('topProductsTableBody');

        if (topProductsRaw.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada data produk</td>
                </tr>`;
        } else {
            tbody.innerHTML = slice.map((product, idx) => {
                const globalIndex = start + idx;

                let badgeClass = '';
                if (globalIndex === 0) badgeClass = 'bg-yellow-100 text-yellow-800';
                else if (globalIndex === 1) badgeClass = 'bg-gray-100 text-gray-800';
                else if (globalIndex === 2) badgeClass = 'bg-orange-100 text-orange-800';

                const rankBadge = globalIndex < 3
                    ? `<span class="inline-flex items-center justify-center w-8 h-8 rounded-full font-bold ${badgeClass}">${globalIndex + 1}</span>`
                    : `<span class="text-sm text-gray-900">${globalIndex + 1}</span>`;

                const pendapatan = Number(product.total_pendapatan ?? 0).toLocaleString('id-ID');
                const namaSafe   = (product.nama_produk ?? '').replace(/'/g, "\\'");

                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">${rankBadge}</td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">${product.nama_produk ?? '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${Number(product.total_terjual ?? 0).toLocaleString('id-ID')}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-600">Rp ${pendapatan}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${Number(product.jumlah_transaksi ?? 0).toLocaleString('id-ID')}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <button onclick="showProductDetail(${product.id_produk}, '${namaSafe}')"
                                class="text-indigo-600 hover:text-indigo-900 font-medium">Detail</button>
                        </td>
                    </tr>`;
            }).join('');
        }

        renderPagination('topProductsPagination', 'topProductsPaginationInfo', 'top-products', page, topProductsRaw.length);
    }

    // Daftarkan ke registry
    registerTable('top-products', renderTopProducts);

    /* =====================================================
       TABEL 2: PRODUK PER MARKETPLACE (dengan pagination per marketplace)
    ====================================================== */

    // State halaman per marketplace: { 'Shopee': 1, 'Tokopedia': 1, ... }
    const mpPages = {};

    function renderProductPerMarketplace() {
        const container = document.getElementById('productPerMarketplaceContainer');

        if (Object.keys(productPerMpRaw).length === 0) {
            container.innerHTML = `<p class="text-center text-sm text-gray-500 py-4">Belum ada data produk per marketplace</p>`;
            return;
        }

        // Render skeleton HTML untuk setiap marketplace
        let html = '';
        for (const [mpName, products] of Object.entries(productPerMpRaw)) {
            if (!mpPages[mpName]) mpPages[mpName] = 1;
            const id = safeId(mpName);

            html += `
                <div class="mb-8 last:mb-0" id="mp-section-${id}">
                    <h4 class="text-md font-semibold text-gray-800 mb-3 flex items-center">
                        <span class="bg-indigo-500 text-white px-3 py-1 rounded-md mr-2">${mpName}</span>
                        <span class="text-sm text-gray-400 font-normal">${products.length} produk</span>
                    </h4>
                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama Produk</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Total Terjual</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Pendapatan</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Order</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="mp-tbody-${id}" class="bg-white divide-y divide-gray-200"></tbody>
                        </table>
                    </div>
                    <!-- Pagination -->
                    <div class="mt-3 flex items-center justify-between">
                        <div class="text-sm text-gray-500" id="mp-info-${id}"></div>
                        <div id="mp-pagination-${id}" class="flex items-center gap-1"></div>
                    </div>
                </div>`;
        }

        container.innerHTML = html;

        // Register tiap marketplace & render halaman pertama
        for (const mpName of Object.keys(productPerMpRaw)) {
            const id       = safeId(mpName);
            const tableKey = `mp-${id}`;
            // Closure IIFE agar mpName tidak terbawa referensi loop
            registerTable(tableKey, ((name) => (p) => renderMpTable(name, p))(mpName));
            renderMpTable(mpName, 1);
        }
    }

    function renderMpTable(mpName, page) {
        mpPages[mpName] = page;
        const products = productPerMpRaw[mpName] ?? [];
        const start    = (page - 1) * ROWS_PER_PAGE;
        const slice    = products.slice(start, start + ROWS_PER_PAGE);
        const id       = safeId(mpName);
        const tableKey = `mp-${id}`;
        const tbody    = document.getElementById(`mp-tbody-${id}`);

        if (!tbody) return;

        tbody.innerHTML = slice.map(product => {
            const namaSafe = (product.nama_produk ?? '').replace(/'/g, "\\'");
            return `
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2 text-sm text-gray-900">${product.nama_produk ?? '-'}</td>
                    <td class="px-4 py-2 text-sm text-gray-900">${Number(product.total_terjual ?? 0).toLocaleString('id-ID')}</td>
                    <td class="px-4 py-2 text-sm text-green-600 font-medium">${product.total_pendapatan_formatted ?? '-'}</td>
                    <td class="px-4 py-2 text-sm text-gray-500">${Number(product.jumlah_order ?? 0).toLocaleString('id-ID')}</td>
                    <td class="px-4 py-2 text-sm">
                        <button onclick="showProductDetail(${product.id_produk}, '${namaSafe}')"
                            class="text-indigo-600 hover:text-indigo-900 font-medium">Detail</button>
                    </td>
                </tr>`;
        }).join('');

        renderPagination(`mp-pagination-${id}`, `mp-info-${id}`, tableKey, page, products.length);
    }

    /** Buat ID aman dari nama marketplace (hilangkan spasi/karakter khusus) */
    function safeId(name) {
        return name.replace(/[^a-zA-Z0-9]/g, '_');
    }

    /* =====================================================
       INISIALISASI TABEL
    ====================================================== */
    renderTopProducts(1);
    renderProductPerMarketplace();

    /* =====================================================
       DOWNLOAD REPORT
    ====================================================== */
    function downloadReport() {
        const tanggalMulai = document.getElementById('tanggal_mulai').value || '{{ $periode['mulai'] }}';
        const tanggalAkhir = document.getElementById('tanggal_akhir').value || '{{ $periode['akhir'] }}';
        window.location.href = `/dashboard/download-report?tanggal_mulai=${tanggalMulai}&tanggal_akhir=${tanggalAkhir}`;
    }

    /* =====================================================
       SALES TREND CHART
    ====================================================== */
    new Chart(document.getElementById('salesTrendChart'), {
        type: 'line',
        data: {
            labels: salesData.labels,
            datasets: [{
                label: 'Pendapatan Harian',
                data: salesData.pendapatan,
                borderColor: 'rgb(79, 70, 229)',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: true, position: 'top' },
                tooltip: {
                    callbacks: {
                        label:       (ctx) => 'Pendapatan: Rp ' + ctx.parsed.y.toLocaleString('id-ID'),
                        afterLabel:  (ctx) => 'Total Order: ' + salesData.total_order[ctx.dataIndex]
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (v) => 'Rp ' + v.toLocaleString('id-ID') }
                }
            }
        }
    });

    /* =====================================================
       MARKETPLACE CHART
    ====================================================== */
    new Chart(document.getElementById('marketplaceChart'), {
        type: 'bar',
        data: {
            labels: marketplaceData.labels,
            datasets: [{
                label: 'Pendapatan Kotor',
                data: marketplaceData.pendapatan,
                backgroundColor: marketplaceData.colors,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                tooltip: {
                    callbacks: {
                        label:      (ctx) => 'Pendapatan: Rp ' + ctx.parsed.y.toLocaleString('id-ID'),
                        afterLabel: (ctx) => 'Total Order: ' + marketplaceData.total_order[ctx.dataIndex]
                    }
                },
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (v) => 'Rp ' + v.toLocaleString('id-ID') }
                }
            }
        }
    });

    /* =====================================================
       PRODUCT DETAIL MODAL
    ====================================================== */
    function showProductDetail(productId, productName) {
        const modal     = document.getElementById('productDetailModal');
        const modalTitle = document.getElementById('modalProductName');
        const loading   = document.getElementById('modalLoading');
        const content   = document.getElementById('modalContent');
        const tableBody = document.getElementById('modalTableBody');

        modal.classList.remove('hidden');
        modalTitle.textContent = `Detail Transaksi: ${productName}`;

        loading.classList.remove('hidden');
        content.classList.add('hidden');

        const tanggalMulai = document.getElementById('tanggal_mulai').value || '{{ $periode['mulai'] }}';
        const tanggalAkhir = document.getElementById('tanggal_akhir').value || '{{ $periode['akhir'] }}';

        fetch(`/dashboard/product/${productId}/details?tanggal_mulai=${tanggalMulai}&tanggal_akhir=${tanggalAkhir}`)
            .then(r => r.json())
            .then(data => {
                loading.classList.add('hidden');
                content.classList.remove('hidden');

                if (data.success && data.data.length > 0) {
                    tableBody.innerHTML = data.data.map(tx => `
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-900">${tx.order_id}</td>
                            <td class="px-4 py-3 text-sm text-gray-900">${tx.nama_customer}</td>
                            <td class="px-4 py-3 text-sm text-gray-900">${tx.kota_customer}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">${tx.tanggal_order}</td>
                            <td class="px-4 py-3 text-sm text-gray-900">${tx.marketplace}</td>
                            <td class="px-4 py-3 text-sm text-gray-900">${tx.quantity}</td>
                            <td class="px-4 py-3 text-sm text-gray-900">${tx.harga_satuan}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-green-600">${tx.subtotal}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">${tx.variasi}</td>
                        </tr>`).join('');
                } else {
                    tableBody.innerHTML = `
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-gray-500">Tidak ada transaksi ditemukan</td>
                        </tr>`;
                }
            })
            .catch(() => {
                loading.classList.add('hidden');
                content.classList.remove('hidden');
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-red-500">Terjadi kesalahan saat memuat data</td>
                    </tr>`;
            });
    }

    function closeProductDetail() {
        document.getElementById('productDetailModal').classList.add('hidden');
    }

    document.getElementById('productDetailModal').addEventListener('click', function (e) {
        if (e.target === this) closeProductDetail();
    });
</script>
@endsection