<?php
// app/Services/Parser/ShopeeParser.php

namespace App\Services\Parser;

use Illuminate\Support\Collection;
use App\Services\Parser\Contracts\ColumnMapperInterface;
use App\Services\Parser\Contracts\StatusMapperInterface;
use App\Services\Parser\Mappers\ShopeeColumnMapper;
use App\Services\Parser\Mappers\ShopeeStatusMapper;

/**
 * Shopee Parser - untuk format CSV asli Shopee
 *
 */
class ShopeeParser extends AbstractParser
{
    protected function getColumnMapper(): ColumnMapperInterface
    {
        return new ShopeeColumnMapper();
    }
    
    protected function getStatusMapper(): StatusMapperInterface
    {
        return new ShopeeStatusMapper();
    }
    
    public function getMarketplaceCode(): string
    {
        return 'SHOPEE';
    }
    
    /**
     * Override parseFinancialData untuk custom logic Shopee
     *
     */
    protected function parseFinancialData(array $row, ColumnMapperInterface $columnMapper): array
    {
                $rawTotalPembayaran = $this->getColumnValue($row, 'Total Pembayaran');
        $rawTotalDiskon = $this->getColumnValue($row, 'Total Diskon');
        $rawOngkosKirim = $this->getColumnValue($row, 'Ongkos Kirim Dibayar oleh Pembeli');

                $totalPembayaran = $this->parseDecimal($rawTotalPembayaran);
        $ongkosKirim = $this->parseDecimal($rawOngkosKirim);
        
        // Total diskon
        $totalDiskon = $this->parseDecimal($rawTotalDiskon);
        
        $result = [
            'total_pesanan' => $totalPembayaran,
            'total_diskon' => $totalDiskon,
            'ongkos_kirim' => $ongkosKirim,
        ];
           
        return $result;
    }
    
    /**
     * Override parseItem untuk custom logic Shopee
     *
     */
    protected function parseItem(array $row, ColumnMapperInterface $columnMapper): ?array
    {
        $rawQuantity = $this->getColumnValue($row, 'Jumlah');
        $rawHargaSetelahDiskon = $this->getColumnValue($row, 'Harga Setelah Diskon');
        $rawTotalHargaProduk = $this->getColumnValue($row, 'Total Pembayaran');
        $rawSKU = $this->getColumnValue($row, 'SKU Induk');
        $rawNamaProduk = $this->getColumnValue($row, 'Nama Produk');

        $quantity = $this->parseInt($rawQuantity);
        $hargaSetelahDiskon = $this->parseDecimal($rawHargaSetelahDiskon);
        $totalHargaProduk = $this->parseDecimal($rawTotalHargaProduk);
        
        $item = [
            'sku' => $this->cleanString($rawSKU) ?: 
                     $this->cleanString($this->getColumnValue($row, 'Nomor Referensi SKU')) ?: 
                     'SHOPEE-' . uniqid(),
            'nama_produk' => $this->cleanString($rawNamaProduk),
            'variasi' => $this->cleanString($this->getColumnValue($row, 'Nama Variasi')),
            'quantity' => $quantity,
            'harga_satuan' => $hargaSetelahDiskon,
            'subtotal' => $totalHargaProduk,
        ];
        
     
        return $item;
    }
}