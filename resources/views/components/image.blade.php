@props(['image', 'sizes' => '100vw', 'chargement' => 'lazy', 'prioritaire' => false])
{{-- $image : tableau de App\Content\Support\ImageResponsive. alt="" passé en attribut : image décorative.
     Point focal de l'admin : object-position, utile quand l'image est recadrée (object-cover). --}}
@if ($image)
    <img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="{{ $sizes }}" alt="{{ $attributes->get('alt', $image['alt']) }}"
         @if ($image['width']) width="{{ $image['width'] }}" height="{{ $image['height'] }}" @endif
         @if (! empty($image['position'])) style="object-position: {{ $image['position'] }}" @endif
         loading="{{ $prioritaire ? 'eager' : $chargement }}" @if ($prioritaire) fetchpriority="high" @else decoding="async" @endif {{ $attributes->except('alt') }}>
@endif
