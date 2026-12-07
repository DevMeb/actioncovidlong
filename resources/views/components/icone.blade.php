@props(['nom', 'taille' => 24])
{{-- Icônes au trait (décoratives : le texte voisin porte le sens). --}}
<svg {{ $attributes->merge(['class' => 'shrink-0']) }} width="{{ $taille }}" height="{{ $taille }}" viewBox="0 0 24 24" fill="none"
     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($nom)
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('fermer') <path d="M6 6l12 12M18 6 6 18"/> @break
        @case('chevron') <path d="m6 9 6 6 6-6"/> @break
        @case('fleche') <path d="M5 12h14M13 6l6 6-6 6"/> @break
        @case('telecharger') <path d="M12 3v12M7 10l5 5 5-5M5 21h14"/> @break
        @case('externe') <path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/> @break
        @case('lecture') <path d="M8 5v14l11-7z"/> @break
        @case('horloge') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('courriel') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/> @break
        @case('document') <path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/> @break
        @case('sante') <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21.2l8.8-8.8a5.5 5.5 0 0 0 0-7.8z"/><path d="M3 12h5l2-3 3 6 2-3h6"/> @break
        @case('personnes') <circle cx="9" cy="7" r="4"/><path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/> @break
        @case('medaille') <circle cx="12" cy="8" r="6"/><path d="M8.2 13.1 7 22l5-3 5 3-1.2-8.9"/> @break
        @case('porte-voix') <path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1z"/><path d="M16 8a5 5 0 0 1 0 8"/><path d="M19 5a9 9 0 0 1 0 14"/> @break
        @case('balance') <path d="M12 3v18M5 21h14M3 7h18"/><path d="M6 7l-3 7a3 3 0 0 0 6 0zM18 7l-3 7a3 3 0 0 0 6 0z"/> @break
    @endswitch
</svg>
