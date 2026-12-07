<?php

namespace App\Content\Support;

class TempsDeLecture
{
    private const MOTS_PAR_MINUTE = 200;

    public static function minutes(string $texte): int
    {
        $mots = count(preg_split('/\s+/u', trim(strip_tags($texte)), -1, PREG_SPLIT_NO_EMPTY));

        return max(1, (int) ceil($mots / self::MOTS_PAR_MINUTE));
    }
}
