{{-- Bouton de téléchargement : nom, format et poids du fichier (SPEC §8). --}}
<p class="not-prose my-6">
    <a href="{{ $fichier->url() }}" class="carte flex items-center gap-4 p-4 text-encre no-underline hover:border-fuchsia-700 hover:text-fuchsia-700" download>
        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-fuchsia-100 text-fuchsia-700"><x-icone nom="telecharger" /></span>
        <span class="flex flex-col">
            <span class="font-bold">{{ filled($libelle ?? '') ? $libelle : $fichier->basename() }}</span>
            <span class="text-[0.9375rem] text-gris-600">{{ strtoupper($fichier->extension()) }} · {{ \App\Content\Support\Fichier::poids((int) $fichier->size()) }}</span>
        </span>
    </a>
</p>
