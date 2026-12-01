@extends('layouts.app')

@section('title', 'Infografis')

@section('content')
<div class="space-y-6">


    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" action="{{ route('infografis.index') }}" class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Tanggal Mulai
                </label>
                <input type="date"
                       name="tanggal_mulai"
                       value="{{ request('tanggal_mulai', $periode['mulai']) }}"
                       class="w-full px-3 py-2 border rounded-md">
            </div>

            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Tanggal Akhir
                </label>
                <input type="date"
                       name="tanggal_akhir"
                       value="{{ request('tanggal_akhir', $periode['akhir']) }}"
                       class="w-full px-3 py-2 border rounded-md">
            </div>

            <button class="px-6 py-2 bg-indigo-600 text-white rounded-md">
                Filter
            </button>
        </form>
    </div>


    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            Grafis Perbandingan Kinerja Penjualan Per Marketplace
        </h3>

        <div class="relative h-72">
            <canvas id="marketplaceChart"></canvas>
        </div>
    </div>


    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-6">
            Kinerja Penjualan Total Per Produk Per Marketplace
        </h3>

        <div class="space-y-6" id="productPerMarketplaceContainer">
            {{-- Diisi oleh JavaScript --}}
        </div>
    </div>

</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>

const marketplaceData = @json($marketplace_chart_data);
const productPerMpRaw = @json($product_per_marketplace);


new Chart(document.getElementById('marketplaceChart'), {
    type: 'bar',
    data: {
        labels: marketplaceData.labels,
        datasets: [{
            label: 'Pendapatan',
            data: marketplaceData.pendapatan,
            backgroundColor: marketplaceData.colors,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => 'Pendapatan: Rp ' + ctx.parsed.y.toLocaleString('id-ID'),
                    afterLabel: ctx => 'Total Order: ' + marketplaceData.total_order[ctx.dataIndex]
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { callback: v => 'Rp ' + v.toLocaleString('id-ID') }
            }
        }
    }
});


const ROWS_PER_PAGE = 10;
const paginationRegistry = {};

function registerTable(tableKey, renderFn) {
    paginationRegistry[tableKey] = renderFn;
}


document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-pagination-btn]');
    if (!btn || btn.disabled) return;

    const tableKey = btn.dataset.table;
    const page     = parseInt(btn.dataset.page, 10);

    if (paginationRegistry[tableKey]) {
        paginationRegistry[tableKey](page);
    }
});

function renderPagination(containerId, infoId, tableKey, currentPage, totalItems) {
    const totalPages = Math.ceil(totalItems / ROWS_PER_PAGE);
    const container  = document.getElementById(containerId);
    const infoEl     = document.getElementById(infoId);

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

    let startPage = Math.max(1, currentPage - 2);
    let endPage   = Math.min(totalPages, startPage + 4);
    if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);

    const prevDisabled = currentPage === 1;
    const nextDisabled = currentPage === totalPages;

    let html = '';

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

    if (startPage > 1) {
        html += pageBtn(tableKey, 1, currentPage);
        if (startPage > 2) html += `<span class="px-2 py-1.5 text-gray-400 text-sm">...</span>`;
    }

    for (let p = startPage; p <= endPage; p++) {
        html += pageBtn(tableKey, p, currentPage);
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += `<span class="px-2 py-1.5 text-gray-400 text-sm">...</span>`;
        html += pageBtn(tableKey, totalPages, currentPage);
    }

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

function pageBtn(tableKey, page, currentPage) {
    const isActive = page === currentPage;
    return `
        <button data-pagination-btn data-table="${tableKey}" data-page="${page}"
            class="w-9 h-9 flex items-center justify-center text-sm font-medium rounded-md border
                   ${isActive ? 'bg-indigo-600 text-white border-indigo-600' : 'text-gray-600 border-gray-300 hover:bg-gray-50 cursor-pointer'}">
            ${page}
        </button>`;
}


const colorMap = {
    'Shopee':    { badge: 'bg-orange-500', bar: 'rgba(238, 77, 45, 0.80)',   border: 'rgba(238, 77, 45, 1)' },
    'Tokopedia': { badge: 'bg-green-600',  bar: 'rgba(3, 172, 14, 0.80)',    border: 'rgba(3, 172, 14, 1)' },
    'Lazada':    { badge: 'bg-blue-600',   bar: 'rgba(65, 105, 225, 0.80)',  border: 'rgba(65, 105, 225, 1)' },
    'Umum':      { badge: 'bg-gray-600',   bar: 'rgba(107, 114, 128, 0.80)', border: 'rgba(107, 114, 128, 1)' },
};

function getColors(mpName) {
    return colorMap[mpName] ?? {
        badge: 'bg-indigo-500',
        bar: 'rgba(99,102,241,0.80)',
        border: 'rgba(99,102,241,1)'
    };
}

function safeId(name) {
    return name.replace(/[^a-zA-Z0-9]/g, '_');
}


const chartInstances = {};
const mpPages = {};


function renderProductPerMarketplace() {
    const container = document.getElementById('productPerMarketplaceContainer');

    if (Object.keys(productPerMpRaw).length === 0) {
        container.innerHTML = `
            <p class="text-sm text-gray-500 text-center py-10">
                Tidak ada data produk per marketplace
            </p>`;
        return;
    }

    let html = '';
    for (const [mpName, products] of Object.entries(productPerMpRaw)) {
        mpPages[mpName] = 1;
        const id     = safeId(mpName);
        const colors = getColors(mpName);

        html += `
            <div class="border border-gray-200 rounded-xl overflow-hidden" id="mp-section-${id}">

                <!-- Header -->
                <div class="flex items-center gap-3 px-5 py-3 bg-gray-50 border-b border-gray-200">
                    <span class="px-3 py-1 rounded-md text-sm font-semibold text-white ${colors.badge}">
                        ${mpName}
                    </span>
                    <span class="text-sm text-gray-400">${products.length} produk</span>
                </div>

                <!-- Chart -->
                <div class="p-5">
                    <div class="relative" id="mp-chart-wrapper-${id}" style="height: 420px;">
                        <canvas id="mp-chart-${id}"></canvas>
                    </div>
                </div>

                <!-- Pagination Footer -->
                <div class="px-5 py-3 border-t border-gray-200 flex items-center justify-between">
                    <div class="text-sm text-gray-500" id="mp-info-${id}"></div>
                    <div id="mp-pagination-${id}" class="flex items-center gap-1"></div>
                </div>

            </div>`;
    }

    container.innerHTML = html;


    for (const mpName of Object.keys(productPerMpRaw)) {
        const id       = safeId(mpName);
        const tableKey = `mp-${id}`;
        registerTable(tableKey, ((name) => (p) => renderMpChart(name, p))(mpName));
        renderMpChart(mpName, 1);
    }
}


function renderMpChart(mpName, page) {
    mpPages[mpName]   = page;
    const allProducts = productPerMpRaw[mpName] ?? [];
    const start       = (page - 1) * ROWS_PER_PAGE;
    const slice       = allProducts.slice(start, start + ROWS_PER_PAGE);   // maks 10 item
    const id          = safeId(mpName);
    const tableKey    = `mp-${id}`;
    const colors      = getColors(mpName);

    const fullLabels    = slice.map(p => p.nama_produk ?? 'Unknown');
    const values        = slice.map(p => p.total_pendapatan ?? 0);
    const terjual       = slice.map(p => p.total_terjual ?? 0);
    const displayLabels = fullLabels.map(l =>
        l.length > 35 ? l.substring(0, 33) + '…' : l
    );

    // Sesuaikan tinggi dengan jumlah bar yang ditampilkan (maks 10 → 420px)
    const chartH  = Math.max(200, slice.length * 42);
    const wrapper = document.getElementById(`mp-chart-wrapper-${id}`);
    if (wrapper) wrapper.style.height = chartH + 'px';

    // Destroy chart lama agar tidak double
    if (chartInstances[id]) {
        chartInstances[id].destroy();
        delete chartInstances[id];
    }

    const canvas = document.getElementById(`mp-chart-${id}`);
    if (!canvas) return;

    chartInstances[id] = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: displayLabels,
            datasets: [{
                label: 'Pendapatan',
                data: values,
                backgroundColor: colors.bar,
                borderColor: colors.border,
                borderWidth: 1,
                borderRadius: 4,
                borderSkipped: false,
            }]
        },
        options: {
            indexAxis: 'y',               
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title:      ctx => fullLabels[ctx[0].dataIndex],
                        label:      ctx => '  Pendapatan   : Rp ' + ctx.parsed.x.toLocaleString('id-ID'),
                        afterLabel: ctx => '  Total Terjual: ' + terjual[ctx.dataIndex].toLocaleString('id-ID') + ' pcs'
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: {
                        font: { size: 11 },
                        callback: v => {
                            if (v >= 1_000_000_000) return 'Rp ' + (v / 1_000_000_000).toFixed(1) + 'M';
                            if (v >= 1_000_000)     return 'Rp ' + (v / 1_000_000).toFixed(0) + 'jt';
                            if (v >= 1_000)         return 'Rp ' + (v / 1_000).toFixed(0) + 'rb';
                            return 'Rp ' + v;
                        }
                    }
                },
                y: {
                    grid: { display: false },
                    ticks: {
                        font: { size: 12 },
                        color: '#374151',
                        crossAlign: 'far',
                    }
                }
            },
            layout: { padding: { right: 10 } }
        }
    });


    renderPagination(
        `mp-pagination-${id}`,
        `mp-info-${id}`,
        tableKey,
        page,
        allProducts.length
    );
}


renderProductPerMarketplace();
</script>
@endsection