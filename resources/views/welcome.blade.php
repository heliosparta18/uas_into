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
            --surface: rgba(250, 250, 250, 0.92);
            --surface-solid: #FFFFFF;
            --text-primary: #111315;
            --text-secondary: #4B5563;
            --border-subtle: #D4D4D8;
            --accent: #991B1B;
            --accent-hover: #7F1D1D;
            --ok-text: #166534;
            --ok-bg: #F0FDF4;
            --ok-border: #BBF7D0;
            --error-text: #991B1B;
            --error-bg: #FEF2F2;
            --error-border: #FECACA;
        }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--text-primary);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.6;
            background-color: #C9CED2;
            background-image:
                linear-gradient(255deg, rgba(17, 19, 21, 0.36) 0%, rgba(17, 19, 21, 0.14) 52%, rgba(17, 19, 21, 0.04) 100%),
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

        main {
            width: 100%;
            max-width: 560px;
            background-color: var(--surface);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 10px;
            padding: 32px;
            box-shadow: 0 18px 40px -18px rgba(17, 19, 21, 0.35);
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

        .meta-item {
            background-color: var(--surface-solid);
            border: 1px solid var(--border-subtle);
            border-radius: 6px;
            padding: 12px 14px;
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

        .btn-primary {
            appearance: none;
            border: 1px solid var(--accent);
            background-color: var(--accent);
            color: #FFFFFF;
            font: inherit;
            font-size: 0.9375rem;
            font-weight: 600;
            padding: 10px 18px;
            min-height: 44px;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 120ms ease;
        }

        .btn-primary:hover {
            background-color: var(--accent-hover);
        }

        .btn-primary:disabled {
            opacity: 0.65;
            cursor: wait;
        }

        .btn-primary:focus-visible,
        a:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .probe-result {
            background-color: var(--surface-solid);
            border-radius: 6px;
            padding: 12px 14px;
            font-size: 0.875rem;
            margin-bottom: 24px;
            border: 1px solid var(--border-subtle);
            color: var(--text-secondary);
        }

        .probe-result.is-ok {
            background-color: var(--ok-bg);
            border-color: var(--ok-border);
            color: var(--ok-text);
        }

        .probe-result.is-error {
            background-color: var(--error-bg);
            border-color: var(--error-border);
            color: var(--error-text);
        }

        .endpoints {
            border-top: 1px solid var(--border-subtle);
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
            background-color: var(--surface-solid);
            border: 1px solid var(--border-subtle);
            border-radius: 4px;
            padding: 2px 6px;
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

            .btn-primary {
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
            <div class="meta-item">
                <span class="meta-label">Environment</span>
                <span class="meta-value">{{ $environment }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Database</span>
                <span class="meta-value">{{ $databaseConnected ? 'Terhubung' : 'Gagal terhubung' }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">Laravel</span>
                <span class="meta-value">v{{ $laravelVersion }}</span>
            </div>
            <div class="meta-item">
                <span class="meta-label">PHP</span>
                <span class="meta-value">v{{ $phpVersion }}</span>
            </div>
        </section>

        <div class="actions">
            <button type="button" class="btn-primary" id="check-health-btn">
                Uji Koneksi Health Check
            </button>
        </div>

        <div class="probe-result" id="probe-result" role="status" aria-live="polite">
            Belum diuji. Tekan tombol di atas untuk memeriksa endpoint <code>/up</code> secara langsung.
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

            button.addEventListener('click', async function () {
                button.disabled = true;
                resultBox.className = 'probe-result';
                resultBox.textContent = 'Sedang memeriksa endpoint /up...';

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
                    resultBox.textContent = 'Server merespons HTTP ' + response.status + ' dalam ' + elapsed + ' ms.';
                } catch (error) {
                    resultBox.className = 'probe-result is-error';
                    resultBox.textContent = 'Pemeriksaan gagal (' + error.message + '). Pastikan server Laravel sedang berjalan.';
                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>
</body>
</html>
