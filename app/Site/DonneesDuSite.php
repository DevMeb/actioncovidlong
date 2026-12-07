<?php

namespace App\Site;

use Illuminate\View\View;
use Statamic\Facades\Blink;
use Statamic\Facades\GlobalSet;

/**
 * Données communes à toutes les pages (en-tête, pied de page), y compris les pages
 * d'erreur qui ne reçoivent pas la cascade Statamic.
 */
class DonneesDuSite
{
    public function compose(View $vue): void
    {
        $vue->with('site', Blink::once('donnees-du-site', fn () => $this->donnees()));
    }

    /** @return array<string, mixed> */
    private function donnees(): array
    {
        $association = GlobalSet::findByHandle('association')?->inDefaultSite();
        $avertissement = GlobalSet::findByHandle('avertissement_medical')?->inDefaultSite();
        $nom = (string) ($association?->get('nom') ?: config('app.name'));
        [$nomPrincipal, $sousTitre] = array_pad(explode(' – ', $nom, 2), 2, null);
        $email = (string) $association?->get('email');
        $chemin = request()->path();

        $principal = Menu::liens('main', $chemin);

        return [
            'nom' => $nom,
            'nom_principal' => $nomPrincipal,
            'sous_titre' => $sousTitre,
            'statut' => (string) $association?->get('statut'),
            'slogan' => (string) $association?->get('slogan'),
            'axes' => $association?->get('axes') ?? [],
            'email' => $email,
            'email_valide' => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
            'reseaux' => collect(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'bluesky' => 'Bluesky'])
                ->map(fn ($libelle, $cle) => ['libelle' => $libelle, 'url' => (string) $association?->get($cle)])
                ->filter(fn ($reseau) => filter_var($reseau['url'], FILTER_VALIDATE_URL))
                ->values()->all(),
            'avertissement' => (string) $avertissement?->get('texte'),
            'menu' => array_values(array_filter($principal, fn ($lien) => ! $lien['bouton'])),
            'boutons' => array_values(array_filter($principal, fn ($lien) => $lien['bouton'])),
            'pied_de_page' => Menu::liens('pied_de_page', $chemin),
        ];
    }
}
