{{--
    Rendu d'un champ Bard (texte riche + éléments insérés).
    Paramètres : $blocs (Value ou tableau), $sommaire (App\Content\Support\Sommaire, facultatif).
--}}
@php
    $valeur = $blocs instanceof \Statamic\Fields\Value ? $blocs->value() : $blocs;
    $sommaire ??= new \App\Content\Support\Sommaire;
    $variables = $variables ?? false;
    $texte = fn (string $html) => $sommaire->ancrer($variables ? app(\App\Content\Support\VariablesGlobales::class)->remplacer($html) : $html);
@endphp
@if (is_string($valeur) && trim($valeur) !== '')
    <div class="texte-riche">{!! $texte($valeur) !!}</div>
@elseif (is_iterable($valeur))
    <div class="texte-riche">
        @foreach ($valeur as $bloc)
            @if (($bloc['type'] ?? null) === 'text')
                {!! $texte((string) $bloc['text']) !!}
            @elseif (view()->exists('partials.sets.'.($bloc['type'] ?? '')))
                @include('partials.sets.'.$bloc['type'], ['set' => $bloc])
            @endif
        @endforeach
    </div>
@endif
