@php($lien = (string) (($set['lien'] ?? null) instanceof \Statamic\Fields\Value ? $set['lien']->value() : ($set['lien'] ?? '')))
@if ($lien && filled((string) $set['texte']))
    <p class="my-6">
        <a href="{{ $lien }}" class="bouton bouton-sombre" @if (str_starts_with($lien, 'http')) rel="noopener" @endif>
            {{ $set['texte'] }}
            <x-icone :nom="str_starts_with($lien, 'http') ? 'externe' : 'fleche'" taille="20" />
        </a>
    </p>
@endif
