@php
    $id = $champ['id'];
    $aide = filled($champ['instructions'] ?? null) ? $id.'-aide' : null;
    $erreur = filled($champ['error'] ?? null) ? $id.'-erreur' : null;
    $decrit = trim(implode(' ', array_filter([$aide, $erreur])));
    $valeur = $champ['old'] ?? $champ['value'] ?? null;
    $obligatoire = in_array('required', $champ['validate'] ?? [], true);
@endphp

<div>
    @if ($champ['type'] === 'checkboxes')
        <fieldset @if ($decrit) aria-describedby="{{ $decrit }}" @endif>
            <legend>{{ $champ['display'] }}@if ($obligatoire) (obligatoire)@endif</legend>
            @if ($aide)<p id="{{ $aide }}">{{ $champ['instructions'] }}</p>@endif
            @foreach ($champ['options'] as $cle => $libelle)
                <div>
                    <input type="checkbox" id="{{ $id }}-{{ $cle }}" name="{{ $champ['handle'] }}[]" value="{{ $cle }}"
                           @checked(in_array($cle, (array) $valeur, true)) @if ($obligatoire) required @endif
                           @if ($erreur) aria-invalid="true" @endif>
                    <label for="{{ $id }}-{{ $cle }}">{{ $libelle }}</label>
                </div>
            @endforeach
            @if ($erreur)<p id="{{ $erreur }}">{{ $champ['error'] }}</p>@endif
        </fieldset>
    @else
        <label for="{{ $id }}">{{ $champ['display'] }}@if ($obligatoire) (obligatoire)@endif</label>
        @if ($aide)<p id="{{ $aide }}">{{ $champ['instructions'] }}</p>@endif

        @if ($champ['type'] === 'select')
            <select id="{{ $id }}" name="{{ $champ['handle'] }}" @if ($obligatoire) required @endif
                    @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>
                <option value="">Choisissez…</option>
                @foreach ($champ['options'] as $cle => $libelle)
                    <option value="{{ $cle }}" @selected((string) $valeur === (string) $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        @elseif ($champ['type'] === 'textarea')
            <textarea id="{{ $id }}" name="{{ $champ['handle'] }}" rows="8" @if ($obligatoire) required @endif
                      @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>{{ $valeur }}</textarea>
        @else
            <input type="{{ $champ['input_type'] ?? 'text' }}" id="{{ $id }}" name="{{ $champ['handle'] }}" value="{{ $valeur }}"
                   @if (filled($champ['autocomplete'] ?? null)) autocomplete="{{ $champ['autocomplete'] }}" @endif
                   @if ($obligatoire) required @endif
                   @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>
        @endif

        @if ($erreur)<p id="{{ $erreur }}">{{ $champ['error'] }}</p>@endif
    @endif
</div>
