{{-- Bloc « Texte et photo » : photo en noir et blanc à gauche ou à droite, empilée sur petit écran. --}}
@php
    $valeur = fn ($v) => (string) ($v instanceof \Statamic\Fields\Value ? ($v->value() instanceof \Statamic\Fields\LabeledValue ? $v->value()->value() : $v->value()) : ($v ?? ''));
    $image = \App\Content\Support\ImageResponsive::depuis($set['image'] ?? null);
    $aDroite = $valeur($set['position'] ?? 'gauche') === 'droite';
@endphp
<div class="bloc-large @container my-10">
    <div class="grid items-center gap-6 @2xl:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] @2xl:gap-10">
        @if ($image)
            <x-image :image="$image" sizes="(min-width: 64rem) 25rem, 100vw"
                     :class="\Illuminate\Support\Arr::toCssClasses(['aspect-[4/5] w-full rounded-image object-cover grayscale @max-2xl:max-h-[28rem]', '@2xl:order-last' => $aDroite])" />
        @endif
        <div class="flex flex-col gap-4">
            @foreach (preg_split('/\R\s*\R/', trim($valeur($set['texte'] ?? ''))) as $paragraphe)
                <p class="m-0">{{ $paragraphe }}</p>
            @endforeach
        </div>
    </div>
</div>
