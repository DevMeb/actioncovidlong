@php
    $id = $champ['id'];
    $aide = filled($champ['instructions'] ?? null) ? $id.'-aide' : null;
    $erreur = filled($champ['error'] ?? null) ? $id.'-erreur' : null;
    $decrit = trim(implode(' ', array_filter([$aide, $erreur])));
    $valeur = $champ['old'] ?? $champ['value'] ?? null;
    $obligatoire = in_array('required', $champ['validate'] ?? [], true);
@endphp

<div class="flex flex-col gap-2">
    @if ($champ['type'] === 'checkboxes')
        <fieldset class="m-0 border-0 p-0" @if ($decrit) aria-describedby="{{ $decrit }}" @endif>
            <legend class="mb-2 font-bold">{{ $champ['display'] }}@if ($obligatoire) (obligatoire)@endif</legend>
            @if ($aide)<p id="{{ $aide }}" class="m-0 text-base text-gris-600">{{ $champ['instructions'] }}</p>@endif
            @foreach ($champ['options'] as $cle => $libelle)
                <div class="flex items-start gap-3">
                    <input type="checkbox" class="mt-1 size-6 shrink-0 accent-fuchsia-700" id="{{ $id }}-{{ $cle }}" name="{{ $champ['handle'] }}[]" value="{{ $cle }}"
                           @checked(in_array($cle, (array) $valeur, true)) @if ($obligatoire) required @endif
                           @if ($erreur) aria-invalid="true" @endif>
                    <label for="{{ $id }}-{{ $cle }}" class="text-base">{{ $libelle }}</label>
                </div>
            @endforeach
            @if ($erreur)<p id="{{ $erreur }}" class="m-0 font-bold text-fuchsia-700">{{ $champ['error'] }}</p>@endif
        </fieldset>
    @else
        <label for="{{ $id }}" class="font-bold">{{ $champ['display'] }}@if ($obligatoire) (obligatoire)@endif</label>
        @if ($aide)<p id="{{ $aide }}" class="m-0 text-base text-gris-600">{{ $champ['instructions'] }}</p>@endif

        @if ($champ['type'] === 'select')
            <select class="champ" id="{{ $id }}" name="{{ $champ['handle'] }}" @if ($obligatoire) required @endif
                    @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>
                <option value="">Choisissez…</option>
                @foreach ($champ['options'] as $cle => $libelle)
                    <option value="{{ $cle }}" @selected((string) $valeur === (string) $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        @elseif ($champ['type'] === 'textarea')
            <textarea class="champ" id="{{ $id }}" name="{{ $champ['handle'] }}" rows="8" @if ($obligatoire) required @endif
                      @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>{{ $valeur }}</textarea>
        @else
            <input class="champ" type="{{ $champ['input_type'] ?? 'text' }}" id="{{ $id }}" name="{{ $champ['handle'] }}" value="{{ $valeur }}"
                   @if (filled($champ['autocomplete'] ?? null)) autocomplete="{{ $champ['autocomplete'] }}" @endif
                   @if ($obligatoire) required @endif
                   @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>
        @endif

        @if ($erreur)<p id="{{ $erreur }}" class="m-0 font-bold text-fuchsia-700">{{ $champ['error'] }}</p>@endif
    @endif
</div>
