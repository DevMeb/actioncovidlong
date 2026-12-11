{{--
    Sources et références d'une page ou d'un article (fieldset « sources »), en bas de page.
    - Bloc dépliable natif (<details>), fermé par défaut : le texte reste au premier plan.
    - La date de dernière actualisation reste visible bloc fermé (dans le <summary>).
    - Liens externes signalés aux lecteurs d'écran ; ouverts dans le même onglet.
    Paramètre : $entree (Statamic\Contracts\Entries\Entry).
--}}
@php
    $groupes = collect($entree->get('sources') ?? [])
        ->map(fn ($g) => [
            'nom' => trim((string) ($g['groupe'] ?? '')),
            'references' => collect($g['references'] ?? [])->filter(fn ($r) => filled($r['titre'] ?? null))->values(),
        ])
        ->filter(fn ($g) => $g['references']->isNotEmpty())
        ->values();
    $nombre = $groupes->sum(fn ($g) => $g['references']->count());
    $mois = (int) $entree->get('actualisation_mois');
    $annee = (int) $entree->get('actualisation_annee');
    $actualisation = $mois >= 1 && $mois <= 12 && $annee ? \Illuminate\Support\Carbon::create($annee, $mois, 1) : null;
@endphp
@if ($groupes->isNotEmpty() || $actualisation)
    <section aria-label="Sources et références" class="mt-12">
        @php($date = $actualisation ? 'Dernière actualisation : <time datetime="'.$actualisation->format('Y-m').'">'.e($actualisation->translatedFormat('F Y')).'</time>' : null)
        @if ($groupes->isEmpty())
            <p class="m-0 border-t border-gris-300 pt-6 text-[0.9375rem] text-gris-700">{!! $date !!}</p>
        @else
            <details class="group rounded-carte border border-gris-300 bg-white">
                <summary class="flex min-h-13 cursor-pointer list-none items-center justify-between gap-4 px-5 py-3.5 [&::-webkit-details-marker]:hidden">
                    <span class="flex flex-col gap-0.5">
                        <span class="font-display font-extrabold tracking-[0.08em] text-encre uppercase">Sources et références <span class="font-sans font-normal tracking-normal text-gris-700 normal-case">({{ $nombre }})</span></span>
                        @if ($date)
                            <span class="text-[0.9375rem] text-gris-700">{!! $date !!}</span>
                        @endif
                    </span>
                    <x-icone nom="chevron" class="text-fuchsia-700 transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                </summary>
                <div class="flex flex-col gap-6 border-t border-gris-200 px-5 pt-5 pb-6">
                    @foreach ($groupes as $groupe)
                        <div>
                            @if ($groupe['nom'] !== '')
                                <p id="sources-groupe-{{ $loop->index }}" class="m-0 mb-2 font-bold text-encre">{{ $groupe['nom'] }}</p>
                            @endif
                            <ul class="m-0 flex flex-col gap-2 pl-5 text-[0.9375rem] leading-normal" @if ($groupe['nom'] !== '') aria-labelledby="sources-groupe-{{ $loop->index }}" @endif>
                                @foreach ($groupe['references'] as $reference)
                                    @php($lien = trim((string) ($reference['lien'] ?? '')))
                                    <li>
                                        @if ($lien !== '' && preg_match('#^https?://#i', $lien))
                                            <a href="{{ $lien }}" rel="noopener" class="break-words">{{ $reference['titre'] }}<x-icone nom="externe" taille="16" class="ml-1 inline align-[-0.125em]" /><span class="sr-only"> (site externe)</span></a>
                                        @else
                                            {{ $reference['titre'] }}
                                        @endif
                                        @if (filled($reference['annee'] ?? null))
                                            <span class="text-gris-700">({{ $reference['annee'] }})</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </section>
@endif
