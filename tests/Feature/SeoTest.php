<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Statamic\Facades\Asset;
use Statamic\Facades\Entry;
use Tests\TestCase;

class SeoTest extends TestCase
{
    /** @var list<\Statamic\Contracts\Entries\Entry> */
    private array $aSupprimer = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://actioncovidlong.fr']);
    }

    protected function tearDown(): void
    {
        foreach ($this->aSupprimer as $entree) {
            $entree->delete();
        }

        parent::tearDown();
    }

    private function article(string $slug, string $date, array $donnees = [])
    {
        $article = Entry::make()->collection('articles')->blueprint('article')->locale('default')->slug($slug)
            ->date($date)->published(true)->data(array_merge([
                'title' => 'Article de test '.$slug,
                'type' => 'analyse',
                'excerpt' => 'Résumé de l’article de test.',
                'rubriques' => ['covid-long-pediatrique'],
            ], $donnees));
        $article->save();

        return $this->aSupprimer[] = $article;
    }

    private function jsonLd(string $html): array
    {
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];
    }

    private function meta(string $html, string $propriete): ?string
    {
        preg_match('#<meta (?:property|name)="'.preg_quote($propriete, '#').'" content="([^"]*)"#', $html, $m);

        return isset($m[1]) ? html_entity_decode($m[1], ENT_QUOTES) : null;
    }

    public function test_l_accueil_a_ses_balises_uniques_et_l_organisation_en_json_ld(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<title>'));
        $this->assertSame(1, substr_count($html, '<meta name="description"'));
        $this->assertSame(1, substr_count($html, 'rel="canonical"'));
        $this->assertStringContainsString('<link rel="canonical" href="https://actioncovidlong.fr/">', $html);
        $this->assertSame('https://actioncovidlong.fr/images/partage-defaut.png', $this->meta($html, 'og:image'));
        $this->assertSame('summary_large_image', $this->meta($html, 'twitter:card'));

        $graphe = $this->jsonLd($html);
        $this->assertSame('NGO', $graphe[0]['@type']);
        $this->assertSame("S'unir pour agir, Ensemble pour la reconnaissance", $graphe[0]['slogan']);
        $this->assertArrayNotHasKey('email', $graphe[0], 'Pas d’e-mail tant que c’est un placeholder');
    }

    public function test_la_canonique_repose_sur_app_url_et_non_sur_l_hote_demande(): void
    {
        $html = $this->get('http://intrus.example/l-association')->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="https://actioncovidlong.fr/l-association">', $html);
        $this->assertSame('https://actioncovidlong.fr/l-association', $this->meta($html, 'og:url'));
        $this->assertStringNotContainsString('intrus.example', $this->meta($html, 'og:image'));
    }

    public function test_une_page_sans_champs_seo_recoit_des_valeurs_par_defaut_et_un_fil_d_ariane(): void
    {
        $html = $this->get('/comprendre-le-covid-long/covid-long-pediatrique')->getContent();

        $this->assertStringContainsString('<title>COVID long pédiatrique – Action Covid Long</title>', $html);
        $this->assertStringStartsWith('Action Covid Long – Les Oubliés du Covid : ', $this->meta($html, 'description'));

        $fil = $this->jsonLd($html)[0];
        $this->assertSame('BreadcrumbList', $fil['@type']);
        $this->assertSame(['Accueil', 'Comprendre le COVID long', 'COVID long pédiatrique'], array_column($fil['itemListElement'], 'name'));
    }

    public function test_un_article_a_ses_balises_article_et_son_json_ld(): void
    {
        $this->article('seo-test-publie', '2026-11-20', ['seo_title' => 'Titre pour Google', 'author' => 'Camille Martin']);

        $html = $this->get('/articles/seo-test-publie')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Titre pour Google – Action Covid Long</title>', $html);
        $this->assertSame('Résumé de l’article de test.', $this->meta($html, 'description'));
        $this->assertSame('article', $this->meta($html, 'og:type'));
        $this->assertStringStartsWith('2026-11-20', $this->meta($html, 'article:published_time'));

        [$article, $fil] = $this->jsonLd($html);
        $this->assertSame('Article', $article['@type']);
        $this->assertSame('Article de test seo-test-publie', $article['headline']);
        $this->assertSame(['@type' => 'Person', 'name' => 'Camille Martin'], $article['author']);
        $this->assertSame(['COVID long pédiatrique'], $article['articleSection']);
        $this->assertSame(['Accueil', 'COVID long pédiatrique', 'Article de test seo-test-publie'], array_column($fil['itemListElement'], 'name'));
    }

    public function test_l_image_de_partage_choisie_est_recadree_en_1200_par_630(): void
    {
        Storage::fake('images');
        Storage::disk('images')->putFileAs('', UploadedFile::fake()->image('partage.jpg', 1600, 1000), 'partage.jpg');
        Asset::make()->container('images')->path('partage.jpg')->set('alt', 'Rassemblement place de la République')->save();
        $this->article('seo-test-image', '2026-11-21', ['og_image' => 'partage.jpg']);

        $html = $this->get('/articles/seo-test-image')->getContent();

        $this->assertMatchesRegularExpression('#^https://actioncovidlong\.fr/img/#', $this->meta($html, 'og:image'));
        $this->assertSame('Rassemblement place de la République', $this->meta($html, 'og:image:alt'));
    }

    public function test_le_sitemap_liste_pages_et_articles_publies_sans_pages_legales_ni_articles_programmes(): void
    {
        $this->article('seo-test-publie', '2026-11-20');
        $this->article('seo-test-programme', now()->addMonth()->format('Y-m-d'));

        $reponse = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($reponse->getContent());
        $urls = collect($xml->xpath('//*[local-name()="loc"]'))->map(fn ($loc) => (string) $loc);

        $this->assertContains('https://actioncovidlong.fr/', $urls);
        $this->assertContains('https://actioncovidlong.fr/comprendre-le-covid-long/covid-long-pediatrique', $urls);
        $this->assertContains('https://actioncovidlong.fr/articles/seo-test-publie', $urls);
        $this->assertNotContains('https://actioncovidlong.fr/articles/seo-test-programme', $urls);
        $this->assertNotContains('https://actioncovidlong.fr/mentions-legales', $urls);
        $this->assertCount($urls->count(), $xml->xpath('//*[local-name()="lastmod"]'));
    }

    public function test_les_titres_des_pages_du_sitemap_sont_tous_differents(): void
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->getContent());
        $titres = collect($xml->xpath('//*[local-name()="loc"]'))->map(function ($loc) {
            preg_match('#<title>(.*?)</title>#', $this->get(str_replace('https://actioncovidlong.fr', '', (string) $loc))->getContent(), $m);

            return $m[1];
        });

        $this->assertSame($titres->count(), $titres->unique()->count(), $titres->implode("\n"));
    }

    public function test_robots_txt_declare_le_sitemap_sans_reveler_l_administration(): void
    {
        $contenu = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();

        $this->assertStringContainsString('Sitemap: https://actioncovidlong.fr/sitemap.xml', $contenu);
        $this->assertStringNotContainsString(config('statamic.cp.route'), $contenu);
        $this->assertFileDoesNotExist(public_path('robots.txt'), 'Un fichier statique masquerait la route');
    }

    public function test_le_flux_rss_liste_les_articles_publies_uniquement(): void
    {
        $this->article('seo-test-publie', '2026-11-20');
        $this->article('seo-test-programme', now()->addMonth()->format('Y-m-d'));

        $reponse = $this->get('/feed')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $rss = simplexml_load_string($reponse->getContent());
        $liens = collect($rss->xpath('//item/link'))->map(fn ($lien) => (string) $lien);

        $this->assertContains('https://actioncovidlong.fr/articles/seo-test-publie', $liens);
        $this->assertNotContains('https://actioncovidlong.fr/articles/seo-test-programme', $liens);
        $item = $rss->xpath('//item[link="https://actioncovidlong.fr/articles/seo-test-publie"]')[0];
        $this->assertSame('COVID long pédiatrique', (string) $item->category);
        $this->assertStringContainsString('application/rss+xml', $this->get('/')->getContent());
    }
}
