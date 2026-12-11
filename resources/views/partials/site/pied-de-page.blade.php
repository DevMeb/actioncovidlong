{{-- Pied de page sombre (maquette B) : logo ACL en version fond sombre (LOGO.md). --}}
<footer class="sur-fond-sombre mt-auto bg-nuit text-base text-gris-300">
    <div class="conteneur grid gap-12 pt-16 pb-8 md:grid-cols-3">
        <div class="flex flex-col gap-3.5">
            <img src="{{ Vite::asset('resources/brand/logo-acl-fond-sombre.svg') }}" width="224" height="153" loading="lazy"
                 class="h-auto w-56" alt="{{ $site['nom'] }}">
            @if ($site['slogan'])
                <p class="m-0 italic">{{ $site['slogan'] }}</p>
            @endif
        </div>

        <nav aria-labelledby="pied-rubriques">
            <h2 id="pied-rubriques" class="mb-3.5 text-sm font-extrabold tracking-[0.1em] text-white uppercase">Rubriques</h2>
            <ul class="m-0 flex list-none flex-col gap-2 p-0">
                @foreach ($site['menu'] as $lien)
                    @continue($lien['url'] === '/')
                    <li><a href="{{ $lien['url'] }}" class="text-gris-300 hover:text-white">{{ $lien['titre'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="flex flex-col gap-2.5">
            <h2 class="mb-1 text-sm font-extrabold tracking-[0.1em] text-white uppercase">Nous contacter</h2>
            @foreach ($site['boutons'] as $bouton)
                <a href="{{ $bouton['url'] }}" class="font-bold text-fuchsia-300 hover:text-white">Formulaire de contact</a>
            @endforeach
            @if ($site['email_valide'])
                <a href="mailto:{{ $site['email'] }}" class="text-gris-300 hover:text-white">{{ $site['email'] }}</a>
            @elseif ($site['email'])
                <span>{{ $site['email'] }}</span>
            @endif
            @if ($site['reseaux'])
                <ul class="m-0 flex list-none flex-wrap gap-x-4 gap-y-1 p-0" aria-label="Réseaux sociaux">
                    @foreach ($site['reseaux'] as $reseau)
                        <li><a href="{{ $reseau['url'] }}" rel="noopener" class="text-gris-300 hover:text-white">{{ $reseau['libelle'] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="conteneur pb-10">
        @if ($site['avertissement'])
            <p class="mb-5 rounded-lg border border-gris-800 px-5.5 py-4.5 text-[0.9375rem]">{{ $site['avertissement'] }}</p>
        @endif
        <div class="flex flex-wrap justify-between gap-3 text-sm text-gris-400">
            <p class="m-0">© {{ $site['nom'] }}@if ($site['statut']) · {{ $site['statut'] }}@endif</p>
            <nav aria-label="Informations légales">
                <ul class="m-0 flex list-none flex-wrap gap-x-5 gap-y-1 p-0">
                    @foreach ($site['pied_de_page'] as $lien)
                        <li><a href="{{ $lien['url'] }}" class="text-gris-400 hover:text-white" @if ($lien['courant']) aria-current="page" @endif>{{ $lien['titre'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </div>
</footer>
