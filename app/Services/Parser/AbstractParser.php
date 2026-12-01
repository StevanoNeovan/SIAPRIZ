<?php
// app/Services/Parser/AbstractParser.php

namespace App\Services\Parser;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\Parser\Contracts\ColumnMapperInterface;
use App\Services\Parser\Contracts\StatusMapperInterface;
use App\Services\Parser\Validators\OrderValidator;
use App\Services\Parser\Exceptions\ParserException;

abstract class AbstractParser implements ChunkableParser
{
    protected $file;
    protected int $idPerusahaan;
    protected int $idMarketplace;
    public array $header = [];

    // Jumlah baris yang dibaca per chunk saat parseChunked()
    // 500 baris ≈ ~5MB RAM, aman untuk file 50.000 baris
    protected int $chunkSize = 500;

    public function __construct($file, int $idPerusahaan, int $idMarketplace)
    {
        $this->file         = $file;
        $this->idPerusahaan = $idPerusahaan;
        $this->idMarketplace = $idMarketplace;
    }

    abstract protected function getColumnMapper(): ColumnMapperInterface;
    abstract protected function getStatusMapper(): StatusMapperInterface;
    abstract public function getMarketplaceCode(): string;

    // =========================================================================
    // CHUNKED PARSING — memory efficient, untuk file besar
    // =========================================================================

    /**
     * Baca file per chunk, panggil callback setiap chunk_size baris.
     * Tidak pernah load lebih dari $chunkSize baris ke RAM sekaligus.
     *
     * @param callable $callback  fn(array $transactions, array $skipped): void
     * @return array ['total_rows' => int, 'total_skipped' => int]
     */
    /**
     * Baca file per chunk via Maatwebsite Excel v3 WithChunkReading.
     * Memory konstan O(chunkSize) — tidak load seluruh file ke RAM.
     *
     * @param callable $callback  fn(array $transactions, array $skipped): void
     * @return array ['total_rows' => int, 'total_skipped' => int]
     */
    public function parseChunked(callable $callback): array
    {
        $totalRows    = 0;
        $totalSkipped = 0;
        $buffer       = [];

        $columnMapper = $this->getColumnMapper();
        $statusMapper = $this->getStatusMapper();

        // Resolve path file absolut
        $filePath = $this->resolveFilePath();

        // Pilih reader berdasarkan ekstensi — tanpa Maatwebsite
        $ext    = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $reader = match($ext) {
            'csv'         => new \App\Services\Parser\Support\CsvStreamReader($filePath),
            'xlsx' => new \App\Services\Parser\Support\XlsxStreamReader($filePath),
                'xls'  => new \App\Services\Parser\Support\XlsStreamReader($filePath),
            default       => throw new \RuntimeException("Format file tidak didukung: {$ext}"),
        };

        $headerParsed = false;

        foreach ($reader->rows() as $row) {
            // Baris pertama = header
            if (!$headerParsed) {
                $this->header = array_values(
                    array_map(fn($v) => trim((string) ($v ?? '')), $row)
                );
                $headerParsed = true;
                continue;
            }

            $buffer[] = array_values($row);
            $totalRows++;

            // Flush setiap chunkSize baris
            if (count($buffer) >= $this->chunkSize) {
                [$transactions, $skipped] = $this->processRowBuffer($buffer, $columnMapper, $statusMapper);
                $totalSkipped += count($skipped);
                $buffer        = [];
                if (!empty($transactions)) {
                    $callback($transactions, $skipped);
                }
            }
        }

        $reader->close();

        // Flush sisa buffer
        if (!empty($buffer)) {
            [$transactions, $skipped] = $this->processRowBuffer($buffer, $columnMapper, $statusMapper);
            $totalSkipped += count($skipped);
            if (!empty($transactions)) {
                $callback($transactions, $skipped);
            }
        }

        return [
            'total_rows'    => $totalRows,
            'total_skipped' => $totalSkipped,
        ];
    }

    /**
     * Resolve path absolut file — support SplFileInfo, UploadedFile, dan string path
     */
    private function resolveFilePath(): string
    {
        if ($this->file instanceof \SplFileInfo) {
            return $this->file->getRealPath() ?: $this->file->getPathname();
        }

        if (is_string($this->file)) {
            return $this->file;
        }

        // UploadedFile (dari HTTP request langsung)
        if (method_exists($this->file, 'getRealPath')) {
            return $this->file->getRealPath();
        }

        throw new \RuntimeException('Tipe file tidak dikenali: ' . get_class($this->file));
    }

    /**
     * Public wrapper — dipanggil oleh ChunkImport
     */
    public function processRowBufferPublic(
        array $rows,
        ColumnMapperInterface $columnMapper,
        StatusMapperInterface $statusMapper
    ): array {
        return $this->processRowBuffer($rows, $columnMapper, $statusMapper);
    }

    /**
     * Proses buffer baris mentah → array transactions
     * Karena 1 order = 1 baris (flat), tidak perlu groupBy
     */
    private function processRowBuffer(
        array $rows,
        ColumnMapperInterface $columnMapper,
        StatusMapperInterface $statusMapper
    ): array {
        $transactions = [];
        $skipped      = [];

        foreach ($rows as $row) {
            try {
                $orderIdColumn = $columnMapper->getOrderIdColumn();
                $orderId       = $this->cleanString($this->getColumnValue($row, $orderIdColumn));

                if ($orderId === '') {
                    continue; // skip baris tanpa order ID
                }

                $financialData = $this->parseFinancialData($row, $columnMapper);
                $statusColumn  = $columnMapper->getStatusColumn();
                $rawStatus     = $this->cleanString($this->getColumnValue($row, $statusColumn));
                $statusOrder   = $statusMapper->mapStatus($rawStatus);

                // Validasi — lempar ParserException jika skip/error
                OrderValidator::validate($orderId, [
                    'order_id'     => $orderId,
                    'status_order' => $statusOrder,
                    'total_pesanan'=> $financialData['total_pesanan'],
                ]);

                // 1 baris = 1 order = 1 item (flat format)
                $item = $this->parseItem($row, $columnMapper);
                if (!$item) {
                    continue;
                }

                $tanggalOrder = $this->parseDateFromRow($row, $columnMapper);
                $customerData = $this->parseCustomerData($row, $columnMapper);

                $transactions[] = $this->buildTransaction([
                    'order_id'          => $orderId,
                    'tanggal_order'     => $tanggalOrder,
                    'status_order'      => $statusOrder,
                    'total_pesanan'     => $financialData['total_pesanan'],
                    'total_diskon'      => $financialData['total_diskon'] ?? 0,
                    'ongkos_kirim'      => $financialData['ongkos_kirim'] ?? 0,
                    'biaya_komisi'      => 0,
                    'pendapatan_bersih' => $financialData['total_pesanan'],
                    'nama_customer'     => $customerData['nama_customer'],
                    'kota_customer'     => $customerData['kota_customer'],
                    'provinsi_customer' => $customerData['provinsi_customer'],
                    'items'             => [$item],
                ]);

            } catch (ParserException $e) {
                if ($e->getErrorType() === 'skipped') {
                    $skipped[] = $e->getUserMessage();
                    \Illuminate\Support\Facades\Log::info('Order skipped', [
                        'reason' => $e->getMessage(),
                    ]);
                } else {
                    \Illuminate\Support\Facades\Log::warning('Order validation error', [
                        'error' => $e->getMessage(),
                    ]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Parser row error', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [$transactions, $skipped];
    }

    // =========================================================================
    // LEGACY parse() — tetap ada untuk backward compatibility
    // Tidak dipakai untuk file besar, hanya untuk file kecil / testing
    // =========================================================================

    public function parse(): array
    {
        $data = $this->readFile();
        $transactions = [];
        $skipped = [];
        $errors  = [];

        $this->header = $data->first()->toArray();
        $rows         = $data->skip(1);

        $columnMapper = $this->getColumnMapper();
        $statusMapper = $this->getStatusMapper();

        $orderIdColumn  = $columnMapper->getOrderIdColumn();
        $groupedOrders  = $rows->groupBy(function ($row) use ($orderIdColumn) {
            return $this->getColumnValue($row, $orderIdColumn);
        });

        foreach ($groupedOrders as $orderId => $orderRows) {
            try {
                $cleanOrderId  = $this->cleanString($orderId);
                $firstRowRaw   = $orderRows->first();
                $firstRow      = $firstRowRaw instanceof Collection
                    ? $firstRowRaw->toArray()
                    : $firstRowRaw;

                $financialData = $this->parseOrderFinancialData($orderRows, $columnMapper);
                $statusColumn  = $columnMapper->getStatusColumn();
                $rawStatus     = $this->cleanString($this->getColumnValue($firstRow, $statusColumn));
                $statusOrder   = $statusMapper->mapStatus($rawStatus);

                OrderValidator::validate($cleanOrderId, [
                    'order_id'      => $cleanOrderId,
                    'status_order'  => $statusOrder,
                    'total_pesanan' => $financialData['total_pesanan'],
                ]);

                $transaction = $this->parseOrder($orderId, $orderRows, $columnMapper, $statusMapper);
                if ($transaction) {
                    $transactions[] = $transaction;
                }
            } catch (ParserException $e) {
                if ($e->getErrorType() === 'skipped') {
                    $skipped[] = $e->getUserMessage();
                } else {
                    $errors[] = $e->getUserMessage();
                }
            } catch (\Exception $e) {
                $errors[] = "Pesanan {$orderId} gagal diproses. Silakan hubungi administrator.";
                \Illuminate\Support\Facades\Log::error('Parser error', [
                    'order_id' => $orderId,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        return [
            'transactions' => $transactions,
            'summary'      => [
                'total_orders' => count($transactions),
                'total_rows'   => $rows->count(),
                'skipped'      => $skipped,
                'errors'       => $errors,
            ],
        ];
    }

    // =========================================================================
    // SHARED HELPERS
    // =========================================================================

    public function validate(): bool
    {
        // Gunakan native reader — hanya baca baris pertama (header)
        // Tidak pakai Excel::toCollection() yang load seluruh file ke RAM
        try {
            $filePath = $this->resolveFilePath();
            $ext      = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            $reader = match($ext) {
                'csv'         => new \App\Services\Parser\Support\CsvStreamReader($filePath),
                'xlsx' => new \App\Services\Parser\Support\XlsxStreamReader($filePath),
                'xls'  => new \App\Services\Parser\Support\XlsStreamReader($filePath),
                default       => throw new \RuntimeException("Format tidak didukung: {$ext}"),
            };

            // Ambil hanya baris pertama (header)
            $headerRow = null;
            foreach ($reader->rows() as $row) {
                $headerRow = array_values(array_map(fn($v) => trim((string)($v ?? '')), $row));
                break; // stop setelah baris pertama
            }
            $reader->close();

            if (empty($headerRow)) {
                return false;
            }

            $this->header    = $headerRow;
            $columnMapper    = $this->getColumnMapper();
            $requiredColumns = $columnMapper->getRequiredColumns();
            $foundCount      = 0;

            foreach ($requiredColumns as $column) {
                if (in_array($column, $this->header)) {
                    $foundCount++;
                }
            }

            $minimumRequired = ceil(count($requiredColumns) * 0.8);
            return $foundCount >= $minimumRequired;

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Parser validate error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    protected function parseOrder(
        string $orderId,
        Collection $orderRows,
        ColumnMapperInterface $columnMapper,
        StatusMapperInterface $statusMapper
    ): ?array {
        $firstRowRaw  = $orderRows->first();
        $firstRow     = $firstRowRaw instanceof Collection ? $firstRowRaw->toArray() : $firstRowRaw;
        $items        = $this->parseItems($orderRows, $columnMapper);
        $financialData = $this->parseOrderFinancialData($orderRows, $columnMapper);
        $tanggalOrder = $this->parseDateFromRow($firstRow, $columnMapper);
        $statusColumn = $columnMapper->getStatusColumn();
        $statusOrder  = $statusMapper->mapStatus(
            $this->cleanString($this->getColumnValue($firstRow, $statusColumn))
        );
        $customerData = $this->parseCustomerData($firstRow, $columnMapper);

        return $this->buildTransaction([
            'order_id'          => $this->cleanString($orderId),
            'tanggal_order'     => $tanggalOrder,
            'status_order'      => $statusOrder,
            'total_pesanan'     => $financialData['total_pesanan'],
            'total_diskon'      => $financialData['total_diskon'] ?? 0,
            'ongkos_kirim'      => $financialData['ongkos_kirim'] ?? 0,
            'biaya_komisi'      => 0,
            'pendapatan_bersih' => $financialData['total_pesanan'],
            'nama_customer'     => $customerData['nama_customer'],
            'kota_customer'     => $customerData['kota_customer'],
            'provinsi_customer' => $customerData['provinsi_customer'],
            'items'             => $items,
        ]);
    }

    protected function parseItems(Collection $orderRows, ColumnMapperInterface $columnMapper): array
    {
        $items = [];
        foreach ($orderRows as $row) {
            $rowArray = $row instanceof Collection ? $row->toArray() : $row;
            $item     = $this->parseItem($rowArray, $columnMapper);
            if ($item) {
                $items[] = $item;
            }
        }
        return $items;
    }

    protected function parseItem(array $row, ColumnMapperInterface $columnMapper): ?array
    {
        $mapping = $columnMapper->getColumnMapping();
        return [
            'sku'         => $this->cleanString($this->getColumnValue($row, $mapping['sku'] ?? 'SKU')) ?: 'SKU-' . uniqid(),
            'nama_produk' => $this->cleanString($this->getColumnValue($row, $mapping['nama_produk'] ?? 'Nama Produk')),
            'variasi'     => $this->cleanString($this->getColumnValue($row, $mapping['variasi'] ?? 'Variasi')),
            'quantity'    => $this->parseInt($this->getColumnValue($row, $mapping['quantity'] ?? 'Jumlah')),
            'harga_satuan'=> $this->parseDecimal($this->getColumnValue($row, $mapping['harga_satuan'] ?? 'Harga Satuan')),
            'subtotal'    => $this->parseDecimal($this->getColumnValue($row, $mapping['subtotal'] ?? 'Subtotal')),
        ];
    }

    protected function parseFinancialData(array $row, ColumnMapperInterface $columnMapper): array
    {
        $mapping = $columnMapper->getColumnMapping();
        return [
            'total_pesanan' => $this->parseDecimal($this->getColumnValue($row, $mapping['total_pesanan'] ?? 'Total Pesanan')),
            'total_diskon'  => $this->parseDecimal($this->getColumnValue($row, $mapping['total_diskon'] ?? 'Total Diskon')),
            'ongkos_kirim'  => $this->parseDecimal($this->getColumnValue($row, $mapping['ongkos_kirim'] ?? 'Ongkos Kirim')),
        ];
    }

    protected function parseOrderFinancialData(Collection $orderRows, ColumnMapperInterface $columnMapper): array
    {
        $firstRowRaw = $orderRows->first();
        $firstRow    = $firstRowRaw instanceof Collection ? $firstRowRaw->toArray() : $firstRowRaw;
        return $this->parseFinancialData($firstRow, $columnMapper);
    }

    protected function parseCustomerData(array $row, ColumnMapperInterface $columnMapper): array
    {
        $mapping = $columnMapper->getColumnMapping();
        return [
            'nama_customer'     => $this->cleanString($this->getColumnValue($row, $mapping['nama_customer'] ?? 'Nama Customer')),
            'kota_customer'     => $this->cleanString($this->getColumnValue($row, $mapping['kota_customer'] ?? 'Kota')),
            'provinsi_customer' => $this->cleanString($this->getColumnValue($row, $mapping['provinsi_customer'] ?? 'Provinsi')),
        ];
    }

    protected function parseDateFromRow(array $row, ColumnMapperInterface $columnMapper): string
    {
        $dateColumns = $columnMapper->getDateColumns();
        foreach ($dateColumns as $column) {
            $value      = $this->getColumnValue($row, $column);
            $cleanValue = $this->cleanString($value);
            if ($cleanValue === '' || $cleanValue === '-') {
                continue;
            }
            $parsed = $this->parseDate($cleanValue);
            if ($parsed !== now()->format('Y-m-d')) {
                return $parsed;
            }
        }
        return now()->format('Y-m-d');
    }

    protected function readFile(): Collection
    {
        $data = Excel::toCollection(null, $this->file)->first();
        return $data->filter(function ($row) {
            return $row->filter()->isNotEmpty();
        });
    }

    protected function getColumnValue($row, string $columnName)
    {
        $index = array_search($columnName, $this->header);
        if ($index === false) {
            return null;
        }
        return is_array($row) ? ($row[$index] ?? null) : ($row[$index] ?? null);
    }

    protected function cleanString($value): string
    {
        if (is_null($value)) return '';
        $str = str_replace(["\t", "\r", "\n"], '', (string) $value);
        return trim(preg_replace('/\s+/', ' ', $str));
    }

    protected function parseDecimal($value): float
    {
        if (is_null($value) || $value === '') return 0;
        $cleaned = preg_replace('/[^\d,.-]/', '', $this->cleanString($value));
        if ($cleaned === '') return 0;

        $commaCount = substr_count($cleaned, ',');
        $dotCount   = substr_count($cleaned, '.');

        if ($commaCount > 0 && $dotCount > 0) {
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif ($dotCount > 1) {
            $cleaned = str_replace('.', '', $cleaned);
        } elseif ($dotCount == 1) {
            $afterDot  = substr($cleaned, strrpos($cleaned, '.') + 1);
            $beforeDot = substr($cleaned, 0, strrpos($cleaned, '.'));
            if (strlen($afterDot) == 3 && strlen($beforeDot) <= 3) {
                $cleaned = str_replace('.', '', $cleaned);
            }
        } elseif ($commaCount > 0) {
            if ($commaCount > 1) {
                $cleaned = str_replace(',', '', $cleaned);
            } else {
                $afterComma = substr($cleaned, strrpos($cleaned, ',') + 1);
                $cleaned    = strlen($afterComma) == 2
                    ? str_replace(',', '.', $cleaned)
                    : str_replace(',', '', $cleaned);
            }
        }

        return (float) $cleaned;
    }

    protected function parseInt($value): int
    {
        if (is_null($value) || $value === '') return 0;
        return (int) preg_replace('/\D/', '', (string) $value);
    }

    protected function parseDate($value): string
    {
        if (is_null($value) || $value === '' || $value === '-') {
            return now()->format('Y-m-d');
        }
        try {
            $cleanValue = $this->cleanString($value);
            if ($cleanValue === '') return now()->format('Y-m-d');

            if (is_numeric($cleanValue)) {
                $numValue = (float) $cleanValue;
                if ($numValue >= 1 && $numValue <= 100000) {
                    return \Carbon\Carbon::createFromTimestamp(($numValue - 25569) * 86400)->format('Y-m-d');
                }
            }

            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $cleanValue, $m)) {
                try {
                    $date = \Carbon\Carbon::createFromFormat('d/m/Y H:i:s', $cleanValue);
                } catch (\Exception $e) {
                    $date = \Carbon\Carbon::createFromFormat('d/m/Y', "{$m[1]}/{$m[2]}/{$m[3]}");
                }
                if ($date) return $date->format('Y-m-d');
            }

            $date = \Carbon\Carbon::parse($cleanValue);
            $now  = \Carbon\Carbon::now();

            if ($date->lt($now->copy()->subYears(5)) || $date->gt($now->copy()->addYears(2))) {
                return $now->format('Y-m-d');
            }

            return $date->format('Y-m-d');
        } catch (\Exception $e) {
            return now()->format('Y-m-d');
        }
    }

    protected function buildTransaction(array $data): array
    {
        return [
            'header' => [
                'id_perusahaan'     => $this->idPerusahaan,
                'id_marketplace'    => $this->idMarketplace,
                'order_id'          => $data['order_id'],
                'tanggal_order'     => $data['tanggal_order'],
                'status_order'      => $data['status_order'],
                'total_pesanan'     => $data['total_pesanan'],
                'total_diskon'      => $data['total_diskon'] ?? 0,
                'ongkos_kirim'      => $data['ongkos_kirim'] ?? 0,
                'biaya_komisi'      => 0,
                'pendapatan_bersih' => $data['total_pesanan'],
                'nama_customer'     => $data['nama_customer'] ?? null,
                'kota_customer'     => $data['kota_customer'] ?? null,
                'provinsi_customer' => $data['provinsi_customer'] ?? null,
            ],
            'items' => $data['items'] ?? [],
        ];
    }
}