<div class="flex flex-col gap-4">
    <p class="m-0 flex items-center gap-3">
        <x-icone nom="courriel" class="text-fuchsia-700" />
        @if ($site['email_valide'])
            <a href="mailto:{{ $site['email'] }}" class="font-bold">{{ $site['email'] }}</a>
        @else
            <span>{{ $site['email'] }}</span>
        @endif
    </p>
    @if ($site['reseaux'])
        <ul class="m-0 flex list-none flex-wrap gap-2 p-0" aria-label="Réseaux sociaux">
            @foreach ($site['reseaux'] as $reseau)
                <li><a href="{{ $reseau['url'] }}" rel="noopener" class="bouton bouton-contour">{{ $reseau['libelle'] }}</a></li>
            @endforeach
        </ul>
    @endif
</div>
