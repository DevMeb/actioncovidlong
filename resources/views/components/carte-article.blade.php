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
        {{-- Sans image : simple filet aux couleurs du logo (pas de grand bloc vide). --}}
        <div class="filet-tricolore m-6 mb-0" aria-hidden="true"></div>
    @endif
    <div class="flex flex-1 flex-col gap-3 p-6">
        <div class="flex flex-col items-start gap-2 text-sm font-bold">
            <p class="m-0 flex flex-wrap items-center gap-x-3 gap-y-1">
                @if ($type?->value())
                    <span class="pastille pastille-{{ \App\Content\Rubriques::couleurDuType($type->value()) }}">{{ $type->label() }}</span>
                @endif
                @if ($rubrique)
                    <span class="text-gris-600">{{ $rubrique->title() }}</span>
                @endif
            </p>
            <time datetime="{{ $article->date()->format('Y-m-d') }}" class="whitespace-nowrap text-gris-600">{{ $article->date()->translatedFormat('j F Y') }}</time>
        </div>
        <{{ $niveau }} class="m-0 text-xl leading-snug font-bold">
            {{-- Toute la carte est cliquable, mais un seul lien est annoncé. --}}
            <a href="{{ $article->url() }}" class="text-encre no-underline after:absolute after:inset-0 hover:text-fuchsia-700">{{ $article->get('title') }}</a>
        </{{ $niveau }}>
        @if ($article->get('excerpt'))
            <p class="m-0 text-[1.0625rem] text-gris-700">{{ \Illuminate\Support\Str::limit($article->get('excerpt'), 180) }}</p>
        @endif
    </div>
</article>
