{{--
    Encadré de l'association (rubrique « Parcours de soins », 21/12/2026) : « Constat de terrain – ACL » (rose de la
    charte) ou « Point de vigilance – ACL » (bleu). Trait vertical de couleur, fond très légèrement teinté, titre en
    capitales. Le type se lit dans le titre (pas seulement dans la couleur) ; titre hors sommaire (paragraphe, pas H2).
    role="note" plutôt qu'<aside> : plusieurs encadrés par page ne créent pas de régions de repère en double.
--}}
@php
    $valeur = fn ($v) => (string) ($v instanceof \Statamic\Fields\Value ? ($v->value() instanceof \Statamic\Fields\LabeledValue ? $v->value()->value() : $v->value()) : ($v ?? ''));
    $genre = $valeur($set['genre'] ?? 'constat') === 'vigilance' ? 'vigilance' : 'constat';
    $titre = trim($valeur($set['titre'] ?? '')) ?: ['constat' => 'Constat de terrain – ACL', 'vigilance' => 'Point de vigilance – ACL'][$genre];
    $sousTitre = trim($valeur($set['sous_titre'] ?? ''));
    $id = 'encadre-'.\Illuminate\Support\Str::slug((string) ($set['id'] ?? \Illuminate\Support\Str::random(6)));
@endphp
<div role="note" aria-labelledby="{{ $id }}" class="encadre-acl encadre-{{ $genre }} my-8 border-l-6 py-5 pr-5 pl-5 sm:py-6 sm:pr-7 sm:pl-7">
    <p id="{{ $id }}" class="encadre-acl-titre m-0 mb-3 font-display text-base font-extrabold tracking-[0.06em] uppercase">{{ $titre }}</p>
    <div class="flex flex-col gap-3">
        @if ($sousTitre !== '')
            <p class="m-0 font-bold text-encre">{{ $sousTitre }}</p>
        @endif
        @foreach (preg_split('/\R\s*\R/', trim($valeur($set['texte'] ?? ''))) as $paragraphe)
            @if (trim($paragraphe) !== '')
                <p class="m-0">{{ $paragraphe }}</p>
            @endif
        @endforeach
    </div>
</div>
