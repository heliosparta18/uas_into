<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DYSA - Dynamic Yield Streaming Audio</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        :root {
            --text-primary: #FFFFFF;
            --text-secondary: rgba(255, 255, 255, 0.74);
            --text-muted: rgba(255, 255, 255, 0.52);
            --glass-bg: linear-gradient(135deg, rgba(10, 15, 25, 0.56) 0%, rgba(15, 23, 42, 0.44) 50%, rgba(10, 15, 25, 0.56) 100%);
            --glass-sub-bg: rgba(10, 15, 25, 0.38);
            --glass-border: rgba(255, 255, 255, 0.28);
            --accent: #22C55E;
        }

        body {
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--text-primary);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.5;
            background-color: #0F172A;
            padding: 14px clamp(10px, 2vw, 22px);
            display: flex;
            align-items: stretch;
            justify-content: center;
        }

        .bg-3d-stage { position: fixed; inset: 0; z-index: -1; overflow: hidden; perspective: 1200px; pointer-events: none; }
        .bg-3d-layer {
            position: absolute; inset: -5%; width: 110%; height: 110%;
            background: linear-gradient(180deg, rgba(10, 15, 25, 0.28) 0%, rgba(10, 15, 25, 0.16) 100%), url('{{ asset('images/hero-bg.jpg') }}') center/cover no-repeat;
            transform: translate3d(0, 0, 0) scale(1.05); will-change: transform;
        }

        .slime-intro {
            position: fixed; inset: -10% 0 -18% 0; z-index: 80; pointer-events: none;
            display: flex; flex-direction: column; transform: translate3d(0, 8%, 0);
            animation: slime-curtain-rise 1700ms cubic-bezier(0.33, 0.68, 0.26, 1) 0ms forwards;
        }
        .slime-curtain-body {
            flex: 1;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.40) 0%, rgba(255, 255, 255, 0.20) 65%, rgba(255, 255, 255, 0.45) 100%);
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
            position: relative; overflow: hidden;
            background: var(--glass-bg);
            backdrop-filter: url(#liquid-refraction) blur(0.7px) saturate(145%) contrast(1.06);
            -webkit-backdrop-filter: blur(0.7px) saturate(145%) contrast(1.06);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            box-shadow: inset 0 1.5px 1.5px rgba(255, 255, 255, 0.34), inset 0 -1px 2px rgba(255, 255, 255, 0.14), 0 24px 48px -20px rgba(0, 0, 0, 0.55);
        }
        .glass-panel::after {
            content: ""; position: absolute; inset: 0; border-radius: inherit; padding: 1.5px;
            background: conic-gradient(from 215deg at 50% 50%, rgba(255,255,255,.46) 0deg, rgba(56,189,248,.42) 18deg, rgba(192,132,252,.38) 34deg, rgba(244,114,182,.34) 48deg, rgba(255,255,255,.4) 68deg, rgba(255,255,255,.2) 165deg, rgba(251,146,60,.32) 196deg, rgba(52,211,153,.36) 212deg, rgba(96,165,250,.42) 228deg, rgba(255,255,255,.46) 360deg);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor; mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0); mask-composite: exclude;
            pointer-events: none; z-index: 2;
        }

        .app-shell { width: 100%; max-width: 1420px; min-height: calc(100vh - 28px); display: grid; grid-template-rows: auto 1fr auto; gap: 12px; }

        /* Topbar */
        .topbar { padding: 10px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; border-radius: 22px; flex-wrap: wrap; }
        .brand { display: inline-flex; align-items: baseline; gap: 8px; font-size: 1.2rem; font-weight: 800; letter-spacing: -0.02em; text-shadow: 0 2px 10px rgba(0,0,0,.45); white-space: nowrap; }
        .brand-sub { font-size: 0.74rem; font-weight: 500; color: var(--text-secondary); }
        .topbar-center { display: flex; align-items: center; gap: 8px; flex: 1; max-width: 520px; min-width: 240px; }
        .search-wrap { position: relative; flex: 1; display: flex; align-items: center; }
        .glass-input {
            width: 100%; min-height: 36px; padding: 6px 32px 6px 14px; border-radius: 9999px;
            border: 1px solid rgba(255,255,255,.32); background: rgba(10,15,25,.46);
            color: var(--text-primary); font: inherit; font-size: 0.84rem; outline: none;
        }
        .glass-input::placeholder { color: var(--text-muted); }
        .glass-input:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible { outline: 2px solid #FFF; outline-offset: 2px; }
        .search-clear {
            position: absolute; right: 8px; appearance: none; border: 0; background: rgba(255,255,255,.16);
            color: #FFF; width: 22px; height: 22px; border-radius: 9999px; font-size: 0.72rem; cursor: pointer; display: none;
            align-items: center; justify-content: center;
        }
        .search-clear.is-visible { display: inline-flex; }
        .topbar-right { display: flex; align-items: center; gap: 8px; }
        .status-pill {
            display: inline-flex; align-items: center; gap: 7px; padding: 6px 13px; border-radius: 9999px;
            border: 1px solid rgba(255,255,255,.28); background: rgba(10,15,25,.45);
            font-size: 0.78rem; font-weight: 600; color: {{ $databaseConnected ? '#86EFAC' : '#FCA5A5' }}; white-space: nowrap;
        }
        .status-dot { width: 8px; height: 8px; border-radius: 9999px; background: currentColor; }

        /* Workspace */
        .workspace-grid { display: grid; grid-template-columns: 330px minmax(0, 1fr); gap: 12px; min-height: 0; }
        .sidebar { padding: 14px; display: flex; flex-direction: column; gap: 10px; max-height: calc(100vh - 196px); overflow-y: auto; }
        .sidebar-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .section-heading { margin: 0; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-secondary); }

        .mini-btn {
            appearance: none; border: 1px solid rgba(255,255,255,.32); background: rgba(255,255,255,.14);
            color: var(--text-primary); border-radius: 9999px; min-height: 30px; padding: 4px 11px;
            font: inherit; font-size: 0.74rem; font-weight: 600; cursor: pointer; white-space: nowrap;
            display: inline-flex; align-items: center; gap: 5px; transition: transform 160ms ease, background 160ms ease;
        }
        .mini-btn:hover { transform: scale(1.04); background: rgba(255,255,255,.24); }
        .mini-btn.is-active { background: #FFF; color: #09090B; border-color: #FFF; }

        .icon-btn {
            appearance: none; border: 1px solid rgba(255,255,255,.28); background: rgba(255,255,255,.12);
            color: var(--text-primary); border-radius: 9999px; width: 34px; height: 34px; padding: 0;
            display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
            position: relative; flex-shrink: 0; transition: transform 160ms ease, background 160ms ease, color 160ms ease;
        }
        .icon-btn:hover { transform: scale(1.07); background: rgba(255,255,255,.24); }
        .icon-btn:disabled { opacity: 0.38; cursor: not-allowed; transform: none; }
        .icon-btn.is-active { color: var(--accent); border-color: rgba(34,197,94,.65); }
        .active-dot { position: absolute; bottom: 2px; width: 4px; height: 4px; border-radius: 9999px; background: var(--accent); display: none; }
        .icon-btn.is-active .active-dot { display: block; }

        .liked-row {
            width: 100%; appearance: none; border: 1px solid rgba(255,255,255,.26);
            background: linear-gradient(135deg, rgba(168,85,247,.38) 0%, rgba(59,130,246,.28) 100%);
            color: #FFF; border-radius: 14px; padding: 9px 12px; font: inherit; cursor: pointer;
            display: flex; align-items: center; justify-content: space-between; transition: transform 160ms ease;
        }
        .liked-row:hover { transform: translateY(-1px); border-color: rgba(255,255,255,.6); }
        .liked-row.is-active { border-color: #FFF; box-shadow: inset 0 0 0 1px #FFF; }

        .sidebar-controls { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .filter-pills { display: flex; gap: 4px; overflow-x: auto; scrollbar-width: none; }
        .filter-pills::-webkit-scrollbar { display: none; }
        .sort-select {
            border-radius: 9999px; border: 1px solid rgba(255,255,255,.28); background: rgba(10,15,25,.55);
            color: #FFF; font: inherit; font-size: 0.72rem; padding: 4px 8px; cursor: pointer;
        }

        .view-bar-wrap { display: flex; align-items: center; gap: 6px; }
        .view-segmented {
            position: relative; flex: 1; min-width: 0; display: flex; flex-wrap: nowrap; align-items: center;
            gap: 4px; padding: 4px; border-radius: 9999px; overflow-x: auto; scrollbar-width: none;
            background: rgba(10,15,25,.38); border: 1px solid rgba(255,255,255,.26);
        }
        .view-segmented::-webkit-scrollbar { display: none; }
        .view-slider {
            position: absolute; top: 4px; left: 0; border-radius: 9999px; pointer-events: none; z-index: 0;
            background: rgba(255,255,255,.24); border: 1px solid rgba(255,255,255,.58);
            transition: transform 380ms cubic-bezier(0.22,1.24,0.36,1), width 380ms cubic-bezier(0.22,1.24,0.36,1);
        }
        .view-tab-wrap { position: relative; z-index: 1; display: inline-flex; align-items: center; gap: 2px; flex-shrink: 0; }
        .view-tab { appearance: none; background: transparent; border: 0; border-radius: 9999px; min-height: 28px; padding: 4px 10px; font: inherit; font-size: 0.74rem; font-weight: 600; color: #FFF; cursor: pointer; white-space: nowrap; }
        .chip-del { appearance: none; border: 0; background: rgba(239,68,68,.28); color: #FCA5A5; border-radius: 9999px; width: 20px; height: 20px; font-size: 0.7rem; font-weight: 700; cursor: pointer; }

        .playlist-box { position: relative; display: grid; gap: 4px; }
        .playlist-slider {
            position: absolute; top: 0; left: 0; right: 0; border-radius: 14px; pointer-events: none; z-index: 0;
            background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.4);
            transition: transform 360ms cubic-bezier(0.22,1.24,0.36,1), height 360ms cubic-bezier(0.22,1.24,0.36,1);
        }

        .track-row {
            position: relative; z-index: 1; border-radius: 14px; padding: 7px 8px;
            display: grid; grid-template-columns: 40px minmax(0, 1fr) auto; align-items: center; gap: 9px;
        }
        .track-play-area { appearance: none; background: transparent; border: 0; padding: 0; text-align: left; font: inherit; color: inherit; cursor: pointer; min-width: 0; }

        /* Cover art NEVER uses Liquid Glass */
        .track-cover-thumb, .hero-cover, .player-cover, .home-card-cover, .pl-header-cover, .artist-avatar {
            display: block; object-fit: cover; background-color: #18181B; backdrop-filter: none; -webkit-backdrop-filter: none;
            box-shadow: 0 8px 18px -6px rgba(0, 0, 0, 0.5);
        }
        .track-cover-thumb { width: 40px; height: 40px; border-radius: 8px; cursor: pointer; }
        .track-row-title { font-size: 0.83rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .track-row-title.is-playing { color: var(--accent); }
        .artist-link { appearance: none; background: transparent; border: 0; padding: 0; font: inherit; font-size: 0.74rem; color: var(--text-secondary); cursor: pointer; }
        .artist-link:hover { color: #FFF; text-decoration: underline; }
        .track-right-meta { display: inline-flex; align-items: center; gap: 5px; }
        .track-row-dur { font-size: 0.71rem; color: var(--text-muted); font-variant-numeric: tabular-nums; }
        .more-btn { appearance: none; border: 0; background: transparent; color: var(--text-secondary); width: 24px; height: 24px; border-radius: 9999px; cursor: pointer; font-weight: 700; }
        .more-btn:hover { background: rgba(255,255,255,.16); color: #FFF; }

        .eq-bars { display: inline-flex; align-items: flex-end; gap: 2px; height: 13px; }
        .eq-bars span { width: 2.5px; background: var(--accent); border-radius: 2px; animation: eq-bounce 680ms ease-in-out infinite alternate; }
        .eq-bars span:nth-child(2) { animation-delay: 180ms; }
        .eq-bars span:nth-child(3) { animation-delay: 340ms; }
        .eq-bars.is-paused span { animation-play-state: paused; height: 4px !important; }
        @keyframes eq-bounce { 0% { height: 4px; } 100% { height: 13px; } }

        /* Main Panel Views */
        .main-panel { padding: 22px 26px; max-height: calc(100vh - 196px); overflow-y: auto; }
        .view-section { display: none; }
        .view-section.is-active { display: block; }

        .now-playing-grid { display: grid; grid-template-columns: 230px minmax(0, 1fr); gap: 24px; align-items: center; }
        .hero-cover-wrap { display: flex; flex-direction: column; gap: 10px; }
        .hero-cover { width: 230px; height: 230px; border-radius: 16px; }
        .hero-title { margin: 0; font-size: 1.32rem; font-weight: 700; line-height: 1.25; }

        .lyrics-stage {
            height: clamp(360px, 52vh, 520px); overflow-y: auto; scrollbar-width: none; padding: 24px;
            border-radius: 20px; background: var(--glass-sub-bg); border: 1px solid rgba(255,255,255,.2);
            scroll-behavior: smooth;
        }
        .lyrics-stage::-webkit-scrollbar { display: none; }
        .lyrics-track { display: flex; flex-direction: column; gap: 14px; padding: 90px 0; }
        .lyric-line {
            font-size: 1.18rem; font-weight: 500; color: rgba(255,255,255,.5); line-height: 1.42;
            cursor: pointer; transform-origin: left center; transform: scale(0.98);
            transition: color 240ms ease, transform 320ms cubic-bezier(0.22,1,0.36,1), text-shadow 240ms ease;
        }
        .lyric-line:hover { color: rgba(255,255,255,.85); }
        .lyric-line.is-active { font-size: 1.5rem; font-weight: 700; color: #FFF; transform: scale(1.03); text-shadow: 0 0 18px rgba(255,255,255,.55); }

        .home-greeting { margin: 0 0 14px; font-size: 1.48rem; font-weight: 800; }
        .home-quick-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px; margin-bottom: 22px; }
        .home-quick-card {
            appearance: none; border: 1px solid rgba(255,255,255,.24); background: var(--glass-sub-bg); color: #FFF;
            border-radius: 14px; padding: 10px 14px; font: inherit; text-align: left; cursor: pointer;
            display: flex; align-items: center; justify-content: space-between; transition: background 160ms ease, transform 160ms ease;
        }
        .home-quick-card:hover { background: rgba(255,255,255,.18); transform: translateY(-2px); }

        .home-tracks-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; margin-bottom: 22px; }
        .home-track-card {
            position: relative; border: 1px solid rgba(255,255,255,.22); background: var(--glass-sub-bg);
            border-radius: 16px; padding: 12px; cursor: pointer; transition: background 160ms ease, transform 160ms ease;
        }
        .home-track-card:hover { background: rgba(255,255,255,.16); transform: translateY(-3px); }
        .home-card-cover { width: 100%; aspect-ratio: 1; border-radius: 10px; margin-bottom: 10px; }
        .home-play-fab {
            position: absolute; right: 20px; bottom: 68px; width: 40px; height: 40px; border-radius: 9999px; border: 0;
            background: var(--accent); color: #09090B; display: inline-flex; align-items: center; justify-content: center;
            opacity: 0; transform: translateY(6px); transition: opacity 160ms ease, transform 160ms ease; box-shadow: 0 8px 16px rgba(0,0,0,.38); cursor: pointer;
        }
        .home-track-card:hover .home-play-fab { opacity: 1; transform: translateY(0); }

        /* Search View */
        .search-top-grid { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 16px; margin-bottom: 22px; }
        .top-result-card { position: relative; padding: 18px; border-radius: 18px; background: var(--glass-sub-bg); border: 1px solid rgba(255,255,255,.24); cursor: pointer; }
        .artist-avatar { width: 96px; height: 96px; border-radius: 9999px; margin: 0 auto 10px; }

        /* Playlist / Artist / Album Detail */
        .pl-detail-header { display: flex; align-items: flex-end; gap: 20px; margin-bottom: 18px; flex-wrap: wrap; }
        .pl-header-cover { width: 140px; height: 140px; border-radius: 14px; }
        .pl-action-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 16px; }
        .pl-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        .pl-table th { text-align: left; font-size: 0.72rem; text-transform: uppercase; color: var(--text-muted); padding: 8px 10px; border-bottom: 1px solid rgba(255,255,255,.16); }
        .pl-table td { padding: 9px 10px; border-bottom: 1px solid rgba(255,255,255,.08); }
        .pl-table tr:hover td { background: rgba(255,255,255,.08); cursor: pointer; }
        .explicit-badge { display: inline-block; font-size: 0.62rem; font-weight: 800; padding: 0 4px; border-radius: 3px; background: rgba(255,255,255,.25); margin-right: 5px; }

        /* Bottom Player Bar */
        .player-bar { padding: 10px 18px; border-radius: 22px; display: grid; grid-template-columns: 280px minmax(0, 1fr) 310px; align-items: center; gap: 14px; }
        .player-now { display: flex; align-items: center; gap: 11px; min-width: 0; }
        .player-cover { width: 48px; height: 48px; border-radius: 10px; flex-shrink: 0; cursor: pointer; }
        .player-now-meta { min-width: 0; flex: 1; }
        .player-now-title { font-size: 0.87rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .player-center { display: flex; flex-direction: column; align-items: center; gap: 5px; }
        .player-buttons { display: flex; align-items: center; gap: 10px; }
        .play-circle-btn {
            appearance: none; width: 40px; height: 40px; border-radius: 9999px; border: 0; background: #FFF; color: #09090B;
            display: inline-flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 6px 16px rgba(0,0,0,.35); transition: transform 160ms ease;
        }
        .play-circle-btn:hover { transform: scale(1.08); }
        .repeat-badge { position: absolute; top: -3px; right: -3px; background: var(--accent); color: #09090B; font-size: 0.6rem; font-weight: 800; width: 14px; height: 14px; border-radius: 9999px; display: inline-flex; align-items: center; justify-content: center; }

        .progress-row { width: 100%; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 10px; font-size: 0.72rem; font-weight: 600; color: var(--text-secondary); font-variant-numeric: tabular-nums; }
        .glass-range { -webkit-appearance: none; appearance: none; width: 100%; height: 5px; border-radius: 9999px; background: rgba(255,255,255,.26); cursor: pointer; transition: height 140ms ease; }
        .glass-range:hover { height: 7px; accent-color: var(--accent); }
        .glass-range::-webkit-slider-thumb { -webkit-appearance: none; appearance: none; width: 13px; height: 13px; border-radius: 9999px; background: #FFF; box-shadow: 0 2px 6px rgba(0,0,0,.4); cursor: pointer; }

        .player-right { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
        .vol-label { font-size: 0.72rem; font-weight: 700; min-width: 32px; text-align: right; font-variant-numeric: tabular-nums; }

        /* Right Queue Drawer */
        .queue-drawer {
            position: fixed; top: 16px; right: 16px; bottom: 88px; width: min(350px, calc(100vw - 32px)); z-index: 65;
            padding: 18px; display: flex; flex-direction: column; gap: 12px;
            transform: translate3d(115%, 0, 0); transition: transform 340ms cubic-bezier(0.22,1,0.36,1);
        }
        .queue-drawer.is-open { transform: translate3d(0, 0, 0); }

        /* Context Menu & Modals */
        .context-menu {
            position: fixed; z-index: 75; min-width: 220px; padding: 6px; border-radius: 16px;
            background: rgba(15,23,42,.92); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,.35);
            box-shadow: 0 18px 36px -12px rgba(0,0,0,.6); display: none; gap: 3px;
        }
        .context-menu.is-open { display: grid; }
        .context-item { appearance: none; width: 100%; border: 0; background: transparent; border-radius: 10px; padding: 8px 12px; text-align: left; font: inherit; font-size: 0.82rem; font-weight: 600; color: #FFF; cursor: pointer; }
        .context-item:hover { background: rgba(255,255,255,.16); }

        .glass-modal-backdrop { position: fixed; inset: 0; z-index: 70; background: rgba(0,0,0,.48); display: none; align-items: center; justify-content: center; padding: 20px; }
        .glass-modal-backdrop.is-open { display: flex; }
        .glass-modal { width: 100%; max-width: 470px; padding: 22px; }
        .modal-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
        .modal-title { margin: 0; font-size: 1.08rem; font-weight: 700; }
        .modal-body { font-size: 0.88rem; display: grid; gap: 10px; }
        .queue-list { list-style: none; margin: 0; padding: 0; display: grid; gap: 7px; overflow-y: auto; flex: 1; }
        .queue-item, .rec-check-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 10px; border-radius: 12px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.22); }
        .rec-check-left { display: flex; align-items: center; gap: 10px; min-width: 0; }

        @media (max-width: 980px) {
            .workspace-grid, .search-top-grid { grid-template-columns: 1fr; }
            .sidebar, .main-panel { max-height: none; }
            .now-playing-grid { grid-template-columns: 1fr; justify-items: center; text-align: center; }
            .lyrics-stage { width: 100%; height: 260px; }
            .player-bar { grid-template-columns: 1fr; gap: 12px; }
            .player-right { justify-content: center; flex-wrap: wrap; }
        }
    </style>
</head>
<body>
    <div class="slime-intro" aria-hidden="true">
        <div class="slime-curtain-body"></div>
        <svg class="slime-curtain-wave" viewBox="0 0 1440 140" preserveAspectRatio="none">
            <path d="M0,0 L1440,0 L1440,42 C1340,120 1240,15 1130,86 C1030,150 930,24 810,78 C690,132 590,18 470,92 C350,158 240,26 120,84 C60,112 24,78 0,48 Z" fill="rgba(255,255,255,0.40)" stroke="rgba(255,255,255,0.85)" stroke-width="2" />
        </svg>
    </div>

    <div class="bg-3d-stage" aria-hidden="true"><div class="bg-3d-layer" id="bg-3d-layer"></div></div>

    <svg width="0" height="0" style="position:absolute;pointer-events:none;" aria-hidden="true">
        <defs>
            <filter id="liquid-refraction" x="-15%" y="-15%" width="130%" height="130%" color-interpolation-filters="sRGB">
                <feTurbulence type="fractalNoise" baseFrequency="0.004 0.007" numOctaves="1" seed="11" result="lensWave" />
                <feDisplacementMap in="SourceGraphic" in2="lensWave" scale="40" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </defs>
    </svg>

    <div class="app-shell">
        <header class="glass-panel topbar">
            <div class="brand">DYSA <span class="brand-sub">Dynamic Yield Streaming Audio</span></div>

            <div class="topbar-center">
                <button type="button" class="icon-btn" id="nav-back-btn" aria-label="Kembali" title="Kembali" disabled>&lt;</button>
                <button type="button" class="icon-btn" id="nav-fwd-btn" aria-label="Maju" title="Maju" disabled>&gt;</button>
                <button type="button" class="icon-btn" id="home-nav-btn" aria-label="Beranda" title="Beranda (Explore)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </button>
                <div class="search-wrap">
                    <input type="search" class="glass-input" id="search-input" placeholder="Cari lagu, artis, atau album..." aria-label="Cari lagu atau artis">
                    <button type="button" class="search-clear" id="search-clear-btn" aria-label="Hapus pencarian">x</button>
                </div>
            </div>

            <div class="topbar-right">
                <button type="button" class="mini-btn" id="profile-btn">Profil &amp; Riwayat</button>
                <div class="status-pill">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span>{{ $databaseConnected ? 'API & DB Aktif' : 'DB Bermasalah' }}</span>
                </div>
            </div>
        </header>

        <div class="workspace-grid">
            <aside class="glass-panel sidebar" aria-label="Koleksi dan daftar lagu">
                <div class="sidebar-head">
                    <h2 class="section-heading">Koleksi</h2>
                    <button type="button" class="mini-btn" id="open-create-playlist-btn">+ Buat Playlist</button>
                </div>

                <button type="button" class="liked-row" id="liked-songs-btn">
                    <span style="display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:0.83rem;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                        Liked Songs
                    </span>
                    <span id="liked-count" style="font-size:0.74rem;color:var(--text-secondary);">0 lagu</span>
                </button>

                <div class="sidebar-controls">
                    <div class="filter-pills" id="sidebar-filter-pills">
                        <button type="button" class="mini-btn is-active" data-filter="all">Semua</button>
                        <button type="button" class="mini-btn" data-filter="playlists">Playlist</button>
                        <button type="button" class="mini-btn" data-filter="artists">Artis</button>
                    </div>
                    <select class="sort-select" id="sidebar-sort" aria-label="Urutkan">
                        <option value="recent">Terbaru</option>
                        <option value="az">Abjad A-Z</option>
                    </select>
                </div>

                <div class="view-bar-wrap">
                    <button type="button" class="mini-btn" id="back-to-all-btn" title="Kembali ke Semua Lagu" style="display:none;">&larr;</button>
                    <div class="view-segmented" id="view-segmented" role="tablist" aria-label="Pilih playlist">
                        <div class="view-slider" id="view-slider" aria-hidden="true"></div>
                    </div>
                </div>

                <h2 class="section-heading" id="active-playlist-heading">Daftar Lagu</h2>
                <div class="playlist-box" id="playlist-box">
                    <div class="playlist-slider" id="playlist-slider" aria-hidden="true"></div>
                </div>
            </aside>

            <main class="glass-panel main-panel">
                <!-- A. Now Playing & Lyrics -->
                <section class="view-section is-active" id="view-now-playing" aria-label="Lagu sedang diputar dan lirik">
                    <div class="now-playing-grid">
                        <div class="hero-cover-wrap">
                            <img class="hero-cover" id="hero-cover" src="" alt="Cover lagu">
                            <div>
                                <h1 class="hero-title" id="hero-title">Merry Christmas, Please Don't Call</h1>
                                <button type="button" class="artist-link" id="hero-artist-btn" style="font-size:0.92rem;margin-top:2px;">Bleachers</button>
                            </div>
                        </div>
                        <div class="lyrics-stage" id="lyrics-stage" aria-live="polite">
                            <div class="lyrics-track" id="lyrics-track"></div>
                        </div>
                    </div>
                </section>

                <!-- B. Home / Explore -->
                <section class="view-section" id="view-home" aria-label="Beranda Explore">
                    <h1 class="home-greeting" id="home-greeting">Selamat Datang di DYSA</h1>
                    <h2 class="section-heading" style="margin-bottom:10px;">Akses Cepat Koleksi</h2>
                    <div class="home-quick-grid" id="home-quick-grid"></div>
                    <h2 class="section-heading" style="margin-bottom:12px;">Baru Ditambahkan &amp; Rekomendasi Untukmu</h2>
                    <div class="home-tracks-grid" id="home-tracks-grid"></div>
                </section>

                <!-- C. Search Results -->
                <section class="view-section" id="view-search" aria-label="Hasil Pencarian">
                    <h1 style="margin:0 0 14px;font-size:1.4rem;">Hasil Pencarian</h1>
                    <div id="search-results-container"></div>
                </section>

                <!-- D. Playlist / Liked / Album Detail -->
                <section class="view-section" id="view-playlist-detail" aria-label="Detail Playlist">
                    <div class="pl-detail-header">
                        <img class="pl-header-cover" id="pl-detail-cover" src="" alt="Cover playlist">
                        <div>
                            <div class="section-heading" id="pl-detail-type" style="margin-bottom:4px;">PLAYLIST</div>
                            <h1 style="margin:0 0 4px;font-size:1.7rem;" id="pl-detail-title">Daftar Lagu</h1>
                            <div id="pl-detail-desc" style="font-size:0.84rem;color:var(--text-secondary);margin-bottom:6px;"></div>
                            <div style="font-size:0.82rem;color:var(--text-muted);" id="pl-detail-meta">0 lagu</div>
                        </div>
                    </div>
                    <div class="pl-action-bar">
                        <button type="button" class="mini-btn is-active" id="pl-detail-play-btn">Play All</button>
                        <button type="button" class="mini-btn" id="pl-detail-shuffle-btn">Shuffle Play</button>
                        <button type="button" class="mini-btn" id="pl-detail-edit-btn" style="display:none;">Edit Playlist</button>
                        <button type="button" class="mini-btn" id="pl-detail-del-btn" style="display:none;color:#FCA5A5;">Hapus</button>
                        <input type="search" class="glass-input" id="pl-filter-input" placeholder="Filter di playlist ini..." style="max-width:220px;margin-left:auto;">
                    </div>
                    <table class="pl-table">
                        <thead>
                            <tr><th>#</th><th>Judul &amp; Artis</th><th>Album</th><th>Ditambahkan</th><th>Durasi</th><th></th></tr>
                        </thead>
                        <tbody id="pl-detail-tbody"></tbody>
                    </table>
                </section>

                <!-- E. Artist Detail -->
                <section class="view-section" id="view-artist-detail" aria-label="Halaman Artis">
                    <div class="pl-detail-header">
                        <img class="artist-avatar" id="artist-detail-cover" src="" alt="Foto artis" style="margin:0;">
                        <div>
                            <div class="section-heading" style="margin-bottom:4px;">ARTIS</div>
                            <h1 style="margin:0 0 4px;font-size:1.8rem;" id="artist-detail-name">Artis</h1>
                            <div id="artist-detail-meta" style="font-size:0.84rem;color:var(--text-secondary);margin-bottom:8px;"></div>
                            <button type="button" class="mini-btn is-active" id="artist-play-btn">Putar Lagu Populer</button>
                        </div>
                    </div>
                    <p id="artist-detail-bio" style="font-size:0.9rem;color:var(--text-secondary);margin:0 0 18px;"></p>
                    <h2 class="section-heading" style="margin-bottom:10px;">Lagu Populer</h2>
                    <div id="artist-tracks-list" style="display:grid;gap:6px;margin-bottom:20px;"></div>
                    <h2 class="section-heading" style="margin-bottom:10px;">Diskografi / Album</h2>
                    <div class="home-tracks-grid" id="artist-albums-grid"></div>
                </section>
            </main>
        </div>

        <footer class="glass-panel player-bar" aria-label="Kontrol pemutar musik">
            <div class="player-now">
                <img class="player-cover" id="player-cover" src="" alt="Cover lagu aktif" title="Buka Now Playing">
                <div class="player-now-meta">
                    <div class="player-now-title" id="player-title">Merry Christmas, Please Don't Call</div>
                    <button type="button" class="artist-link" id="player-artist-btn">Bleachers</button>
                </div>
                <button type="button" class="icon-btn" id="like-btn" aria-label="Sukai lagu" title="Simpan ke Liked Songs (L)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
            </div>

            <div class="player-center">
                <div class="player-buttons">
                    <button type="button" class="icon-btn" id="shuffle-btn" aria-label="Acak urutan lagu" title="Shuffle">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>
                        <span class="active-dot"></span>
                    </button>
                    <button type="button" class="icon-btn" id="prev-btn" aria-label="Lagu sebelumnya" title="Sebelumnya">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="19 20 9 12 19 4 19 20"/><rect x="5" y="4" width="2.5" height="16" rx="1"/></svg>
                    </button>
                    <button type="button" class="play-circle-btn" id="play-btn" aria-label="Putar atau jeda" title="Play / Pause (Space)"></button>
                    <button type="button" class="icon-btn" id="next-btn" aria-label="Lagu berikutnya" title="Berikutnya">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="5 4 15 12 5 20 5 4"/><rect x="16.5" y="4" width="2.5" height="16" rx="1"/></svg>
                    </button>
                    <button type="button" class="icon-btn" id="repeat-btn" aria-label="Ulangi lagu" title="Repeat: Off">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                        <span class="repeat-badge" id="repeat-badge" style="display:none;">1</span>
                        <span class="active-dot"></span>
                    </button>
                </div>
                <div class="progress-row">
                    <span id="current-time">0:00</span>
                    <input type="range" class="glass-range" id="progress-range" min="0" max="100" value="0" step="0.1" aria-label="Posisi lagu">
                    <span id="duration-time">0:00</span>
                </div>
            </div>

            <div class="player-right">
                <button type="button" class="icon-btn" id="lyrics-nav-btn" aria-label="Buka Lirik" title="Now Playing &amp; Lirik">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
                </button>
                <button type="button" class="mini-btn" id="queue-open-btn">Antrian (0)</button>
                <button type="button" class="icon-btn" id="mute-btn" aria-label="Mute atau unmute audio" title="Mute / Unmute (M)"></button>
                <input type="range" class="glass-range" id="volume-range" min="0" max="1" value="0.9" step="0.01" style="max-width: 88px;" aria-label="Volume">
                <span class="vol-label" id="volume-label">90%</span>
            </div>
        </footer>
    </div>

    <!-- Right-side Queue Drawer -->
    <aside class="glass-panel queue-drawer" id="queue-drawer" aria-label="Antrian pemutaran">
        <div class="modal-header" style="margin-bottom:4px;">
            <h2 class="modal-title">Antrian Putar</h2>
            <button type="button" class="mini-btn" id="queue-close-btn">Tutup</button>
        </div>
        <div class="section-heading">Sedang Diputar</div>
        <div id="queue-now-playing"></div>
        <div style="display:flex;align-items:center;justify-content:space-between;">
            <span class="section-heading">Berikutnya di Antrian</span>
            <button type="button" class="mini-btn" id="queue-clear-btn">Kosongkan</button>
        </div>
        <ul class="queue-list" id="queue-drawer-list"></ul>
    </aside>

    <div class="context-menu" id="track-context-menu" role="menu" aria-label="Menu aksi lagu">
        <button type="button" class="context-item" data-action="queue">Tambahkan ke Antrian</button>
        <button type="button" class="context-item" data-action="like">Simpan / Hapus dari Liked Songs</button>
        <button type="button" class="context-item" data-action="playlist">Tambahkan ke Playlist &gt;</button>
        <button type="button" class="context-item" data-action="remove-from-pl" id="ctx-remove-pl" style="display:none;">Hapus dari Playlist ini</button>
        <button type="button" class="context-item" data-action="artist">Buka Halaman Artis</button>
        <button type="button" class="context-item" data-action="album">Buka Album</button>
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

            const artists = {
                "Bleachers": { origin: "New Jersey, AS", genre: "Indie Pop / Synth-Rock", bio: "Proyek musik indie pop yang dibentuk oleh Jack Antonoff pada 2014 dengan perpaduan synth retro dan lirik emosional.", cover: makeCover("BLEACHERS", "#1F2937") },
                "Altare": { origin: "Electronic Edit", genre: "Pop / R&B Mashup", bio: "Komposisi mashup yang menggabungkan vokal R&B modern dengan aransemen synth atmosferik.", cover: makeCover("ALTARE", "#4C1D95") },
                "Track 03": { origin: "Indie Alternative", genre: "Dream Pop / Shoegaze", bio: "Karya alternatif bernuansa melankolis dengan lapisan gitar bergema dan tempo perlahan.", cover: makeCover("MAGNOLIA", "#991B1B") },
                "Mac Miller & Ty Dolla $ign": { origin: "Pittsburgh & Los Angeles, AS", genre: "Hip-Hop / R&B", bio: "Kolaborasi dari album The Divine Feminine (2016) dengan nuansa jazz-funk dan soul dua bagian.", cover: makeCover("CINDERELLA", "#0F766E") }
            };

            const tracks = [
                {
                    id: "please-dont-call", title: "Merry Christmas, Please Don't Call", artist: "Bleachers", album: "Single (2024)", year: "2024", explicit: false, addedAt: "2026-11-30",
                    src: "{{ asset('audio/please-dont-call.mp3') }}", cover: "{{ asset('images/covers/please-dont-call.jpg') }}", fallbackCover: makeCover("BLEACHERS", "#1F2937"), durationSec: 255, durationLabel: "4:15",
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
                    id: "into-you", title: "Bye x Into You (Altare)", artist: "Altare", album: "Altare Mashups", year: "2024", explicit: false, addedAt: "2026-11-30",
                    src: "{{ asset('audio/into-you.mp3') }}", cover: "{{ asset('images/covers/into-you.jpg') }}", fallbackCover: makeCover("ALTARE", "#4C1D95"), durationSec: 244, durationLabel: "4:04",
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
                    id: "magnolia", title: "Magnolia", artist: "Track 03", album: "Alternative Sessions", year: "2023", explicit: false, addedAt: "2026-11-30",
                    src: "{{ asset('audio/the-words-you-long-to-hear.mp3') }}", cover: "{{ asset('images/covers/magnolia.jpg') }}", fallbackCover: makeCover("MAGNOLIA", "#991B1B"), durationSec: 254, durationLabel: "4:14",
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
                    id: "cinderella", title: "Cinderella ft. Ty Dolla $ign", artist: "Mac Miller & Ty Dolla $ign", album: "The Divine Feminine", year: "2016", explicit: true, addedAt: "2026-11-30",
                    src: "{{ asset('audio/cinderella.mp3') }}", cover: "{{ asset('images/covers/cinderella.jpg') }}", fallbackCover: makeCover("CINDERELLA", "#0F766E"), durationSec: 480, durationLabel: "8:00",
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

            const STORAGE_PL = 'dysa_playlists_v1', STORAGE_LIKED = 'dysa_liked_v1', STORAGE_RECENT = 'dysa_recent_v1';
            let customPlaylists = [], likedIds = [], recentIndices = [];
            try { customPlaylists = JSON.parse(localStorage.getItem(STORAGE_PL) || '[]'); } catch (e) {}
            try { likedIds = JSON.parse(localStorage.getItem(STORAGE_LIKED) || '[]'); } catch (e) {}
            try { recentIndices = JSON.parse(localStorage.getItem(STORAGE_RECENT) || '[]'); } catch (e) {}

            let activePlaylistId = 'all', activeAlbumFilter = null, activeArtistName = 'Bleachers', activeMainView = 'now-playing';
            let sidebarFilter = 'all', sidebarSort = 'recent';
            let viewHistory = [{ view: 'now-playing', pl: 'all', artist: 'Bleachers', album: null }], historyPos = 0;
            let currentTrackIndex = 0, queue = [1, 2], shuffleOn = false, repeatMode = 'off', lastVolume = 0.9;
            let trackButtons = [], lyricEls = [], lastLyricIndex = -1, contextTrackIndex = 0, searchDebounce = null;

            const PLAY_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 3 20 12 6 21 6 3"/></svg>';
            const PAUSE_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>';
            const SOUND_HIGH_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>';
            const SOUND_LOW_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>';
            const SOUND_MUTE_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>';

            const bgLayer = document.getElementById('bg-3d-layer');
            const navBackBtn = document.getElementById('nav-back-btn'), navFwdBtn = document.getElementById('nav-fwd-btn');
            const homeNavBtn = document.getElementById('home-nav-btn'), lyricsNavBtn = document.getElementById('lyrics-nav-btn');
            const searchInput = document.getElementById('search-input'), searchClearBtn = document.getElementById('search-clear-btn');
            const profileBtn = document.getElementById('profile-btn');
            const openCreatePlaylistBtn = document.getElementById('open-create-playlist-btn');
            const likedSongsBtn = document.getElementById('liked-songs-btn'), likedCountEl = document.getElementById('liked-count');
            const sidebarSortEl = document.getElementById('sidebar-sort');
            const backToAllBtn = document.getElementById('back-to-all-btn'), viewSegmented = document.getElementById('view-segmented'), viewSlider = document.getElementById('view-slider');
            const activePlaylistHeading = document.getElementById('active-playlist-heading'), playlistBox = document.getElementById('playlist-box'), playlistSlider = document.getElementById('playlist-slider');
            const heroCover = document.getElementById('hero-cover'), heroTitle = document.getElementById('hero-title'), heroArtistBtn = document.getElementById('hero-artist-btn');
            const lyricsStage = document.getElementById('lyrics-stage'), lyricsTrack = document.getElementById('lyrics-track');
            const playerCover = document.getElementById('player-cover'), playerTitle = document.getElementById('player-title'), playerArtistBtn = document.getElementById('player-artist-btn');
            const likeBtn = document.getElementById('like-btn'), shuffleBtn = document.getElementById('shuffle-btn'), playBtn = document.getElementById('play-btn');
            const prevBtn = document.getElementById('prev-btn'), nextBtn = document.getElementById('next-btn'), repeatBtn = document.getElementById('repeat-btn'), repeatBadge = document.getElementById('repeat-badge');
            const progressRange = document.getElementById('progress-range'), volumeRange = document.getElementById('volume-range'), volumeLabel = document.getElementById('volume-label'), muteBtn = document.getElementById('mute-btn');
            const queueOpenBtn = document.getElementById('queue-open-btn'), queueDrawer = document.getElementById('queue-drawer'), queueCloseBtn = document.getElementById('queue-close-btn'), queueClearBtn = document.getElementById('queue-clear-btn');
            const currentTimeEl = document.getElementById('current-time'), durationTimeEl = document.getElementById('duration-time'), audioEl = document.getElementById('bg-audio');
            const modalBackdrop = document.getElementById('modal-backdrop'), modalTitle = document.getElementById('modal-title'), modalBody = document.getElementById('modal-body'), modalCloseBtn = document.getElementById('modal-close-btn');
            const contextMenu = document.getElementById('track-context-menu'), ctxRemovePl = document.getElementById('ctx-remove-pl');

            function savePlaylists() { localStorage.setItem(STORAGE_PL, JSON.stringify(customPlaylists)); }
            function saveLiked() { localStorage.setItem(STORAGE_LIKED, JSON.stringify(likedIds)); }
            function saveRecent() { localStorage.setItem(STORAGE_RECENT, JSON.stringify(recentIndices)); }
            function formatTime(s) { if (!Number.isFinite(s) || s < 0) { return '0:00'; } const m = Math.floor(s / 60), sec = Math.floor(s % 60); return m + ':' + (sec < 10 ? '0' : '') + sec; }
            function bindImgFallback(imgEl, track) { imgEl.onerror = function () { this.onerror = null; this.src = track.fallbackCover; }; imgEl.src = track.cover; }

            function syncHistoryButtons() { navBackBtn.disabled = historyPos <= 0; navFwdBtn.disabled = historyPos >= viewHistory.length - 1; }
            function navigateTo(viewName, opts, pushHistory) {
                if (opts && opts.pl !== undefined) { activePlaylistId = opts.pl; }
                if (opts && opts.artist !== undefined) { activeArtistName = opts.artist; }
                if (opts && opts.album !== undefined) { activeAlbumFilter = opts.album; } else if (viewName !== 'playlist-detail') { activeAlbumFilter = null; }
                if (pushHistory !== false) {
                    viewHistory = viewHistory.slice(0, historyPos + 1);
                    viewHistory.push({ view: viewName, pl: activePlaylistId, artist: activeArtistName, album: activeAlbumFilter });
                    historyPos = viewHistory.length - 1;
                }
                syncHistoryButtons();
                activeMainView = viewName;
                ['now-playing', 'home', 'search', 'playlist-detail', 'artist-detail'].forEach(function (v) {
                    document.getElementById('view-' + v).classList.toggle('is-active', v === viewName);
                });
                homeNavBtn.classList.toggle('is-active', viewName === 'home');
                lyricsNavBtn.classList.toggle('is-active', viewName === 'now-playing');
                if (viewName === 'home') { renderHomeView(); }
                if (viewName === 'search') { renderSearchView(); }
                if (viewName === 'playlist-detail') { renderPlaylistDetailView(); }
                if (viewName === 'artist-detail') { renderArtistDetailView(); }
            }

            function openModal(title, renderFn) { modalTitle.textContent = title; modalBody.innerHTML = ''; renderFn(modalBody); modalBackdrop.classList.add('is-open'); }
            function closeModal() { modalBackdrop.classList.remove('is-open'); }
            function closeContextMenu() { contextMenu.classList.remove('is-open'); }
            function openContextMenu(x, y, idx) {
                contextTrackIndex = idx;
                ctxRemovePl.style.display = (activePlaylistId !== 'all' && activePlaylistId !== 'liked' && !activeAlbumFilter) ? 'block' : 'none';
                contextMenu.classList.add('is-open');
                contextMenu.style.left = Math.max(12, Math.min(x, window.innerWidth - contextMenu.offsetWidth - 12)) + 'px';
                contextMenu.style.top = Math.max(12, Math.min(y, window.innerHeight - contextMenu.offsetHeight - 12)) + 'px';
            }

            function toggleLike(trackIdx) {
                const id = tracks[trackIdx].id;
                likedIds = likedIds.includes(id) ? likedIds.filter(function (x) { return x !== id; }) : likedIds.concat(id);
                saveLiked(); syncLikeUi(); renderTrackList();
                if (activeMainView === 'playlist-detail') { renderPlaylistDetailView(); }
                if (activeMainView === 'search') { renderSearchView(); }
            }

            function syncLikeUi() {
                likedCountEl.textContent = likedIds.length + ' lagu';
                const isLiked = likedIds.includes(tracks[currentTrackIndex].id);
                likeBtn.classList.toggle('is-active', isLiked);
                likeBtn.querySelector('svg').setAttribute('fill', isLiked ? 'currentColor' : 'none');
            }

            function renderQueueDrawer() {
                queueOpenBtn.textContent = 'Antrian (' + queue.length + ')';
                const nowEl = document.getElementById('queue-now-playing');
                const tNow = tracks[currentTrackIndex];
                nowEl.innerHTML = '<div class="queue-item"><div><strong>' + tNow.title + '</strong><div style="font-size:0.75rem;color:var(--text-secondary);">' + tNow.artist + '</div></div><span style="font-size:0.72rem;color:var(--accent);font-weight:700;">Playing</span></div>';

                const listEl = document.getElementById('queue-drawer-list');
                listEl.innerHTML = '';
                if (queue.length === 0) {
                    listEl.innerHTML = '<li style="font-size:0.82rem;color:var(--text-secondary);">Antrian kosong. Klik kanan atau tombol ... pada lagu untuk menambah.</li>';
                    return;
                }
                queue.forEach(function (idx, qPos) {
                    const t = tracks[idx];
                    const li = document.createElement('li');
                    li.className = 'queue-item';
                    li.innerHTML = '<div style="min-width:0;"><div style="font-weight:700;font-size:0.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + (qPos + 1) + '. ' + t.title + '</div><div style="font-size:0.74rem;color:var(--text-secondary);">' + t.artist + '</div></div>' +
                        '<div style="display:flex;gap:4px;"><button type="button" class="mini-btn" data-up="' + qPos + '">&uarr;</button><button type="button" class="mini-btn" data-play="' + qPos + '">Putar</button><button type="button" class="chip-del" data-del="' + qPos + '">x</button></div>';
                    listEl.appendChild(li);
                });
                listEl.onclick = function (e) {
                    const up = e.target.getAttribute('data-up'), p = e.target.getAttribute('data-play'), d = e.target.getAttribute('data-del');
                    if (up !== null && Number(up) > 0) { const i = Number(up); const tmp = queue[i - 1]; queue[i - 1] = queue[i]; queue[i] = tmp; renderQueueDrawer(); }
                    else if (p !== null) { const idx = queue.splice(Number(p), 1)[0]; renderQueueDrawer(); loadTrack(idx, true); }
                    else if (d !== null) { queue.splice(Number(d), 1); renderQueueDrawer(); }
                };
            }

            function showPlaylistFormModal(editPl) {
                openModal(editPl ? 'Edit Detail Playlist' : 'Buat Playlist Baru', function (body) {
                    const form = document.createElement('form');
                    form.style.cssText = 'display:grid;gap:10px;';
                    form.innerHTML =
                        '<input type="text" class="glass-input" id="modal-pl-name" placeholder="Nama playlist..." maxlength="40" value="' + (editPl ? editPl.name : '') + '" required>' +
                        '<input type="text" class="glass-input" id="modal-pl-desc" placeholder="Deskripsi singkat (opsional)..." maxlength="100" value="' + (editPl ? (editPl.desc || '') : '') + '">' +
                        '<label style="font-size:0.78rem;color:var(--text-secondary);">Cover Custom (opsional): <input type="file" id="modal-pl-file" accept="image/*" style="margin-top:4px;"></label>' +
                        (editPl ? '' : '<div style="font-size:0.8rem;font-weight:700;">Rekomendasi Lagu:</div><div id="rec-tracks-list" style="display:grid;gap:6px;max-height:180px;overflow-y:auto;"></div>') +
                        '<button type="submit" class="mini-btn is-active" style="justify-content:center;min-height:38px;">Simpan</button>';
                    if (!editPl) {
                        const recList = form.querySelector('#rec-tracks-list');
                        tracks.forEach(function (t) {
                            const label = document.createElement('label');
                            label.className = 'rec-check-row';
                            label.innerHTML = '<span class="rec-check-left"><img class="track-cover-thumb" style="width:32px;height:32px;" alt=""><span><strong>' + t.title + '</strong><div style="font-size:0.72rem;color:var(--text-secondary);">' + t.artist + '</div></span></span><input type="checkbox" value="' + t.id + '" checked>';
                            bindImgFallback(label.querySelector('img'), t);
                            recList.appendChild(label);
                        });
                    }
                    let uploadedCover = editPl ? editPl.cover : null;
                    form.querySelector('#modal-pl-file').addEventListener('change', function (e) {
                        const file = e.target.files[0];
                        if (!file) { return; }
                        const reader = new FileReader();
                        reader.onload = function () { uploadedCover = reader.result; };
                        reader.readAsDataURL(file);
                    });
                    form.addEventListener('submit', function (e) {
                        e.preventDefault();
                        const name = form.querySelector('#modal-pl-name').value.trim();
                        const desc = form.querySelector('#modal-pl-desc').value.trim();
                        if (!name) { return; }
                        if (editPl) {
                            editPl.name = name; editPl.desc = desc; if (uploadedCover) { editPl.cover = uploadedCover; }
                            savePlaylists(); renderPlaylistChips(); renderPlaylistDetailView(); closeModal(); return;
                        }
                        const selectedIds = Array.from(form.querySelectorAll('input[type="checkbox"]:checked')).map(function (cb) { return cb.value; });
                        const id = 'pl-' + Date.now();
                        customPlaylists.push({ id: id, name: name, desc: desc, cover: uploadedCover, trackIds: selectedIds });
                        savePlaylists(); selectPlaylistView(id, true); closeModal();
                    });
                    body.appendChild(form);
                });
            }

            function showAddToPlaylistModal(trackIdx) {
                const t = tracks[trackIdx];
                openModal('Masukkan ke Playlist: ' + t.title, function (body) {
                    if (customPlaylists.length === 0) { body.innerHTML = '<p style="margin:0;">Belum ada playlist. Tekan <strong>+ Buat Playlist</strong> di sidebar kiri.</p>'; return; }
                    customPlaylists.forEach(function (pl) {
                        const exists = pl.trackIds.includes(t.id);
                        const row = document.createElement('div');
                        row.className = 'queue-item';
                        row.innerHTML = '<span><strong>' + pl.name + '</strong> (' + pl.trackIds.length + ' lagu)</span><button type="button" class="mini-btn">' + (exists ? 'Keluarkan' : '+ Tambah') + '</button>';
                        row.querySelector('button').addEventListener('click', function () {
                            pl.trackIds = exists ? pl.trackIds.filter(function (id) { return id !== t.id; }) : pl.trackIds.concat(t.id);
                            savePlaylists(); renderPlaylistChips(); renderTrackList(); showAddToPlaylistModal(trackIdx);
                        });
                        body.appendChild(row);
                    });
                });
            }

            function getVisibleTrackIndices() {
                let indices = tracks.map(function (_, i) { return i; });
                if (activeAlbumFilter) {
                    indices = indices.filter(function (i) { return tracks[i].album === activeAlbumFilter; });
                } else if (activePlaylistId === 'liked') {
                    indices = indices.filter(function (i) { return likedIds.includes(tracks[i].id); });
                } else if (activePlaylistId !== 'all') {
                    const pl = customPlaylists.find(function (p) { return p.id === activePlaylistId; });
                    indices = pl ? indices.filter(function (i) { return pl.trackIds.includes(tracks[i].id); }) : [];
                }
                if (sidebarSort === 'az') {
                    indices.sort(function (a, b) { return tracks[a].title.localeCompare(tracks[b].title); });
                }
                return indices;
            }

            function positionViewSlider(activeWrap) {
                if (!activeWrap) { return; }
                viewSlider.style.width = activeWrap.offsetWidth + 'px';
                viewSlider.style.height = activeWrap.offsetHeight + 'px';
                viewSlider.style.transform = 'translate3d(' + activeWrap.offsetLeft + 'px, 0, 0)';
                activeWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }

            function positionPlaylistSlider() {
                const btn = trackButtons.find(function (b) { return Number(b.dataset.trackIndex) === currentTrackIndex; });
                if (!btn) { playlistSlider.style.opacity = '0'; return; }
                playlistSlider.style.opacity = '1';
                playlistSlider.style.height = btn.offsetHeight + 'px';
                playlistSlider.style.transform = 'translate3d(0, ' + btn.offsetTop + 'px, 0)';
            }

            function selectPlaylistView(id, openDetail) {
                activeAlbumFilter = null;
                activePlaylistId = id;
                backToAllBtn.style.display = id === 'all' ? 'none' : 'inline-flex';
                likedSongsBtn.classList.toggle('is-active', id === 'liked');
                activePlaylistHeading.textContent = id === 'all' ? 'Daftar Lagu' : (id === 'liked' ? 'Liked Songs' : (customPlaylists.find(function (p) { return p.id === id; })?.name || 'Daftar Lagu'));
                renderPlaylistChips(); renderTrackList();
                if (openDetail) { navigateTo('playlist-detail', { pl: id, album: null }); }
            }

            function renderPlaylistChips() {
                viewSegmented.querySelectorAll('.view-tab-wrap').forEach(function (el) { el.remove(); });
                let activeWrap = null;
                const allWrap = document.createElement('span'); allWrap.className = 'view-tab-wrap';
                const allBtn = document.createElement('button'); allBtn.type = 'button'; allBtn.className = 'view-tab'; allBtn.textContent = 'Semua Lagu';
                allBtn.addEventListener('click', function () { selectPlaylistView('all', false); });
                allWrap.appendChild(allBtn); viewSegmented.appendChild(allWrap);
                if (activePlaylistId === 'all') { activeWrap = allWrap; }

                customPlaylists.forEach(function (pl) {
                    const wrap = document.createElement('span'); wrap.className = 'view-tab-wrap';
                    const chip = document.createElement('button'); chip.type = 'button'; chip.className = 'view-tab'; chip.textContent = pl.name + ' (' + pl.trackIds.length + ')';
                    chip.addEventListener('click', function () { selectPlaylistView(pl.id, true); });
                    const del = document.createElement('button'); del.type = 'button'; del.className = 'chip-del'; del.style.marginRight = '4px'; del.textContent = 'x';
                    del.addEventListener('click', function () { customPlaylists = customPlaylists.filter(function (p) { return p.id !== pl.id; }); savePlaylists(); selectPlaylistView(activePlaylistId === pl.id ? 'all' : activePlaylistId, false); });
                    wrap.appendChild(chip); wrap.appendChild(del); viewSegmented.appendChild(wrap);
                    if (activePlaylistId === pl.id) { activeWrap = wrap; }
                });
                requestAnimationFrame(function () { positionViewSlider(activeWrap || allWrap); });
            }

            function renderTrackList() {
                playlistBox.querySelectorAll('.track-row, .empty-msg').forEach(function (el) { el.remove(); });
                trackButtons = [];

                if (sidebarFilter === 'artists') {
                    Object.keys(artists).forEach(function (name) {
                        const row = document.createElement('div'); row.className = 'track-row';
                        row.innerHTML = '<img class="track-cover-thumb" style="border-radius:9999px;" src="' + artists[name].cover + '" alt=""><button type="button" class="track-play-area"><div class="track-row-title">' + name + '</div><div style="font-size:0.72rem;color:var(--text-secondary);">' + artists[name].genre + '</div></button><span class="track-row-dur">Artis</span>';
                        row.addEventListener('click', function () { navigateTo('artist-detail', { artist: name }); });
                        playlistBox.appendChild(row);
                    });
                    positionPlaylistSlider(); return;
                }

                if (sidebarFilter === 'playlists') {
                    if (customPlaylists.length === 0) {
                        const empty = document.createElement('p'); empty.className = 'empty-msg'; empty.style.cssText = 'margin:6px 0;font-size:0.8rem;color:var(--text-secondary);'; empty.textContent = 'Belum ada playlist. Tekan + Buat Playlist.'; playlistBox.appendChild(empty);
                    } else {
                        customPlaylists.forEach(function (pl) {
                            const row = document.createElement('div'); row.className = 'track-row';
                            row.innerHTML = '<img class="track-cover-thumb" src="' + (pl.cover || tracks[0].fallbackCover) + '" alt=""><button type="button" class="track-play-area"><div class="track-row-title">' + pl.name + '</div><div style="font-size:0.72rem;color:var(--text-secondary);">' + pl.trackIds.length + ' lagu</div></button><span class="track-row-dur">Buka</span>';
                            row.addEventListener('click', function () { selectPlaylistView(pl.id, true); });
                            playlistBox.appendChild(row);
                        });
                    }
                    positionPlaylistSlider(); return;
                }

                const visible = getVisibleTrackIndices();
                if (visible.length === 0) {
                    const empty = document.createElement('p'); empty.className = 'empty-msg'; empty.style.cssText = 'margin:6px 0;font-size:0.8rem;color:var(--text-secondary);'; empty.textContent = 'Belum ada lagu di koleksi ini.'; playlistBox.appendChild(empty);
                    positionPlaylistSlider(); return;
                }

                visible.forEach(function (idx) {
                    const track = tracks[idx], isPlaying = idx === currentTrackIndex;
                    const row = document.createElement('div'); row.className = 'track-row'; row.dataset.trackIndex = String(idx);
                    row.innerHTML =
                        '<img class="track-cover-thumb" alt="' + track.title + '">' +
                        '<div style="min-width:0;"><button type="button" class="track-play-area" style="width:100%;"><div class="track-row-title' + (isPlaying ? ' is-playing' : '') + '">' + track.title + '</div></button><button type="button" class="artist-link">' + track.artist + '</button></div>' +
                        '<div class="track-right-meta">' + (isPlaying ? '<span class="eq-bars' + (audioEl.paused ? ' is-paused' : '') + '"><span></span><span></span><span></span></span>' : '<span class="track-row-dur">' + track.durationLabel + '</span>') + '<button type="button" class="more-btn" aria-label="Opsi lagu">...</button></div>';
                    bindImgFallback(row.querySelector('.track-cover-thumb'), track);
                    row.querySelector('.track-cover-thumb').addEventListener('click', function () { loadTrack(idx, true); });
                    row.querySelector('.track-play-area').addEventListener('click', function () { loadTrack(idx, true); });
                    row.querySelector('.artist-link').addEventListener('click', function () { navigateTo('artist-detail', { artist: track.artist }); });
                    row.querySelector('.more-btn').addEventListener('click', function (e) { e.stopPropagation(); const r = e.target.getBoundingClientRect(); openContextMenu(r.left, r.bottom + 4, idx); });
                    row.addEventListener('contextmenu', function (e) { e.preventDefault(); openContextMenu(e.clientX, e.clientY, idx); });
                    playlistBox.appendChild(row); trackButtons.push(row);
                });
                positionPlaylistSlider();
            }

            function renderHomeView() {
                const hour = new Date().getHours();
                document.getElementById('home-greeting').textContent = hour < 12 ? 'Selamat Pagi di DYSA' : (hour < 18 ? 'Selamat Sore di DYSA' : 'Selamat Malam di DYSA');
                const quickGrid = document.getElementById('home-quick-grid'); quickGrid.innerHTML = '';
                [{ id: 'all', label: 'Semua Lagu (' + tracks.length + ')' }, { id: 'liked', label: 'Liked Songs (' + likedIds.length + ')' }]
                    .concat(customPlaylists.map(function (p) { return { id: p.id, label: p.name + ' (' + p.trackIds.length + ')' }; }))
                    .forEach(function (item) {
                        const card = document.createElement('button'); card.type = 'button'; card.className = 'home-quick-card';
                        card.innerHTML = '<strong>' + item.label + '</strong><span style="font-size:0.74rem;color:var(--accent);">Buka</span>';
                        card.addEventListener('click', function () { selectPlaylistView(item.id, true); });
                        quickGrid.appendChild(card);
                    });

                const tracksGrid = document.getElementById('home-tracks-grid'); tracksGrid.innerHTML = '';
                tracks.forEach(function (t, idx) {
                    const card = document.createElement('div'); card.className = 'home-track-card';
                    card.innerHTML = '<img class="home-card-cover" alt="' + t.title + '"><button type="button" class="home-play-fab" aria-label="Putar ' + t.title + '">' + PLAY_SVG + '</button><div class="track-row-title">' + t.title + '</div><div style="font-size:0.75rem;color:var(--text-secondary);">' + t.artist + '</div>';
                    bindImgFallback(card.querySelector('img'), t);
                    card.addEventListener('click', function () { loadTrack(idx, true); navigateTo('now-playing'); });
                    card.addEventListener('contextmenu', function (e) { e.preventDefault(); openContextMenu(e.clientX, e.clientY, idx); });
                    tracksGrid.appendChild(card);
                });
            }

            function renderSearchView() {
                const q = searchInput.value.trim().toLowerCase();
                const container = document.getElementById('search-results-container');
                if (!q) { container.innerHTML = '<p style="color:var(--text-secondary);">Ketik judul lagu, nama artis, atau album di kolom pencarian.</p>'; return; }
                const matchedTracks = tracks.map(function (t, i) { return { t: t, i: i }; }).filter(function (x) { return x.t.title.toLowerCase().includes(q) || x.t.artist.toLowerCase().includes(q) || x.t.album.toLowerCase().includes(q); });
                const matchedArtists = Object.keys(artists).filter(function (a) { return a.toLowerCase().includes(q); });
                const matchedPls = customPlaylists.filter(function (p) { return p.name.toLowerCase().includes(q); });

                if (matchedTracks.length === 0 && matchedArtists.length === 0 && matchedPls.length === 0) {
                    container.innerHTML = '<p style="color:var(--text-secondary);">Tidak ada hasil untuk "' + searchInput.value + '".</p>'; return;
                }

                container.innerHTML = '';
                if (matchedTracks.length > 0) {
                    const top = matchedTracks[0];
                    const topGrid = document.createElement('div'); topGrid.className = 'search-top-grid';
                    const topCard = document.createElement('div'); topCard.className = 'top-result-card';
                    topCard.innerHTML = '<div class="section-heading" style="margin-bottom:10px;">Top Result</div><img class="track-cover-thumb" style="width:88px;height:88px;border-radius:12px;margin-bottom:10px;" alt=""><div style="font-size:1.25rem;font-weight:800;">' + top.t.title + '</div><div style="font-size:0.84rem;color:var(--text-secondary);">' + top.t.artist + '</div>';
                    bindImgFallback(topCard.querySelector('img'), top.t);
                    topCard.addEventListener('click', function () { loadTrack(top.i, true); navigateTo('now-playing'); });

                    const songsBox = document.createElement('div'); songsBox.innerHTML = '<div class="section-heading" style="margin-bottom:8px;">Songs</div>';
                    matchedTracks.slice(0, 5).forEach(function (x) {
                        const row = document.createElement('div'); row.className = 'queue-item'; row.style.marginBottom = '6px';
                        row.innerHTML = '<div style="display:flex;align-items:center;gap:10px;cursor:pointer;"><img class="track-cover-thumb" style="width:36px;height:36px;" alt=""><div><strong>' + x.t.title + '</strong><div style="font-size:0.74rem;color:var(--text-secondary);">' + x.t.artist + '</div></div></div><div style="display:flex;align-items:center;gap:8px;"><span style="font-size:0.74rem;color:var(--text-muted);">' + x.t.durationLabel + '</span><button type="button" class="more-btn">...</button></div>';
                        bindImgFallback(row.querySelector('img'), x.t);
                        row.firstChild.addEventListener('click', function () { loadTrack(x.i, true); });
                        row.querySelector('.more-btn').addEventListener('click', function (e) { const r = e.target.getBoundingClientRect(); openContextMenu(r.left, r.bottom + 4, x.i); });
                        songsBox.appendChild(row);
                    });
                    topGrid.appendChild(topCard); topGrid.appendChild(songsBox); container.appendChild(topGrid);
                }

                if (matchedArtists.length > 0) {
                    const h = document.createElement('div'); h.className = 'section-heading'; h.style.marginBottom = '10px'; h.textContent = 'Artists'; container.appendChild(h);
                    const g = document.createElement('div'); g.className = 'home-tracks-grid';
                    matchedArtists.forEach(function (name) {
                        const card = document.createElement('div'); card.className = 'home-track-card'; card.style.textAlign = 'center';
                        card.innerHTML = '<img class="artist-avatar" src="' + artists[name].cover + '" alt=""><div class="track-row-title">' + name + '</div><div style="font-size:0.74rem;color:var(--text-secondary);">Artis</div>';
                        card.addEventListener('click', function () { navigateTo('artist-detail', { artist: name }); });
                        g.appendChild(card);
                    });
                    container.appendChild(g);
                }

                if (matchedPls.length > 0) {
                    const h = document.createElement('div'); h.className = 'section-heading'; h.style.marginBottom = '10px'; h.textContent = 'Playlists'; container.appendChild(h);
                    const g = document.createElement('div'); g.className = 'home-tracks-grid';
                    matchedPls.forEach(function (pl) {
                        const card = document.createElement('div'); card.className = 'home-track-card';
                        card.innerHTML = '<img class="home-card-cover" src="' + (pl.cover || tracks[0].fallbackCover) + '" alt=""><div class="track-row-title">' + pl.name + '</div><div style="font-size:0.74rem;color:var(--text-secondary);">' + pl.trackIds.length + ' lagu</div>';
                        card.addEventListener('click', function () { selectPlaylistView(pl.id, true); });
                        g.appendChild(card);
                    });
                    container.appendChild(g);
                }
            }

            function renderPlaylistDetailView() {
                const filterText = (document.getElementById('pl-filter-input').value || '').trim().toLowerCase();
                let visible = getVisibleTrackIndices();
                if (filterText) { visible = visible.filter(function (i) { return tracks[i].title.toLowerCase().includes(filterText) || tracks[i].artist.toLowerCase().includes(filterText); }); }

                const pl = customPlaylists.find(function (p) { return p.id === activePlaylistId; });
                const isCustom = !activeAlbumFilter && pl;
                document.getElementById('pl-detail-type').textContent = activeAlbumFilter ? 'ALBUM' : 'PLAYLIST';
                document.getElementById('pl-detail-title').textContent = activeAlbumFilter || (activePlaylistId === 'liked' ? 'Liked Songs' : (pl ? pl.name : 'Semua Lagu'));
                document.getElementById('pl-detail-desc').textContent = isCustom ? (pl.desc || 'Koleksi playlist DYSA.') : '';
                document.getElementById('pl-detail-edit-btn').style.display = isCustom ? 'inline-flex' : 'none';
                document.getElementById('pl-detail-del-btn').style.display = isCustom ? 'inline-flex' : 'none';

                const totalSec = visible.reduce(function (sum, i) { return sum + tracks[i].durationSec; }, 0);
                document.getElementById('pl-detail-meta').textContent = visible.length + ' lagu, ' + Math.floor(totalSec / 60) + ' mnt ' + (totalSec % 60) + ' dtk';
                const coverEl = document.getElementById('pl-detail-cover');
                if (isCustom && pl.cover) { coverEl.src = pl.cover; } else { bindImgFallback(coverEl, tracks[visible[0] ?? 0]); }

                const tbody = document.getElementById('pl-detail-tbody'); tbody.innerHTML = '';
                visible.forEach(function (idx, num) {
                    const t = tracks[idx], isLiked = likedIds.includes(t.id);
                    const tr = document.createElement('tr');
                    tr.innerHTML = '<td>' + (num + 1) + '</td><td><div style="display:flex;align-items:center;gap:10px;"><img class="track-cover-thumb" style="width:36px;height:36px;" alt=""><div><strong>' + (t.explicit ? '<span class="explicit-badge">E</span>' : '') + t.title + '</strong><div style="font-size:0.74rem;color:var(--text-secondary);">' + t.artist + '</div></div></div></td><td>' + t.album + '</td><td>' + t.addedAt + '</td><td>' + (isLiked ? '♥ ' : '') + t.durationLabel + '</td><td><button type="button" class="more-btn">...</button></td>';
                    bindImgFallback(tr.querySelector('img'), t);
                    tr.addEventListener('click', function (e) { if (e.target.classList.contains('more-btn')) { const r = e.target.getBoundingClientRect(); openContextMenu(r.left, r.bottom + 4, idx); return; } loadTrack(idx, true); });
                    tbody.appendChild(tr);
                });
                document.getElementById('pl-detail-play-btn').onclick = function () { if (visible.length > 0) { loadTrack(visible[0], true); } };
                document.getElementById('pl-detail-shuffle-btn').onclick = function () { if (visible.length > 0) { shuffleOn = true; shuffleBtn.classList.add('is-active'); loadTrack(visible[Math.floor(Math.random() * visible.length)], true); } };
                document.getElementById('pl-detail-edit-btn').onclick = function () { if (pl) { showPlaylistFormModal(pl); } };
                document.getElementById('pl-detail-del-btn').onclick = function () { if (pl) { customPlaylists = customPlaylists.filter(function (p) { return p.id !== pl.id; }); savePlaylists(); selectPlaylistView('all', false); navigateTo('home'); } };
            }

            function renderArtistDetailView() {
                const info = artists[activeArtistName] || { origin: '-', genre: '-', bio: '-', cover: tracks[0].fallbackCover };
                document.getElementById('artist-detail-cover').src = info.cover;
                document.getElementById('artist-detail-name').textContent = activeArtistName;
                document.getElementById('artist-detail-meta').textContent = info.origin + ' | ' + info.genre;
                document.getElementById('artist-detail-bio').textContent = info.bio;

                const artistTracks = tracks.map(function (t, i) { return { t: t, i: i }; }).filter(function (x) { return x.t.artist === activeArtistName; });
                const list = document.getElementById('artist-tracks-list'); list.innerHTML = '';
                artistTracks.forEach(function (x, n) {
                    const row = document.createElement('div'); row.className = 'queue-item'; row.style.cursor = 'pointer';
                    row.innerHTML = '<div style="display:flex;align-items:center;gap:10px;"><span>' + (n + 1) + '</span><img class="track-cover-thumb" style="width:36px;height:36px;" alt=""><strong>' + x.t.title + '</strong></div><span>' + x.t.durationLabel + '</span>';
                    bindImgFallback(row.querySelector('img'), x.t);
                    row.addEventListener('click', function () { loadTrack(x.i, true); });
                    list.appendChild(row);
                });
                document.getElementById('artist-play-btn').onclick = function () { if (artistTracks.length > 0) { loadTrack(artistTracks[0].i, true); } };

                const albumsGrid = document.getElementById('artist-albums-grid'); albumsGrid.innerHTML = '';
                const seen = {};
                artistTracks.forEach(function (x) {
                    if (seen[x.t.album]) { return; } seen[x.t.album] = true;
                    const card = document.createElement('div'); card.className = 'home-track-card';
                    card.innerHTML = '<img class="home-card-cover" alt=""><div class="track-row-title">' + x.t.album + '</div><div style="font-size:0.74rem;color:var(--text-secondary);">' + x.t.year + '</div>';
                    bindImgFallback(card.querySelector('img'), x.t);
                    card.addEventListener('click', function () { navigateTo('playlist-detail', { album: x.t.album }); });
                    albumsGrid.appendChild(card);
                });
            }

            function renderLyrics(lyrics) {
                lyricsTrack.innerHTML = ''; lyricEls = []; lastLyricIndex = -1;
                lyrics.forEach(function (entry) {
                    const line = document.createElement('div'); line.className = 'lyric-line'; line.textContent = entry[1];
                    line.title = 'Lompat ke ' + formatTime(entry[0]);
                    line.addEventListener('click', function () { audioEl.currentTime = entry[0]; if (audioEl.paused) { audioEl.play().catch(function () {}); } updateLyrics(entry[0]); });
                    lyricsTrack.appendChild(line); lyricEls.push(line);
                });
            }

            function updateLyrics(timeSec) {
                const lyrics = tracks[currentTrackIndex].lyrics;
                let activeIdx = 0;
                for (let i = 0; i < lyrics.length; i++) { if (timeSec >= lyrics[i][0]) { activeIdx = i; } else { break; } }
                if (activeIdx === lastLyricIndex) { return; }
                if (lastLyricIndex >= 0 && lyricEls[lastLyricIndex]) { lyricEls[lastLyricIndex].classList.remove('is-active'); }
                lastLyricIndex = activeIdx;
                const activeEl = lyricEls[activeIdx];
                if (activeEl) {
                    activeEl.classList.add('is-active');
                    lyricsStage.scrollTo({ top: Math.max(0, activeEl.offsetTop - lyricsStage.clientHeight / 2 + activeEl.clientHeight / 2), behavior: 'smooth' });
                }
            }

            function syncMediaSession(track) {
                if (!('mediaSession' in navigator)) { return; }
                navigator.mediaSession.metadata = new MediaMetadata({
                    title: track.title, artist: track.artist, album: track.album,
                    artwork: [{ src: track.fallbackCover, sizes: '320x320', type: 'image/svg+xml' }]
                });
                navigator.mediaSession.setActionHandler('play', function () { audioEl.play().catch(function () {}); });
                navigator.mediaSession.setActionHandler('pause', function () { audioEl.pause(); });
                navigator.mediaSession.setActionHandler('previoustrack', handlePrev);
                navigator.mediaSession.setActionHandler('nexttrack', function () { playNextTrack(false); });
                navigator.mediaSession.setActionHandler('seekbackward', function () { audioEl.currentTime = Math.max(0, audioEl.currentTime - 5); });
                navigator.mediaSession.setActionHandler('seekforward', function () { audioEl.currentTime = Math.min(audioEl.duration || 999, audioEl.currentTime + 5); });
            }

            function loadTrack(index, shouldPlay) {
                currentTrackIndex = index;
                recentIndices = [index].concat(recentIndices.filter(function (i) { return i !== index; })).slice(0, 8);
                saveRecent();
                const track = tracks[index];
                audioEl.src = track.src;
                bindImgFallback(heroCover, track); heroTitle.textContent = track.title; heroArtistBtn.textContent = track.artist;
                bindImgFallback(playerCover, track); playerTitle.textContent = track.title; playerArtistBtn.textContent = track.artist;
                durationTimeEl.textContent = track.durationLabel; currentTimeEl.textContent = '0:00'; progressRange.value = 0;
                renderLyrics(track.lyrics); updateLyrics(0); syncLikeUi(); renderTrackList(); renderQueueDrawer(); syncMediaSession(track);
                if (shouldPlay) { audioEl.play().catch(function () {}); }
            }

            function handlePrev() {
                if (audioEl.currentTime > 3) { audioEl.currentTime = 0; return; }
                loadTrack((currentTrackIndex - 1 + tracks.length) % tracks.length, true);
            }

            function playNextTrack(fromEnded) {
                if (fromEnded && repeatMode === 'one') { audioEl.currentTime = 0; audioEl.play().catch(function () {}); return; }
                if (queue.length > 0) { const nextIdx = queue.shift(); renderQueueDrawer(); loadTrack(nextIdx, true); return; }
                if (shuffleOn && tracks.length > 1) {
                    let r = currentTrackIndex; while (r === currentTrackIndex) { r = Math.floor(Math.random() * tracks.length); }
                    loadTrack(r, true); return;
                }
                const nextIdx = (currentTrackIndex + 1) % tracks.length;
                if (fromEnded && repeatMode === 'off' && nextIdx === 0) { return; }
                loadTrack(nextIdx, true);
            }

            function syncVolumeUi() {
                const eff = audioEl.muted ? 0 : audioEl.volume;
                volumeRange.value = String(eff);
                volumeLabel.textContent = Math.round(eff * 100) + '%';
                muteBtn.innerHTML = (audioEl.muted || eff === 0) ? SOUND_MUTE_SVG : (eff < 0.5 ? SOUND_LOW_SVG : SOUND_HIGH_SVG);
            }

            function toggleMute() {
                if (audioEl.muted || audioEl.volume === 0) { audioEl.muted = false; audioEl.volume = lastVolume > 0 ? lastVolume : 0.9; }
                else { lastVolume = audioEl.volume; audioEl.muted = true; }
                syncVolumeUi();
            }

            navBackBtn.addEventListener('click', function () { if (historyPos > 0) { historyPos--; const h = viewHistory[historyPos]; navigateTo(h.view, h, false); } });
            navFwdBtn.addEventListener('click', function () { if (historyPos < viewHistory.length - 1) { historyPos++; const h = viewHistory[historyPos]; navigateTo(h.view, h, false); } });
            homeNavBtn.addEventListener('click', function () { navigateTo('home'); });
            lyricsNavBtn.addEventListener('click', function () { navigateTo('now-playing'); });
            playerCover.addEventListener('click', function () { navigateTo('now-playing'); });
            openCreatePlaylistBtn.addEventListener('click', function () { showPlaylistFormModal(null); });
            likedSongsBtn.addEventListener('click', function () { selectPlaylistView('liked', true); });
            backToAllBtn.addEventListener('click', function () { selectPlaylistView('all', false); });

            document.getElementById('sidebar-filter-pills').addEventListener('click', function (e) {
                const f = e.target.getAttribute('data-filter');
                if (!f) { return; }
                sidebarFilter = f;
                this.querySelectorAll('.mini-btn').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-filter') === f); });
                renderTrackList();
            });
            sidebarSortEl.addEventListener('change', function () { sidebarSort = this.value; renderTrackList(); });
            document.getElementById('pl-filter-input').addEventListener('input', renderPlaylistDetailView);

            searchInput.addEventListener('input', function () {
                searchClearBtn.classList.toggle('is-visible', searchInput.value.length > 0);
                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(function () { if (searchInput.value.trim()) { navigateTo('search'); } else if (activeMainView === 'search') { navigateTo('home'); } }, 300);
            });
            searchClearBtn.addEventListener('click', function () { searchInput.value = ''; searchClearBtn.classList.remove('is-visible'); navigateTo('home'); searchInput.focus(); });

            profileBtn.addEventListener('click', function () {
                openModal('Profil & Riwayat Putar', function (body) {
                    const recentHtml = recentIndices.map(function (i) { return '<li>' + tracks[i].title + ' - <span style="color:var(--text-secondary);">' + tracks[i].artist + '</span></li>'; }).join('') || '<li>Belum ada riwayat.</li>';
                    body.innerHTML = '<div><strong>Total Lagu Disukai:</strong> ' + likedIds.length + '</div><div><strong>Total Playlist:</strong> ' + customPlaylists.length + '</div><div class="section-heading" style="margin-top:6px;">Baru Saja Diputar</div><ul style="margin:0;padding-left:18px;">' + recentHtml + '</ul>';
                });
            });

            heroArtistBtn.addEventListener('click', function () { navigateTo('artist-detail', { artist: tracks[currentTrackIndex].artist }); });
            playerArtistBtn.addEventListener('click', function () { navigateTo('artist-detail', { artist: tracks[currentTrackIndex].artist }); });
            likeBtn.addEventListener('click', function () { toggleLike(currentTrackIndex); });
            queueOpenBtn.addEventListener('click', function () { queueDrawer.classList.toggle('is-open'); });
            queueCloseBtn.addEventListener('click', function () { queueDrawer.classList.remove('is-open'); });
            queueClearBtn.addEventListener('click', function () { queue = []; renderQueueDrawer(); });

            shuffleBtn.addEventListener('click', function () { shuffleOn = !shuffleOn; shuffleBtn.classList.toggle('is-active', shuffleOn); });
            repeatBtn.addEventListener('click', function () {
                repeatMode = repeatMode === 'off' ? 'all' : (repeatMode === 'all' ? 'one' : 'off');
                repeatBtn.classList.toggle('is-active', repeatMode !== 'off');
                repeatBadge.style.display = repeatMode === 'one' ? 'inline-flex' : 'none';
                repeatBtn.title = 'Repeat: ' + repeatMode;
            });
            playBtn.addEventListener('click', function () { if (audioEl.paused) { audioEl.play().catch(function () {}); } else { audioEl.pause(); } });
            prevBtn.addEventListener('click', handlePrev);
            nextBtn.addEventListener('click', function () { playNextTrack(false); });

            contextMenu.addEventListener('click', function (e) {
                const action = e.target.getAttribute('data-action');
                if (!action) { return; }
                closeContextMenu();
                if (action === 'queue') { queue.push(contextTrackIndex); renderQueueDrawer(); }
                else if (action === 'like') { toggleLike(contextTrackIndex); }
                else if (action === 'playlist') { showAddToPlaylistModal(contextTrackIndex); }
                else if (action === 'remove-from-pl') {
                    const pl = customPlaylists.find(function (p) { return p.id === activePlaylistId; });
                    if (pl) { pl.trackIds = pl.trackIds.filter(function (id) { return id !== tracks[contextTrackIndex].id; }); savePlaylists(); renderPlaylistChips(); renderTrackList(); if (activeMainView === 'playlist-detail') { renderPlaylistDetailView(); } }
                }
                else if (action === 'artist') { navigateTo('artist-detail', { artist: tracks[contextTrackIndex].artist }); }
                else if (action === 'album') { navigateTo('playlist-detail', { album: tracks[contextTrackIndex].album }); }
            });

            window.addEventListener('click', function (e) { if (!contextMenu.contains(e.target)) { closeContextMenu(); } });
            modalCloseBtn.addEventListener('click', closeModal);
            modalBackdrop.addEventListener('click', function (e) { if (e.target === modalBackdrop) { closeModal(); } });
            window.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { closeModal(); closeContextMenu(); queueDrawer.classList.remove('is-open'); }
                const tag = document.activeElement ? document.activeElement.tagName : '';
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') { return; }
                if (e.code === 'Space') { e.preventDefault(); if (audioEl.paused) { audioEl.play().catch(function () {}); } else { audioEl.pause(); } }
                else if (e.code === 'ArrowRight' && e.shiftKey) { e.preventDefault(); playNextTrack(false); }
                else if (e.code === 'ArrowLeft' && e.shiftKey) { e.preventDefault(); handlePrev(); }
                else if (e.code === 'ArrowRight') { e.preventDefault(); audioEl.currentTime = Math.min(audioEl.duration || 999, audioEl.currentTime + 5); }
                else if (e.code === 'ArrowLeft') { e.preventDefault(); audioEl.currentTime = Math.max(0, audioEl.currentTime - 5); }
                else if (e.key.toLowerCase() === 'm') { toggleMute(); }
                else if (e.key.toLowerCase() === 'l') { toggleLike(currentTrackIndex); }
            });

            audioEl.addEventListener('play', function () { playBtn.innerHTML = PAUSE_SVG; renderTrackList(); renderQueueDrawer(); });
            audioEl.addEventListener('pause', function () { playBtn.innerHTML = PLAY_SVG; renderTrackList(); });
            audioEl.addEventListener('ended', function () { playNextTrack(true); });
            audioEl.addEventListener('loadedmetadata', function () { if (Number.isFinite(audioEl.duration)) { progressRange.max = audioEl.duration; durationTimeEl.textContent = formatTime(audioEl.duration); } });
            audioEl.addEventListener('timeupdate', function () {
                const t = audioEl.currentTime || 0;
                if (Number.isFinite(audioEl.duration) && audioEl.duration > 0) { progressRange.max = audioEl.duration; progressRange.value = t; }
                currentTimeEl.textContent = formatTime(t);
                updateLyrics(t);
            });

            progressRange.addEventListener('input', function () { audioEl.currentTime = parseFloat(progressRange.value) || 0; });
            volumeRange.addEventListener('input', function () {
                const val = parseFloat(volumeRange.value); audioEl.volume = val; audioEl.muted = val === 0;
                if (val > 0) { lastVolume = val; } syncVolumeUi();
            });
            muteBtn.addEventListener('click', toggleMute);

            window.addEventListener('pointermove', function (event) {
                const nx = (event.clientX / window.innerWidth) * 2 - 1, ny = (event.clientY / window.innerHeight) * 2 - 1;
                bgLayer.style.transform = 'translate3d(' + (nx * -18).toFixed(1) + 'px, ' + (ny * -12).toFixed(1) + 'px, 0) rotateX(' + (ny * -2.2).toFixed(2) + 'deg) rotateY(' + (nx * 2.6).toFixed(2) + 'deg) scale(1.05)';
            });
            window.addEventListener('resize', positionPlaylistSlider);

            playBtn.innerHTML = PLAY_SVG;
            lyricsNavBtn.classList.add('is-active');
            renderPlaylistChips();
            audioEl.volume = lastVolume;
            syncVolumeUi();

            const navEntry = performance.getEntriesByType('navigation')[0];
            let pendingAutoplay = !(navEntry && navEntry.type === 'reload');
            loadTrack(0, pendingAutoplay);

            if (pendingAutoplay) {
                const unlock = function () { if (pendingAutoplay && audioEl.paused) { audioEl.play().then(function () { pendingAutoplay = false; }).catch(function () {}); } };
                window.addEventListener('pointerdown', unlock, { once: true });
                window.addEventListener('keydown', unlock, { once: true });
            }
        })();
    </script>
</body>
</html>
