<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $appName }} - Status Layanan</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        :root {
            --text-primary: #09090B;
            --text-secondary: #18181B;
            --glass-border: rgba(255, 255, 255, 0.72);
            --ok-text: #14532D;
            --error-text: #991B1B;
        }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--text-primary);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.6;
            background-color: #C9CED2;
            background-image:
                linear-gradient(255deg, rgba(17, 19, 21, 0.18) 0%, rgba(17, 19, 21, 0.04) 55%, rgba(17, 19, 21, 0.0) 100%),
                url('{{ asset('images/hero-bg.jpg') }}');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding: 32px clamp(16px, 5vw, 64px);
        }

        /* Main Liquid Glass Container: crystal-clear see-through with water-like light refraction */
        main {
            position: relative;
            overflow: hidden;
            width: 100%;
            max-width: 580px;
            background: linear-gradient(
                135deg,
                rgba(255, 255, 255, 0.24) 0%,
                rgba(255, 255, 255, 0.08) 45%,
                rgba(255, 255, 255, 0.18) 100%
            );
            backdrop-filter: url(#liquid-refraction) blur(2.5px) saturate(140%) contrast(1.06) brightness(1.04);
            -webkit-backdrop-filter: blur(2.5px) saturate(140%) contrast(1.06) brightness(1.04);
            border: 1.5px solid var(--glass-border);
            border-radius: 34px;
            padding: 34px;
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.92),
                inset 0 -2px 4px rgba(255, 255, 255, 0.42),
                inset 2px 0 6px rgba(255, 255, 255, 0.25),
                inset -2px 0 6px rgba(255, 255, 255, 0.25),
                0 28px 56px -20px rgba(17, 19, 21, 0.36);
        }

        /* Specular caustic light-break sheen across the glass */
        main::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background:
                radial-gradient(ellipse at 16% 6%, rgba(255, 255, 255, 0.58) 0%, transparent 48%),
                linear-gradient(118deg, transparent 22%, rgba(255, 255, 255, 0.22) 38%, rgba(255, 255, 255, 0.04) 48%, transparent 62%),
                radial-gradient(ellipse at 86% 94%, rgba(255, 255, 255, 0.34) 0%, transparent 46%);
            pointer-events: none;
            z-index: 0;
        }

        /* Full-card water ripple overlay (stays strictly inside main, never touches background) */
        .card-ripple-layer {
            position: absolute;
            inset: 0;
            border-radius: inherit;
            overflow: hidden;
            pointer-events: none;
            z-index: 2;
        }

        /* Liquid Glass Cursor Lens inside main */
        .cursor-liquid-orb {
            position: absolute;
            top: 0;
            left: 0;
            width: 92px;
            height: 92px;
            border-radius: 9999px;
            pointer-events: none;
            z-index: 3;
            opacity: 0;
            background: radial-gradient(
                circle at 32% 28%,
                rgba(255, 255, 255, 0.52) 0%,
                rgba(255, 255, 255, 0.16) 42%,
                rgba(255, 255, 255, 0.06) 72%,
                rgba(255, 255, 255, 0.32) 100%
            );
            backdrop-filter: blur(1px) contrast(1.14) brightness(1.08) saturate(155%);
            -webkit-backdrop-filter: blur(1px) contrast(1.14) brightness(1.08) saturate(155%);
            border: 1.5px solid rgba(255, 255, 255, 0.88);
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 0.96),
                inset 0 -3px 6px rgba(255, 255, 255, 0.45),
                0 10px 26px -8px rgba(17, 19, 21, 0.24);
            transform: translate3d(-120px, -120px, 0) scale(0.7);
            transition: opacity 420ms ease, transform 420ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform, opacity;
        }

        .cursor-liquid-orb.is-visible {
            opacity: 1;
        }

        .card-content {
            position: relative;
            z-index: 4;
        }

        .status-line {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--ok-text);
            margin-bottom: 10px;
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.85);
        }

        .status-line.is-error {
            color: var(--error-text);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background-color: currentColor;
            flex-shrink: 0;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 1.65rem;
            line-height: 1.25;
            font-weight: 700;
            letter-spacing: -0.02em;
            text-shadow: 0 1px 14px rgba(255, 255, 255, 0.8);
        }

        .subtitle {
            margin: 0 0 22px;
            color: var(--text-secondary);
            font-size: 0.975rem;
            font-weight: 500;
            text-shadow: 0 1px 10px rgba(255, 255, 255, 0.75);
        }

        /* Unified 4-in-1 Liquid Glass Segmented Bar (very rounded corners) */
        .meta-segmented {
            position: relative;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 4px;
            padding: 6px;
            margin-bottom: 22px;
            border-radius: 26px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.24) 0%, rgba(255, 255, 255, 0.1) 100%);
            backdrop-filter: blur(4px) saturate(140%);
            -webkit-backdrop-filter: blur(4px) saturate(140%);
            border: 1.5px solid rgba(255, 255, 255, 0.68);
            box-shadow:
                inset 0 1.5px 2px rgba(255, 255, 255, 0.82),
                inset 0 -1px 2px rgba(255, 255, 255, 0.28),
                0 10px 24px -12px rgba(17, 19, 21, 0.24);
        }

        /* Sliding Liquid Glass Pill */
        .meta-slider {
            position: absolute;
            top: 6px;
            left: 6px;
            border-radius: 20px;
            pointer-events: none;
            z-index: 1;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.62) 0%,
                rgba(255, 255, 255, 0.26) 55%,
                rgba(255, 255, 255, 0.44) 100%
            );
            backdrop-filter: blur(3px) contrast(1.08) brightness(1.08);
            -webkit-backdrop-filter: blur(3px) contrast(1.08) brightness(1.08);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.98),
                inset 0 -1.5px 2px rgba(255, 255, 255, 0.4),
                0 8px 20px -6px rgba(17, 19, 21, 0.22);
            transition:
                transform 460ms cubic-bezier(0.22, 1.24, 0.36, 1),
                width 460ms cubic-bezier(0.22, 1.24, 0.36, 1),
                height 460ms cubic-bezier(0.22, 1.24, 0.36, 1);
            will-change: transform, width, height;
        }

        .meta-slider.is-sliding {
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 1),
                0 12px 26px -6px rgba(17, 19, 21, 0.28);
        }

        .meta-option {
            position: relative;
            z-index: 2;
            appearance: none;
            background: transparent;
            border: 0;
            border-radius: 20px;
            padding: 10px 10px;
            min-height: 44px;
            text-align: center;
            font: inherit;
            color: var(--text-primary);
            cursor: pointer;
            transition: transform 240ms cubic-bezier(0.22, 1.3, 0.36, 1);
        }

        .meta-option:active {
            transform: scale(0.96);
        }

        .meta-label {
            display: block;
            font-size: 0.72rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 2px;
        }

        .meta-value {
            display: block;
            font-size: 0.875rem;
            font-weight: 700;
            word-break: break-word;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        /* Grey Liquid Glass Button (very rounded) */
        .btn-glass-grey {
            position: relative;
            overflow: hidden;
            appearance: none;
            border: 1.5px solid rgba(255, 255, 255, 0.7);
            background: linear-gradient(145deg, rgba(82, 82, 91, 0.64) 0%, rgba(63, 63, 70, 0.44) 100%);
            backdrop-filter: blur(4px) saturate(140%);
            -webkit-backdrop-filter: blur(4px) saturate(140%);
            color: #FFFFFF;
            font: inherit;
            font-size: 0.9375rem;
            font-weight: 600;
            padding: 11px 22px;
            min-height: 44px;
            border-radius: 22px;
            cursor: pointer;
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.72),
                inset 0 -1.5px 2px rgba(255, 255, 255, 0.25),
                0 10px 22px -10px rgba(17, 19, 21, 0.45);
            transition:
                transform 320ms cubic-bezier(0.22, 1.35, 0.36, 1),
                background 200ms ease;
        }

        .btn-glass-grey:hover {
            background: linear-gradient(145deg, rgba(82, 82, 91, 0.76) 0%, rgba(63, 63, 70, 0.56) 100%);
            transform: translateY(-1px) scale(1.02);
        }

        .btn-glass-grey:active {
            transform: scale(1.05);
        }

        .btn-glass-grey:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .btn-glass-grey:focus-visible,
        .meta-option:focus-visible,
        a:focus-visible {
            outline: 2px solid #18181B;
            outline-offset: 2px;
        }

        /* Probe Result Box (very rounded liquid glass) */
        .probe-result {
            position: relative;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0.14) 100%);
            backdrop-filter: blur(3px) saturate(140%);
            -webkit-backdrop-filter: blur(3px) saturate(140%);
            border-radius: 20px;
            padding: 13px 18px;
            font-size: 0.875rem;
            margin-bottom: 24px;
            border: 1.5px solid rgba(255, 255, 255, 0.68);
            color: var(--text-primary);
            box-shadow:
                inset 0 1.5px 1.5px rgba(255, 255, 255, 0.85),
                0 6px 16px -8px rgba(17, 19, 21, 0.18);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .probe-result.is-ok {
            background: linear-gradient(145deg, rgba(240, 253, 244, 0.48) 0%, rgba(220, 252, 231, 0.22) 100%);
            border-color: rgba(134, 239, 172, 0.82);
            color: var(--ok-text);
            font-weight: 600;
        }

        .probe-result.is-error {
            background: linear-gradient(145deg, rgba(254, 242, 242, 0.56) 0%, rgba(254, 226, 226, 0.28) 100%);
            border-color: rgba(252, 165, 165, 0.82);
            color: var(--error-text);
            font-weight: 600;
        }

        /* Water drop & concentric liquid-glass bubbles spanning the FULL main card */
        .water-drop {
            position: absolute;
            width: 14px;
            height: 20px;
            border-radius: 50% 50% 50% 50% / 65% 65% 35% 35%;
            background: radial-gradient(circle at 35% 30%, rgba(255, 255, 255, 0.98), rgba(255, 255, 255, 0.35));
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            box-shadow: 0 4px 12px rgba(255, 255, 255, 0.5);
            transform: translate(-50%, -100%);
            animation: card-drop-fall 420ms cubic-bezier(0.45, 0, 0.85, 0.5) forwards;
        }

        .water-bubble-wave {
            position: absolute;
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            border: 2px solid rgba(255, 255, 255, 0.92);
            background: radial-gradient(
                circle,
                rgba(255, 255, 255, 0.04) 45%,
                rgba(255, 255, 255, 0.28) 78%,
                rgba(255, 255, 255, 0.55) 95%,
                transparent 100%
            );
            box-shadow:
                inset 0 0 18px rgba(255, 255, 255, 0.75),
                0 0 16px rgba(255, 255, 255, 0.35);
            transform: translate(-50%, -50%) scale(0.2);
            opacity: 0;
            animation: card-bubble-expand 1450ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .water-bubble-wave.wave-2 {
            animation-delay: 200ms;
        }

        .water-bubble-wave.wave-3 {
            animation-delay: 420ms;
        }

        @keyframes card-drop-fall {
            0% {
                opacity: 0.95;
                margin-top: -40px;
                transform: translate(-50%, -50%) scale(0.85);
            }
            75% {
                opacity: 1;
                margin-top: 0;
                transform: translate(-50%, -50%) scale(1);
            }
            100% {
                opacity: 0;
                margin-top: 4px;
                transform: translate(-50%, -50%) scale(1.4, 0.45);
            }
        }

        @keyframes card-bubble-expand {
            0% {
                opacity: 0.92;
                transform: translate(-50%, -50%) scale(0.25);
            }
            100% {
                opacity: 0;
                transform: translate(-50%, -50%) scale(24);
            }
        }

        .endpoints {
            border-top: 1px solid rgba(255, 255, 255, 0.55);
            padding-top: 20px;
        }

        .endpoints-title {
            margin: 0 0 10px;
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-primary);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .endpoint-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 8px;
        }

        .endpoint-list li {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 8px;
            font-size: 0.875rem;
        }

        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.8125rem;
            background: rgba(255, 255, 255, 0.42);
            border: 1px solid rgba(255, 255, 255, 0.75);
            border-radius: 10px;
            padding: 2px 8px;
        }

        .endpoint-desc {
            color: var(--text-secondary);
            font-weight: 500;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        .draft-note {
            margin: 22px 0 0;
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.75);
        }

        @media (max-width: 640px) {
            body {
                justify-content: center;
                background-attachment: scroll;
            }

            main {
                padding: 22px 18px;
                border-radius: 28px;
            }

            .meta-segmented {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                border-radius: 22px;
            }

            .btn-glass-grey {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Subtle SVG liquid-glass displacement filter for realistic water-like refraction -->
    <svg width="0" height="0" style="position:absolute;pointer-events:none;" aria-hidden="true">
        <defs>
            <filter id="liquid-refraction" x="-10%" y="-10%" width="120%" height="120%">
                <feTurbulence type="fractalNoise" baseFrequency="0.012 0.018" numOctaves="2" seed="7" result="noise" />
                <feDisplacementMap in="SourceGraphic" in2="noise" scale="10" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </defs>
    </svg>

    <main id="glass-card">
        <div class="card-ripple-layer" id="card-ripple-layer" aria-hidden="true"></div>
        <div class="cursor-liquid-orb" id="cursor-liquid-orb" aria-hidden="true"></div>

        <div class="card-content">
            <div class="status-line {{ $databaseConnected ? '' : 'is-error' }}">
                <span class="status-dot" aria-hidden="true"></span>
                <span>{{ $databaseConnected ? 'Web dan database aktif' : 'Web aktif, koneksi database bermasalah' }}</span>
            </div>

            <h1>{{ $appName }}</h1>
            <p class="subtitle">
                Layanan web Laravel sudah berjalan dan siap menerima request API.
            </p>

            <section class="meta-segmented" id="meta-segmented" aria-label="Informasi runtime server">
                <div class="meta-slider" id="meta-slider" aria-hidden="true"></div>
                <button type="button" class="meta-option is-active" data-index="0">
                    <span class="meta-label">Environment</span>
                    <span class="meta-value">{{ $environment }}</span>
                </button>
                <button type="button" class="meta-option" data-index="1">
                    <span class="meta-label">Database</span>
                    <span class="meta-value">{{ $databaseConnected ? 'Terhubung' : 'Gagal' }}</span>
                </button>
                <button type="button" class="meta-option" data-index="2">
                    <span class="meta-label">Laravel</span>
                    <span class="meta-value">v{{ $laravelVersion }}</span>
                </button>
                <button type="button" class="meta-option" data-index="3">
                    <span class="meta-label">PHP</span>
                    <span class="meta-value">v{{ $phpVersion }}</span>
                </button>
            </section>

            <div class="actions">
                <button type="button" class="btn-glass-grey" id="check-health-btn">
                    Uji Koneksi Health Check
                </button>
            </div>

            <div class="probe-result" id="probe-result" role="status" aria-live="polite">
                <span id="probe-text">Belum diuji. Tekan tombol di atas untuk memeriksa endpoint <code>/up</code> secara langsung.</span>
            </div>

            <section class="endpoints" aria-label="Endpoint utama API">
                <h2 class="endpoints-title">Endpoint Utama API</h2>
                <ul class="endpoint-list">
                    <li>
                        <code>POST /api/auth/register</code>
                        <span class="endpoint-desc">Daftar akun baru dan dapatkan token</span>
                    </li>
                    <li>
                        <code>POST /api/auth/login</code>
                        <span class="endpoint-desc">Masuk dan buat token Sanctum</span>
                    </li>
                    <li>
                        <code>GET /api/tasks</code>
                        <span class="endpoint-desc">Daftar task (memerlukan Bearer token)</span>
                    </li>
                </ul>
            </section>

            <p class="draft-note">
                Draf tanpa arahan desain (ENERGY 1 / RHYTHM 1 / MOTION 1).
            </p>
        </div>
    </main>

    <script>
        (function () {
            const card = document.getElementById('glass-card');
            const orb = document.getElementById('cursor-liquid-orb');
            const cardRippleLayer = document.getElementById('card-ripple-layer');
            const segmented = document.getElementById('meta-segmented');
            const slider = document.getElementById('meta-slider');
            const options = Array.from(segmented.querySelectorAll('.meta-option'));
            const button = document.getElementById('check-health-btn');
            const resultBox = document.getElementById('probe-result');
            const resultText = document.getElementById('probe-text');

            let activeOption = options[0];
            let orbTargetX = -120;
            let orbTargetY = -120;
            let orbCurrentX = -120;
            let orbCurrentY = -120;
            let orbVisible = false;
            let rafId = null;

            function positionSlider(targetEl) {
                if (!targetEl) {
                    return;
                }

                const segRect = segmented.getBoundingClientRect();
                const elRect = targetEl.getBoundingClientRect();
                const x = elRect.left - segRect.left - 6;
                const y = elRect.top - segRect.top - 6;

                slider.style.width = elRect.width + 'px';
                slider.style.height = elRect.height + 'px';
                slider.style.transform = 'translate3d(' + x + 'px, ' + y + 'px, 0)';
            }

            options.forEach(function (opt) {
                opt.addEventListener('click', function () {
                    activeOption.classList.remove('is-active');
                    activeOption = opt;
                    activeOption.classList.add('is-active');

                    slider.classList.add('is-sliding');
                    positionSlider(activeOption);
                    setTimeout(function () {
                        slider.classList.remove('is-sliding');
                    }, 460);
                });
            });

            window.addEventListener('resize', function () {
                positionSlider(activeOption);
            });
            positionSlider(activeOption);

            function animateOrb() {
                orbCurrentX += (orbTargetX - orbCurrentX) * 0.22;
                orbCurrentY += (orbTargetY - orbCurrentY) * 0.22;
                const scale = orbVisible ? 1 : 0.72;
                orb.style.transform = 'translate3d(' + (orbCurrentX - 46) + 'px, ' + (orbCurrentY - 46) + 'px, 0) scale(' + scale + ')';

                if (orbVisible || Math.abs(orbTargetX - orbCurrentX) > 0.4 || Math.abs(orbTargetY - orbCurrentY) > 0.4) {
                    rafId = requestAnimationFrame(animateOrb);
                } else {
                    rafId = null;
                }
            }

            card.addEventListener('pointerenter', function (event) {
                const rect = card.getBoundingClientRect();
                orbTargetX = event.clientX - rect.left;
                orbTargetY = event.clientY - rect.top;
                orbCurrentX = orbTargetX;
                orbCurrentY = orbTargetY;
                orbVisible = true;
                orb.classList.add('is-visible');
                if (!rafId) {
                    rafId = requestAnimationFrame(animateOrb);
                }
            });

            card.addEventListener('pointermove', function (event) {
                const rect = card.getBoundingClientRect();
                orbTargetX = event.clientX - rect.left;
                orbTargetY = event.clientY - rect.top;
                if (!orbVisible) {
                    orbVisible = true;
                    orb.classList.add('is-visible');
                }
                if (!rafId) {
                    rafId = requestAnimationFrame(animateOrb);
                }
            });

            card.addEventListener('pointerleave', function () {
                orbVisible = false;
                orb.classList.remove('is-visible');
            });

            function triggerFullCardWaterRipple() {
                cardRippleLayer.innerHTML = '';

                const cardRect = card.getBoundingClientRect();
                const boxRect = resultBox.getBoundingClientRect();
                const originX = (boxRect.left - cardRect.left) + (boxRect.width / 2);
                const originY = (boxRect.top - cardRect.top) + (boxRect.height / 2);

                const drop = document.createElement('span');
                drop.className = 'water-drop';
                drop.style.left = originX + 'px';
                drop.style.top = originY + 'px';
                cardRippleLayer.appendChild(drop);

                ['wave-1', 'wave-2', 'wave-3'].forEach(function (waveClass) {
                    const wave = document.createElement('span');
                    wave.className = 'water-bubble-wave ' + waveClass;
                    wave.style.left = originX + 'px';
                    wave.style.top = originY + 'px';
                    setTimeout(function () {
                        cardRippleLayer.appendChild(wave);
                    }, 280);
                });
            }

            button.addEventListener('click', async function () {
                button.disabled = true;
                resultBox.className = 'probe-result';
                resultText.textContent = 'Sedang memeriksa endpoint /up...';

                const startedAt = performance.now();

                try {
                    const response = await fetch('/up', {
                        headers: { 'Accept': 'text/html,application/json' },
                        cache: 'no-store'
                    });
                    const elapsed = Math.round(performance.now() - startedAt);

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    resultBox.className = 'probe-result is-ok';
                    resultText.textContent = 'Server merespons HTTP ' + response.status + ' dalam ' + elapsed + ' ms.';
                    triggerFullCardWaterRipple();
                } catch (error) {
                    resultBox.className = 'probe-result is-error';
                    resultText.textContent = 'Pemeriksaan gagal (' + error.message + '). Pastikan server Laravel sedang berjalan.';
                    triggerFullCardWaterRipple();
                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>
</body>
</html>
