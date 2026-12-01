<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ setting('nama_koperasi') }}</title>
    <meta name="theme-color" content="#12382A">
    @yield('meta')
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}?v=4">
</head>
<body>
@include('partials.pub-nav', ['anchor' => url('/')])
<section class="pub-head">
    <div class="wrap">
        <p class="eyebrow">@yield('eyebrow')</p>
        <h1>@yield('heading')</h1>
        @hasSection('lead')<p>@yield('lead')</p>@endif
    </div>
</section>
<main class="pub-main">
    <div class="wrap">@yield('content')</div>
</main>
@include('partials.pub-footer')
</body>
</html>
