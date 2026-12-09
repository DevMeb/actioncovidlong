{{-- En-tête sombre (maquette B) : logo dans un cartouche blanc (LOGO.md : ni recoloré ni retouché), menu en capitales. --}}
<header class="sur-fond-sombre bg-nuit text-white" x-data="{ menuOuvert: false }" @keydown.escape.window="menuOuvert = false">
    <div class="conteneur flex items-center justify-between gap-3 py-4 sm:gap-5">
        {{-- Logo horizontal (sceau + nom) : 44 px de haut sous 384 px de large, 52 px sur mobile, 72 px sur grand écran. --}}
        <a href="/" class="flex shrink-0 items-center rounded-xl bg-white p-1.5 no-underline">
            <img src="{{ Vite::asset('resources/brand/logo-acl-horizontal.svg') }}" width="243" height="80"
                 class="h-11 w-auto min-[24rem]:h-13 nav:h-18" alt="{{ $site['nom'] }}">
        </a>

        <div class="flex items-center gap-5">
            @foreach ($site['boutons'] as $bouton)
                <a href="{{ $bouton['url'] }}" class="bouton bouton-primaire max-sm:hidden" @if ($bouton['courant']) aria-current="page" @endif>{{ $bouton['titre'] }}</a>
            @endforeach
            <button type="button" class="bouton bouton-contour-clair max-[24rem]:px-3.5 nav:hidden" aria-controls="menu-principal"
                    :aria-expanded="menuOuvert.toString()" aria-expanded="false" @click="menuOuvert = ! menuOuvert">
                <x-icone nom="menu" x-show="! menuOuvert" />
                <x-icone nom="fermer" x-show="menuOuvert" x-cloak />
                <span>Menu</span>
            </button>
        </div>
    </div>

    <nav id="menu-principal" aria-label="Menu principal"
         class="border-t border-gris-800 max-nav:hidden"
         :class="{ 'max-nav:hidden': ! menuOuvert }">
        <ul class="conteneur m-0 flex list-none flex-col py-2 font-display text-[0.875rem] leading-snug font-bold tracking-[0.03em] uppercase nav:flex-row nav:py-0">
            @foreach ($site['menu'] as $lien)
                <li class="relative nav:flex nav:flex-auto nav:items-stretch" @if ($lien['enfants']) x-data="{ sousMenu: false }" @click.outside="sousMenu = false" @focusout="if (! $el.contains($event.relatedTarget)) sousMenu = false" @endif>
                    {{-- Avec sous-menu, sur grand écran : libellé et chevron groupés au centre (le chevron suit le texte). --}}
                    <div @class(['flex w-full items-stretch', 'nav:justify-center' => $lien['enfants']])>
                        <a href="{{ $lien['url'] }}" @if ($lien['courant']) aria-current="page" @endif
                           @class([
                               'flex min-h-11 flex-1 items-center px-2 py-3 no-underline transition-colors nav:justify-center nav:px-2 nav:py-3.5 nav:text-center xl:px-4',
                               'nav:min-w-0 nav:flex-initial nav:pr-0 xl:pr-0' => $lien['enfants'],
                               'border-b-4 border-transparent hover:text-fuchsia-300',
                               'text-fuchsia-300 nav:border-fuchsia-500' => $lien['actif'],
                               'text-white' => ! $lien['actif'],
                           ])>{{ $lien['titre'] }}</a>
                        @if ($lien['enfants'])
                            <button type="button" class="flex min-h-11 min-w-11 items-center justify-center text-white hover:text-fuchsia-300 nav:justify-start nav:pl-1"
                                    :aria-expanded="sousMenu.toString()" aria-expanded="false" aria-controls="sous-menu-{{ $loop->index }}"
                                    @click="sousMenu = ! sousMenu">
                                <x-icone nom="chevron" taille="20" class="transition-transform" x-bind:class="sousMenu && 'rotate-180'" />
                                <span class="sr-only">Sous-menu « {{ $lien['titre'] }} »</span>
                            </button>
                        @endif
                    </div>
                    @if ($lien['enfants'])
                        <ul id="sous-menu-{{ $loop->index }}" x-show="sousMenu" x-cloak
                            class="m-0 list-none py-1 pl-4 nav:absolute nav:top-full nav:left-0 nav:z-20 nav:w-72 nav:border nav:border-gris-800 nav:bg-nuit nav:p-2 nav:shadow-lg">
                            @foreach ($lien['enfants'] as $enfant)
                                <li>
                                    <a href="{{ $enfant['url'] }}" @if ($enfant['courant']) aria-current="page" @endif
                                       @class(['flex min-h-11 items-center rounded px-3 py-2 no-underline hover:bg-gris-800 hover:text-fuchsia-300', 'text-fuchsia-300' => $enfant['actif'], 'text-white' => ! $enfant['actif']])>{{ $enfant['titre'] }}</a>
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
