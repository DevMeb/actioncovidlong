@php
    // Pages d'erreur : titre fixé par la vue, et pas d'indexation.
    $titreForce = trim($__env->yieldContent('titre-page'));
    $entreeSeo = ! $titreForce && isset($id) ? \Statamic\Facades\Entry::find((string) $id) : null;
    $meta = \App\Seo\MetaDonnees::pour($entreeSeo);
    $jsonLd = $titreForce ? null : (new \App\Seo\DonneesStructurees)->pour($entreeSeo, $meta);
@endphp
@if ($titreForce)
    <title>{{ $titreForce }} – {{ config('app.name') }}</title>
    <meta name="robots" content="noindex">
@else
<title>{{ $meta->titre }}</title>
@unless (config('site.indexable'))
    <meta name="robots" content="noindex, nofollow">
@endunless
<meta name="description" content="{{ $meta->description }}">
<link rel="canonical" href="{{ $meta->canonique }}">
<link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} – Articles" href="{{ \App\Seo\Url::absolue('/feed') }}">

<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:type" content="{{ $meta->type }}">
<meta property="og:title" content="{{ $meta->titre }}">
<meta property="og:description" content="{{ $meta->description }}">
<meta property="og:url" content="{{ $meta->canonique }}">
<meta property="og:image" content="{{ $meta->image }}">
@if ($meta->imageLargeur)
    <meta property="og:image:width" content="{{ $meta->imageLargeur }}">
    <meta property="og:image:height" content="{{ $meta->imageHauteur }}">
@endif
<meta property="og:image:alt" content="{{ $meta->imageAlt }}">
@if ($meta->publieLe)
    <meta property="article:published_time" content="{{ $meta->publieLe }}">
    <meta property="article:modified_time" content="{{ $meta->modifieLe }}">
@endif
<meta name="twitter:card" content="summary_large_image">
@endif

@if ($jsonLd)
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endif
