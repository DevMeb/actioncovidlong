<?php

namespace App\Content\Support;

class Fichier
{
    /** Poids lisible en français : « 850 Ko », « 1,2 Mo ». */
    public static function poids(int $octets): string
    {
        if ($octets < 1024 * 1024) {
            return max(1, (int) round($octets / 1024)).' Ko';
        }

        return number_format($octets / 1024 / 1024, 1, ',', ' ').' Mo';
    }
}
