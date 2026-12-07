@php($fichier = $set['fichier'] instanceof \Statamic\Fields\Value ? $set['fichier']->value() : $set['fichier'])
@if ($fichier instanceof \Statamic\Contracts\Assets\Asset)
    @include('partials.document', ['fichier' => $fichier, 'libelle' => (string) ($set['libelle'] ?? '')])
@endif
