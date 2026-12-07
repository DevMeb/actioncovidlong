{{-- Rendu provisoire d'un champ Bard (étape 3) : texte + aperçu des éléments insérés. --}}
@foreach (($blocs instanceof \Statamic\Fields\Value ? $blocs->value() : $blocs) ?? [] as $bloc)
    @if ($bloc['type'] === 'text')
        {!! $bloc['text'] !!}
    @else
        <p data-set="{{ $bloc['type'] }}">[{{ $bloc['type'] }}]</p>
    @endif
@endforeach
