@php
    // Paramètres : $champ (champ du formulaire Statamic), $explications (facultatif : phrase sous chaque choix, par clé).
    $id = $champ['id'];
    $aide = filled($champ['instructions'] ?? null) ? $id.'-aide' : null;
    $erreur = filled($champ['error'] ?? null) ? $id.'-erreur' : null;
    $decrit = trim(implode(' ', array_filter([$aide, $erreur])));
    $valeur = $champ['old'] ?? $champ['value'] ?? null;
    $obligatoire = in_array('required', $champ['validate'] ?? [], true);
    $explications ??= [];
@endphp

{{-- « Obligatoire » n'est pas répété sur chaque champ : une phrase en tête du formulaire le dit une fois. --}}
<div class="flex flex-col gap-2">
    @if ($champ['type'] === 'radio')
        {{-- Choix en grandes « portes » : le bouton radio reste natif (clavier, lecteur d'écran), seul son dessin change. --}}
        @php($options = collect($champ['options']))
        <fieldset class="m-0 flex flex-col gap-3.5 border-0 p-0" @if ($decrit) aria-describedby="{{ $decrit }}" @endif>
            <legend class="mb-3.5 p-0 font-display text-[1.4375rem] leading-tight font-black md:text-[1.625rem]">{{ $champ['display'] }}</legend>
            @if ($aide)<p id="{{ $aide }}" class="m-0 text-base text-gris-600">{{ $champ['instructions'] }}</p>@endif
            @foreach ([$options->take(2), $options->slice(2)] as $rangee)
                @if ($rangee->isNotEmpty())
                    <div @class(['grid gap-3.5', 'sm:grid-cols-2' => $loop->first, 'sm:grid-cols-2 lg:grid-cols-3' => ! $loop->first])>
                        @foreach ($rangee as $cle => $libelle)
                            <label for="{{ $id }}-{{ $cle }}"
                                   class="group flex cursor-pointer items-start gap-3.5 rounded-lg border-2 border-gris-400 bg-white p-4.5 transition-colors hover:border-encre has-checked:border-3 has-checked:border-fuchsia-500 has-checked:bg-fuchsia-50 has-checked:p-4 has-focus-visible:outline-3 has-focus-visible:outline-offset-3 has-focus-visible:outline-bleu-700">
                                <input type="radio" class="sr-only peer" name="{{ $champ['handle'] }}" value="{{ $cle }}" id="{{ $id }}-{{ $cle }}"
                                       @checked((string) $valeur === (string) $cle) @if ($obligatoire) required @endif @change="garder()"
                                       @if ($erreur) aria-invalid="true" @endif>
                                <span aria-hidden="true" class="mt-0.5 flex size-5.5 shrink-0 items-center justify-center rounded-full border-2 border-gris-600 peer-checked:border-fuchsia-700 peer-checked:bg-fuchsia-700 [&>svg]:hidden peer-checked:[&>svg]:block">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                                </span>
                                <span class="flex flex-col gap-1">
                                    <span @class(['font-display leading-tight font-extrabold text-encre', 'text-lg' => $loop->parent->first, 'text-[1.0625rem]' => ! $loop->parent->first])>{{ $libelle }}</span>
                                    @if (filled($explications[$cle] ?? null))
                                        <span class="text-base leading-snug text-gris-700">{{ $explications[$cle] }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            @endforeach
            @if ($erreur)<p id="{{ $erreur }}" class="m-0 font-bold text-fuchsia-700">{{ $champ['error'] }}</p>@endif
        </fieldset>
    @elseif ($champ['type'] === 'checkboxes')
        <fieldset class="m-0 border-0 p-0" @if ($decrit) aria-describedby="{{ $decrit }}" @endif>
            <legend class="mb-2 font-bold">{{ $champ['display'] }}</legend>
            @if ($aide)<p id="{{ $aide }}" class="m-0 text-base text-gris-600">{{ $champ['instructions'] }}</p>@endif
            @foreach ($champ['options'] as $cle => $libelle)
                {{-- Toute la zone grise est cliquable (cible large, au doigt comme à la souris). --}}
                <label for="{{ $id }}-{{ $cle }}" class="flex cursor-pointer items-start gap-3.5 rounded-lg bg-gris-100 px-5 py-4.5 has-focus-visible:outline-3 has-focus-visible:outline-offset-3 has-focus-visible:outline-bleu-700">
                    <input type="checkbox" class="mt-0.5 size-6.5 shrink-0 accent-fuchsia-700" id="{{ $id }}-{{ $cle }}" name="{{ $champ['handle'] }}[]" value="{{ $cle }}"
                           @checked(in_array($cle, (array) $valeur, true)) @if ($obligatoire) required @endif
                           @if ($erreur) aria-invalid="true" @endif>
                    <span class="text-[1.0625rem]">{{ $libelle }}</span>
                </label>
            @endforeach
            @if ($erreur)<p id="{{ $erreur }}" class="m-0 mt-2 font-bold text-fuchsia-700">{{ $champ['error'] }}</p>@endif
        </fieldset>
    @else
        <label for="{{ $id }}" class="font-bold">{{ $champ['display'] }}</label>
        @if ($aide)<p id="{{ $aide }}" @class(['m-0 text-base', 'font-bold text-vert-700' => $champ['handle'] === 'message', 'text-gris-600' => $champ['handle'] !== 'message'])>{{ $champ['instructions'] }}</p>@endif

        @if ($champ['type'] === 'select')
            <select class="champ" id="{{ $id }}" name="{{ $champ['handle'] }}" @if ($obligatoire) required @endif
                    @if ($decrit) aria-describedby="{{ $decrit }}" @endif @if ($erreur) aria-invalid="true" @endif>
                <option value="">Choisissez…</option>
                @foreach ($champ['options'] as $cle => $libelle)
                    <option value="{{ $cle }}" @selected((string) $valeur === (string) $cle)>{{ $libelle }}</option>
                @endforeach
            </select>
        @elseif ($champ['type'] === 'textarea')
            {{-- Brouillon : le composant Alpine de la page Contact garde ce texte sur l'appareil (x-ref « message »). --}}
            <textarea class="champ" id="{{ $id }}" name="{{ $champ['handle'] }}" rows="8" @if ($obligatoire) required @endif
                      @if ($champ['handle'] === 'message') x-ref="message" @input.debounce.400ms="garder()" @endif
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
