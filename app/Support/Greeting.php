<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Greeting
{
    /**
     * Sapaan sesuai jam lokal aplikasi (Asia/Jakarta).
     *
     * Pagi 05:00-10:59, Siang 11:00-14:59, Sore 15:00-17:59,
     * sisanya (18:00-04:59) Malam.
     */
    public static function forTime(?CarbonInterface $time = null): string
    {
        $hour = (int) ($time ?? now())->format('G');

        if ($hour >= 5 && $hour < 11) {
            return 'Selamat Pagi';
        }

        if ($hour >= 11 && $hour < 15) {
            return 'Selamat Siang';
        }

        if ($hour >= 15 && $hour < 18) {
            return 'Selamat Sore';
        }

        return 'Selamat Malam';
    }
}
