{{-- Colonne « Avant d'écrire » de la page Contact : ce qu'il faut savoir avant d'envoyer un message. --}}
@php
    $titreColonne = (string) ($avant_titre ?? '');
@endphp
<aside @if (filled($titreColonne)) aria-labelledby="titre-avant" @else aria-label="Informations pratiques" @endif class="flex flex-col gap-6.5 self-start">
    @if (filled($titreColonne))
        <h2 id="titre-avant" class="m-0 text-[1.625rem] font-black">{{ $titreColonne }}</h2>
    @endif

    <div class="max-lg:hidden">@include('partials.contact.urgence')</div>

    @if (filled((string) ($delai_titre ?? '')) || filled((string) ($delai_texte ?? '')))
        <div class="flex flex-col gap-1.5 border-l-4 border-bleu-500 pl-4.5">
            @if (filled((string) ($delai_titre ?? '')))
                <p class="m-0 font-display text-lg font-extrabold">{{ $delai_titre }}</p>
            @endif
            @if (filled((string) ($delai_texte ?? '')))
                <p class="m-0 text-[1.0625rem]">{{ $delai_texte }}</p>
            @endif
        </div>
    @endif

    @if ($site['email'])
        <div class="flex flex-col gap-1.5 border-l-4 border-vert-500 pl-4.5">
            @if (filled((string) ($email_titre ?? '')))
                <p class="m-0 font-display text-lg font-extrabold">{{ $email_titre }}</p>
            @endif
            <p class="m-0 text-[1.0625rem]">
                @if ($site['email_valide'])
                    <a href="mailto:{{ $site['email'] }}" class="font-bold break-all">{{ $site['email'] }}</a>
                @else
                    {{ $site['email'] }}
                @endif
            </p>
        </div>
    @endif

    @if ($site['reseaux'])
        <div class="flex flex-col gap-2.5 border-l-4 border-fuchsia-500 pl-4.5">
            @if (filled((string) ($reseaux_titre ?? '')))
                <p class="m-0 font-display text-lg font-extrabold">{{ $reseaux_titre }}</p>
            @endif
            <ul class="m-0 grid list-none grid-cols-2 gap-x-4 gap-y-1.5 p-0 text-base" aria-label="Réseaux sociaux">
                @foreach ($site['reseaux'] as $reseau)
                    <li><a href="{{ $reseau['url'] }}" rel="noopener" class="inline-flex min-h-11 items-center">{{ $reseau['libelle'] }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
</aside>
