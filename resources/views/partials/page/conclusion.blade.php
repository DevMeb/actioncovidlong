{{-- Bandeau de fin de page (champs « Bandeau de fin de page » du blueprint), comme la fin de l'accueil. --}}
@php($titreConclusion = (string) ($conclusion_titre ?? ''))
@if (filled($titreConclusion))
    <section id="bandeau-conclusion" class="sur-fond-sombre bg-fuchsia-500 text-white" aria-label="En conclusion">
        <div class="conteneur flex flex-col gap-4 py-16 md:py-20">
            <p class="m-0 max-w-4xl font-display text-[clamp(1.5rem,4.5vw,2.75rem)] leading-[1.1] font-black uppercase">{{ $titreConclusion }}</p>
            @if (filled((string) ($conclusion_ligne ?? '')))
                <p class="m-0 font-display text-lg font-extrabold tracking-[0.06em] uppercase md:text-[1.375rem]">{{ $conclusion_ligne }}</p>
            @endif
            @if (filled((string) ($conclusion_signature ?? '')))
                <p class="m-0 text-xl italic">{{ $conclusion_signature }}</p>
            @endif
        </div>
    </section>
@endif
