<header class="border-b border-gris-300" x-data="{ menuOuvert: false }" @keydown.escape.window="menuOuvert = false">
    <div class="conteneur flex items-center justify-between gap-5 py-4 nav:py-5">
        <a href="/" class="flex items-center gap-4 no-underline">
            <img src="{{ Vite::asset('resources/brand/logo-acl-icone.svg') }}" width="136" height="75"
                 class="h-auto w-24 nav:w-34" alt="{{ $site['nom'] }} – Accueil">
            <span class="hidden flex-col leading-tight sm:flex" aria-hidden="true">
                <span class="font-display text-lg font-extrabold tracking-wide text-encre uppercase nav:text-xl">{{ $site['nom_principal'] }}</span>
                @if ($site['sous_titre'])
                    <span class="text-[0.9375rem] text-gris-600">{{ $site['sous_titre'] }}</span>
                @endif
            </span>
        </a>

        <div class="flex items-center gap-5">
            @if ($site['slogan'])
                <p class="m-0 hidden text-[0.9375rem] text-gris-600 italic xl:block">{{ $site['slogan'] }}</p>
            @endif
            @foreach ($site['boutons'] as $bouton)
                <a href="{{ $bouton['url'] }}" class="bouton bouton-primaire max-sm:hidden" @if ($bouton['courant']) aria-current="page" @endif>{{ $bouton['titre'] }}</a>
            @endforeach
            <button type="button" class="bouton bouton-contour nav:hidden" aria-controls="menu-principal"
                    :aria-expanded="menuOuvert.toString()" aria-expanded="false" @click="menuOuvert = ! menuOuvert">
                <x-icone nom="menu" x-show="! menuOuvert" />
                <x-icone nom="fermer" x-show="menuOuvert" x-cloak />
                <span>Menu</span>
            </button>
        </div>
    </div>

    <nav id="menu-principal" aria-label="Menu principal"
         class="border-t border-gris-200 bg-gris-50 max-nav:hidden"
         :class="{ 'max-nav:hidden': ! menuOuvert }">
        <ul class="conteneur m-0 flex list-none flex-col py-2 font-display text-[0.9375rem] leading-snug font-semibold nav:flex-row nav:py-0">
            @foreach ($site['menu'] as $lien)
                <li class="relative nav:flex nav:flex-auto nav:items-stretch" @if ($lien['enfants']) x-data="{ sousMenu: false }" @click.outside="sousMenu = false" @focusout="if (! $el.contains($event.relatedTarget)) sousMenu = false" @endif>
                    <div class="flex w-full items-stretch">
                        <a href="{{ $lien['url'] }}" @if ($lien['courant']) aria-current="page" @endif
                           @class([
                               'flex min-h-11 flex-1 items-center px-2 py-3 no-underline transition-colors nav:justify-center nav:px-2 nav:py-3.5 nav:text-center',
                               'border-b-3 border-transparent hover:text-fuchsia-700',
                               'text-fuchsia-700 nav:border-fuchsia-500' => $lien['actif'],
                               'text-encre' => ! $lien['actif'],
                           ])>{{ $lien['titre'] }}</a>
                        @if ($lien['enfants'])
                            <button type="button" class="flex min-h-11 min-w-11 items-center justify-center text-encre hover:text-fuchsia-700"
                                    :aria-expanded="sousMenu.toString()" aria-expanded="false" aria-controls="sous-menu-{{ $loop->index }}"
                                    @click="sousMenu = ! sousMenu">
                                <x-icone nom="chevron" taille="20" class="transition-transform" x-bind:class="sousMenu && 'rotate-180'" />
                                <span class="sr-only">Sous-menu « {{ $lien['titre'] }} »</span>
                            </button>
                        @endif
                    </div>
                    @if ($lien['enfants'])
                        <ul id="sous-menu-{{ $loop->index }}" x-show="sousMenu" x-cloak
                            class="m-0 list-none py-1 pl-4 nav:absolute nav:top-full nav:left-0 nav:z-20 nav:w-72 nav:rounded-b-carte nav:border nav:border-gris-300 nav:bg-white nav:p-2 nav:shadow-lg">
                            @foreach ($lien['enfants'] as $enfant)
                                <li>
                                    <a href="{{ $enfant['url'] }}" @if ($enfant['courant']) aria-current="page" @endif
                                       @class(['flex min-h-11 items-center rounded-lg px-3 py-2 no-underline hover:bg-fuchsia-50 hover:text-fuchsia-700', 'text-fuchsia-700' => $enfant['actif'], 'text-encre' => ! $enfant['actif']])>{{ $enfant['titre'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
            @foreach ($site['boutons'] as $bouton)
                <li class="py-3 sm:hidden"><a href="{{ $bouton['url'] }}" class="bouton bouton-primaire w-full">{{ $bouton['titre'] }}</a></li>
            @endforeach
        </ul>
    </nav>
</header>
