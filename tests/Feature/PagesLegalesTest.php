<?php

namespace Tests\Feature;

use League\CommonMark\CommonMarkConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesLegalesTest extends TestCase
{
    public static function pages(): array
    {
        return [
            'mentions légales' => [1, '/mentions-legales'],
            'confidentialité' => [2, '/politique-de-confidentialite'],
            'accessibilité' => [3, '/accessibilite'],
        ];
    }

    private static function texte(string $html): string
    {
        // Une fin de bloc vaut un espace : seuls les mots et la ponctuation sont comparés.
        $texte = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $texte));
    }

    #[DataProvider('pages')]
    public function test_le_texte_affiche_reprend_le_document_de_la_cliente_mot_pour_mot(int $section, string $url): void
    {
        $sections = preg_split('/^## \d+\. .+$/m', file_get_contents(base_path('PAGES_LEGALES.md')));
        $markdown = preg_replace('/^---\s*$/m', '', $sections[$section]);
        $attendu = self::texte((string) (new CommonMarkConverter)->convert($markdown));

        $html = $this->get($url)->assertOk()->getContent();
        preg_match('#<main[^>]*>.*?</h1>(.*)</main>#s', $html, $contenu);

        // Les globals contiennent encore les placeholders du document : le texte doit être identique.
        $this->assertSame($attendu, self::texte($contenu[1]));
    }

    public function test_les_informations_de_l_association_viennent_des_globals(): void
    {
        $contenu = file_get_contents(base_path('content/collections/pages/mentions-legales.md'));

        foreach (['association:nom', 'association:adresse', 'association:rna', 'association:responsable_publication', 'association:email'] as $variable) {
            $this->assertStringContainsString('{{ '.$variable.' }}', $contenu);
        }
        $this->assertStringNotContainsString('[Adresse du siège]', $contenu);
    }

    public function test_les_pages_legales_sont_dans_le_pied_de_page(): void
    {
        $html = $this->get('/')->getContent();

        foreach (['/mentions-legales', '/politique-de-confidentialite', '/accessibilite', '/plan-du-site'] as $url) {
            $this->assertMatchesRegularExpression('#<nav aria-label="Informations légales">.*href="'.$url.'"#s', $html);
        }
    }
}
