@extends('layout')

{{--
    « Actualités et ressources » : une seule liste, filtrable (Toutes, catégories proposées aux articles, Ressources
    et documents utiles). Un article n'y figure que si une catégorie lui a été donnée dans l'admin : les autres
    (plaidoyers, prises de position…) restent seulement dans leur rubrique.
--}}
@php
    $filtres = \App\Content\Listes::filtresActualites();
    $filtreActif = array_key_exists((string) request('filtre'), $filtres) ? (string) request('filtre') : null;
    $elements = \App\Content\Listes::actualitesEtRessources($filtreActif);
    $html = view('partials.contenu', ['blocs' => $content])->render();
    $lien = fn (?string $filtre) => request()->url().($filtre ? '?filtre='.$filtre : '').'#liste-publications';
@endphp

@section('contenu')
@include('partials.page.en-tete')

@if (trim(strip_tags($html)) !== '')
    <div class="conteneur pt-12">{!! $html !!}</div>
@endif

<section aria-labelledby="publications" id="liste-publications">
    <div class="conteneur py-16 md:py-20">
        <h2 id="publications" class="titre-section mb-8 uppercase">Dernières publications</h2>

        <nav aria-label="Filtrer les publications" class="mb-10">
            <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                <li><a href="{{ $lien(null) }}" @class(['bouton', 'bouton-sombre' => ! $filtreActif, 'bouton-contour' => $filtreActif]) @if (! $filtreActif) aria-current="true" @endif>Toutes</a></li>
                @foreach ($filtres as $valeur => $libelle)
                    <li><a href="{{ $lien($valeur) }}" @class(['bouton', 'bouton-sombre' => $filtreActif === $valeur, 'bouton-contour' => $filtreActif !== $valeur]) @if ($filtreActif === $valeur) aria-current="true" @endif>{{ $libelle }}</a></li>
                @endforeach
            </ul>
        </nav>

        @if ($elements->isEmpty())
            <p class="carte m-0 p-8 text-center text-gris-700">
                {{ $filtreActif ? 'Rien dans cette catégorie pour le moment : revenez bientôt.' : 'Aucune publication pour le moment : revenez bientôt.' }}
            </p>
        @else
            <ul class="m-0 grid list-none gap-7 p-0 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($elements as $element)
                    <li class="flex">
                        @if ($element->collectionHandle() === 'ressources')
                            <x-carte-ressource :ressource="$element" />
                        @else
                            <x-carte-article :article="$element" class="flex-1" />
                        @endif
                    </li>
                @endforeach
            </ul>
            {{ $elements->fragment('liste-publications')->links('vendor.pagination.acl') }}
        @endif
    </div>
</section>
@endsection
