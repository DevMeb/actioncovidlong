@props(['article', 'niveau' => 'h3'])
@php
    $image = \App\Content\Support\ImageResponsive::depuis($article->augmentedValue('featured_image'));
    $type = $article->augmentedValue('type')->value();
    $rubrique = \App\Content\Support\Valeurs::liste($article->augmentedValue('rubriques'))->first();
@endphp
<article class="carte relative flex flex-col overflow-hidden transition-shadow focus-within:shadow-lg hover:shadow-lg">
    @if ($image)
        <x-image :image="$image" sizes="(min-width: 64rem) 30vw, (min-width: 40rem) 50vw, 100vw" class="aspect-video w-full object-cover" alt="" />
    @else
        {{-- Repli sans image : bloc neutre aux couleurs du logo. --}}
        <div class="flex aspect-video items-center justify-center bg-gris-100" aria-hidden="true">
            <div class="filet-tricolore"></div>
        </div>
    @endif
    <div class="flex flex-1 flex-col gap-3 p-6">
        <p class="m-0 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-bold">
            @if ($type?->value())
                <span class="pastille pastille-{{ \App\Content\Rubriques::couleurDuType($type->value()) }}">{{ $type->label() }}</span>
            @endif
            <span class="text-gris-600">
                @if ($rubrique){{ $rubrique->title() }} · @endif
                <time datetime="{{ $article->date()->format('Y-m-d') }}">{{ $article->date()->translatedFormat('j F Y') }}</time>
            </span>
        </p>
        <{{ $niveau }} class="m-0 text-xl leading-snug font-bold">
            {{-- Toute la carte est cliquable, mais un seul lien est annoncé. --}}
            <a href="{{ $article->url() }}" class="text-encre no-underline after:absolute after:inset-0 hover:text-fuchsia-700">{{ $article->get('title') }}</a>
        </{{ $niveau }}>
        @if ($article->get('excerpt'))
            <p class="m-0 text-[1.0625rem] text-gris-700">{{ \Illuminate\Support\Str::limit($article->get('excerpt'), 180) }}</p>
        @endif
    </div>
</article>
