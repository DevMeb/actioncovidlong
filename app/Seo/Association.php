<?php

namespace App\Seo;

use Statamic\Facades\GlobalSet;

/**
 * Lecture des globals « association » utiles au référencement.
 */
class Association
{
    public function get(string $champ): mixed
    {
        return GlobalSet::findByHandle('association')?->inDefaultSite()?->get($champ);
    }

    public function nom(): string
    {
        return (string) ($this->get('nom') ?: config('app.name'));
    }

    /** Phrase de présentation par défaut : nom, slogan et axes. */
    public function presentation(): string
    {
        $axes = collect($this->get('axes') ?? [])->pluck('libelle')->filter()->implode(' – ');

        return trim($this->nom().' : '.$this->get('slogan').'. '.$axes.($axes ? '.' : ''));
    }

    public function email(): ?string
    {
        $email = (string) $this->get('email');

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /** @return list<string> Adresses des comptes de l'association (sameAs) ; le groupe de soutien, qui n'est pas un compte de l'association, en est exclu. */
    public function reseaux(): array
    {
        return collect(['facebook', 'instagram', 'x', 'linkedin', 'youtube', 'bluesky', 'tiktok'])
            ->map(fn ($reseau) => (string) $this->get($reseau))
            ->filter(fn ($url) => filter_var($url, FILTER_VALIDATE_URL))
            ->values()
            ->all();
    }
}
