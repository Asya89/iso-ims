<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') - {{ config('app.name', 'ISO IMS') }}</title>
        <style>
            body { margin: 0; font-family: "Noto Sans Armenian", "Instrument Sans", ui-sans-serif, system-ui, sans-serif; background: #f8fafc; color: #0f172a; }
            main { max-width: 40rem; margin: 4rem auto; padding: 0 1.5rem; }
            h1 { font-size: 1.875rem; margin: 0 0 0.75rem; }
            p { margin: 0 0 1.5rem; color: #334155; }
            a { color: #115e59; }
        </style>
    </head>
    <body>
        <main>
            <p>ISO IMS</p>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="{{ url('/') }}">{{ __('ui.errors.home') }}</a>
        </main>
    </body>
</html>
