<?php
// app/Services/Parser/Mappers/LazadaStatusMapper.php

namespace App\Services\Parser\Mappers;

use App\Services\Parser\Contracts\StatusMapperInterface;

class LazadaStatusMapper implements StatusMapperInterface
{
    public function mapStatus(string $status): string
    {
        $status = strtolower(trim($status));

        $mapping = [
            'delivered'      => 'selesai',
            'completed'      => 'selesai',
            'success'        => 'selesai',
            'ready_to_ship'  => 'dibatalkan',
            'pending'        => 'dibatalkan',
            'processing'     => 'dibatalkan',
            'shipped'        => 'dibatalkan',
            'cancelled'      => 'dibatalkan',
            'canceled'       => 'dibatalkan',
            'returned'       => 'dikembalikan',
            'refunded'       => 'dikembalikan',
            'failed'         => 'dibatalkan',
        ];

        return $mapping[$status] ?? 'proses';
    }
}