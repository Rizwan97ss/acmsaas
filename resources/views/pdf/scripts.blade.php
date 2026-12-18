@extends('pdf.layout')

@push('styles')
    <style>
        main { padding: 15mm; }
        h1 { font-size: 16pt; margin: 0 0 6mm; }
        p { margin: 0 0 2.5mm; font-size: 12pt; display: flex; gap: 4mm; }
        .code { width: 18mm; color: #64748b; font-size: 9pt; direction: ltr; }
    </style>
@endpush

@section('content')
    <main>
        <h1>{{ $title }}</h1>
        @foreach ($lines as $line)
            <p><span class="code">{{ $line['code'] }}</span><span lang="{{ $line['code'] }}" dir="{{ $line['direction'] }}">{{ $line['text'] }}</span></p>
        @endforeach
    </main>
@endsection
