<?php

namespace Tests\Unit;

use App\Content\Support\Fichier;
use App\Content\Support\Sommaire;
use App\Content\Support\TempsDeLecture;
use App\Content\Support\Video;
use PHPUnit\Framework\TestCase;

class SupportContenuTest extends TestCase
{
    public function test_le_sommaire_ancre_les_intertitres_h2_avec_des_identifiants_uniques(): void
    {
        $sommaire = new Sommaire;
        $html = $sommaire->ancrer('<h2>Qui sommes-nous ?</h2><p>…</p><h2>Notre ambition</h2><h2>Notre ambition</h2><h3>Détail</h3>');

        $this->assertStringContainsString('<h2 id="qui-sommes-nous">Qui sommes-nous ?</h2>', $html);
        $this->assertStringContainsString('<h2 id="notre-ambition-2">', $html);
        $this->assertSame(['qui-sommes-nous', 'notre-ambition', 'notre-ambition-2'], array_column($sommaire->entrees(), 'id'));
        $this->assertTrue($sommaire->estUtile());
    }

    public function test_un_sommaire_d_une_seule_partie_n_est_pas_affiche(): void
    {
        $sommaire = new Sommaire;
        $sommaire->ancrer('<h2>Une seule partie</h2><h3>Détail</h3>');

        $this->assertFalse($sommaire->estUtile());
    }

    public function test_les_videos_utilisent_des_adresses_sans_suivi(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', Video::integration('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', Video::integration('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertSame('https://player.vimeo.com/video/76979871?autoplay=1&dnt=1', Video::integration('https://vimeo.com/76979871'));
        $this->assertNull(Video::integration('https://exemple.fr/video'));
    }

    public function test_le_poids_des_fichiers_est_ecrit_en_francais(): void
    {
        $this->assertSame('850 Ko', Fichier::poids(850 * 1024));
        $this->assertSame('1,2 Mo', Fichier::poids((int) (1.2 * 1024 * 1024)));
        $this->assertSame('1 Ko', Fichier::poids(10));
    }

    public function test_le_temps_de_lecture_compte_200_mots_par_minute(): void
    {
        $this->assertSame(1, TempsDeLecture::minutes('Court.'));
        $this->assertSame(3, TempsDeLecture::minutes('<p>'.str_repeat('mot ', 450).'</p>'));
    }
}
