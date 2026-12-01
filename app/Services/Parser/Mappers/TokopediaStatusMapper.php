<?php
// app/Services/Parser/Mappers/TokopediaStatusMapper.php

namespace App\Services\Parser\Mappers;

use App\Services\Parser\Contracts\StatusMapperInterface;

/**
 * Status mapper untuk Tokopedia
 */
class TokopediaStatusMapper implements StatusMapperInterface
{
    public function mapStatus(string $status): string
    {
        $status = strtolower($status);
        
        $mapping = [
            'delivered' => 'selesai',
            'finished' => 'selesai',
            'completed' => 'selesai',
            'dikirim' => 'selesai',
            'selesai' => 'selesai',
            'shipped' => 'dibatalkan',
            'sedang transit' => 'dibatalkan',
            'terkirim' => 'dibatalkan',
            'processed' => 'dibatalkan',
            'on process' => 'dibatalkan',
            'ready to ship' => 'dibatalkan',
            'awaiting pickup' => 'dibatalkan',
            'cancelled' => 'dibatalkan',
            'canceled' => 'dibatalkan',
            'dibatalkan' => 'dibatalkan',
            'batal' => 'dibatalkan',
            'returned' => 'dikembalikan',
            'refunded' => 'dikembalikan',
            'dikembalikan' => 'dikembalikan',
        ];
        
        return $mapping[$status] ?? 'dibatalkan';
    }
}
