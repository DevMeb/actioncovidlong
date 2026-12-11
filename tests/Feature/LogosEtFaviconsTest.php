<?php

namespace Tests\Feature;

use Tests\TestCase;

class LogosEtFaviconsTest extends TestCase
{
    public function test_l_en_tete_lie_le_logo_et_le_nom_a_l_accueil_et_le_pied_de_page_affiche_le_logo(): void
    {
        $html = $this->get('/l-association')->assertOk()->getContent();

        // En-tête : logo fond sombre décoratif (alt vide), le nom de l'association en texte donne le nom du lien.
        $this->assertMatchesRegularExpression(
            '#<header[^>]*>.*?<a href="/"[^>]*>\s*<img src="[^"]+/logo-acl-fond-sombre-[^"]+\.svg"[^>]*alt="".*?Oubliés du Covid</span>#su',
            $html,
        );
        $this->assertMatchesRegularExpression('#<footer[^>]*>.*?<img src="[^"]+/logo-acl-fond-sombre-[A-Za-z0-9_-]+\.svg"[^>]*alt="Action Covid Long – Les Oubliés du Covid"#su', $html);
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
        $this->assertSame('#E0306F', $manifeste['theme_color']);
        $this->assertSame('Action Covid Long', $manifeste['name']);
        $this->assertStringContainsString('<link rel="icon" href="/favicon.ico" sizes="any">', $html);
        $this->assertFileExists(public_path('images/og-image.png'));
        $this->assertFileEquals(resource_path('brand/og-image.png'), public_path('images/og-image.png'));
        $this->assertFileEquals(resource_path('brand/logo-acl.png'), public_path('images/logo-acl.png'));

        // Les favicons publiés sont exactement ceux fournis avec le logo (LOGO.md).
        foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png'] as $fichier) {
            $this->assertFileEquals(resource_path('brand/favicon/'.$fichier), public_path($fichier));
        }
    }

    public function test_le_menu_affiche_accueil_et_met_contact_en_bouton(): void
    {
        $html = $this->get('/l-association')->getContent();
        preg_match('#<nav id="menu-principal".*?</nav>#s', $html, $menu);

        $this->assertMatchesRegularExpression('#<a href="/"[^>]*>Accueil</a>#', $menu[0]);
        $this->assertMatchesRegularExpression('#<a href="/l-association"\s+aria-current="page"#', $menu[0]);
        // Contact : bouton dans l'en-tête (et dans le menu mobile), pas un lien du menu horizontal.
        $this->assertMatchesRegularExpression('#<a href="/contact" class="bouton bouton-primaire max-sm:hidden"\s*>Contact</a>#', $html);
        $this->assertDoesNotMatchRegularExpression('#<a href="/contact"[^>]*class="flex min-h-11#', $menu[0]);
    }

    public function test_le_logo_complet_s_affiche_sur_l_association_et_la_404_seulement_si_demande(): void
    {
        // Logo avec slogan, et version sans slogan sur les écrans étroits (LOGO.md : slogan illisible sous ~300 px).
        $logo = '#<picture>\s*<source media="\(min-width: 24rem\)" srcset="[^"]+/logo-acl-[A-Za-z0-9_-]+\.svg"[^>]*>\s*<img src="[^"]+/logo-acl-sans-slogan-[A-Za-z0-9_-]+\.svg"[^>]*alt="Action Covid Long – Les Oubliés du Covid"#u';
        $horsPiedDePage = fn (string $html) => preg_replace('#<footer.*</footer>#s', '', $html);

        $this->assertMatchesRegularExpression($logo, $horsPiedDePage($this->get('/l-association')->getContent()));
        $this->assertMatchesRegularExpression($logo, $horsPiedDePage($this->get('/page-inexistante')->assertNotFound()->getContent()));
        // Interrupteur désactivé par défaut sur les autres pages.
        $this->assertDoesNotMatchRegularExpression($logo, $horsPiedDePage($this->get('/droits-et-enjeux-sociaux')->getContent()));
    }
}
