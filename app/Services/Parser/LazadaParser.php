<?php
// app/Services/Parser/LazadaParser.php

namespace App\Services\Parser;

use App\Services\Parser\Contracts\ColumnMapperInterface;
use App\Services\Parser\Contracts\StatusMapperInterface;
use App\Services\Parser\Mappers\LazadaColumnMapper;
use App\Services\Parser\Mappers\LazadaStatusMapper;

class LazadaParser extends AbstractParser
{
    protected function getColumnMapper(): ColumnMapperInterface
    {
        return new LazadaColumnMapper();
    }

    protected function getStatusMapper(): StatusMapperInterface
    {
        return new LazadaStatusMapper();
    }

    public function getMarketplaceCode(): string
    {
        return 'LAZADA';
    }

    protected function parseFinancialData(array $row, ColumnMapperInterface $columnMapper): array
    {
        return [
            'total_pesanan' => $this->parseDecimal($this->getColumnValue($row, 'paidPrice')),
            'total_diskon'  => $this->parseDecimal($this->getColumnValue($row, 'sellerDiscountTotal')),
            'ongkos_kirim'  => $this->parseDecimal($this->getColumnValue($row, 'shippingFee')),
        ];
    }

    protected function parseItem(array $row, ColumnMapperInterface $columnMapper): ?array
    {
        $sku       = $this->cleanString($this->getColumnValue($row, 'sellerSku')) ?: 'LAZADA-' . uniqid();
        $unitPrice = $this->parseDecimal($this->getColumnValue($row, 'unitPrice'));
        $paidPrice = $this->parseDecimal($this->getColumnValue($row, 'paidPrice'));

        // quantity tidak selalu ada di file Lazada
        $qtyRaw  = $this->getColumnValue($row, 'quantity');
        $quantity = $qtyRaw ? $this->parseInt($qtyRaw) : 1;
        if ($quantity < 1) $quantity = 1;

        return [
            'sku'          => $sku,
            'nama_produk'  => $this->cleanString($this->getColumnValue($row, 'itemName')) ?: $sku,
            'variasi'      => $this->cleanString($this->getColumnValue($row, 'variation')),
            'quantity'     => $quantity,
            'harga_satuan' => $unitPrice ?: $paidPrice,
            'subtotal'     => $paidPrice,
        ];
    }

    protected function parseCustomerData(array $row, ColumnMapperInterface $columnMapper): array
    {
        return [
            'nama_customer'     => $this->cleanString($this->getColumnValue($row, 'customerName'))
                                ?: $this->cleanString($this->getColumnValue($row, 'shippingName')),
            'kota_customer'     => $this->cleanString($this->getColumnValue($row, 'billingAddr4'))
                                ?: $this->cleanString($this->getColumnValue($row, 'shippingCity')),
            'provinsi_customer' => $this->cleanString($this->getColumnValue($row, 'billingAddr3'))
                                ?: $this->cleanString($this->getColumnValue($row, 'shippingRegion')),
        ];
    }
}