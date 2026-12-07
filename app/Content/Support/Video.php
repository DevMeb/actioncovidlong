<?php

namespace App\Content\Support;

/**
 * Adresse d'intégration respectueuse de la vie privée (youtube-nocookie, Vimeo sans suivi).
 */
class Video
{
    public static function integration(string $url): ?string
    {
        if (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})#', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?autoplay=1&rel=0';
        }

        if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1].'?autoplay=1&dnt=1';
        }

        return null;
    }
}
