@php
    $couleur = (string) (($set['couleur'] ?? null) instanceof \Statamic\Fields\Value ? $set['couleur']->value()?->value() : ($set['couleur'] ?? 'fuchsia')) ?: 'fuchsia';
    $styles = [
        'fuchsia' => 'bg-fuchsia-50 border-fuchsia-500',
        'bleu' => 'bg-bleu-100 border-bleu-500',
        'vert' => 'bg-vert-100 border-vert-500',
    ][$couleur] ?? 'bg-fuchsia-50 border-fuchsia-500';
@endphp
<aside class="my-8 rounded-carte border-t-6 p-6 {{ $styles }}">
    @if (filled((string) ($set['titre'] ?? '')))
        <p class="m-0 mb-2 font-display text-lg font-bold">{{ $set['titre'] }}</p>
    @endif
    <p class="m-0 text-[1.1875rem]">{!! nl2br(e((string) $set['texte'])) !!}</p>
</aside>
