@extends('layout')

@php
    $article = \Statamic\Facades\Entry::find((string) $id);
    $sommaire = new \App\Content\Support\Sommaire;
    $image = \App\Content\Support\ImageResponsive::depuis($featured_image);
    $typeValeur = $type->value();
    $termes = \App\Content\Support\Valeurs::liste($rubriques);
    $html = view('partials.contenu', ['blocs' => $content, 'sommaire' => $sommaire])->render();
    $minutes = \App\Content\Support\TempsDeLecture::minutes($excerpt.' '.$html);
    $urlAbsolue = \App\Seo\Url::absolue($article->url());
    $partages = [
        'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($urlAbsolue),
        'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url='.urlencode($urlAbsolue),
        'X (Twitter)' => 'https://x.com/intent/post?url='.urlencode($urlAbsolue).'&text='.urlencode((string) $title),
        'Bluesky' => 'https://bsky.app/intent/compose?text='.urlencode($title.' '.$urlAbsolue),
        'E-mail' => 'mailto:?subject='.rawurlencode((string) $title).'&body='.rawurlencode($urlAbsolue),
    ];
    $lies = \Statamic\Facades\Entry::query()->where('collection', 'articles')->whereStatus('published')
        ->where('id', '!=', $article->id())
        ->when($termes->first(), fn ($q, $t) => $q->whereTaxonomy('rubriques::'.$t->slug()))
        ->orderByDesc('date')->limit(3)->get();
    $avertissement = \Statamic\Facades\GlobalSet::findByHandle('avertissement_medical')?->inDefaultSite()?->get('texte');
@endphp

@section('contenu')
<article>
    <header class="sur-fond-sombre border-t border-gris-800 bg-nuit text-white">
        <div class="conteneur pt-10 pb-12 md:pt-14 md:pb-16">
            <x-fil-ariane :etapes="\App\Content\FilAriane::pour($article)" class="mb-6" />
            <p class="m-0 mb-5 flex flex-wrap items-center gap-2">
                @if ($typeValeur?->value())
                    <span class="pastille pastille-{{ \App\Content\Rubriques::couleurDuType($typeValeur->value()) }}">{{ $typeValeur->label() }}</span>
                @endif
                @foreach ($termes as $terme)
                    @php($pageRubrique = \App\Content\Rubriques::pagePour($terme->slug()))
                    @if ($pageRubrique)
                        <a href="{{ $pageRubrique->url() }}" class="pastille border border-gris-400 text-white no-underline hover:border-white hover:text-white">{{ $terme->title() }}</a>
                    @else
                        <span class="pastille border border-gris-400 text-white">{{ $terme->title() }}</span>
                    @endif
                @endforeach
            </p>
            {{-- Titre d'article souvent long : très gras, sans capitales (lisibilité). --}}
            <h1 class="m-0 max-w-5xl text-[clamp(1.75rem,4.5vw,3.25rem)] leading-[1.1] font-black">{{ $title }}</h1>
            <div class="barre-fuchsia mt-6" aria-hidden="true"></div>
            <p class="mt-6 mb-0 flex flex-wrap items-center gap-x-5 gap-y-1 text-gris-300">
                <time datetime="{{ $article->date()->format('Y-m-d') }}">Publié le {{ $article->date()->translatedFormat('j F Y') }}</time>
                <span class="inline-flex items-center gap-1.5"><x-icone nom="horloge" taille="18" /> {{ $minutes }} min de lecture</span>
                @if ($author->value())
                    <span>Par {{ $author }}</span>
                @endif
            </p>
        </div>
    </header>

    <div class="conteneur py-10 md:py-14">
        <div class="mx-auto max-w-[68ch]">
            {{-- Résumé en tête : aide à la lecture (fatigue cognitive). --}}
            <div class="mb-10 rounded-carte border-t-6 border-fuchsia-500 bg-fuchsia-50 p-6">
                <p class="surtitre mb-2 text-fuchsia-700">En bref</p>
                <p class="m-0 text-xl leading-normal">{{ $excerpt }}</p>
            </div>

            @if ($image)
                <figure class="mb-10">
                    <x-image :image="$image" sizes="(min-width: 48rem) 42rem, 100vw" :prioritaire="true" class="h-auto w-full rounded-image" />
                </figure>
            @endif

            @if ($sommaire->estUtile())
                <div class="mb-10">@include('partials.page.sommaire', ['sommaire' => $sommaire])</div>
            @endif

            {!! $html !!}

            @php($documentsJoints = \App\Content\Support\Valeurs::liste($documents))
            @if ($documentsJoints->isNotEmpty())
                <section class="mt-12" aria-labelledby="titre-documents">
                    <h2 id="titre-documents" class="text-2xl font-extrabold">Documents à télécharger</h2>
                    @foreach ($documentsJoints as $document)
                        @include('partials.document', ['fichier' => $document, 'libelle' => ''])
                    @endforeach
                </section>
            @endif

            @include('partials.sources', ['entree' => $article])

            @if ($avertissement)
                <p class="mt-12 rounded-xl bg-gris-100 px-5.5 py-4.5 text-[0.9375rem] text-gris-700">{{ $avertissement }}</p>
            @endif

            <section class="mt-10 border-t border-gris-300 pt-8" aria-labelledby="titre-partage">
                <h2 id="titre-partage" class="surtitre mb-4 text-gris-600">Partager cet article</h2>
                <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                    @foreach ($partages as $reseau => $lien)
                        <li><a href="{{ $lien }}" class="bouton bouton-contour" rel="noopener" @if (! str_starts_with($lien, 'mailto:')) target="_blank" @endif>{{ $reseau }}@if (! str_starts_with($lien, 'mailto:'))<span class="sr-only"> (nouvelle fenêtre)</span>@endif</a></li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
</article>

@if ($lies->isNotEmpty())
    <section class="bg-gris-100" aria-labelledby="titre-lies">
        <div class="conteneur py-16">
            <h2 id="titre-lies" class="titre-section mb-8 uppercase">À lire aussi</h2>
            <ul class="m-0 grid list-none gap-7 p-0 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($lies as $lie)
                    <li class="flex"><x-carte-article :article="$lie" /></li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
@endsection
