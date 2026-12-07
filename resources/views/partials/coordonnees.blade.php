@php
    $courriel = (string) $association->email;
    $reseaux = collect(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'bluesky' => 'Bluesky'])
        ->map(fn ($nom, $cle) => ['nom' => $nom, 'url' => (string) $association->{$cle}])
        ->filter(fn ($reseau) => filter_var($reseau['url'], FILTER_VALIDATE_URL));
@endphp

<p>
    E-mail :
    @if (filter_var($courriel, FILTER_VALIDATE_EMAIL))
        <a href="mailto:{{ $courriel }}">{{ $courriel }}</a>
    @else
        {{ $courriel }}
    @endif
</p>

@if ($reseaux->isNotEmpty())
    <ul aria-label="Réseaux sociaux">
        @foreach ($reseaux as $reseau)
            <li><a href="{{ $reseau['url'] }}" rel="noopener">{{ $reseau['nom'] }}</a></li>
        @endforeach
    </ul>
@endif
