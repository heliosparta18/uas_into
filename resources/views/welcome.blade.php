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
            --text-primary: #111315;
            --text-secondary: #27272A;
            --glass-bg: linear-gradient(145deg, rgba(255, 255, 255, 0.34) 0%, rgba(255, 255, 255, 0.14) 52%, rgba(255, 255, 255, 0.24) 100%);
            --glass-tile-bg: linear-gradient(145deg, rgba(255, 255, 255, 0.42) 0%, rgba(255, 255, 255, 0.16) 100%);
            --glass-border: rgba(255, 255, 255, 0.62);
            --glass-highlight: inset 0 1.5px 1px rgba(255, 255, 255, 0.88), inset 0 -1px 2px rgba(255, 255, 255, 0.32);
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
                linear-gradient(255deg, rgba(17, 19, 21, 0.24) 0%, rgba(17, 19, 21, 0.08) 55%, rgba(17, 19, 21, 0.02) 100%),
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

        /* Main Liquid Glass Container - truly see-through */
        main {
            position: relative;
            overflow: hidden;
            width: 100%;
            max-width: 560px;
            background: var(--glass-bg);
            backdrop-filter: blur(14px) saturate(165%);
            -webkit-backdrop-filter: blur(14px) saturate(165%);
            border: 1px solid var(--glass-border);
            border-radius: 22px;
            padding: 32px;
            box-shadow:
                var(--glass-highlight),
                0 24px 48px -18px rgba(17, 19, 21, 0.35);
        }

        main::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: radial-gradient(circle at 18% 8%, rgba(255, 255, 255, 0.42), transparent 52%);
            pointer-events: none;
        }

        main > * {
            position: relative;
            z-index: 1;
        }

        .status-line {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--ok-text);
            margin-bottom: 12px;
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
            margin: 0 0 8px;
            font-size: 1.625rem;
            line-height: 1.25;
            font-weight: 700;
            letter-spacing: -0.02em;
            text-shadow: 0 1px 8px rgba(255, 255, 255, 0.45);
        }

        .subtitle {
            margin: 0 0 24px;
            color: var(--text-secondary);
            font-size: 0.975rem;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        /* Small Liquid Glass Tiles with tactile press-expand animation */
        .meta-item {
            position: relative;
            overflow: hidden;
            appearance: none;
            text-align: left;
            font: inherit;
            color: inherit;
            width: 100%;
            cursor: pointer;
            background: var(--glass-tile-bg);
            backdrop-filter: blur(10px) saturate(150%);
            -webkit-backdrop-filter: blur(10px) saturate(150%);
            border: 1px solid rgba(255, 255, 255, 0.65);
            border-radius: 14px;
            padding: 12px 14px;
            box-shadow:
                inset 0 1px 1px rgba(255, 255, 255, 0.85),
                inset 0 -1px 1px rgba(255, 255, 255, 0.25),
                0 6px 16px -8px rgba(17, 19, 21, 0.22);
            transition:
                transform 340ms cubic-bezier(0.22, 1.35, 0.36, 1),
                box-shadow 260ms ease,
                background 260ms ease;
            will-change: transform;
        }

        .meta-item::after {
            content: "";
            position: absolute;
            top: -40%;
            left: -60%;
            width: 60%;
            height: 180%;
            background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, 0.55) 50%, transparent 80%);
            transform: translateX(-100%) rotate(12deg);
            pointer-events: none;
        }

        .meta-item:hover {
            transform: translateY(-2px) scale(1.025);
            box-shadow:
                inset 0 1.5px 1.5px rgba(255, 255, 255, 0.95),
                0 12px 24px -10px rgba(17, 19, 21, 0.28);
        }

        .meta-item:active,
        .meta-item.is-expanding {
            transform: scale(1.06);
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.56) 0%, rgba(255, 255, 255, 0.24) 100%);
            box-shadow:
                inset 0 2px 2px rgba(255, 255, 255, 0.98),
                0 16px 30px -12px rgba(17, 19, 21, 0.32);
        }

        .meta-item.is-expanding::after {
            animation: liquid-sheen 650ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        .meta-label {
            display: block;
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-bottom: 2px;
        }

        .meta-value {
            font-size: 0.9375rem;
            font-weight: 600;
            word-break: break-word;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        /* Grey Liquid Glass Button */
        .btn-glass-grey {
            position: relative;
            overflow: hidden;
            appearance: none;
            border: 1px solid rgba(255, 255, 255, 0.55);
            background: linear-gradient(145deg, rgba(82, 82, 91, 0.72) 0%, rgba(63, 63, 70, 0.56) 100%);
            backdrop-filter: blur(12px) saturate(150%);
            -webkit-backdrop-filter: blur(12px) saturate(150%);
            color: #FFFFFF;
            font: inherit;
            font-size: 0.9375rem;
            font-weight: 600;
            padding: 10px 20px;
            min-height: 44px;
            border-radius: 14px;
            cursor: pointer;
            box-shadow:
                inset 0 1.5px 1px rgba(255, 255, 255, 0.65),
                inset 0 -1px 2px rgba(255, 255, 255, 0.2),
                0 10px 22px -10px rgba(17, 19, 21, 0.45);
            transition:
                transform 320ms cubic-bezier(0.22, 1.35, 0.36, 1),
                background 200ms ease,
                box-shadow 200ms ease;
        }

        .btn-glass-grey:hover {
            background: linear-gradient(145deg, rgba(82, 82, 91, 0.84) 0%, rgba(63, 63, 70, 0.68) 100%);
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
        .meta-item:focus-visible,
        a:focus-visible {
            outline: 2px solid #27272A;
            outline-offset: 2px;
        }

        /* Probe Result Box - Liquid Glass + Water Drop Ripple Animation */
        .probe-result {
            position: relative;
            overflow: hidden;
            background: var(--glass-tile-bg);
            backdrop-filter: blur(12px) saturate(160%);
            -webkit-backdrop-filter: blur(12px) saturate(160%);
            border-radius: 14px;
            padding: 13px 16px;
            font-size: 0.875rem;
            margin-bottom: 24px;
            border: 1px solid rgba(255, 255, 255, 0.62);
            color: var(--text-secondary);
            box-shadow:
                inset 0 1px 1px rgba(255, 255, 255, 0.85),
                0 6px 16px -8px rgba(17, 19, 21, 0.18);
            transition: transform 320ms cubic-bezier(0.22, 1.35, 0.36, 1), border-color 240ms ease;
        }

        .probe-result.is-ok {
            background: linear-gradient(145deg, rgba(240, 253, 244, 0.56) 0%, rgba(220, 252, 231, 0.28) 100%);
            border-color: rgba(134, 239, 172, 0.78);
            color: var(--ok-text);
            font-weight: 500;
        }

        .probe-result.is-error {
            background: linear-gradient(145deg, rgba(254, 242, 242, 0.62) 0%, rgba(254, 226, 226, 0.34) 100%);
            border-color: rgba(252, 165, 165, 0.8);
            color: var(--error-text);
            font-weight: 500;
        }

        .probe-text {
            position: relative;
            z-index: 2;
        }

        .water-ripple-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 1;
            overflow: hidden;
            border-radius: inherit;
        }

        .water-drop {
            position: absolute;
            top: 0;
            left: 50%;
            width: 10px;
            height: 14px;
            border-radius: 50% 50% 50% 50% / 65% 65% 35% 35%;
            background: radial-gradient(circle at 35% 30%, rgba(255, 255, 255, 0.95), rgba(255, 255, 255, 0.32));
            border: 1px solid rgba(255, 255, 255, 0.85);
            transform: translate(-50%, -18px);
            animation: water-drop-fall 380ms cubic-bezier(0.45, 0, 0.85, 0.5) forwards;
        }

        .water-wave {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            border: 1.5px solid rgba(255, 255, 255, 0.9);
            background: radial-gradient(circle, rgba(255, 255, 255, 0.32) 0%, rgba(255, 255, 255, 0.05) 60%, transparent 75%);
            box-shadow: inset 0 0 8px rgba(255, 255, 255, 0.7);
            transform: translate(-50%, -50%) scale(0.2);
            opacity: 0;
            animation: water-ripple-expand 1250ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .water-wave.wave-2 {
            animation-delay: 180ms;
        }

        .water-wave.wave-3 {
            animation-delay: 360ms;
        }

        .probe-result.is-rippling {
            animation: glass-surface-pulse 680ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        @keyframes liquid-sheen {
            0% {
                transform: translateX(-100%) rotate(12deg);
            }
            100% {
                transform: translateX(320%) rotate(12deg);
            }
        }

        @keyframes water-drop-fall {
            0% {
                opacity: 0.95;
                transform: translate(-50%, -14px) scale(0.85);
            }
            75% {
                opacity: 1;
                transform: translate(-50%, 16px) scale(1);
            }
            100% {
                opacity: 0;
                transform: translate(-50%, 22px) scale(1.3, 0.5);
            }
        }

        @keyframes water-ripple-expand {
            0% {
                opacity: 0.85;
                transform: translate(-50%, -50%) scale(0.3);
            }
            100% {
                opacity: 0;
                transform: translate(-50%, -50%) scale(19);
            }
        }

        @keyframes glass-surface-pulse {
            0% {
                transform: scale(1);
            }
            35% {
                transform: scale(1.018);
            }
            100% {
                transform: scale(1);
            }
        }

        .endpoints {
            border-top: 1px solid rgba(255, 255, 255, 0.45);
            padding-top: 20px;
        }

        .endpoints-title {
            margin: 0 0 10px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-primary);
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
            background: rgba(255, 255, 255, 0.48);
            border: 1px solid rgba(255, 255, 255, 0.65);
            border-radius: 6px;
            padding: 2px 7px;
        }

        .endpoint-desc {
            color: var(--text-secondary);
        }

        .draft-note {
            margin: 24px 0 0;
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        @media (max-width: 640px) {
            body {
                justify-content: center;
                background-attachment: scroll;
            }

            main {
                padding: 22px 18px;
            }

            .meta-grid {
                grid-template-columns: 1fr;
            }

            .btn-glass-grey {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main>
        <div class="status-line {{ $databaseConnected ? '' : 'is-error' }}">
            <span class="status-dot" aria-hidden="true"></span>
            <span>{{ $databaseConnected ? 'Web dan database aktif' : 'Web aktif, koneksi database bermasalah' }}</span>
        </div>

        <h1>{{ $appName }}</h1>
        <p class="subtitle">
            Layanan web Laravel sudah berjalan dan siap menerima request API.
        </p>

        <section class="meta-grid" aria-label="Informasi runtime server">
            <button type="button" class="meta-item">
                <span class="meta-label">Environment</span>
                <span class="meta-value">{{ $environment }}</span>
            </button>
            <button type="button" class="meta-item">
                <span class="meta-label">Database</span>
                <span class="meta-value">{{ $databaseConnected ? 'Terhubung' : 'Gagal terhubung' }}</span>
            </button>
            <button type="button" class="meta-item">
                <span class="meta-label">Laravel</span>
                <span class="meta-value">v{{ $laravelVersion }}</span>
            </button>
            <button type="button" class="meta-item">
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
            <div class="water-ripple-layer" id="water-ripple-layer" aria-hidden="true"></div>
            <span class="probe-text" id="probe-text">Belum diuji. Tekan tombol di atas untuk memeriksa endpoint <code>/up</code> secara langsung.</span>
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
    </main>

    <script>
        (function () {
            const button = document.getElementById('check-health-btn');
            const resultBox = document.getElementById('probe-result');
            const resultText = document.getElementById('probe-text');
            const rippleLayer = document.getElementById('water-ripple-layer');
            const tiles = document.querySelectorAll('.meta-item');

            tiles.forEach(function (tile) {
                tile.addEventListener('click', function () {
                    tile.classList.remove('is-expanding');
                    void tile.offsetWidth;
                    tile.classList.add('is-expanding');
                    setTimeout(function () {
                        tile.classList.remove('is-expanding');
                    }, 650);
                });
            });

            function triggerWaterRipple() {
                rippleLayer.innerHTML = '';

                const drop = document.createElement('span');
                drop.className = 'water-drop';
                rippleLayer.appendChild(drop);

                ['wave-1', 'wave-2', 'wave-3'].forEach(function (waveClass) {
                    const wave = document.createElement('span');
                    wave.className = 'water-wave ' + waveClass;
                    setTimeout(function () {
                        rippleLayer.appendChild(wave);
                    }, 280);
                });

                resultBox.classList.remove('is-rippling');
                void resultBox.offsetWidth;
                resultBox.classList.add('is-rippling');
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
                    triggerWaterRipple();
                } catch (error) {
                    resultBox.className = 'probe-result is-error';
                    resultText.textContent = 'Pemeriksaan gagal (' + error.message + '). Pastikan server Laravel sedang berjalan.';
                    triggerWaterRipple();
                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>
</body>
</html>
