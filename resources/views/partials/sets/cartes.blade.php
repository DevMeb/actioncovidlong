{{-- Bloc « Cartes » : paragraphes côte à côte, chacun sous un court titre (h3 : sous l'intertitre de la page). --}}
@php
    $cartes = \App\Content\Support\Valeurs::liste($set['cartes'] ?? null);
    $filets = ['fuchsia' => 'border-t-fuchsia-500', 'bleu' => 'border-t-bleu-500', 'vert' => 'border-t-vert-500'];
    $valeur = fn ($v) => (string) ($v instanceof \Statamic\Fields\Value ? ($v->value() instanceof \Statamic\Fields\LabeledValue ? $v->value()->value() : $v->value()) : ($v ?? ''));
@endphp
@if ($cartes->isNotEmpty())
    <div class="bloc-large @container my-10">
        <ul class="m-0 grid list-none gap-5 p-0 @xl:grid-cols-2 @4xl:grid-cols-3">
            @foreach ($cartes as $carte)
                <li class="carte flex flex-col gap-2.5 border-t-6 p-6 {{ $filets[$valeur($carte['couleur'] ?? 'fuchsia')] ?? $filets['fuchsia'] }}">
                    <h3 class="m-0 text-[1.0625rem] leading-tight font-black tracking-[0.02em] uppercase">{{ $valeur($carte['titre'] ?? '') }}</h3>
                    <div class="flex flex-col gap-3 text-[1.0625rem] leading-relaxed text-gris-700">
                        @foreach (preg_split('/\R\s*\R/', trim($valeur($carte['texte'] ?? ''))) as $paragraphe)
                            <p class="m-0">{{ $paragraphe }}</p>
                        @endforeach
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
