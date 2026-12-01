{{--
    Shared shell of the error pages (403, 404, 419, 429, 500, 503). It never prints the exception
    message or anything about the server — only a friendly text for the visitor.
--}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · Degusta</title>
    @include('partials.favicons')
    <style>
        body { margin: 0; min-height: 100dvh; display: flex; align-items: center; justify-content: center; background: #101010; color: #fff; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; text-align: center; padding: 24px; box-sizing: border-box; }
        main { max-width: 420px; }
        .code { font-size: 64px; font-weight: 800; letter-spacing: -2px; color: #ff6b3d; margin: 0; line-height: 1; }
        h1 { font-size: 22px; margin: 14px 0 8px; }
        p { margin: 0; color: rgba(255, 255, 255, .7); font-size: 15px; line-height: 1.5; }
        a { display: inline-block; margin-top: 22px; padding: 11px 22px; border-radius: 999px; background: #ff6b3d; color: #fff; font-weight: 700; font-size: 14px; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        @hasSection('action')
            @yield('action')
        @else
            <a href="{{ url('/') }}">Voltar ao início</a>
        @endif
    </main>
</body>
</html>
