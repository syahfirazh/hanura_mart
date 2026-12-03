@php
    $siteName = config('hanura.name', 'Gerai Pangan Nurani');
    $siteTagline = config('hanura.tagline', 'Gerai Pangan Nurani');
    $defaultLogo = asset(config('hanura.logo', 'img/brand/gpn.png'));

    $rawTitle = trim($__env->yieldContent('title'));
    $cleanTitle = $rawTitle
        ? str_ireplace(['Gerai Pangan HANURA', 'HANURA'], 'Gerai Pangan Nurani', $rawTitle)
        : ($siteName . ' | ' . $siteTagline);

    $rawDesc = trim($__env->yieldContent('description'));
    $metaDesc = $rawDesc ?: ($siteName . ' — belanja kebutuhan pokok hemat di Sukabumi: beras, minyak, gula, telur, dan lainnya. Pembelian eceran & borongan PAC.');

    $canonicalUrl = trim($__env->yieldContent('canonical')) ?: url()->current();
    $ogImage = trim($__env->yieldContent('og_image')) ?: $defaultLogo;
    $metaRobots = trim($__env->yieldContent('robots')) ?: 'index,follow';

    $schemaData = json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'GroceryStore',
        'name' => $siteName,
        'alternateName' => ['GPN', 'Gerai Pangan Nurani'],
        'description' => $metaDesc,
        'url' => url('/'),
        'logo' => $defaultLogo,
        'image' => $ogImage,
        'telephone' => config('hanura.phone', '+62 831-8747-4308'),
        'email' => config('hanura.email', 'halo@geraipangannurani.id'),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Jl. Subangjaya Blok 68A, Kel. Subangjaya, Kec. Cikole',
            'addressLocality' => 'Kota Sukabumi',
            'addressRegion' => 'Jawa Barat',
            'postalCode' => '43112',
            'addressCountry' => 'ID',
        ],
        'areaServed' => [
            '@type' => 'AdministrativeArea',
            'name' => 'Kota Sukabumi dan Kabupaten Sukabumi, Jawa Barat',
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $cleanTitle }}</title>
<meta name="description" content="{{ $metaDesc }}">
<meta name="robots" content="{{ $metaRobots }}">
<link rel="canonical" href="{{ $canonicalUrl }}">

<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $cleanTitle }}">
<meta property="og:description" content="{{ $metaDesc }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ $ogImage }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $cleanTitle }}">
<meta name="twitter:description" content="{{ $metaDesc }}">
<meta name="twitter:image" content="{{ $ogImage }}">

<link rel="icon" type="image/png" href="{{ $defaultLogo }}">
<link rel="shortcut icon" type="image/png" href="{{ $defaultLogo }}">
<link rel="apple-touch-icon" href="{{ $defaultLogo }}">

<script type="application/ld+json">{!! $schemaData !!}</script>

<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: { extend: {
    colors: { forest: '#0F3D24', deep: '#1B6B3A', sage: '#8DBB7A', cream: '#FFF8E8', lime: '#FFE5A3', clay: '#F5A021', gold: '#F5A021', hred: '#D91E26', ink: '#14110a' },
    fontFamily: { sans: ['Inter', 'sans-serif'], display: ['"Plus Jakarta Sans"', 'sans-serif'], num: ['"DM Sans"', 'sans-serif'] }
  } }
}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="{{ asset('css/app.css') }}" rel="stylesheet">
<style>
  .reveal { opacity: 1 !important; transform: none !important; filter: none !important; }
</style>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/core.js') }}"></script>
@stack('head')