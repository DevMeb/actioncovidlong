@props(['ressource'])
@php
    $fichier = $ressource->augmentedValue('file')->value();
    $url = (string) $ressource->get('url');
    $genre = $ressource->augmentedValue('kind')->value();
@endphp
{{-- Ressource (document, lien, étude…) : pas de page propre, on télécharge ou on consulte directement. --}}
<article class="carte flex w-full flex-col gap-3 p-6">
    <div class="filet-tricolore mb-1" aria-hidden="true"></div>
    <p class="m-0"><span class="pastille pastille-vert">{{ $genre?->value() ? $genre->label() : 'Ressource' }}</span></p>
    <h3 class="m-0 text-xl leading-snug font-extrabold">{{ $ressource->get('title') }}</h3>
    @if ($ressource->get('description'))
        <p class="m-0 text-[1.0625rem] text-gris-700">{{ $ressource->get('description') }}</p>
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
</article>
