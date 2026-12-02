<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UAS Interoperabilitas - Liquid Glass Player</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        :root {
            --text-primary: #09090B;
            --text-secondary: #27272A;
            --glass-bg: linear-gradient(135deg, rgba(255, 255, 255, 0.24) 0%, rgba(255, 255, 255, 0.08) 45%, rgba(255, 255, 255, 0.18) 100%);
            --glass-border: rgba(255, 255, 255, 0.72);
        }

        body {
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--text-primary);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.5;
            background-color: #C9CED2;
            padding: 18px clamp(12px, 2.5vw, 28px);
            display: flex;
            align-items: stretch;
            justify-content: center;
        }

        /* 3D Parallax Background Stage */
        .bg-3d-stage {
            position: fixed;
            inset: 0;
            z-index: -1;
            overflow: hidden;
            perspective: 1200px;
            pointer-events: none;
        }

        .bg-3d-layer {
            position: absolute;
            inset: -5%;
            width: 110%;
            height: 110%;
            background-color: #C9CED2;
            background-image:
                linear-gradient(180deg, rgba(17, 19, 21, 0.14) 0%, rgba(17, 19, 21, 0.06) 100%),
                url('{{ asset('images/hero-bg.jpg') }}');
            background-size: cover;
            background-position: center center;
            transform: translate3d(0, 0, 0) scale(1.05);
            will-change: transform;
        }

        /* Slime Intro Curtain */
        .slime-intro {
            position: fixed;
            inset: -10% 0 -18% 0;
            z-index: 50;
            pointer-events: none;
            display: flex;
            flex-direction: column;
            transform: translate3d(0, 8%, 0);
            animation: slime-curtain-rise 1800ms cubic-bezier(0.33, 0.68, 0.26, 1) 0ms forwards;
        }

        .slime-curtain-body {
            flex: 1;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.44) 0%, rgba(255, 255, 255, 0.24) 65%, rgba(255, 255, 255, 0.50) 100%);
            backdrop-filter: url(#liquid-refraction) blur(12px) saturate(165%);
            -webkit-backdrop-filter: blur(12px) saturate(165%);
        }

        .slime-curtain-wave {
            width: 100%;
            height: 140px;
            display: block;
            margin-top: -1px;
        }

        @keyframes slime-curtain-rise {
            0% { transform: translate3d(0, 8%, 0); opacity: 1; }
            75% { opacity: 0.94; }
            100% { transform: translate3d(0, -118%, 0); opacity: 0; visibility: hidden; }
        }

        /* Reusable Liquid Glass Panel */
        .glass-panel {
            position: relative;
            overflow: hidden;
            background: var(--glass-bg);
            backdrop-filter: url(#liquid-refraction) blur(1.4px) saturate(145%) contrast(1.07) brightness(1.04);
            -webkit-backdrop-filter: blur(1.4px) saturate(145%) contrast(1.07) brightness(1.04);
            border: 1.5px solid var(--glass-border);
            border-radius: 28px;
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.9),
                inset 0 -2px 4px rgba(255, 255, 255, 0.4),
                0 24px 48px -20px rgba(17, 19, 21, 0.34);
        }

        .glass-panel::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1.5px;
            background: conic-gradient(
                from 215deg at 50% 50%,
                rgba(255, 255, 255, 0.72) 0deg,
                rgba(56, 189, 248, 0.56) 18deg,
                rgba(192, 132, 252, 0.50) 34deg,
                rgba(244, 114, 182, 0.44) 48deg,
                rgba(255, 255, 255, 0.62) 68deg,
                rgba(255, 255, 255, 0.34) 165deg,
                rgba(251, 146, 60, 0.40) 196deg,
                rgba(52, 211, 153, 0.46) 212deg,
                rgba(96, 165, 250, 0.52) 228deg,
                rgba(255, 255, 255, 0.68) 250deg,
                rgba(255, 255, 255, 0.72) 360deg
            );
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: exclude;
            pointer-events: none;
            z-index: 2;
        }

        /* Spotify-like App Shell */
        .app-shell {
            width: 100%;
            max-width: 1320px;
            min-height: calc(100vh - 36px);
            display: grid;
            grid-template-rows: auto 1fr auto;
            gap: 14px;
            position: relative;
        }

        /* Cursor Liquid Orb inside Shell */
        .cursor-liquid-orb {
            position: fixed;
            top: 0;
            left: 0;
            width: 84px;
            height: 84px;
            border-radius: 9999px;
            pointer-events: none;
            z-index: 40;
            opacity: 0;
            background: radial-gradient(circle at 32% 28%, rgba(255, 255, 255, 0.52) 0%, rgba(255, 255, 255, 0.14) 48%, rgba(255, 255, 255, 0.3) 100%);
            backdrop-filter: url(#liquid-orb-refraction) blur(0.6px) contrast(1.14) brightness(1.08);
            -webkit-backdrop-filter: blur(0.6px) contrast(1.14) brightness(1.08);
            border: 1.5px solid rgba(255, 255, 255, 0.85);
            transition: opacity 360ms ease;
            will-change: transform, opacity;
        }

        .cursor-liquid-orb.is-visible {
            opacity: 1;
        }

        /* Top Bar */
        .topbar {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            border-radius: 24px;
        }

        .brand {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.85);
            white-space: nowrap;
        }

        .search-input {
            width: 100%;
            max-width: 360px;
            min-height: 40px;
            padding: 8px 16px;
            border-radius: 9999px;
            border: 1.5px solid rgba(255, 255, 255, 0.72);
            background: rgba(255, 255, 255, 0.38);
            color: var(--text-primary);
            font: inherit;
            font-size: 0.875rem;
            font-weight: 500;
            outline: none;
        }

        .search-input::placeholder {
            color: var(--text-secondary);
            opacity: 0.75;
        }

        .search-input:focus-visible {
            outline: 2px solid #18181B;
            outline-offset: 2px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.75);
            background: rgba(255, 255, 255, 0.36);
            font-size: 0.8rem;
            font-weight: 600;
            color: {{ $databaseConnected ? '#14532D' : '#991B1B' }};
            white-space: nowrap;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: currentColor;
        }

        /* Middle Workspace: Left Library + Center Stage */
        .workspace-grid {
            display: grid;
            grid-template-columns: 310px minmax(0, 1fr);
            gap: 14px;
            min-height: 0;
        }

        .sidebar {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .section-heading {
            margin: 0;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-secondary);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.8);
        }

        .playlist-box {
            position: relative;
            display: grid;
            gap: 6px;
        }

        .playlist-slider {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            border-radius: 18px;
            pointer-events: none;
            z-index: 0;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.62) 0%, rgba(255, 255, 255, 0.26) 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            box-shadow: inset 0 1.5px 2px rgba(255, 255, 255, 0.95), 0 8px 18px -8px rgba(17, 19, 21, 0.24);
            transition: transform 440ms cubic-bezier(0.22, 1.24, 0.36, 1), height 440ms cubic-bezier(0.22, 1.24, 0.36, 1);
        }

        .track-row {
            position: relative;
            z-index: 1;
            width: 100%;
            appearance: none;
            background: transparent;
            border: 0;
            border-radius: 18px;
            padding: 10px 12px;
            text-align: left;
            font: inherit;
            color: var(--text-primary);
            cursor: pointer;
            display: grid;
            grid-template-columns: 44px minmax(0, 1fr) auto;
            align-items: center;
            gap: 10px;
        }

        .track-row:focus-visible {
            outline: 2px solid #18181B;
            outline-offset: 2px;
        }

        /* IMPORTANT: Track Cover / Logo MUST NOT use Liquid Glass */
        .track-cover-thumb,
        .hero-cover {
            display: block;
            object-fit: cover;
            background-color: #18181B;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            box-shadow: 0 8px 20px -6px rgba(17, 19, 21, 0.42);
        }

        .track-cover-thumb {
            width: 44px;
            height: 44px;
            border-radius: 10px;
        }

        .track-row-meta {
            min-width: 0;
        }

        .track-row-title {
            font-size: 0.875rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.8);
        }

        .track-row-artist {
            font-size: 0.75rem;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .track-row-dur {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-variant-numeric: tabular-nums;
        }

        /* Center Stage: Clean Hero Cover (no glass) + Large Synced Lyrics */
        .main-stage {
            padding: 26px 28px;
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            gap: 28px;
            align-items: center;
        }

        .hero-cover-wrap {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .hero-cover {
            width: 240px;
            height: 240px;
            border-radius: 18px;
        }

        .hero-title {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.25;
            text-shadow: 0 1px 12px rgba(255, 255, 255, 0.85);
        }

        .hero-artist {
            margin: 2px 0 0;
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--text-secondary);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        /* Large Synced Sliding Lyrics Viewport */
        .lyrics-stage {
            height: 310px;
            overflow: hidden;
            padding: 18px 20px;
            border-radius: 22px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.26) 0%, rgba(255, 255, 255, 0.08) 100%);
            border: 1px solid rgba(255, 255, 255, 0.62);
            -webkit-mask-image: linear-gradient(180deg, transparent 0%, #000 16%, #000 84%, transparent 100%);
            mask-image: linear-gradient(180deg, transparent 0%, #000 16%, #000 84%, transparent 100%);
        }

        .lyrics-track {
            display: flex;
            flex-direction: column;
            gap: 12px;
            transition: transform 520ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .lyric-line {
            font-size: 1.05rem;
            font-weight: 500;
            color: var(--text-secondary);
            opacity: 0.5;
            line-height: 1.4;
            transform-origin: left center;
            transform: scale(0.96);
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.8);
            transition: opacity 360ms ease, transform 420ms cubic-bezier(0.22, 1, 0.36, 1), color 280ms ease;
        }

        .lyric-line.is-active {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            opacity: 1;
            transform: scale(1);
        }

        /* Bottom Spotify-style Liquid Glass Player Bar */
        .player-bar {
            padding: 14px 22px;
            border-radius: 26px;
            display: grid;
            grid-template-columns: 260px minmax(0, 1fr) 170px;
            align-items: center;
            gap: 18px;
        }

        .player-now {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .player-cover {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            object-fit: cover;
            background: #18181B;
            box-shadow: 0 6px 14px -4px rgba(17, 19, 21, 0.4);
            flex-shrink: 0;
        }

        .player-now-meta {
            min-width: 0;
        }

        .player-now-title {
            font-size: 0.9rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.8);
        }

        .player-now-artist {
            font-size: 0.76rem;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .player-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px;
        }

        .player-buttons {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ctrl-btn {
            appearance: none;
            border: 1.5px solid rgba(255, 255, 255, 0.78);
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.5) 0%, rgba(255, 255, 255, 0.2) 100%);
            color: var(--text-primary);
            border-radius: 9999px;
            min-width: 40px;
            height: 40px;
            padding: 0 14px;
            font: inherit;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 240ms cubic-bezier(0.22, 1.35, 0.36, 1);
        }

        .ctrl-btn.is-primary {
            padding: 0 22px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.42) 100%);
        }

        .ctrl-btn:hover { transform: scale(1.05); }
        .ctrl-btn:active { transform: scale(0.95); }
        .ctrl-btn:focus-visible { outline: 2px solid #18181B; outline-offset: 2px; }

        .progress-row {
            width: 100%;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: center;
            gap: 10px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-variant-numeric: tabular-nums;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.8);
        }

        .glass-range {
            -webkit-appearance: none;
            appearance: none;
            width: 100%;
            height: 7px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.42);
            border: 1px solid rgba(255, 255, 255, 0.78);
            cursor: pointer;
        }

        .glass-range::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 15px;
            height: 15px;
            border-radius: 9999px;
            background: #FFFFFF;
            box-shadow: 0 2px 6px rgba(17, 19, 21, 0.32);
            cursor: pointer;
        }

        .volume-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.76rem;
            font-weight: 600;
        }

        @media (max-width: 960px) {
            .workspace-grid {
                grid-template-columns: 1fr;
            }

            .main-stage {
                grid-template-columns: 1fr;
                justify-items: center;
                text-align: center;
            }

            .lyrics-stage {
                width: 100%;
                height: 220px;
            }

            .player-bar {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .volume-row {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="slime-intro" aria-hidden="true">
        <div class="slime-curtain-body"></div>
        <svg class="slime-curtain-wave" viewBox="0 0 1440 140" preserveAspectRatio="none">
            <path d="M0,0 L1440,0 L1440,42 C1340,120 1240,15 1130,86 C1030,150 930,24 810,78 C690,132 590,18 470,92 C350,158 240,26 120,84 C60,112 24,78 0,48 Z" fill="rgba(255,255,255,0.42)" stroke="rgba(255,255,255,0.85)" stroke-width="2" />
        </svg>
    </div>

    <div class="bg-3d-stage" aria-hidden="true">
        <div class="bg-3d-layer" id="bg-3d-layer"></div>
    </div>

    <svg width="0" height="0" style="position:absolute;pointer-events:none;" aria-hidden="true">
        <defs>
            <filter id="liquid-refraction" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.004 0.007" numOctaves="1" seed="11" result="lensWave" />
                <feDisplacementMap in="SourceGraphic" in2="lensWave" scale="44" xChannelSelector="R" yChannelSelector="G" />
            </filter>
            <filter id="liquid-orb-refraction" x="-20%" y="-20%" width="140%" height="140%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.0085 0.0085" numOctaves="1" seed="5" result="orbWave" />
                <feDisplacementMap in="SourceGraphic" in2="orbWave" scale="60" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </defs>
    </svg>

    <div class="cursor-liquid-orb" id="cursor-liquid-orb" aria-hidden="true"></div>

    <div class="app-shell" id="app-shell">
        <header class="glass-panel topbar">
            <div class="brand">UAS Interoperabilitas</div>
            <input type="search" class="search-input" id="search-input" placeholder="Cari lagu atau artis..." aria-label="Cari lagu atau artis">
            <div class="status-pill">
                <span class="status-dot" aria-hidden="true"></span>
                <span>{{ $databaseConnected ? 'API & DB Aktif' : 'DB Bermasalah' }}</span>
            </div>
        </header>

        <div class="workspace-grid">
            <aside class="glass-panel sidebar" aria-label="Daftar lagu">
                <h2 class="section-heading">Daftar Lagu</h2>
                <div class="playlist-box" id="playlist-box">
                    <div class="playlist-slider" id="playlist-slider" aria-hidden="true"></div>
                </div>
            </aside>

            <main class="glass-panel main-stage" aria-label="Lagu sedang diputar dan lirik">
                <div class="hero-cover-wrap">
                    <img class="hero-cover" id="hero-cover" src="" alt="Cover lagu">
                    <div>
                        <h1 class="hero-title" id="hero-title">Merry Christmas, Please Don't Call</h1>
                        <p class="hero-artist" id="hero-artist">Bleachers</p>
                    </div>
                </div>

                <div class="lyrics-stage" aria-live="polite">
                    <div class="lyrics-track" id="lyrics-track"></div>
                </div>
            </main>
        </div>

        <footer class="glass-panel player-bar" aria-label="Kontrol pemutar musik">
            <div class="player-now">
                <img class="player-cover" id="player-cover" src="" alt="Cover lagu aktif">
                <div class="player-now-meta">
                    <div class="player-now-title" id="player-title">Merry Christmas, Please Don't Call</div>
                    <div class="player-now-artist" id="player-artist">Bleachers</div>
                </div>
            </div>

            <div class="player-center">
                <div class="player-buttons">
                    <button type="button" class="ctrl-btn" id="prev-btn" aria-label="Lagu sebelumnya">Prev</button>
                    <button type="button" class="ctrl-btn is-primary" id="play-btn" aria-label="Putar atau jeda">Play</button>
                    <button type="button" class="ctrl-btn" id="next-btn" aria-label="Lagu berikutnya">Next</button>
                </div>
                <div class="progress-row">
                    <span id="current-time">0:00 (0 dtk)</span>
                    <input type="range" class="glass-range" id="progress-range" min="0" max="100" value="0" step="0.1" aria-label="Posisi lagu">
                    <span id="duration-time">0:00</span>
                </div>
            </div>

            <div class="volume-row">
                <span>Vol</span>
                <input type="range" class="glass-range" id="volume-range" min="0" max="1" value="0.9" step="0.02" aria-label="Volume">
            </div>
        </footer>
    </div>

    <audio id="bg-audio" preload="auto"></audio>

    <script>
        (function () {
            function makeCover(label, bgHex) {
                const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="320" viewBox="0 0 320 320">' +
                    '<rect width="320" height="320" fill="' + bgHex + '"/>' +
                    '<circle cx="160" cy="140" r="64" fill="rgba(255,255,255,0.14)"/>' +
                    '<circle cx="160" cy="140" r="18" fill="' + bgHex + '"/>' +
                    '<text x="160" y="258" text-anchor="middle" fill="#FFFFFF" font-family="system-ui,sans-serif" font-size="22" font-weight="700">' + label + '</text>' +
                    '</svg>';
                return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
            }

            /* shortcut: covers use clean inline SVG placeholders until scraped images are placed in public/images/covers/ */
            const tracks = [
                {
                    title: "Merry Christmas, Please Don't Call",
                    artist: "Bleachers",
                    src: "{{ asset('audio/please-dont-call.mp3') }}",
                    cover: makeCover("BLEACHERS", "#1F2937"),
                    durationLabel: "4:15",
                    lyrics: [
                        [0, "♪ Intro ♪"],
                        [5, "To the tempo of your uptight"],
                        [8, "Is the flicker of a streetlight"],
                        [11, "You know this moment, don't you?"],
                        [14, "And time is strangely calm now"],
                        [17, "'Cause everybody's gone"],
                        [19, "It's just you and your anger"],
                        [22, "Oh, golden boy, don't act like you were kind"],
                        [27, "You were mine, but you were awful every time"],
                        [31, "So don't tell them what you told me"],
                        [33, "Don't hold me like you know me"],
                        [36, "I would rather burn forever"],
                        [40, "But you should know that I died slow"],
                        [44, "Running through the halls of your haunted home"],
                        [48, "And the toughest part is that we both know"],
                        [52, "What happened to you, why you're out on your own"],
                        [57, "Merry Christmas, please don't call"],
                        [65, "You really left me on the line, kid"],
                        [68, "Holding all your baggage"],
                        [71, "You know I'm not your father"],
                        [74, "Who says, \"Welcome to your uptight\""],
                        [77, "While it flickers like a streetlight"],
                        [80, "He flickers through your damage"],
                        [83, "Oh, golden boy, you shined a light on your home"],
                        [87, "And at your best, you were magic, we were sold"],
                        [91, "But don't tell 'em what you told me"],
                        [93, "Don't even tell 'em that you know me"],
                        [96, "I would rather burn forever"],
                        [100, "But you should know that I died slow"],
                        [104, "Running through the halls of your haunted home"],
                        [108, "And the toughest part is that we both know"],
                        [112, "What happened to you, why you're out on your own"],
                        [117, "Merry Christmas, please don't call"],
                        [125, "Just one ticket out of your heavy gaze"],
                        [130, "I want one ticket off of your carousel"],
                        [134, "I want one ticket out of your heavy gaze"],
                        [138, "I want one ticket off of your carousel"],
                        [143, "But you should know that I die slow"],
                        [147, "Running through the halls of your haunted home"],
                        [151, "And the toughest part is that we both know"],
                        [155, "What happened to you, why you're out on your own"],
                        [160, "Merry Christmas, please don't call"],
                        [164, "Merry Christmas, I'm not yours at all"],
                        [169, "Merry Christmas, please don't call me"],
                        [175, "Please don't call me"],
                        [180, "Please don't call me"],
                        [184, "Please don't call me"],
                        [190, "♪ Outro ♪"]
                    ]
                },
                {
                    title: "Bye x Into You (Altare)",
                    artist: "Altare",
                    src: "{{ asset('audio/into-you.mp3') }}",
                    cover: makeCover("ALTARE", "#4C1D95"),
                    durationLabel: "4:04",
                    lyrics: [
                        [0, "♪ Intro ♪"],
                        [2, "I'm so into you, I can barely breathe"],
                        [10, "And all I wanna do is to fall in deep"],
                        [19, "But close ain't close enough 'til we cross the line"],
                        [28, "So name a game to play, and I'll roll the dice"],
                        [37, "Oh baby, look what you started"],
                        [40, "The temperature's rising in here"],
                        [43, "Is this gonna happen?"],
                        [44, "Been waiting and waiting for you to make a move"],
                        [55, "So baby, come light me up, and maybe I'll let you on it"],
                        [60, "A little bit dangerous, but baby, that's how I want it"],
                        [65, "A little less conversation, and a little more touch my body"],
                        [70, "'Cause I'm so into you, into you, into you"],
                        [75, "Got everyone watching us, so baby, let's keep this secret"],
                        [79, "A little bit scandalous, but baby, don't let them see it"],
                        [83, "A little less conversation, and a little more touch my body"],
                        [88, "'Cause I'm so into you, into you, into you"],
                        [95, "This could take some time"],
                        [101, "Made too many mistakes, better get this right"],
                        [110, "Oh baby, look what you started"],
                        [117, "Been waiting and waiting for you to make a move"],
                        [129, "So baby, come light me up, and maybe I'll let you on it"],
                        [137, "A little less conversation, and a little more touch my body"],
                        [142, "'Cause I'm so into you, into you, into you"],
                        [167, "Tell me what you came here for"],
                        [172, "'Cause I can't, I can't wait no more"],
                        [176, "I'm on the edge of no control"],
                        [181, "And I need, I need you to know"],
                        [185, "So baby, come light me up, and maybe I'll let you on it"],
                        [221, "So come light me up, my baby"],
                        [235, "'Cause I'm so into you, I'm so into you"]
                    ]
                },
                {
                    title: "Magnolia",
                    artist: "Track 03",
                    src: "{{ asset('audio/the-words-you-long-to-hear.mp3') }}",
                    cover: makeCover("MAGNOLIA", "#991B1B"),
                    durationLabel: "4:14",
                    lyrics: [
                        [0, "♪ Intro ♪"],
                        [10, "Wrecking balls and million stones will never take away"],
                        [17, "My strongest will to say the words you long to hear"],
                        [26, "Funny faces in mind that came to stay"],
                        [32, "With nothing to say, maybe I'm trying too hard"],
                        [41, "Close my eyes and I try to see the things"],
                        [47, "That I don't wanna see, fortunately try to deny"],
                        [58, "I want to, I just want to flee"],
                        [61, "To flee from this elegy"],
                        [65, "Those funny faces in mind, but for me"],
                        [72, "Take my money and I'll pay for all my sins"],
                        [78, "I don't know where to begin, I do things you've never seen"],
                        [87, "The art of chasing you leaves me empty for years"],
                        [94, "And that's not a metaphor for funny faces of mine"],
                        [104, "I want to, I just want to flee, to flee from this elegy"],
                        [110, "Apology is nothing to you"],
                        [118, "My beauty, you're true totally, knocking on my broken bones"],
                        [126, "Those funny faces in mind, but for me"],
                        [132, "Wrecking balls and million stones will never take away"],
                        [139, "My strongest will to say the words you long to hear"],
                        [146, "The city's falling down and down this very old long way"],
                        [153, "I don't need to say more, the words you long to hear"],
                        [161, "Wrecking balls and million stones will never take away"],
                        [168, "My strongest will to say the words you long to hear"],
                        [175, "The city's falling down and down this very old long way"],
                        [183, "I don't need to say more, the words you long to hear"],
                        [190, "I don't need to say more, just no more"],
                        [196, "The words you long to hear"],
                        [209, "My strongest will to say the words you long to hear"],
                        [224, "I don't need to say more, the words you long to hear"],
                        [231, "I don't need to say more, just no more, the words you long to hear"]
                    ]
                },
                {
                    title: "Cinderella ft. Ty Dolla $ign",
                    artist: "Mac Miller & Ty Dolla $ign",
                    src: "{{ asset('audio/cinderella.mp3') }}",
                    cover: makeCover("CINDERELLA", "#0F766E"),
                    durationLabel: "8:00",
                    lyrics: [
                        [0, "Uh, $ign"],
                        [7, "Oh, no, no, no, no, no, no, no, no, no, no, no ($ign)"],
                        [13, "I been waitin' all night for this moment"],
                        [17, "I been waitin' all year for this moment"],
                        [20, "I been picturin' you takin' off your clothes for me"],
                        [24, "I been literally curvin' all these hoes for you"],
                        [28, "Daddy told you, better bring your ass home"],
                        [31, "Cinderella, better get your ass home"],
                        [34, "Man, I swear that parents just don't understand"],
                        [38, "You ain't gotta be old to be a man"],
                        [41, "Take my hand, come with me to my room"],
                        [47, "Girl, I got a suite at the SLS, uh"],
                        [51, "I already know you got expensive taste, ayy"],
                        [55, "Take my hand, follow me to my room"],
                        [61, "Tell your little friends you gon' be alright"],
                        [64, "Girl, I got a plan for the whole night"],
                        [68, "Okay, your legs just like a store, they open up and you got people in line"],
                        [72, "Been there every night for weeks at a time"],
                        [75, "You in my dreams, that's why I sleep all the time"],
                        [78, "Just to hear you say \"I love you,\" just to touch you, just to leave you behind"],
                        [82, "I told you, you don't have to worry, you'll be fine"],
                        [86, "This type of thing, I heard it happen all the time, yeah"],
                        [89, "I just wanna see you fly"],
                        [92, "Because your fragrance got me faded, you be keepin' me high"],
                        [96, "Said, \"Nothin' better than the first time\""],
                        [98, "I'll be at your service like the check-in at the curbside"],
                        [102, "You don't have to spend another second on this earth dry"],
                        [105, "Wet you like a fresh pool, go a second and a third time"],
                        [109, "Left you a perverse mind"],
                        [111, "And when you hungry, I can chef you up a stir fry"],
                        [114, "Get you some dessert wine, elevate your third eye"],
                        [118, "First prize, Nobel, get a piece, your clothes off, turn around, lemme see"],
                        [123, "I been waitin' all night for this moment"],
                        [127, "I been waitin' all year for this moment"],
                        [130, "I been picturin' you takin' off your clothes for me"],
                        [134, "I been literally curvin' all these hoes for you"],
                        [138, "Daddy told you, better bring your ass home"],
                        [141, "Cinderella, better get your ass home"],
                        [145, "Man, I swear that parents just don't understand"],
                        [148, "You ain't gotta be old to be a man"],
                        [151, "Take my hand, come with me to my room"],
                        [158, "Girl, I got a suite at the SLS, uh"],
                        [162, "I already know you got expensive taste, uh"],
                        [165, "Take my hand, follow me to my room"],
                        [171, "Tell your little friends you gon' be alright"],
                        [175, "Girl, I got a plan for the whole night (Yeah)"],
                        [179, "Okay, I came up with a plan, it was"],
                        [181, "Take you by the hand and bring you somewhere where the sand is"],
                        [185, "Soon as we landed, we went straight into the room and played the music, started dancin'"],
                        [189, "You was takin' off your pants, it look like Dorothy ain't in Kansas anymore"],
                        [193, "I do you like a chore, we started on the bed and then we movin' to the floor"],
                        [198, "You started gettin' crazy, told me fuck you like a whore"],
                        [201, "I thought you was an angel, now you yellin' to the Lord"],
                        [205, "You used to tell me all the time I ain't ya type"],
                        [209, "Now you always wanna spend the night, now I'm doin' everything you like"],
                        [215, "When I'm inside your pussy, damn, it feels so right (Yeah)"],
                        [219, "But I still respect ya game, every time I'm outta line, you always set me straight"],
                        [224, "The sex is great, for Heaven's sakes, I need it every day"],
                        [228, "I yell your name, Cinderella, never gonna find nobody better, all my life"],
                        [234, "I been waitin' all night for this moment"],
                        [237, "I been waitin' all year for this moment"],
                        [241, "I been picturin' you takin' off your clothes for me"],
                        [244, "I been literally curvin' all these hoes for you"],
                        [248, "Daddy told you, better bring your ass home"],
                        [251, "Cinderella, better get your ass home"],
                        [254, "Man, I swear that parents just don't understand"],
                        [258, "You ain't gotta be old to be a man"],
                        [261, "Take my hand, come with me to my room"],
                        [268, "Girl, I got a suite at the SLS, uh"],
                        [271, "I already know you got expensive taste, uh"],
                        [275, "Take my hand, follow me to my room"],
                        [281, "Tell your little friends you gon' be alright"],
                        [285, "Girl, I got a plan for the whole night, ayy"],
                        [289, "♪ Guitar Solo ♪"],
                        [346, "Hey now, I'm sayin', my only way out is a way in"],
                        [355, "I won't stop 'til you mine, no way"],
                        [361, "Well, all my days now, they changin'"],
                        [366, "I got angels, no more Satan, looks like God's on my side this time, yeah"],
                        [378, "Been meanin' to tell ya, you lookin' better every day"],
                        [385, "Write you letters, it's only right that right after love, I write my name, yeah"],
                        [395, "If it's forever or never, it's all the same"],
                        [401, "Under the weather, feel much better when that weather isn't rain, yeah"],
                        [411, "Ooh, Cinderella, don't you run out of time"],
                        [419, "It feels like you've been takin' all day, yeah"],
                        [427, "Well, wherever you came from, wherever you goin', I promise I'm not far behind, yeah"],
                        [436, "So don't you dare throw this away"],
                        [444, "I've been meanin' to tell ya, you look better every day"],
                        [451, "Write you letters, it's only right that right after love, I write my name, yeah"],
                        [461, "And if it's forever or never, it's all the same"],
                        [467, "Under the weather, feel much better when that weather isn't rain"]
                    ]
                }
            ];

            const bgLayer = document.getElementById('bg-3d-layer');
            const shell = document.getElementById('app-shell');
            const orb = document.getElementById('cursor-liquid-orb');
            const playlistBox = document.getElementById('playlist-box');
            const playlistSlider = document.getElementById('playlist-slider');
            const searchInput = document.getElementById('search-input');
            const heroCover = document.getElementById('hero-cover');
            const heroTitle = document.getElementById('hero-title');
            const heroArtist = document.getElementById('hero-artist');
            const lyricsTrack = document.getElementById('lyrics-track');
            const playerCover = document.getElementById('player-cover');
            const playerTitle = document.getElementById('player-title');
            const playerArtist = document.getElementById('player-artist');
            const playBtn = document.getElementById('play-btn');
            const prevBtn = document.getElementById('prev-btn');
            const nextBtn = document.getElementById('next-btn');
            const progressRange = document.getElementById('progress-range');
            const volumeRange = document.getElementById('volume-range');
            const currentTimeEl = document.getElementById('current-time');
            const durationTimeEl = document.getElementById('duration-time');
            const audioEl = document.getElementById('bg-audio');

            let currentTrackIndex = 0;
            let trackButtons = [];
            let lyricEls = [];
            let lastLyricIndex = -1;

            function formatTime(seconds) {
                if (!Number.isFinite(seconds) || seconds < 0) {
                    return '0:00';
                }
                const mins = Math.floor(seconds / 60);
                const secs = Math.floor(seconds % 60);
                return mins + ':' + (secs < 10 ? '0' : '') + secs;
            }

            function positionPlaylistSlider(index) {
                const btn = trackButtons[index];
                if (!btn || btn.style.display === 'none') {
                    playlistSlider.style.opacity = '0';
                    return;
                }
                playlistSlider.style.opacity = '1';
                playlistSlider.style.height = btn.offsetHeight + 'px';
                playlistSlider.style.transform = 'translate3d(0, ' + btn.offsetTop + 'px, 0)';
            }

            function renderLyrics(lyrics) {
                lyricsTrack.innerHTML = '';
                lyricEls = [];
                lastLyricIndex = -1;
                lyrics.forEach(function (entry) {
                    const line = document.createElement('div');
                    line.className = 'lyric-line';
                    line.textContent = entry[1];
                    lyricsTrack.appendChild(line);
                    lyricEls.push(line);
                });
            }

            function updateLyrics(timeSec) {
                const lyrics = tracks[currentTrackIndex].lyrics;
                let activeIdx = 0;
                for (let i = 0; i < lyrics.length; i++) {
                    if (timeSec >= lyrics[i][0]) {
                        activeIdx = i;
                    } else {
                        break;
                    }
                }
                if (activeIdx === lastLyricIndex) {
                    return;
                }
                if (lastLyricIndex >= 0 && lyricEls[lastLyricIndex]) {
                    lyricEls[lastLyricIndex].classList.remove('is-active');
                }
                lastLyricIndex = activeIdx;
                const activeEl = lyricEls[activeIdx];
                if (activeEl) {
                    activeEl.classList.add('is-active');
                    const offset = Math.max(0, activeEl.offsetTop - 90);
                    lyricsTrack.style.transform = 'translate3d(0, -' + offset + 'px, 0)';
                }
            }

            function loadTrack(index, shouldPlay) {
                currentTrackIndex = index;
                const track = tracks[index];
                audioEl.src = track.src;
                heroCover.src = track.cover;
                heroCover.alt = track.title;
                heroTitle.textContent = track.title;
                heroArtist.textContent = track.artist;
                playerCover.src = track.cover;
                playerCover.alt = track.title;
                playerTitle.textContent = track.title;
                playerArtist.textContent = track.artist;
                durationTimeEl.textContent = track.durationLabel;
                currentTimeEl.textContent = '0:00 (0 dtk)';
                progressRange.value = 0;
                renderLyrics(track.lyrics);
                updateLyrics(0);
                positionPlaylistSlider(index);

                if (shouldPlay) {
                    audioEl.play().catch(function () {});
                }
            }

            tracks.forEach(function (track, idx) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'track-row';
                btn.innerHTML =
                    '<img class="track-cover-thumb" src="' + track.cover + '" alt="' + track.title + '">' +
                    '<div class="track-row-meta">' +
                        '<div class="track-row-title">' + track.title + '</div>' +
                        '<div class="track-row-artist">' + track.artist + '</div>' +
                    '</div>' +
                    '<span class="track-row-dur">' + track.durationLabel + '</span>';
                btn.addEventListener('click', function () {
                    loadTrack(idx, true);
                });
                playlistBox.appendChild(btn);
                trackButtons.push(btn);
            });

            searchInput.addEventListener('input', function () {
                const q = searchInput.value.trim().toLowerCase();
                trackButtons.forEach(function (btn, idx) {
                    const t = tracks[idx];
                    const matches = t.title.toLowerCase().includes(q) || t.artist.toLowerCase().includes(q);
                    btn.style.display = matches ? 'grid' : 'none';
                });
                positionPlaylistSlider(currentTrackIndex);
            });

            playBtn.addEventListener('click', function () {
                if (audioEl.paused) {
                    audioEl.play().catch(function () {});
                } else {
                    audioEl.pause();
                }
            });

            prevBtn.addEventListener('click', function () {
                loadTrack((currentTrackIndex - 1 + tracks.length) % tracks.length, true);
            });

            nextBtn.addEventListener('click', function () {
                loadTrack((currentTrackIndex + 1) % tracks.length, true);
            });

            audioEl.addEventListener('play', function () { playBtn.textContent = 'Pause'; });
            audioEl.addEventListener('pause', function () { playBtn.textContent = 'Play'; });
            audioEl.addEventListener('ended', function () {
                loadTrack((currentTrackIndex + 1) % tracks.length, true);
            });

            audioEl.addEventListener('loadedmetadata', function () {
                if (Number.isFinite(audioEl.duration)) {
                    progressRange.max = audioEl.duration;
                    durationTimeEl.textContent = formatTime(audioEl.duration);
                }
            });

            audioEl.addEventListener('timeupdate', function () {
                const t = audioEl.currentTime || 0;
                if (Number.isFinite(audioEl.duration) && audioEl.duration > 0) {
                    progressRange.max = audioEl.duration;
                    progressRange.value = t;
                }
                currentTimeEl.textContent = formatTime(t) + ' (' + Math.floor(t) + ' dtk)';
                updateLyrics(t);
            });

            progressRange.addEventListener('input', function () {
                audioEl.currentTime = parseFloat(progressRange.value) || 0;
            });

            volumeRange.addEventListener('input', function () {
                audioEl.volume = parseFloat(volumeRange.value);
            });

            /* 3D Background + Liquid Glass Cursor Orb */
            window.addEventListener('pointermove', function (event) {
                const nx = (event.clientX / window.innerWidth) * 2 - 1;
                const ny = (event.clientY / window.innerHeight) * 2 - 1;
                bgLayer.style.transform =
                    'translate3d(' + (nx * -18).toFixed(1) + 'px, ' + (ny * -12).toFixed(1) + 'px, 0) ' +
                    'rotateX(' + (ny * -2.2).toFixed(2) + 'deg) rotateY(' + (nx * 2.6).toFixed(2) + 'deg) scale(1.05)';
                orb.style.transform = 'translate3d(' + (event.clientX - 42) + 'px, ' + (event.clientY - 42) + 'px, 0)';
            });

            shell.addEventListener('pointerenter', function () { orb.classList.add('is-visible'); });
            shell.addEventListener('pointerleave', function () { orb.classList.remove('is-visible'); });
            window.addEventListener('resize', function () { positionPlaylistSlider(currentTrackIndex); });

            /* Autoplay on first open only, skip on refresh */
            const navEntry = performance.getEntriesByType('navigation')[0];
            let pendingAutoplay = !(navEntry && navEntry.type === 'reload');
            audioEl.volume = 0.9;
            loadTrack(0, pendingAutoplay);

            if (pendingAutoplay) {
                const unlock = function () {
                    if (pendingAutoplay && audioEl.paused) {
                        audioEl.play().then(function () { pendingAutoplay = false; }).catch(function () {});
                    }
                };
                window.addEventListener('pointerdown', unlock, { once: true });
                window.addEventListener('keydown', unlock, { once: true });
            }
        })();
    </script>
</body>
</html>
