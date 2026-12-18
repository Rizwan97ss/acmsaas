@extends('pdf.layout', ['page' => 'A4 landscape'])

@push('styles')
    <style>
        .sheet { position: relative; width: 297mm; height: 210mm; overflow: hidden; background: radial-gradient(ellipse at center, #fffdf7 0%, #fbf5e6 70%, #f3e8cc 100%); text-align: center; }
        .frame { position: absolute; inset: 7mm; border: 2.5mm double #c79a2b; }
        .frame-inner { position: absolute; inset: 11.5mm; border: 1px solid rgba(23, 37, 84, 0.7); }
        .content { position: relative; height: 100%; display: flex; flex-direction: column; align-items: center; padding: 18mm 30mm 16mm; }
        .logo { width: 16mm; height: 16mm; object-fit: contain; }
        .school { margin: 2mm 0 0; font-size: 15pt; font-weight: 600; letter-spacing: 0.12em; }
        .contact { margin: 0.6mm 0 0; font-size: 8.5pt; color: rgba(29, 43, 100, 0.8); }
        .eyebrow { margin: 7mm 0 0; font-size: 9pt; font-weight: 600; letter-spacing: 0.3em; color: #8a6a12; }
        h1 { margin: 1.5mm 0 0; font-size: 36pt; line-height: 1.15; font-weight: 600; }
        .presented { margin: 6mm 0 0; font-size: 9pt; letter-spacing: 0.2em; color: #33407a; }
        .student { margin: 1mm 0 0; padding: 0 10mm 1mm; border-bottom: 2px solid #e0b84a; font-size: 28pt; line-height: 1.3; }
        .body { margin: 6mm 0 0; max-width: 205mm; font-size: 13.5pt; line-height: 1.6; }
        footer { margin-top: auto; width: 100%; display: flex; align-items: flex-end; justify-content: space-between; gap: 8mm; }
        .verify { display: flex; align-items: flex-end; gap: 4mm; text-align: start; font-size: 8pt; line-height: 1.4; }
        .qr { width: 24mm; height: 24mm; background: #fff; padding: 1mm; border-radius: 1.5mm; }
        .qr svg { width: 100%; height: 100%; }
        .signatures { display: flex; gap: 8mm; font-size: 9pt; }
        .signature { width: 40mm; text-align: center; }
        .signature hr { border: 0; border-top: 1px solid rgba(23, 37, 84, 0.7); margin: 0 0 1.5mm; }
    </style>
@endpush

@section('content')
    <article class="sheet">
        <div class="frame"></div>
        <div class="frame-inner"></div>
        <div class="content">
            @if ($school['logo'])
                <img class="logo" src="{{ $school['logo'] }}" alt="">
            @endif
            <p class="school">{{ $school['name'] }}</p>
            @if ($school['address'] || $school['phone'])
                <p class="contact"><span dir="auto">{{ $school['address'] }}</span>@if ($school['address'] && $school['phone']) · @endif<span class="ltr">{{ $school['phone'] }}</span></p>
            @endif

            <p class="eyebrow">{{ $eyebrow }}</p>
            <h1 dir="auto">{{ $certificate->title }}</h1>

            <p class="presented">{{ __('Presented to') }}</p>
            <p class="student" dir="auto">{{ $student }}</p>

            <p class="body" dir="auto">{{ $certificate->body }}</p>

            <footer>
                <div class="verify">
                    <div class="qr">{!! $qr !!}</div>
                    <div>
                        <p>{{ __('Serial no.') }} <span class="ltr">{{ $certificate->serial_no }}</span></p>
                        <p dir="auto">{{ __('Date of issue: {issued}', ['issued' => $issued]) }}</p>
                        <p dir="auto">{{ __('Scan the code to verify this certificate') }}</p>
                    </div>
                </div>
                <div class="signatures">
                    <div class="signature"><hr><p>{{ __('Class Teacher') }}</p></div>
                    <div class="signature"><hr><p>{{ __('Principal') }}</p></div>
                </div>
            </footer>
        </div>
    </article>
@endsection
