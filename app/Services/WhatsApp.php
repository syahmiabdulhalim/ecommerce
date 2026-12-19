<?php

namespace App\Services;

class WhatsApp
{
    /** An empty number gives the "share with anyone" link (wa.me/?text=). */
    public static function link(string $e164, string $text): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', $e164).'?text='.rawurlencode($text);
    }
}
