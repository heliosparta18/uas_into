<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DYSA - Dynamic Yield Streaming Audio</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }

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
            padding: 16px clamp(12px, 2.5vw, 24px);
            display: flex;
            align-items: stretch;
            justify-content: center;
        }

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

        .slime-curtain-wave { width: 100%; height: 140px; display: block; margin-top: -1px; }

        @keyframes slime-curtain-rise {
            0% { transform: translate3d(0, 8%, 0); opacity: 1; }
            75% { opacity: 0.94; }
            100% { transform: translate3d(0, -118%, 0); opacity: 0; visibility: hidden; }
        }

        .glass-panel {
            position: relative;
            overflow: hidden;
            background: var(--glass-bg);
            backdrop-filter: url(#liquid-refraction) blur(1.4px) saturate(145%) contrast(1.07) brightness(1.04);
            -webkit-backdrop-filter: blur(1.4px) saturate(145%) contrast(1.07) brightness(1.04);
            border: 1.5px solid var(--glass-border);
            border-radius: 26px;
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

        .app-shell {
            width: 100%;
            max-width: 1360px;
            min-height: calc(100vh - 32px);
            display: grid;
            grid-template-rows: auto 1fr auto;
            gap: 12px;
        }

        .topbar {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            border-radius: 22px;
        }

        .brand {
            display: inline-flex;
            align-items: baseline;
            gap: 8px;
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.85);
            white-space: nowrap;
        }

        .brand-sub {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--text-secondary);
            letter-spacing: 0;
        }

        .glass-input {
            width: 100%;
            min-height: 38px;
            padding: 7px 14px;
            border-radius: 9999px;
            border: 1.5px solid rgba(255, 255, 255, 0.72);
            background: rgba(255, 255, 255, 0.38);
            color: var(--text-primary);
            font: inherit;
            font-size: 0.85rem;
            font-weight: 500;
            outline: none;
        }

        .search-input { max-width: 360px; }
        .glass-input::placeholder { color: var(--text-secondary); opacity: 0.75; }
        .glass-input:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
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

        .status-dot { width: 8px; height: 8px; border-radius: 9999px; background: currentColor; }

        .workspace-grid {
            display: grid;
            grid-template-columns: 350px minmax(0, 1fr);
            gap: 12px;
            min-height: 0;
        }

        .sidebar {
            padding: 18px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            max-height: calc(100vh - 200px);
            overflow-y: auto;
        }

        .section-heading {
            margin: 0;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.8);
        }

        .sidebar-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        /* Single-row horizontal scrollable Segmented Liquid Glass Bar */
        .view-bar-wrap {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .view-segmented {
            position: relative;
            flex: 1;
            min-width: 0;
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 4px;
            padding: 4px;
            border-radius: 9999px;
            overflow-x: auto;
            scrollbar-width: none;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.22) 0%, rgba(255, 255, 255, 0.08) 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.68);
        }

        .view-segmented::-webkit-scrollbar { display: none; }

        .view-tab-wrap {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 2px;
            flex-shrink: 0;
        }

        .view-tab {
            appearance: none;
            background: transparent;
            border: 0;
            border-radius: 9999px;
            min-height: 34px;
            padding: 5px 12px;
            font: inherit;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-primary);
            cursor: pointer;
            white-space: nowrap;
        }

        .rec-check-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.44);
            border: 1px solid rgba(255, 255, 255, 0.78);
            cursor: pointer;
        }

        .rec-check-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .mini-btn {
            appearance: none;
            border: 1px solid rgba(255, 255, 255, 0.78);
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.56) 0%, rgba(255, 255, 255, 0.24) 100%);
            color: var(--text-primary);
            border-radius: 9999px;
            min-height: 34px;
            padding: 4px 11px;
            font: inherit;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: transform 200ms ease;
        }

        .mini-btn:hover { transform: scale(1.04); }
        .mini-btn.is-active {
            background: rgba(24, 24, 27, 0.84);
            color: #FFFFFF;
            border-color: rgba(255, 255, 255, 0.9);
        }

        .playlist-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .playlist-chip-wrap {
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .chip-del {
            appearance: none;
            border: 0;
            background: rgba(153, 27, 27, 0.16);
            color: #991B1B;
            border-radius: 9999px;
            width: 24px;
            height: 24px;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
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
            border-radius: 16px;
            pointer-events: none;
            z-index: 0;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.62) 0%, rgba(255, 255, 255, 0.26) 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            box-shadow: inset 0 1.5px 2px rgba(255, 255, 255, 0.95), 0 8px 18px -8px rgba(17, 19, 21, 0.24);
            transition: transform 420ms cubic-bezier(0.22, 1.24, 0.36, 1), height 420ms cubic-bezier(0.22, 1.24, 0.36, 1);
        }

        .track-row {
            position: relative;
            z-index: 1;
            border-radius: 16px;
            padding: 8px 10px;
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr) auto;
            align-items: center;
            gap: 10px;
        }

        .track-row-dur {
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-variant-numeric: tabular-nums;
        }

        /* Right-Click Liquid Glass Context Menu */
        .context-menu {
            position: fixed;
            z-index: 70;
            min-width: 205px;
            padding: 6px;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.48) 100%);
            backdrop-filter: blur(16px) saturate(160%);
            -webkit-backdrop-filter: blur(16px) saturate(160%);
            border: 1.5px solid rgba(255, 255, 255, 0.88);
            box-shadow: 0 18px 36px -12px rgba(17, 19, 21, 0.35);
            display: none;
            gap: 3px;
        }

        .context-menu.is-open { display: grid; }

        .context-item {
            appearance: none;
            width: 100%;
            border: 0;
            background: transparent;
            border-radius: 12px;
            padding: 8px 12px;
            text-align: left;
            font: inherit;
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--text-primary);
            cursor: pointer;
        }

        .context-item:hover { background: rgba(255, 255, 255, 0.65); }

        .icon-btn {
            appearance: none;
            border: 1px solid rgba(255, 255, 255, 0.78);
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.56) 0%, rgba(255, 255, 255, 0.24) 100%);
            color: var(--text-primary);
            border-radius: 9999px;
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 200ms ease;
        }

        .icon-btn:hover { transform: scale(1.06); }

        .track-play-area {
            appearance: none;
            background: transparent;
            border: 0;
            padding: 0;
            text-align: left;
            font: inherit;
            color: inherit;
            cursor: pointer;
            min-width: 0;
        }

        /* IMPORTANT: Cover art / logo stays crisp WITHOUT Liquid Glass */
        .track-cover-thumb, .hero-cover, .player-cover {
            display: block;
            object-fit: cover;
            background-color: #18181B;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            box-shadow: 0 8px 18px -6px rgba(17, 19, 21, 0.42);
        }

        .track-cover-thumb { width: 42px; height: 42px; border-radius: 10px; cursor: pointer; }
        .track-row-title {
            font-size: 0.85rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.8);
        }

        .artist-link {
            appearance: none;
            background: transparent;
            border: 0;
            padding: 0;
            font: inherit;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--text-secondary);
            cursor: pointer;
            text-decoration: underline;
            text-decoration-color: rgba(24, 24, 27, 0.35);
            text-underline-offset: 2px;
        }

        .artist-link:hover { color: #09090B; }

        .track-actions {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .view-slider {
            position: absolute;
            top: 4px;
            left: 0;
            border-radius: 9999px;
            pointer-events: none;
            z-index: 0;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.64) 0%, rgba(255, 255, 255, 0.28) 100%);
            border: 1px solid rgba(255, 255, 255, 0.92);
            box-shadow: inset 0 1.5px 2px rgba(255, 255, 255, 0.95), 0 6px 14px -6px rgba(17, 19, 21, 0.22);
            transition:
                transform 420ms cubic-bezier(0.22, 1.24, 0.36, 1),
                width 420ms cubic-bezier(0.22, 1.24, 0.36, 1),
                height 420ms cubic-bezier(0.22, 1.24, 0.36, 1);
        }

        .main-stage {
            padding: 26px 28px;
            display: grid;
            grid-template-columns: 230px minmax(0, 1fr);
            gap: 26px;
            align-items: stretch;
        }

        .hero-cover-wrap { display: flex; flex-direction: column; justify-content: center; gap: 12px; }
        .hero-cover { width: 230px; height: 230px; border-radius: 16px; }
        .hero-title {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.25;
            text-shadow: 0 1px 12px rgba(255, 255, 255, 0.85);
        }

        .hero-artist-btn {
            font-size: 0.92rem;
            margin-top: 2px;
            text-align: left;
        }

        .lyrics-stage {
            height: clamp(380px, 56vh, 560px);
            overflow: hidden;
            padding: 26px 28px;
            border-radius: 22px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.26) 0%, rgba(255, 255, 255, 0.08) 100%);
            border: 1px solid rgba(255, 255, 255, 0.62);
            -webkit-mask-image: linear-gradient(180deg, transparent 0%, #000 14%, #000 86%, transparent 100%);
            mask-image: linear-gradient(180deg, transparent 0%, #000 14%, #000 86%, transparent 100%);
        }

        .lyrics-track {
            display: flex;
            flex-direction: column;
            gap: 16px;
            transition: transform 520ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .lyric-line {
            font-size: 1.24rem;
            font-weight: 500;
            color: var(--text-secondary);
            opacity: 0.48;
            line-height: 1.42;
            transform-origin: left center;
            transform: scale(0.96);
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.8);
            transition: opacity 360ms ease, transform 420ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .lyric-line.is-active {
            font-size: 1.56rem;
            font-weight: 700;
            color: var(--text-primary);
            opacity: 1;
            transform: scale(1);
        }

        .player-bar {
            padding: 12px 20px;
            border-radius: 24px;
            display: grid;
            grid-template-columns: 250px minmax(0, 1fr) 280px;
            align-items: center;
            gap: 16px;
        }

        .player-now { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .player-cover { width: 46px; height: 46px; border-radius: 10px; flex-shrink: 0; }
        .player-now-meta { min-width: 0; }
        .player-now-title {
            font-size: 0.88rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.8);
        }

        .player-center { display: flex; flex-direction: column; align-items: center; gap: 6px; }
        .player-buttons { display: flex; align-items: center; gap: 8px; }

        .ctrl-btn {
            appearance: none;
            border: 1.5px solid rgba(255, 255, 255, 0.78);
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.5) 0%, rgba(255, 255, 255, 0.2) 100%);
            color: var(--text-primary);
            border-radius: 9999px;
            min-width: 38px;
            height: 38px;
            padding: 0 13px;
            font: inherit;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 220ms cubic-bezier(0.22, 1.35, 0.36, 1);
        }

        .ctrl-btn.is-primary {
            padding: 0 20px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.78) 0%, rgba(255, 255, 255, 0.42) 100%);
        }

        .ctrl-btn:hover { transform: scale(1.05); }

        .progress-row {
            width: 100%;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: center;
            gap: 10px;
            font-size: 0.74rem;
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

        .player-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }

        .vol-label {
            font-size: 0.74rem;
            font-weight: 700;
            min-width: 34px;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        /* Modal / Drawer Overlay for Artist Bio, Queue, and Add-to-Playlist */
        .glass-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 60;
            background: rgba(17, 19, 21, 0.28);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .glass-modal-backdrop.is-open { display: flex; }

        .glass-modal {
            width: 100%;
            max-width: 460px;
            padding: 24px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(255, 255, 255, 0.44) 100%);
            backdrop-filter: blur(18px) saturate(160%);
            -webkit-backdrop-filter: blur(18px) saturate(160%);
        }

        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .modal-title { margin: 0; font-size: 1.15rem; font-weight: 700; }
        .modal-body { font-size: 0.9rem; color: var(--text-primary); display: grid; gap: 10px; }

        .queue-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; max-height: 280px; overflow-y: auto; }
        .queue-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.46);
            border: 1px solid rgba(255, 255, 255, 0.78);
        }

        @media (max-width: 980px) {
            .workspace-grid { grid-template-columns: 1fr; }
            .sidebar { max-height: none; }
            .main-stage { grid-template-columns: 1fr; justify-items: center; text-align: center; }
            .lyrics-stage { width: 100%; height: 220px; }
            .player-bar { grid-template-columns: 1fr; gap: 12px; }
            .player-right { justify-content: center; flex-wrap: wrap; }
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

    <div class="bg-3d-stage" aria-hidden="true"><div class="bg-3d-layer" id="bg-3d-layer"></div></div>

    <svg width="0" height="0" style="position:absolute;pointer-events:none;" aria-hidden="true">
        <defs>
            <filter id="liquid-refraction" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.004 0.007" numOctaves="1" seed="11" result="lensWave" />
                <feDisplacementMap in="SourceGraphic" in2="lensWave" scale="44" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </defs>
    </svg>

    <div class="app-shell" id="app-shell">
        <header class="glass-panel topbar">
            <div class="brand">DYSA <span class="brand-sub">Dynamic Yield Streaming Audio</span></div>
            <input type="search" class="glass-input search-input" id="search-input" placeholder="Cari lagu atau artis..." aria-label="Cari lagu atau artis">
            <div class="status-pill">
                <span class="status-dot" aria-hidden="true"></span>
                <span>{{ $databaseConnected ? 'API & DB Aktif' : 'DB Bermasalah' }}</span>
            </div>
        </header>

        <div class="workspace-grid">
            <aside class="glass-panel sidebar" aria-label="Playlist dan daftar lagu">
                <div class="sidebar-head">
                    <h2 class="section-heading">Koleksi</h2>
                    <button type="button" class="mini-btn" id="open-create-playlist-btn">+ Buat Playlist</button>
                </div>

                <div class="view-bar-wrap">
                    <button type="button" class="mini-btn" id="back-to-all-btn" title="Kembali ke Semua Lagu" style="display:none;">&larr;</button>
                    <div class="view-segmented" id="view-segmented" role="tablist" aria-label="Pilih tampilan daftar">
                        <div class="view-slider" id="view-slider" aria-hidden="true"></div>
                    </div>
                </div>

                <h2 class="section-heading" id="active-playlist-heading">Daftar Lagu</h2>
                <div class="playlist-box" id="playlist-box">
                    <div class="playlist-slider" id="playlist-slider" aria-hidden="true"></div>
                </div>
            </aside>

            <main class="glass-panel main-stage" aria-label="Lagu sedang diputar dan lirik">
                <div class="hero-cover-wrap">
                    <img class="hero-cover" id="hero-cover" src="" alt="Cover lagu">
                    <div>
                        <h1 class="hero-title" id="hero-title">Merry Christmas, Please Don't Call</h1>
                        <button type="button" class="artist-link hero-artist-btn" id="hero-artist-btn">Bleachers</button>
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
                    <button type="button" class="artist-link" id="player-artist-btn">Bleachers</button>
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

            <div class="player-right">
                <button type="button" class="mini-btn" id="queue-open-btn">Antrian (0)</button>
                <button type="button" class="icon-btn" id="mute-btn" aria-label="Mute atau unmute audio" title="Mute / Unmute"></button>
                <input type="range" class="glass-range" id="volume-range" min="0" max="1" value="0.9" step="0.01" style="max-width: 96px;" aria-label="Volume">
                <span class="vol-label" id="volume-label">90%</span>
            </div>
        </footer>
    </div>

    <div class="context-menu" id="track-context-menu" role="menu" aria-label="Menu aksi lagu">
        <button type="button" class="context-item" data-action="play">Putar Sekarang</button>
        <button type="button" class="context-item" data-action="queue">Tambah ke Antrian</button>
        <button type="button" class="context-item" data-action="playlist">Masukkan ke Playlist</button>
        <button type="button" class="context-item" data-action="artist">Lihat Info Artis</button>
    </div>

    <div class="glass-modal-backdrop" id="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="glass-panel glass-modal">
            <div class="modal-header">
                <h2 class="modal-title" id="modal-title">Detail</h2>
                <button type="button" class="mini-btn" id="modal-close-btn">Tutup</button>
            </div>
            <div class="modal-body" id="modal-body"></div>
        </div>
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

            /* shortcut: dummy artist bios and SVG cover placeholders until scraped data/images are wired */
            const artists = {
                "Bleachers": {
                    origin: "New Jersey, Amerika Serikat",
                    genre: "Indie Pop / Synth-Rock",
                    bio: "Proyek musik indie pop yang dibentuk oleh produser dan penulis lagu Jack Antonoff pada 2014. Musiknya memadukan synthesizer retro era 80-an dengan lirik personal dan emosional."
                },
                "Altare": {
                    origin: "Mashup / Electronic Edit",
                    genre: "Pop / R&B Remix",
                    bio: "Komposisi mashup yang menggabungkan vokal R&B modern dengan aransemen synth atmosferik berenergi tinggi."
                },
                "Track 03": {
                    origin: "Indie Alternative",
                    genre: "Dream Pop / Shoegaze",
                    bio: "Karya alternatif bernuansa melankolis dengan lapisan gitar bergema dan tempo perlahan yang menonjolkan vokal."
                },
                "Mac Miller & Ty Dolla $ign": {
                    origin: "Pittsburgh & Los Angeles, AS",
                    genre: "Hip-Hop / R&B",
                    bio: "Kolaborasi Mac Miller dan Ty Dolla $ign dari album The Divine Feminine (2016) yang terbagi menjadi dua bagian dengan nuansa jazz-funk dan soul."
                }
            };

            const tracks = [
                {
                    id: "please-dont-call",
                    title: "Merry Christmas, Please Don't Call",
                    artist: "Bleachers",
                    src: "{{ asset('audio/please-dont-call.mp3') }}",
                    cover: makeCover("BLEACHERS", "#1F2937"),
                    durationLabel: "4:15",
                    lyrics: [
                        [0, "♪ Intro ♪"], [5, "To the tempo of your uptight"], [8, "Is the flicker of a streetlight"],
                        [11, "You know this moment, don't you?"], [14, "And time is strangely calm now"],
                        [17, "'Cause everybody's gone"], [19, "It's just you and your anger"],
                        [22, "Oh, golden boy, don't act like you were kind"], [27, "You were mine, but you were awful every time"],
                        [31, "So don't tell them what you told me"], [33, "Don't hold me like you know me"],
                        [36, "I would rather burn forever"], [40, "But you should know that I died slow"],
                        [44, "Running through the halls of your haunted home"], [48, "And the toughest part is that we both know"],
                        [52, "What happened to you, why you're out on your own"], [57, "Merry Christmas, please don't call"],
                        [65, "You really left me on the line, kid"], [68, "Holding all your baggage"],
                        [71, "You know I'm not your father"], [74, "Who says, \"Welcome to your uptight\""],
                        [77, "While it flickers like a streetlight"], [80, "He flickers through your damage"],
                        [83, "Oh, golden boy, you shined a light on your home"], [87, "And at your best, you were magic, we were sold"],
                        [91, "But don't tell 'em what you told me"], [93, "Don't even tell 'em that you know me"],
                        [96, "I would rather burn forever"], [100, "But you should know that I died slow"],
                        [104, "Running through the halls of your haunted home"], [108, "And the toughest part is that we both know"],
                        [112, "What happened to you, why you're out on your own"], [117, "Merry Christmas, please don't call"],
                        [125, "Just one ticket out of your heavy gaze"], [130, "I want one ticket off of your carousel"],
                        [134, "I want one ticket out of your heavy gaze"], [138, "I want one ticket off of your carousel"],
                        [143, "But you should know that I die slow"], [147, "Running through the halls of your haunted home"],
                        [151, "And the toughest part is that we both know"], [155, "What happened to you, why you're out on your own"],
                        [160, "Merry Christmas, please don't call"], [164, "Merry Christmas, I'm not yours at all"],
                        [169, "Merry Christmas, please don't call me"], [175, "Please don't call me"],
                        [180, "Please don't call me"], [184, "Please don't call me"], [190, "♪ Outro ♪"]
                    ]
                },
                {
                    id: "into-you",
                    title: "Bye x Into You (Altare)",
                    artist: "Altare",
                    src: "{{ asset('audio/into-you.mp3') }}",
                    cover: makeCover("ALTARE", "#4C1D95"),
                    durationLabel: "4:04",
                    lyrics: [
                        [0, "♪ Intro ♪"], [2, "I'm so into you, I can barely breathe"],
                        [10, "And all I wanna do is to fall in deep"], [19, "But close ain't close enough 'til we cross the line"],
                        [28, "So name a game to play, and I'll roll the dice"], [37, "Oh baby, look what you started"],
                        [40, "The temperature's rising in here"], [43, "Is this gonna happen?"],
                        [44, "Been waiting and waiting for you to make a move"], [55, "So baby, come light me up, and maybe I'll let you on it"],
                        [60, "A little bit dangerous, but baby, that's how I want it"],
                        [65, "A little less conversation, and a little more touch my body"], [70, "'Cause I'm so into you, into you, into you"],
                        [75, "Got everyone watching us, so baby, let's keep this secret"],
                        [79, "A little bit scandalous, but baby, don't let them see it"],
                        [83, "A little less conversation, and a little more touch my body"], [88, "'Cause I'm so into you, into you, into you"],
                        [95, "This could take some time"], [101, "Made too many mistakes, better get this right"],
                        [110, "Oh baby, look what you started"], [117, "Been waiting and waiting for you to make a move"],
                        [129, "So baby, come light me up, and maybe I'll let you on it"],
                        [137, "A little less conversation, and a little more touch my body"], [142, "'Cause I'm so into you, into you, into you"],
                        [167, "Tell me what you came here for"], [172, "'Cause I can't, I can't wait no more"],
                        [176, "I'm on the edge of no control"], [181, "And I need, I need you to know"],
                        [185, "So baby, come light me up, and maybe I'll let you on it"], [221, "So come light me up, my baby"],
                        [235, "'Cause I'm so into you, I'm so into you"]
                    ]
                },
                {
                    id: "magnolia",
                    title: "Magnolia",
                    artist: "Track 03",
                    src: "{{ asset('audio/the-words-you-long-to-hear.mp3') }}",
                    cover: makeCover("MAGNOLIA", "#991B1B"),
                    durationLabel: "4:14",
                    lyrics: [
                        [0, "♪ Intro ♪"], [10, "Wrecking balls and million stones will never take away"],
                        [17, "My strongest will to say the words you long to hear"], [26, "Funny faces in mind that came to stay"],
                        [32, "With nothing to say, maybe I'm trying too hard"], [41, "Close my eyes and I try to see the things"],
                        [47, "That I don't wanna see, fortunately try to deny"], [58, "I want to, I just want to flee"],
                        [61, "To flee from this elegy"], [65, "Those funny faces in mind, but for me"],
                        [72, "Take my money and I'll pay for all my sins"], [78, "I don't know where to begin, I do things you've never seen"],
                        [87, "The art of chasing you leaves me empty for years"], [94, "And that's not a metaphor for funny faces of mine"],
                        [104, "I want to, I just want to flee, to flee from this elegy"], [110, "Apology is nothing to you"],
                        [118, "My beauty, you're true totally, knocking on my broken bones"], [126, "Those funny faces in mind, but for me"],
                        [132, "Wrecking balls and million stones will never take away"], [139, "My strongest will to say the words you long to hear"],
                        [146, "The city's falling down and down this very old long way"], [153, "I don't need to say more, the words you long to hear"],
                        [161, "Wrecking balls and million stones will never take away"], [168, "My strongest will to say the words you long to hear"],
                        [175, "The city's falling down and down this very old long way"], [183, "I don't need to say more, the words you long to hear"],
                        [190, "I don't need to say more, just no more"], [196, "The words you long to hear"],
                        [209, "My strongest will to say the words you long to hear"], [224, "I don't need to say more, the words you long to hear"],
                        [231, "I don't need to say more, just no more, the words you long to hear"]
                    ]
                },
                {
                    id: "cinderella",
                    title: "Cinderella ft. Ty Dolla $ign",
                    artist: "Mac Miller & Ty Dolla $ign",
                    src: "{{ asset('audio/cinderella.mp3') }}",
                    cover: makeCover("CINDERELLA", "#0F766E"),
                    durationLabel: "8:00",
                    lyrics: [
                        [0, "Uh, $ign"], [7, "Oh, no, no, no, no, no, no, no, no, no, no, no ($ign)"],
                        [13, "I been waitin' all night for this moment"], [17, "I been waitin' all year for this moment"],
                        [20, "I been picturin' you takin' off your clothes for me"], [24, "I been literally curvin' all these hoes for you"],
                        [28, "Daddy told you, better bring your ass home"], [31, "Cinderella, better get your ass home"],
                        [34, "Man, I swear that parents just don't understand"], [38, "You ain't gotta be old to be a man"],
                        [41, "Take my hand, come with me to my room"], [47, "Girl, I got a suite at the SLS, uh"],
                        [51, "I already know you got expensive taste, ayy"], [55, "Take my hand, follow me to my room"],
                        [61, "Tell your little friends you gon' be alright"], [64, "Girl, I got a plan for the whole night"],
                        [68, "Okay, your legs just like a store, they open up and you got people in line"],
                        [123, "I been waitin' all night for this moment"], [179, "Okay, I came up with a plan, it was"],
                        [234, "I been waitin' all night for this moment"], [289, "♪ Guitar Solo ♪"],
                        [346, "Hey now, I'm sayin', my only way out is a way in"], [378, "Been meanin' to tell ya, you lookin' better every day"],
                        [411, "Ooh, Cinderella, don't you run out of time"], [467, "Under the weather, feel much better when that weather isn't rain"]
                    ]
                }
            ];

            const STORAGE_KEY = 'uas_into_playlists_v1';
            let customPlaylists = [];
            try {
                customPlaylists = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
            } catch (e) {
                customPlaylists = [];
            }

            let activePlaylistId = 'all';
            let currentTrackIndex = 0;
            let queue = [1, 2];
            let lastVolume = 0.9;
            let trackButtons = [];
            let lyricEls = [];
            let lastLyricIndex = -1;

            const bgLayer = document.getElementById('bg-3d-layer');
            const openCreatePlaylistBtn = document.getElementById('open-create-playlist-btn');
            const backToAllBtn = document.getElementById('back-to-all-btn');
            const viewSegmented = document.getElementById('view-segmented');
            const viewSlider = document.getElementById('view-slider');
            const activePlaylistHeading = document.getElementById('active-playlist-heading');
            const playlistBox = document.getElementById('playlist-box');
            const playlistSlider = document.getElementById('playlist-slider');
            const searchInput = document.getElementById('search-input');
            const heroCover = document.getElementById('hero-cover');
            const heroTitle = document.getElementById('hero-title');
            const heroArtistBtn = document.getElementById('hero-artist-btn');
            const lyricsTrack = document.getElementById('lyrics-track');
            const playerCover = document.getElementById('player-cover');
            const playerTitle = document.getElementById('player-title');
            const playerArtistBtn = document.getElementById('player-artist-btn');
            const playBtn = document.getElementById('play-btn');
            const prevBtn = document.getElementById('prev-btn');
            const nextBtn = document.getElementById('next-btn');
            const progressRange = document.getElementById('progress-range');
            const volumeRange = document.getElementById('volume-range');
            const volumeLabel = document.getElementById('volume-label');
            const muteBtn = document.getElementById('mute-btn');
            const queueOpenBtn = document.getElementById('queue-open-btn');
            const currentTimeEl = document.getElementById('current-time');
            const durationTimeEl = document.getElementById('duration-time');
            const audioEl = document.getElementById('bg-audio');
            const modalBackdrop = document.getElementById('modal-backdrop');
            const modalTitle = document.getElementById('modal-title');
            const modalBody = document.getElementById('modal-body');
            const modalCloseBtn = document.getElementById('modal-close-btn');
            const contextMenu = document.getElementById('track-context-menu');
            let contextTrackIndex = 0;

            const SOUND_ON_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>';
            const SOUND_MUTE_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>';

            function savePlaylists() {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(customPlaylists));
            }

            function formatTime(seconds) {
                if (!Number.isFinite(seconds) || seconds < 0) { return '0:00'; }
                const mins = Math.floor(seconds / 60);
                const secs = Math.floor(seconds % 60);
                return mins + ':' + (secs < 10 ? '0' : '') + secs;
            }

            function openModal(title, renderFn) {
                modalTitle.textContent = title;
                modalBody.innerHTML = '';
                renderFn(modalBody);
                modalBackdrop.classList.add('is-open');
            }

            function closeModal() {
                modalBackdrop.classList.remove('is-open');
            }

            function closeContextMenu() {
                contextMenu.classList.remove('is-open');
            }

            function openContextMenu(x, y, trackIdx) {
                contextTrackIndex = trackIdx;
                contextMenu.classList.add('is-open');
                const maxX = window.innerWidth - contextMenu.offsetWidth - 12;
                const maxY = window.innerHeight - contextMenu.offsetHeight - 12;
                contextMenu.style.left = Math.max(12, Math.min(x, maxX)) + 'px';
                contextMenu.style.top = Math.max(12, Math.min(y, maxY)) + 'px';
            }

            contextMenu.addEventListener('click', function (e) {
                const action = e.target.getAttribute('data-action');
                if (!action) { return; }
                closeContextMenu();
                if (action === 'play') {
                    loadTrack(contextTrackIndex, true);
                } else if (action === 'queue') {
                    queue.push(contextTrackIndex);
                    updateQueueButton();
                } else if (action === 'playlist') {
                    showAddToPlaylistModal(contextTrackIndex);
                } else if (action === 'artist') {
                    showArtistModal(tracks[contextTrackIndex].artist);
                }
            });

            window.addEventListener('click', function (e) {
                if (!contextMenu.contains(e.target)) { closeContextMenu(); }
            });

            modalCloseBtn.addEventListener('click', closeModal);
            modalBackdrop.addEventListener('click', function (e) { if (e.target === modalBackdrop) { closeModal(); } });
            window.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeModal();
                    closeContextMenu();
                }
                if (e.code === 'Space') {
                    const tag = document.activeElement ? document.activeElement.tagName : '';
                    if (tag !== 'INPUT' && tag !== 'TEXTAREA' && tag !== 'SELECT') {
                        e.preventDefault();
                        if (audioEl.paused) { audioEl.play().catch(function () {}); } else { audioEl.pause(); }
                    }
                }
            });

            function showArtistModal(artistName) {
                const info = artists[artistName] || { origin: '-', genre: '-', bio: 'Belum ada data artis.' };
                openModal('Artis: ' + artistName, function (body) {
                    body.innerHTML =
                        '<div><strong>Asal:</strong> ' + info.origin + '</div>' +
                        '<div><strong>Genre:</strong> ' + info.genre + '</div>' +
                        '<p style="margin:4px 0 0;">' + info.bio + '</p>';
                });
            }

            function updateQueueButton() {
                queueOpenBtn.textContent = 'Antrian (' + queue.length + ')';
            }

            function showQueueModal() {
                openModal('Antrian Lagu Selanjutnya', function (body) {
                    if (queue.length === 0) {
                        body.innerHTML = '<p style="margin:0;">Antrian kosong. Tekan tombol <strong>+Q</strong> pada lagu untuk menambah antrian.</p>';
                        return;
                    }
                    const ul = document.createElement('ul');
                    ul.className = 'queue-list';
                    queue.forEach(function (trackIdx, qPos) {
                        const t = tracks[trackIdx];
                        const li = document.createElement('li');
                        li.className = 'queue-item';
                        li.innerHTML =
                            '<div><strong>' + (qPos + 1) + '. ' + t.title + '</strong><div style="font-size:0.76rem;">' + t.artist + '</div></div>' +
                            '<div style="display:flex;gap:6px;">' +
                                '<button type="button" class="mini-btn" data-play="' + qPos + '">Putar</button>' +
                                '<button type="button" class="chip-del" data-del="' + qPos + '" aria-label="Hapus dari antrian">x</button>' +
                            '</div>';
                        ul.appendChild(li);
                    });
                    body.appendChild(ul);

                    ul.addEventListener('click', function (e) {
                        const playPos = e.target.getAttribute('data-play');
                        const delPos = e.target.getAttribute('data-del');
                        if (playPos !== null) {
                            const idx = queue.splice(Number(playPos), 1)[0];
                            updateQueueButton();
                            loadTrack(idx, true);
                            closeModal();
                        } else if (delPos !== null) {
                            queue.splice(Number(delPos), 1);
                            updateQueueButton();
                            showQueueModal();
                        }
                    });
                });
            }

            function showAddToPlaylistModal(trackIdx) {
                const t = tracks[trackIdx];
                openModal('Masukkan ke Playlist: ' + t.title, function (body) {
                    if (customPlaylists.length === 0) {
                        body.innerHTML = '<p style="margin:0;">Belum ada playlist buatan. Buat playlist baru terlebih dahulu di sidebar kiri.</p>';
                        return;
                    }
                    customPlaylists.forEach(function (pl) {
                        const exists = pl.trackIds.includes(t.id);
                        const row = document.createElement('div');
                        row.className = 'queue-item';
                        row.innerHTML =
                            '<span><strong>' + pl.name + '</strong> (' + pl.trackIds.length + ' lagu)</span>' +
                            '<button type="button" class="mini-btn">' + (exists ? 'Keluarkan' : '+ Tambah') + '</button>';
                        row.querySelector('button').addEventListener('click', function () {
                            if (exists) {
                                pl.trackIds = pl.trackIds.filter(function (id) { return id !== t.id; });
                            } else {
                                pl.trackIds.push(t.id);
                            }
                            savePlaylists();
                            renderPlaylistChips();
                            renderTrackList();
                            showAddToPlaylistModal(trackIdx);
                        });
                        body.appendChild(row);
                    });
                });
            }

            function getVisibleTrackIndices() {
                const q = searchInput.value.trim().toLowerCase();
                let indices = tracks.map(function (_, i) { return i; });
                if (activePlaylistId !== 'all') {
                    const pl = customPlaylists.find(function (p) { return p.id === activePlaylistId; });
                    indices = pl ? indices.filter(function (i) { return pl.trackIds.includes(tracks[i].id); }) : [];
                }
                if (q) {
                    indices = indices.filter(function (i) {
                        return tracks[i].title.toLowerCase().includes(q) || tracks[i].artist.toLowerCase().includes(q);
                    });
                }
                return indices;
            }

            function positionPlaylistSlider() {
                const btn = trackButtons.find(function (b) { return Number(b.dataset.trackIndex) === currentTrackIndex; });
                if (!btn) {
                    playlistSlider.style.opacity = '0';
                    return;
                }
                playlistSlider.style.opacity = '1';
                playlistSlider.style.height = btn.offsetHeight + 'px';
                playlistSlider.style.transform = 'translate3d(0, ' + btn.offsetTop + 'px, 0)';
            }

            function positionViewSlider(activeWrap) {
                if (!activeWrap) { return; }
                viewSlider.style.width = activeWrap.offsetWidth + 'px';
                viewSlider.style.height = activeWrap.offsetHeight + 'px';
                viewSlider.style.transform = 'translate3d(' + activeWrap.offsetLeft + 'px, 0, 0)';
                activeWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }

            function selectPlaylistView(id) {
                activePlaylistId = id;
                backToAllBtn.style.display = id === 'all' ? 'none' : 'inline-flex';
                if (id === 'all') {
                    activePlaylistHeading.textContent = 'Daftar Lagu';
                    viewSegmented.scrollTo({ left: 0, behavior: 'smooth' });
                } else {
                    const pl = customPlaylists.find(function (p) { return p.id === id; });
                    activePlaylistHeading.textContent = pl ? ('Playlist: ' + pl.name) : 'Daftar Lagu';
                }
                renderPlaylistChips();
                renderTrackList();
            }

            function showCreatePlaylistModal() {
                openModal('Buat Playlist Baru', function (body) {
                    const form = document.createElement('form');
                    form.style.cssText = 'display:grid;gap:12px;';
                    form.innerHTML =
                        '<input type="text" class="glass-input" id="modal-pl-name" placeholder="Nama playlist..." maxlength="40" required>' +
                        '<div style="font-size:0.8rem;font-weight:700;">Rekomendasi Lagu untuk Dimasukkan:</div>' +
                        '<div id="rec-tracks-list" style="display:grid;gap:6px;max-height:220px;overflow-y:auto;"></div>' +
                        '<button type="submit" class="ctrl-btn is-primary" style="width:100%;">Simpan Playlist</button>';

                    const recList = form.querySelector('#rec-tracks-list');
                    tracks.forEach(function (t) {
                        const label = document.createElement('label');
                        label.className = 'rec-check-row';
                        label.innerHTML =
                            '<span class="rec-check-left">' +
                                '<img class="track-cover-thumb" style="width:34px;height:34px;" src="' + t.cover + '" alt="">' +
                                '<span><strong>' + t.title + '</strong><div style="font-size:0.74rem;">' + t.artist + '</div></span>' +
                            '</span>' +
                            '<input type="checkbox" value="' + t.id + '" checked>';
                        recList.appendChild(label);
                    });

                    form.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const name = form.querySelector('#modal-pl-name').value.trim();
                        if (!name) { return; }
                        const selectedIds = Array.from(form.querySelectorAll('input[type="checkbox"]:checked')).map(function (cb) { return cb.value; });
                        const id = 'pl-' + Date.now();
                        customPlaylists.push({ id: id, name: name, trackIds: selectedIds });
                        savePlaylists();
                        selectPlaylistView(id);
                        closeModal();
                    });

                    body.appendChild(form);
                    setTimeout(function () { form.querySelector('#modal-pl-name').focus(); }, 30);
                });
            }

            function renderPlaylistChips() {
                viewSegmented.querySelectorAll('.view-tab-wrap').forEach(function (el) { el.remove(); });
                let activeWrap = null;

                const allWrap = document.createElement('span');
                allWrap.className = 'view-tab-wrap';
                const allBtn = document.createElement('button');
                allBtn.type = 'button';
                allBtn.className = 'view-tab';
                allBtn.setAttribute('role', 'tab');
                allBtn.setAttribute('aria-selected', activePlaylistId === 'all' ? 'true' : 'false');
                allBtn.textContent = 'Semua Lagu';
                allBtn.addEventListener('click', function () { selectPlaylistView('all'); });
                allWrap.appendChild(allBtn);
                viewSegmented.appendChild(allWrap);
                if (activePlaylistId === 'all') { activeWrap = allWrap; }

                customPlaylists.forEach(function (pl) {
                    const wrap = document.createElement('span');
                    wrap.className = 'view-tab-wrap';
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'view-tab';
                    chip.setAttribute('role', 'tab');
                    chip.setAttribute('aria-selected', activePlaylistId === pl.id ? 'true' : 'false');
                    chip.textContent = pl.name + ' (' + pl.trackIds.length + ')';
                    chip.addEventListener('click', function () { selectPlaylistView(pl.id); });

                    const del = document.createElement('button');
                    del.type = 'button';
                    del.className = 'chip-del';
                    del.style.marginRight = '4px';
                    del.textContent = 'x';
                    del.setAttribute('aria-label', 'Hapus playlist ' + pl.name);
                    del.addEventListener('click', function () {
                        customPlaylists = customPlaylists.filter(function (p) { return p.id !== pl.id; });
                        const nextId = (activePlaylistId === pl.id) ? 'all' : activePlaylistId;
                        savePlaylists();
                        selectPlaylistView(nextId);
                    });

                    wrap.appendChild(chip);
                    wrap.appendChild(del);
                    viewSegmented.appendChild(wrap);
                    if (activePlaylistId === pl.id) { activeWrap = wrap; }
                });

                requestAnimationFrame(function () { positionViewSlider(activeWrap || allWrap); });
            }

            function renderTrackList() {
                playlistBox.querySelectorAll('.track-row, .empty-msg').forEach(function (el) { el.remove(); });
                trackButtons = [];
                const visible = getVisibleTrackIndices();
                if (visible.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'empty-msg';
                    empty.style.cssText = 'margin:6px 0;font-size:0.82rem;';
                    empty.textContent = 'Belum ada lagu di tampilan ini.';
                    playlistBox.appendChild(empty);
                    positionPlaylistSlider();
                    return;
                }

                visible.forEach(function (idx) {
                    const track = tracks[idx];
                    const row = document.createElement('div');
                    row.className = 'track-row';
                    row.dataset.trackIndex = String(idx);
                    row.innerHTML =
                        '<img class="track-cover-thumb" src="' + track.cover + '" alt="' + track.title + '">' +
                        '<div style="min-width:0;">' +
                            '<button type="button" class="track-play-area" style="width:100%;"><div class="track-row-title">' + track.title + '</div></button>' +
                            '<button type="button" class="artist-link">' + track.artist + '</button>' +
                        '</div>' +
                        '<span class="track-row-dur">' + track.durationLabel + '</span>';

                    row.querySelector('.track-cover-thumb').addEventListener('click', function () { loadTrack(idx, true); });
                    row.querySelector('.track-play-area').addEventListener('click', function () { loadTrack(idx, true); });
                    row.querySelector('.artist-link').addEventListener('click', function () { showArtistModal(track.artist); });
                    row.addEventListener('contextmenu', function (e) {
                        e.preventDefault();
                        openContextMenu(e.clientX, e.clientY, idx);
                    });

                    playlistBox.appendChild(row);
                    trackButtons.push(row);
                });
                positionPlaylistSlider();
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
                    if (timeSec >= lyrics[i][0]) { activeIdx = i; } else { break; }
                }
                if (activeIdx === lastLyricIndex) { return; }
                if (lastLyricIndex >= 0 && lyricEls[lastLyricIndex]) { lyricEls[lastLyricIndex].classList.remove('is-active'); }
                lastLyricIndex = activeIdx;
                const activeEl = lyricEls[activeIdx];
                if (activeEl) {
                    activeEl.classList.add('is-active');
                    const offset = Math.max(0, activeEl.offsetTop - 150);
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
                heroArtistBtn.textContent = track.artist;
                playerCover.src = track.cover;
                playerCover.alt = track.title;
                playerTitle.textContent = track.title;
                playerArtistBtn.textContent = track.artist;
                durationTimeEl.textContent = track.durationLabel;
                currentTimeEl.textContent = '0:00 (0 dtk)';
                progressRange.value = 0;
                renderLyrics(track.lyrics);
                updateLyrics(0);
                positionPlaylistSlider();
                if (shouldPlay) { audioEl.play().catch(function () {}); }
            }

            function playNextTrack() {
                if (queue.length > 0) {
                    const nextIdx = queue.shift();
                    updateQueueButton();
                    loadTrack(nextIdx, true);
                    return;
                }
                loadTrack((currentTrackIndex + 1) % tracks.length, true);
            }

            function syncVolumeUi() {
                const effective = audioEl.muted ? 0 : audioEl.volume;
                volumeRange.value = String(effective);
                volumeLabel.textContent = Math.round(effective * 100) + '%';
                muteBtn.innerHTML = (audioEl.muted || effective === 0) ? SOUND_MUTE_SVG : SOUND_ON_SVG;
            }

            openCreatePlaylistBtn.addEventListener('click', showCreatePlaylistModal);
            backToAllBtn.addEventListener('click', function () { selectPlaylistView('all'); });

            searchInput.addEventListener('input', renderTrackList);
            heroArtistBtn.addEventListener('click', function () { showArtistModal(tracks[currentTrackIndex].artist); });
            playerArtistBtn.addEventListener('click', function () { showArtistModal(tracks[currentTrackIndex].artist); });
            queueOpenBtn.addEventListener('click', showQueueModal);

            playBtn.addEventListener('click', function () {
                if (audioEl.paused) { audioEl.play().catch(function () {}); } else { audioEl.pause(); }
            });
            prevBtn.addEventListener('click', function () { loadTrack((currentTrackIndex - 1 + tracks.length) % tracks.length, true); });
            nextBtn.addEventListener('click', playNextTrack);

            audioEl.addEventListener('play', function () { playBtn.textContent = 'Pause'; });
            audioEl.addEventListener('pause', function () { playBtn.textContent = 'Play'; });
            audioEl.addEventListener('ended', playNextTrack);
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

            progressRange.addEventListener('input', function () { audioEl.currentTime = parseFloat(progressRange.value) || 0; });

            volumeRange.addEventListener('input', function () {
                const val = parseFloat(volumeRange.value);
                audioEl.volume = val;
                audioEl.muted = val === 0;
                if (val > 0) { lastVolume = val; }
                syncVolumeUi();
            });

            muteBtn.addEventListener('click', function () {
                if (audioEl.muted || audioEl.volume === 0) {
                    audioEl.muted = false;
                    audioEl.volume = lastVolume > 0 ? lastVolume : 0.9;
                } else {
                    lastVolume = audioEl.volume;
                    audioEl.muted = true;
                }
                syncVolumeUi();
            });

            window.addEventListener('pointermove', function (event) {
                const nx = (event.clientX / window.innerWidth) * 2 - 1;
                const ny = (event.clientY / window.innerHeight) * 2 - 1;
                bgLayer.style.transform =
                    'translate3d(' + (nx * -18).toFixed(1) + 'px, ' + (ny * -12).toFixed(1) + 'px, 0) ' +
                    'rotateX(' + (ny * -2.2).toFixed(2) + 'deg) rotateY(' + (nx * 2.6).toFixed(2) + 'deg) scale(1.05)';
            });

            window.addEventListener('resize', positionPlaylistSlider);

            renderPlaylistChips();
            renderTrackList();
            updateQueueButton();
            audioEl.volume = lastVolume;
            syncVolumeUi();

            const navEntry = performance.getEntriesByType('navigation')[0];
            let pendingAutoplay = !(navEntry && navEntry.type === 'reload');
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
