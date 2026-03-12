<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">

<!-- Google font -->
<link href="https://fonts.googleapis.com/css?family=Open+Sans:400,600" rel="stylesheet">

<!-- Bootstrap -->
<link rel="stylesheet" href="{{ asset('adminty/bootstrap/css/bootstrap.min.css') }}">

<!-- Feather Icons -->
<link rel="stylesheet" href="{{ asset('adminty/icon/feather/css/feather.css') }}">

<!-- Adminty Style -->
<link rel="stylesheet" href="{{ asset('adminty/css/style.css') }}">
<link rel="stylesheet" href="{{ asset('adminty/css/jquery.mCustomScrollbar.css') }}">

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

<style>
    /* Sidebar scrollable fallback */
    .pcoded-inner-navbar {
        overflow-y: auto !important;
        max-height: calc(100vh - 80px);
    }
    /* Fix list reset from Tailwind preflight */
    .pcoded-navbar ul,
    .pcoded-navbar ol {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .pcoded-navbar .pcoded-item > li > a {
        display: block;
    }
</style>
