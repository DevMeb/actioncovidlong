{{--
    Widget du tableau de bord de l'administration (config/statamic/cp.php) : le guide d'administration
    (docs/guide-administration.md, source unique), une partie par bloc dépliable.
    Le tableau de bord compile ce HTML comme un gabarit Vue : v-pre l'en empêche (le guide contient
    « {{ association:adresse }} »), et les balises <style> y sont retirées, d'où les styles en attributs.
--}}
@php
    $fichier = base_path('docs/guide-administration.md');
    $texte = is_file($fichier) ? file_get_contents($fichier) : '';
    // Découpe sur les titres « ## » : le premier morceau porte le titre « # » et l'introduction.
    $morceaux = preg_split('/^## /m', $texte);
    $introduction = trim(preg_replace('/^# .*$/m', '', (string) array_shift($morceaux)));
    $styles = [
        'h3' => 'font-weight:700;margin:1.25rem 0 .5rem',
        'p' => 'margin:0 0 .75rem',
        'ul' => 'list-style:disc;padding-left:1.5rem;margin:0 0 .75rem',
        'ol' => 'list-style:decimal;padding-left:1.5rem;margin:0 0 .75rem',
        'li' => 'margin:.25rem 0',
        'table' => 'border-collapse:collapse;width:100%;margin:0 0 .75rem',
        'th' => 'border:1px solid rgb(128 128 128 / .35);padding:.4rem .6rem;text-align:left;vertical-align:top',
        'td' => 'border:1px solid rgb(128 128 128 / .35);padding:.4rem .6rem;text-align:left;vertical-align:top',
        'code' => 'font-size:.875em;padding:0 .25rem;border-radius:.25rem;background:rgb(128 128 128 / .15)',
        'blockquote' => 'border-left:3px solid rgb(128 128 128 / .4);padding-left:.75rem;margin:0 0 .75rem',
    ];
    $styler = fn (string $html) => preg_replace_callback(
        '#<('.implode('|', array_keys($styles)).')(?=[\s>])#',
        fn ($m) => '<'.$m[1].' style="'.$styles[$m[1]].'"',
        $html,
    );
    $parties = collect($morceaux)->map(function ($morceau) use ($styler) {
        [$titre, $corps] = array_pad(explode("\n", $morceau, 2), 2, '');

        return ['titre' => trim($titre), 'html' => $styler(\Statamic\Facades\Markdown::parse(trim($corps)))];
    });
@endphp
@if ($parties->isNotEmpty())
    <div v-pre class="guide-acl card" style="padding:0;overflow:hidden">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid rgb(128 128 128 / .25)">
            <h2 style="margin:0 0 .25rem;font-size:1.125rem;font-weight:700">Guide d'administration</h2>
            @if ($introduction !== '')
                <p style="margin:0;opacity:.8">{{ $introduction }}</p>
            @endif
        </div>
        @foreach ($parties as $partie)
            <details style="{{ $loop->last ? '' : 'border-bottom:1px solid rgb(128 128 128 / .2)' }}">
                <summary style="cursor:pointer;padding:.75rem 1.25rem;font-weight:600">{{ $partie['titre'] }}</summary>
                <div style="padding:.25rem 1.25rem 1.25rem;line-height:1.6">{!! $partie['html'] !!}</div>
            </details>
        @endforeach
    </div>
@endif
