<?php

namespace App\Seo;

class Url
{
    /**
     * URL absolue construite sur APP_URL (jamais sur l'en-tête Host de la requête).
     */
    public static function absolue(string $chemin): string
    {
        if (preg_match('#^https?://#', $chemin)) {
            return $chemin;
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($chemin, '/');
    }
}
