{{--
    Fiches d'établissements de soins (page « Les ressources de soins par territoire », 21/12/2026) : une carte par
    établissement, deux par ligne quand la place le permet. Nom en H4 (sous « ### Les établissements… » de la page).
--}}
@php
    $valeur = fn ($v) => trim((string) ($v instanceof \Statamic\Fields\Value ? $v->value() : ($v ?? '')));
    $fiches = collect($set['etablissements'] instanceof \Statamic\Fields\Value ? $set['etablissements']->value() : ($set['etablissements'] ?? []))
        ->filter(fn ($f) => $valeur($f['nom'] ?? '') !== '');
@endphp
@if ($fiches->isNotEmpty())
    <ul class="bloc-large etablissements my-8 grid list-none gap-5 p-0 md:grid-cols-2">
        @foreach ($fiches as $f)
            @php
                $site = $valeur($f['site'] ?? '');
                $telephone = $valeur($f['telephone'] ?? '');
            @endphp
            <li class="carte flex flex-col gap-3 border-t-6 border-t-bleu-500 p-6">
                <h4 class="m-0 font-display text-xl leading-tight font-extrabold">{{ $valeur($f['nom']) }}</h4>
                @if ($valeur($f['service'] ?? '') !== '')
                    <p class="m-0 font-bold text-bleu-700">{{ $valeur($f['service']) }}</p>
                @endif
                @if ($valeur($f['adresse'] ?? '') !== '')
                    <address class="m-0 not-italic">{!! nl2br(e($valeur($f['adresse'])), false) !!}</address>
                @endif
                @if ($telephone !== '')
                    <p class="m-0">Téléphone : <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telephone) }}">{{ $telephone }}</a></p>
                @endif
                @if ($site !== '' && preg_match('#^https?://#i', $site))
                    <p class="m-0">Site internet : <a href="{{ $site }}" rel="noopener" class="break-all">{{ $site }}<span class="sr-only"> (site externe)</span></a></p>
                @endif
                @if ($valeur($f['precisions'] ?? '') !== '')
                    <p class="m-0 text-gris-700">{!! nl2br(e($valeur($f['precisions'])), false) !!}</p>
                @endif
            </li>
        @endforeach
    </ul>
@endif
