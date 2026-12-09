@props(['article', 'niveau' => 'h3', 'compacte' => false, 'une' => false])
@php
    $image = $compacte ? null : \App\Content\Support\ImageResponsive::depuis($article->augmentedValue('featured_image'));
    $type = $article->augmentedValue('type')->value();
    $rubrique = \App\Content\Support\Valeurs::liste($article->augmentedValue('rubriques'))->first();
@endphp
{{-- compacte : sans image ni résumé (colonne « À la une » de l'accueil) ; une : article mis en avant, titre plus grand. --}}
<article class="carte relative flex w-full flex-col overflow-hidden transition-shadow focus-within:shadow-lg hover:shadow-lg">
    @if ($image)
        <x-image :image="$image" sizes="{{ $une ? '(min-width: 64rem) 60vw, 100vw' : '(min-width: 64rem) 30vw, (min-width: 40rem) 50vw, 100vw' }}" class="aspect-video w-full object-cover" alt="" />
    @elseif (! $compacte)
        {{-- Sans image : simple filet aux couleurs de la charte (pas de grand bloc vide). --}}
        <div class="filet-tricolore m-6 mb-0" aria-hidden="true"></div>
    @endif
    <div @class(['flex flex-1 flex-col gap-3', 'p-6' => ! $une, 'p-6 md:p-7' => $une])>
        @if ($type?->value())
            <p class="m-0"><span class="pastille pastille-{{ \App\Content\Rubriques::couleurDuType($type->value()) }}">{{ $type->label() }}</span></p>
        @endif
        <{{ $niveau }} @class(['m-0 leading-snug font-extrabold', 'text-xl' => ! $une, 'text-2xl md:text-[1.875rem] md:leading-tight' => $une])>
            {{-- Toute la carte est cliquable, mais un seul lien est annoncé. --}}
            <a href="{{ $article->url() }}" class="text-encre no-underline after:absolute after:inset-0 hover:text-fuchsia-700">{{ $article->get('title') }}</a>
        </{{ $niveau }}>
        @if (! $compacte && $article->get('excerpt'))
            <p class="m-0 text-[1.0625rem] text-gris-700">{{ \Illuminate\Support\Str::limit($article->get('excerpt'), 180) }}</p>
        @endif
        <p class="m-0 mt-auto flex flex-wrap gap-x-1.5 text-[0.9375rem] text-gris-600">
            @if ($rubrique)
                <span>{{ $rubrique->title() }}</span><span aria-hidden="true">·</span>
            @endif
            <time datetime="{{ $article->date()->format('Y-m-d') }}" class="whitespace-nowrap">{{ $article->date()->translatedFormat('j F Y') }}</time>
        </p>
    </div>
</article>
