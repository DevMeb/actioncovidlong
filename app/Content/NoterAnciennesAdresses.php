<?php

namespace App\Content;

use Statamic\Events\EntrySaving;
use Statamic\Facades\Blink;
use Statamic\Facades\Stache;

/**
 * Quand l'adresse d'une page ou d'un article change dans l'admin (slug modifié), note son ancienne adresse et
 * celles de ses sous-pages : elles seront redirigées (301) vers les adresses actuelles.
 *
 * Les anciennes adresses sont lues dans l'index « uri » du Stache, qui n'est mis à jour qu'après cet événement.
 * Noter avant l'enregistrement est sans risque : tant qu'une adresse reste celle de l'entrée, aucune redirection
 * ne s'applique (Redirections::cible).
 */
class NoterAnciennesAdresses
{
    public function handle(EntrySaving $event): void
    {
        $entree = $event->entry;
        if (! $entree->id() || ! $entree->route()) {
            return;
        }

        $index = Stache::store('entries')->store($entree->collectionHandle())->index('uri')->load();
        $ancienne = $index->get($entree->id());

        // Adresse recalculée avec le slug saisi (Statamic la garde en cache pendant la requête).
        Blink::store('entry-uris')->forget($entree->id());
        if (! $ancienne || $ancienne === $entree->uri()) {
            return;
        }

        Redirections::noter($ancienne, $entree->id());

        // Sous-pages : leur adresse commence par celle de la page renommée.
        foreach ($entree->page()?->flattenedPages() ?? [] as $page) {
            $id = $page->entry()?->id();
            if ($id && ($adresse = $index->get($id))) {
                Redirections::noter($adresse, $id);
            }
        }
    }
}
