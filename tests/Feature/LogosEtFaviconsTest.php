<?php

namespace Tests\Feature;

use Tests\TestCase;

class LogosEtFaviconsTest extends TestCase
{
    public function test_l_en_tete_affiche_l_icone_liee_a_l_accueil_et_le_pied_de_page_le_logo_complet(): void
    {
        $html = $this->get('/l-association')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '#<header>\s*<a href="/">\s*<img src="[^"]+/logo-acl-icone-[^"]+\.svg"[^>]*alt="Action Covid Long – Les Oubliés du Covid – Accueil"#u',
            $html,
        );
        $this->assertMatchesRegularExpression('#<footer>\s*<img src="[^"]+/logo-acl-[A-Za-z0-9_-]+\.svg"[^>]*alt="Action Covid Long#u', $html);
    }

    public function test_les_favicons_sont_declares_et_presents(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['/favicon.ico', '/favicon.svg', '/apple-touch-icon.png', '/site.webmanifest'] as $fichier) {
            $this->assertStringContainsString('href="'.$fichier.'"', $html);
            $this->assertFileExists(public_path($fichier));
        }

        $manifeste = json_decode(file_get_contents(public_path('site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($manifeste['icons'] as $icone) {
            $this->assertFileExists(public_path($icone['src']));
        }
        $this->assertFileExists(public_path('images/partage-defaut.png'));
    }

    public function test_le_menu_affiche_accueil_et_met_contact_en_bouton(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertMatchesRegularExpression('#<a href="/"[^>]*>Accueil</a>#', $html);
        $this->assertMatchesRegularExpression('#<a href="/contact"[^>]*data-bouton\s*>Contact</a>#', $html);
        $this->assertSame(1, substr_count($html, 'data-bouton'));
    }
}
