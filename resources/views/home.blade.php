@extends('layout')

@php
    [$titrePrincipal, $titreSecondaire] = array_pad(explode(' – ', (string) $title, 2), 2, null);
    [$sloganDebut, $sloganFin] = array_pad(explode(', ', $site['slogan'] ?? '', 2), 2, null);
    // Classes complètes (Tailwind ne détecte pas les classes construites dynamiquement).
    $couleursTexte = ['fuchsia' => 'text-fuchsia-700', 'bleu' => 'text-bleu-700', 'vert' => 'text-vert-700'];
    $couleursDecor = ['fuchsia' => 'bg-fuchsia-500', 'bleu' => 'bg-bleu-500', 'vert' => 'bg-vert-500'];
    $couleursSurNuit = ['fuchsia' => 'text-fuchsia-300', 'bleu' => 'text-bleu-300', 'vert' => 'text-vert-300'];
    $icones = ['sante', 'personnes', 'medaille', 'porte-voix', 'balance'];
    $photos = \App\Content\Support\Valeurs::liste($mobilisations_photos)
        ->map(fn ($photo) => \App\Content\Support\ImageResponsive::depuis($photo))->filter()->values();
    if ($photos->isEmpty()) {
        $photos = collect([\App\Content\Support\ImageResponsive::marque('mosaique-actions', [480, 960, 1600], 1800, 1800,
            'Mosaïque de photos en noir et blanc des mobilisations de l’association : rassemblements devant des hôpitaux, pancartes « Urgence sanitaire », « Recherche et traitements », « Ce n’est pas dans notre tête, c’est dans nos organes »')]);
    }
    $escargot = \App\Content\Support\ImageResponsive::depuis($comprendre_image)
        ?? \App\Content\Support\ImageResponsive::marque('escargot', [480, 960], 960, 948,
            'Illustration : un escargot sous oxygène, portant un virus en ballon, avec le texte « Le COVID loooong »');
    $publications = \App\Seo\Publications::class;
    $articles = app($publications)->articles((int) ($publications_nombre->value() ?: 3));
    $lienPublications = $publications_lien->value();
    $lienBandeau = $mobilisations_lien->value();
@endphp

@section('contenu')
{{-- BANDEAU PRINCIPAL --}}
<section class="conteneur grid items-center gap-12 py-14 md:py-20 lg:grid-cols-2 lg:gap-16">
    <div class="flex flex-col gap-6">
        @if ($site['statut'])
            <p class="surtitre text-vert-700">{{ $site['statut'] }}</p>
        @endif
        <h1 class="m-0 text-[2.5rem] leading-[1.1] font-extrabold md:text-[3.25rem]">
            {{ $titrePrincipal }}
            @if ($titreSecondaire)
                <span class="mt-1 block text-[1.75rem] font-bold text-gris-600 md:text-4xl">{{ $titreSecondaire }}</span>
            @endif
        </h1>
        @if ($site['slogan'])
            <p class="m-0 font-display text-2xl leading-tight font-bold md:text-[1.75rem]">
                @if ($sloganFin)
                    <span class="text-fuchsia-700">{{ $sloganDebut }},</span> <span class="text-bleu-700">{{ $sloganFin }}</span>
                @else
                    <span class="text-fuchsia-700">{{ $site['slogan'] }}</span>
                @endif
            </p>
        @endif
        @if ($site['axes'])
            {{-- Les trois axes : texte simple (pas de forme de bouton), une marque de couleur par axe comme le ruban du logo. --}}
            <ul class="m-0 flex list-none flex-wrap gap-x-6 gap-y-2 p-0 font-display text-lg font-bold">
                @foreach ($site['axes'] as $axe)
                    <li class="flex items-center gap-2.5 {{ $couleursTexte[$axe['couleur'] ?? 'fuchsia'] ?? 'text-fuchsia-700' }}">
                        <span class="h-1.5 w-5 rounded-full {{ $couleursDecor[$axe['couleur'] ?? 'fuchsia'] ?? 'bg-fuchsia-500' }}" aria-hidden="true"></span>
                        {{ $axe['libelle'] }}
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($hero_boutons->value())
            <div class="mt-2 flex flex-wrap gap-3.5">
                @foreach ($hero_boutons->value() as $bouton)
                    <a href="{{ $bouton['lien'] }}" @class(['bouton bouton-grand', 'bouton-sombre' => $loop->first, 'bouton-contour' => ! $loop->first])>{{ $bouton['texte'] }}</a>
                @endforeach
            </div>
        @endif
    </div>

    <figure class="relative m-0 mr-6 mb-6">
        <div class="absolute inset-0 translate-x-6 translate-y-6 rounded-image bg-fuchsia-500" aria-hidden="true"></div>
        @if ($photos->count() === 1)
            <x-image :image="$photos->first()" sizes="(min-width: 64rem) 40vw, 100vw" :prioritaire="true"
                     class="relative block aspect-square w-full rounded-image object-cover grayscale" />
        @else
            <div class="relative grid aspect-square grid-cols-2 gap-1 overflow-hidden rounded-image bg-white">
                @foreach ($photos as $photo)
                    <x-image :image="$photo" sizes="(min-width: 64rem) 20vw, 50vw" chargement="eager" class="size-full object-cover grayscale" />
                @endforeach
            </div>
        @endif
    </figure>
</section>

{{-- PRÉSENTATION --}}
@if ($presentation->value() || $phrase_forte->value())
    <section class="bg-gris-50" @if ($presentation_titre->value()) aria-labelledby="titre-presentation" @endif>
        <div class="conteneur grid gap-12 py-16 md:py-24 lg:grid-cols-[2fr_3fr] lg:gap-16">
            <div>
                @if ($presentation_titre->value())
                    <h2 id="titre-presentation" class="titre-section mb-6">{{ $presentation_titre }}</h2>
                @endif
                <div class="filet-tricolore" aria-hidden="true"></div>
            </div>
            <div class="flex max-w-[42.5rem] flex-col gap-4.5 text-[1.1875rem]">
                @include('partials.contenu', ['blocs' => $presentation])
                @if ($phrase_forte->value())
                    <p class="m-0 mt-2 font-display text-xl font-bold text-fuchsia-700">{{ $phrase_forte }}</p>
                @endif
            </div>
        </div>
    </section>
@endif

{{-- ENGAGEMENTS --}}
@if ($engagements->value())
    <section class="conteneur py-16 md:py-24" aria-labelledby="titre-engagements">
        <h2 id="titre-engagements" class="titre-section mb-8 md:mb-10">{{ $engagements_titre }}</h2>
        {{-- Liste compacte : une ligne par engagement, sans cartes (cinq mots ne justifient pas cinq blocs). --}}
        <ul class="m-0 grid list-none grid-cols-1 gap-x-8 gap-y-5 p-0 min-[30rem]:grid-cols-2 lg:grid-cols-5">
            @foreach ($engagements->value() as $engagement)
                <li class="flex items-start gap-3 lg:border-l-2 lg:border-fuchsia-200 lg:pl-5">
                    <x-icone :nom="$icones[$loop->index % 5]" taille="26" class="mt-0.5 text-fuchsia-700" />
                    <span class="flex flex-col gap-1">
                        <span class="font-display text-lg leading-snug font-bold">{{ $engagement['titre'] }}</span>
                        @if (filled((string) ($engagement['texte'] ?? '')))
                            <span class="text-base text-gris-700">{{ $engagement['texte'] }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@endif

{{-- COMPRENDRE LE COVID LONG --}}
<section class="bg-fuchsia-50" aria-labelledby="titre-comprendre">
    <div class="conteneur grid items-center gap-12 py-16 md:grid-cols-[minmax(0,24rem)_1fr] md:py-22 lg:gap-14">
        {{-- mix-blend-multiply : le fond blanc de l'illustration prend la couleur de la section (pas de recadrage : la queue de l'escargot dépasse du disque). --}}
        <x-image :image="$escargot" sizes="(min-width: 48rem) 24rem, 80vw" class="mx-auto h-auto w-full max-w-sm mix-blend-multiply" />
        <div class="flex flex-col gap-5">
            @if ($comprendre_surtitre->value())
                <p class="surtitre text-fuchsia-700">{{ $comprendre_surtitre }}</p>
            @endif
            <h2 id="titre-comprendre" class="titre-section">{{ $comprendre_titre }}</h2>
            @if ($comprendre_accroche->value())
                <p class="m-0 max-w-[38.75rem] text-[1.1875rem]">{{ $comprendre_accroche }}</p>
            @endif
            @php($pagesComprendre = \App\Content\Support\Valeurs::liste($comprendre_liens))
            @if ($pagesComprendre->isNotEmpty())
                <ul class="m-0 mt-2 grid list-none gap-4 p-0 sm:grid-cols-2">
                    @foreach ($pagesComprendre as $page)
                        <li>
                            <a href="{{ $page->url() }}" class="flex min-h-11 items-center justify-between gap-3 rounded-[0.875rem] border border-fuchsia-200 bg-white px-6 py-5.5 font-display font-bold text-encre no-underline transition-colors hover:border-fuchsia-700 hover:text-fuchsia-700">
                                <span>{{ $page->get('title') }}</span>
                                <x-icone nom="fleche" class="text-fuchsia-700" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>

{{-- DERNIÈRES PUBLICATIONS (masquées tant qu'aucun article n'est publié) --}}
@if ($articles->isNotEmpty())
    <section class="conteneur py-16 md:py-24" aria-labelledby="titre-publications">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
            <h2 id="titre-publications" class="titre-section">{{ $publications_titre }}</h2>
            @if ($lienPublications && $publications_lien_texte->value())
                <a href="{{ $lienPublications->url() }}" class="inline-flex items-center gap-2 font-bold">
                    {{ $publications_lien_texte }} <x-icone nom="fleche" taille="20" />
                </a>
            @endif
        </div>
        <ul class="m-0 grid list-none gap-7 p-0 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($articles as $article)
                <li class="flex"><x-carte-article :article="$article" /></li>
            @endforeach
        </ul>
    </section>
@endif

{{-- BANDEAU FINAL --}}
@if ($mobilisations_titre->value())
    <section class="sur-fond-sombre bg-nuit text-white">
        <div class="conteneur flex flex-wrap items-center justify-between gap-10 py-16 md:py-22">
            <div class="flex max-w-3xl flex-col gap-4">
                <p class="m-0 font-display text-[1.75rem] leading-tight font-extrabold md:text-[2.5rem]">{{ $mobilisations_titre }}</p>
                @if ($site['axes'])
                    <p class="m-0 font-display text-lg font-bold">
                        @foreach ($site['axes'] as $axe)
                            <span class="{{ $couleursSurNuit[$axe['couleur'] ?? 'fuchsia'] ?? 'text-fuchsia-300' }}">{{ $axe['libelle'] }}</span>@if (! $loop->last) – @endif
                        @endforeach
                    </p>
                @endif
            </div>
            @if ($lienBandeau)
                <a href="{{ $lienBandeau->url() }}" class="bouton bouton-clair bouton-grand">{{ $lienBandeau->get('title') }}</a>
            @endif
        </div>
    </section>
@endif
@endsection
