<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>DYSA - Dynamic Yield Streaming Audio</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/liquid-glass.css') }}">
</head>
<body>
    <div class="slime-intro" aria-hidden="true">
        <div class="slime-curtain-body"></div>
        <svg class="slime-curtain-wave" viewBox="0 0 1440 140" preserveAspectRatio="none">
            <path d="M0,0 L1440,0 L1440,42 C1340,120 1240,15 1130,86 C1030,150 930,24 810,78 C690,132 590,18 470,92 C350,158 240,26 120,84 C60,112 24,78 0,48 Z" fill="rgba(255,255,255,0.40)" stroke="rgba(255,255,255,0.85)" stroke-width="2" />
        </svg>
    </div>

    <div class="bg-3d-stage" aria-hidden="true">
        <div class="bg-3d-layer" id="bg-3d-layer" style="background-image: linear-gradient(180deg, rgba(10, 15, 25, 0.28) 0%, rgba(10, 15, 25, 0.16) 100%), url('{{ asset('images/hero-bg.jpg') }}');"></div>
    </div>

    <svg width="0" height="0" style="position:absolute;pointer-events:none;" aria-hidden="true">
        <defs>
            <filter id="liquid-refraction" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.004 0.007" numOctaves="1" seed="11" result="lensWave" />
                <feDisplacementMap in="SourceGraphic" in2="lensWave" scale="40" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </defs>
    </svg>

    @yield('content')

    <audio id="dysa-deck-a" preload="auto" crossorigin="anonymous"></audio>
    <audio id="dysa-deck-b" preload="auto" crossorigin="anonymous"></audio>
    <div class="toast-msg" id="toast-msg" role="status" aria-live="polite"></div>

    <script>
        window.__DYSA_BOOT__ = @json($initialState);
    </script>
    <script src="{{ asset('assets/dysa-audio-engine.js') }}"></script>
</body>
</html>
