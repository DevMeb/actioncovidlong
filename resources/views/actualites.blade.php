@extends('layout')

@php
    $types = \App\Content\Listes::typesPresents();
    $typeActif = $types->has(request('type')) ? request('type') : null;
    $articles = \App\Content\Listes::articles(null, $typeActif);
    $genres = \App\Content\Listes::genresPresents();
    $genreActif = $genres->has(request('ressources')) ? request('ressources') : null;
    $ressources = \App\Content\Listes::ressources($genreActif);
    $html = view('partials.contenu', ['blocs' => $content])->render();
@endphp

@section('contenu')
@include('partials.page.en-tete')

@if (trim(strip_tags($html)) !== '')
    <div class="conteneur pt-12">{!! $html !!}</div>
@endif

@include('partials.liste-articles', [
    'articles' => $articles,
    'types' => $types,
    'typeActif' => $typeActif,
    'titreListe' => 'Dernières publications',
    'idListe' => 'publications',
    'fondGris' => false,
])

<section aria-labelledby="titre-ressources" id="liste-ressources" class="bg-gris-100">
    <div class="conteneur py-16 md:py-20">
        <h2 id="titre-ressources" class="titre-section mb-8 uppercase">Ressources</h2>

        @if ($genres->count() > 1)
            <nav aria-label="Filtrer les ressources par type" class="mb-10">
                <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                    <li><a href="{{ request()->url() }}#liste-ressources" @class(['bouton', 'bouton-sombre' => ! $genreActif, 'bouton-contour' => $genreActif]) @if (! $genreActif) aria-current="true" @endif>Toutes</a></li>
                    @foreach ($genres as $valeur => $libelle)
                        <li><a href="{{ request()->url() }}?ressources={{ $valeur }}#liste-ressources" @class(['bouton', 'bouton-sombre' => $genreActif === $valeur, 'bouton-contour' => $genreActif !== $valeur]) @if ($genreActif === $valeur) aria-current="true" @endif>{{ $libelle }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($ressources->isEmpty())
            <p class="carte m-0 p-8 text-center text-gris-700">Aucune ressource pour le moment : revenez bientôt.</p>
        @else
            <ul class="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
                @foreach ($ressources as $ressource)
                    @php
                        $fichier = $ressource->augmentedValue('file')->value();
                        $url = (string) $ressource->get('url');
                        $genre = $ressource->augmentedValue('kind')->value();
                    @endphp
                    <li class="carte flex flex-col gap-3 p-6">
                        @if ($genre?->value())
                            <p class="m-0"><span class="pastille pastille-vert">{{ $genre->label() }}</span></p>
                        @endif
                        <h3 class="m-0 text-xl font-bold">{{ $ressource->get('title') }}</h3>
                        @if ($ressource->get('description'))
                            <p class="m-0 text-gris-700">{{ $ressource->get('description') }}</p>
                        @endif
                        <p class="m-0 mt-auto flex flex-wrap gap-3 pt-2">
                            @if ($fichier instanceof \Statamic\Contracts\Assets\Asset)
                                <a href="{{ $fichier->url() }}" class="bouton bouton-sombre" download>
                                    <x-icone nom="telecharger" taille="20" />
                                    Télécharger <span class="font-normal">({{ strtoupper($fichier->extension()) }}, {{ \App\Content\Support\Fichier::poids((int) $fichier->size()) }})</span>
                                </a>
                            @endif
                            @if ($url)
                                <a href="{{ $url }}" class="bouton bouton-contour" rel="noopener" target="_blank">
                                    Consulter <x-icone nom="externe" taille="20" /><span class="sr-only"> (site externe, nouvelle fenêtre)</span>
                                </a>
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
            {{ $ressources->fragment('liste-ressources')->links('vendor.pagination.acl') }}
        @endif
    </div>
</section>
@endsection
