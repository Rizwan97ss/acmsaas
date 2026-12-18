{{-- A PDF document: one language, its direction, and the script fonts embedded. --}}
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        {!! $fonts !!}

        @page { size: {{ $page ?? 'A4' }}; margin: 0; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: 'Noto Sans Variable', {!! $families !!}, sans-serif;
            color: #0f1b3d;
        }
        :lang(ja), :lang(zh) { line-break: strict; }
        :lang(ko) { word-break: keep-all; }
        /* Where scripts share letters, the language picks the face. */
        :lang(ur) { font-family: 'Noto Nastaliq Urdu Variable', 'Noto Sans Arabic Variable', sans-serif; line-height: 2; }
        :lang(ja) { font-family: 'Noto Sans Variable', 'Noto Sans JP Variable', sans-serif; }
        :lang(zh-Hant) { font-family: 'Noto Sans Variable', 'Noto Sans TC Variable', sans-serif; }
        :lang(zh-Hans) { font-family: 'Noto Sans Variable', 'Noto Sans SC Variable', sans-serif; }
        .ltr { direction: ltr; unicode-bidi: isolate; }
        /* Spaced-out letters break the joins of Arabic script. */
        :is(:lang(ar), :lang(fa), :lang(ur)) * { letter-spacing: normal !important; }
    </style>
    @stack('styles')
</head>
<body>
    @yield('content')
</body>
</html>
