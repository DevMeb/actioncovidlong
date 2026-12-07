@php
    $valeur = $champ['value']->value();
    $valeur = match (true) {
        $champ['handle'] === 'consentement' => filled($valeur) ? 'Oui' : 'Non',
        is_object($valeur) && method_exists($valeur, 'label') => (string) $valeur->label(),
        is_iterable($valeur) => collect($valeur)->map(fn ($v) => is_object($v) && method_exists($v, 'label') ? $v->label() : $v)->implode(', '),
        default => (string) $valeur,
    };
@endphp
@if ($html)
<tr>
    <th align="left" valign="top" style="border-bottom: 1px solid #ddd;">{{ $champ['display'] }}</th>
    <td style="border-bottom: 1px solid #ddd;">{!! nl2br(e($valeur)) !!}</td>
</tr>
@else
{{ $champ['display'] }} :
{{ $valeur }}

@endif
