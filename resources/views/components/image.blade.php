@props(['image', 'sizes' => '100vw', 'chargement' => 'lazy'])
{{-- $image : tableau de App\Content\Support\ImageResponsive. --}}
@if ($image)
    <img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="{{ $sizes }}" alt="{{ $image['alt'] }}"
         @if ($image['width']) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif
         loading="{{ $chargement }}" decoding="async" {{ $attributes }}>
@endif
