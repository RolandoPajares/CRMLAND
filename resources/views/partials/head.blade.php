<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}</title>

<link rel="icon" href="{{ asset('assets/img/crmland-logo.webp') }}" type="image/webp">
<link rel="apple-touch-icon" href="{{ asset('assets/img/crmland-logo.webp') }}">

@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
@fluxAppearance
