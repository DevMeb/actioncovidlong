@php($image = \App\Content\Support\ImageResponsive::depuis($set['image'] ?? null))
@if ($image)
    <figure class="my-8">
        <x-image :image="$image" sizes="(min-width: 48rem) 42rem, 100vw" class="h-auto w-full rounded-image" />
        @if (filled((string) ($set['legende'] ?? '')) || filled((string) ($set['credit'] ?? '')))
            <figcaption class="mt-2 text-[0.9375rem] text-gris-600">
                {{ $set['legende'] }}
                @if (filled((string) ($set['credit'] ?? '')))
                    <span class="whitespace-nowrap">— Crédit : {{ $set['credit'] }}</span>
                @endif
            </figcaption>
        @endif
    </figure>
@endif
