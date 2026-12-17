{{-- The layout of every error page. Static on purpose: it must work when little else does. --}}
@inject('locales', 'App\Services\Localization\Locales')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $locales->direction(app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title')</title>
        <style>
            body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; box-sizing: border-box; font-family: system-ui, sans-serif; background: #fff; color: #1e293b; }
            main { display: flex; align-items: center; font-size: 1.125rem; }
            h1 { margin: 0; padding-inline-end: 1rem; margin-inline-end: 1rem; border-inline-end: 1px solid #94a3b8; font-size: inherit; font-weight: 600; }
            p { margin: 0; }
            @media (prefers-color-scheme: dark) { body { background: #0f172a; color: #e2e8f0; } }
        </style>
    </head>
    <body>
        <main>
            <h1>@yield('code')</h1>
            <p>@yield('message')</p>
        </main>
    </body>
</html>
