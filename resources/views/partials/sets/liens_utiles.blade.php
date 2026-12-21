{{--
    Liens utiles visibles dans le texte (rubrique « Parcours de soins », 21/12/2026) : présentation sobre, distincte
    des encadrés (pas de fond ni de couleur), filet gris à gauche. Liens externes signalés aux lecteurs d'écran.
--}}
@php
    $valeur = fn ($v) => (string) ($v instanceof \Statamic\Fields\Value ? $v->value() : ($v ?? ''));
    $intitule = trim($valeur($set['intitule'] ?? ''));
    $liens = collect($set['liens'] instanceof \Statamic\Fields\Value ? $set['liens']->value() : ($set['liens'] ?? []))
        ->filter(fn ($l) => trim($valeur($l['titre'] ?? '')) !== '');
    $id = 'liens-'.\Illuminate\Support\Str::slug((string) ($set['id'] ?? \Illuminate\Support\Str::random(6)));
@endphp
@if ($liens->isNotEmpty())
    <div class="liens-utiles my-6 border-l-2 border-gris-400 pl-5">
        @if ($intitule !== '')
            <p id="{{ $id }}" class="m-0 mb-2 font-bold text-gris-700">{{ $intitule }}</p>
        @endif
        <ul class="flex flex-col gap-2" @if ($intitule !== '') aria-labelledby="{{ $id }}" @endif>
            @foreach ($liens as $l)
                @php($adresse = trim($valeur($l['lien'] ?? '')))
                <li>
                    @if ($adresse !== '' && preg_match('#^https?://#i', $adresse))
                        <a href="{{ $adresse }}" rel="noopener" class="break-words">{{ $valeur($l['titre']) }}<x-icone nom="externe" taille="16" class="ml-1 inline align-[-0.125em]" /><span class="sr-only"> (site externe)</span></a>
                    @else
                        {{ $valeur($l['titre']) }}
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
