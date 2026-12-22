{{--
    En-tête (maquette B, barre de navigation du 10/12/2026).
    - Le nom de l'association en blanc (demande de l'association, 11/12/2026 : le logo porte déjà les couleurs),
      à côté du logo ACL en version fond sombre (pastille blanche, LOGO.md). Le nom vient des Globales.
    - Intitulés complets en minuscules, deux lignes au plus ; sous-menu avec le chapô des sous-pages.
    - Sous-menu long (plus de 6 pages, « Parcours de soins », 21/12/2026) : deux colonnes sur grand écran, lues de haut
      en bas (ordre du clavier = ordre visuel) ; repliable sur téléphone, ouvert d'office dans la rubrique en cours
      (sans JavaScript, tout reste visible).
    - Sous-menu à deux niveaux (« Parcours de soins » adulte et pédiatrique, 22/12/2026) : sous-menu-groupes.
    - Barre collante qui se retire quand on descend et réapparaît quand on remonte : sur grand écran, seule la ligne
      du menu revient ; sur téléphone, le logo, le nom et le bouton Menu. Sans animation si l'utilisateur la refuse.
--}}
@php
    [$nomCourt, $sousTitre] = array_pad(explode(' – ', (string) $site['nom'], 2), 2, null);
@endphp
<header class="sur-fond-sombre sticky top-0 z-40 bg-nuit text-white transition-transform duration-300 motion-reduce:transition-none"
        x-data="{
            menuOuvert: false,
            masquee: false,
            decalage: 0,
            dernier: 0,
            init() {
                const grandEcran = window.matchMedia('(min-width: 75rem)');
                window.addEventListener('scroll', () => {
                    const y = window.scrollY;
                    const hauteur = this.$el.offsetHeight;
                    if (this.menuOuvert || y < hauteur) {
                        this.masquee = false;
                        this.decalage = 0;
                    } else if (y > this.dernier + 6) {
                        this.masquee = true;
                    } else if (y < this.dernier - 6) {
                        this.masquee = false;
                        this.decalage = grandEcran.matches ? this.$refs.haut.offsetHeight : 0;
                    }
                    this.dernier = y;
                }, { passive: true });
            },
        }"
        :style="masquee ? 'transform: translateY(-100%)' : (decalage ? 'transform: translateY(-' + decalage + 'px)' : '')"
        @focusin="masquee = false" @keydown.escape.window="menuOuvert = false">
    <div x-ref="haut" class="conteneur flex items-center justify-between gap-3 py-3.5 nav:py-4.5">
        <a href="/" class="flex min-w-0 items-center gap-3 text-white no-underline nav:gap-3.5">
            <img src="{{ Vite::asset('resources/brand/logo-acl-fond-sombre.svg') }}" width="94" height="64" alt=""
                 class="h-12 w-auto shrink-0 nav:h-16">
            <span class="flex min-w-0 flex-col gap-0.5">
                {{-- Blanc sur nuit : contraste 18,42 (sous-titre gris clair : 14,76). --}}
                <span class="font-display text-sm leading-none font-black text-white uppercase min-[26rem]:text-[1.0625rem] min-[26rem]:tracking-[0.02em] nav:text-2xl">{{ trim($nomCourt) }}</span>
                @if ($sousTitre)
                    <span class="text-[0.8125rem] leading-snug text-gris-300 nav:text-[0.9375rem]">{{ $sousTitre }}</span>
                @endif
            </span>
        </a>

        <div class="flex shrink-0 items-center gap-5">
            @foreach ($site['boutons'] as $bouton)
                <a href="{{ $bouton['url'] }}" class="bouton bouton-primaire max-sm:hidden" @if ($bouton['courant']) aria-current="page" @endif>{{ $bouton['titre'] }}</a>
            @endforeach
            <button type="button" class="bouton bouton-contour-clair gap-1.5 px-3 text-sm tracking-normal min-[26rem]:px-3.5 min-[26rem]:text-base nav:hidden" aria-controls="menu-principal"
                    :aria-expanded="menuOuvert.toString()" aria-expanded="false" @click="menuOuvert = ! menuOuvert">
                <x-icone nom="menu" x-show="! menuOuvert" />
                <x-icone nom="fermer" x-show="menuOuvert" x-cloak />
                <span>Menu</span>
            </button>
        </div>
    </div>

    <nav id="menu-principal" aria-label="Menu principal"
         class="border-t border-gris-800 max-nav:hidden max-nav:max-h-[calc(100dvh-5rem)] max-nav:overflow-y-auto"
         :class="{ 'max-nav:hidden': ! menuOuvert }">
        <ul class="conteneur m-0 flex list-none flex-col pt-1 pb-5 font-display text-lg leading-snug font-semibold nav:flex-row nav:gap-1 nav:py-0 nav:text-sm xl:text-[0.9375rem]">
            @foreach ($site['menu'] as $lien)
                @php
                    $groupes = collect($lien['enfants'])->contains(fn ($e) => $e['enfants'] !== []);
                    $long = $groupes || count($lien['enfants']) > 6;
                    $rangees = (int) ceil(count($lien['enfants']) / 2);
                @endphp
                <li @class(['max-nav:border-t max-nav:border-gris-800 max-nav:first:border-t-0 nav:flex nav:flex-auto nav:items-stretch nav:justify-center', 'relative' => ! $groupes])
                    @if ($lien['enfants']) x-data="{ sousMenu: false }" @if ($long && $lien['actif']) x-init="sousMenu = ! window.matchMedia('(min-width: 75rem)').matches" @endif @click.outside="if (window.matchMedia('(min-width: 75rem)').matches) sousMenu = false" @focusout="if (window.matchMedia('(min-width: 75rem)').matches && ! $el.contains($event.relatedTarget)) sousMenu = false" @endif>
                    <div @class(['flex w-full items-stretch', 'nav:justify-center' => $lien['enfants']])>
                        <a href="{{ $lien['url'] }}" @if ($lien['courant']) aria-current="page" @endif
                           @class([
                               'flex min-h-13 flex-1 items-center border-l-4 py-3 pl-4 no-underline transition-colors text-balance',
                               'nav:min-h-16 nav:justify-center nav:border-b-4 nav:border-l-0 nav:px-2 nav:py-3 nav:text-center xl:px-2.5',
                               'nav:min-w-0 nav:flex-initial nav:pr-0' => $lien['enfants'],
                               'border-fuchsia-500 text-fuchsia-300' => $lien['actif'],
                               'border-transparent text-white hover:text-fuchsia-300 nav:hover:border-gris-400' => ! $lien['actif'],
                           ])>{{ $lien['titre'] }}</a>
                        @if ($lien['enfants'])
                            {{-- Sur grand écran : bouton du sous-menu. Sur téléphone, les sous-pages sont toujours visibles, sauf
                                 dans un sous-menu long, repliable. --}}
                            <button type="button" @class(['min-h-11 min-w-11 items-center text-white hover:text-fuchsia-300 nav:flex nav:justify-start nav:pl-1', 'hidden' => ! $long, 'flex justify-center' => $long])
                                    :aria-expanded="sousMenu.toString()" aria-expanded="false" aria-controls="sous-menu-{{ $loop->index }}"
                                    @click="sousMenu = ! sousMenu">
                                <x-icone nom="chevron" taille="18" class="transition-transform motion-reduce:transition-none" x-bind:class="sousMenu && 'rotate-180'" />
                                <span class="sr-only">Sous-menu « {{ $lien['titre'] }} »</span>
                            </button>
                        @endif
                    </div>
                    @if ($groupes)
                        @include('partials.site.sous-menu-groupes', ['lien' => $lien, 'idMenu' => 'sous-menu-'.$loop->index])
                    @elseif ($lien['enfants'])
                        <ul id="sous-menu-{{ $loop->index }}"
                            @if ($long) :class="sousMenu ? 'nav:grid!' : 'max-nav:hidden'" style="grid-template-rows: repeat({{ $rangees }}, auto)"
                            @else :class="sousMenu && 'nav:block!'" @endif
                            @class([
                                'm-0 mb-3 ml-5 list-none border-l-2 border-bleu-500 p-0 font-sans font-normal nav:absolute nav:top-full nav:left-0 nav:z-20 nav:mb-0 nav:ml-0 nav:hidden nav:border-t-4 nav:border-l-0 nav:border-gris-800 nav:border-t-bleu-500 nav:bg-[#1c1c1e] nav:p-2.5 nav:shadow-2xl',
                                'nav:w-[27.5rem]' => ! $long,
                                'nav:w-[46rem] nav:grid-flow-col nav:gap-x-2' => $long,
                            ])>
                            @foreach ($lien['enfants'] as $enfant)
                                <li>
                                    <a href="{{ $enfant['url'] }}" @if ($enfant['courant']) aria-current="page" @endif
                                       @class(['flex min-h-11 flex-col justify-center gap-1 py-2.5 pl-4 no-underline nav:rounded-md nav:px-4 nav:py-3.5 nav:hover:bg-gris-800', 'text-fuchsia-300' => $enfant['actif'], 'text-gris-300 hover:text-white nav:text-white' => ! $enfant['actif']])>
                                        <span class="text-[1.0625rem] nav:font-display nav:font-bold">{{ $enfant['titre'] }}</span>
                                        @if ($enfant['chapo'] !== '')
                                            <span class="hidden text-[0.9375rem] leading-snug text-gris-400 nav:block">{{ $enfant['chapo'] }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
            @foreach ($site['boutons'] as $bouton)
                <li class="pt-4 sm:hidden"><a href="{{ $bouton['url'] }}" class="bouton bouton-primaire w-full">{{ $bouton['titre'] }}</a></li>
            @endforeach
        </ul>
    </nav>
</header>
