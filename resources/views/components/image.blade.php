@props(['image', 'sizes' => '100vw', 'chargement' => 'lazy', 'prioritaire' => false])
{{-- $image : tableau de App\Content\Support\ImageResponsive. --}}
@if ($image)
    <img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="{{ $sizes }}" alt="{{ $image['alt'] }}"
         @if ($image['width']) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif
         loading="{{ $prioritaire ? 'eager' : $chargement }}" @if ($prioritaire) fetchpriority="high" @else decoding="async" @endif {{ $attributes }}>
@endif
