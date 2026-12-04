<!-- Right-side Queue Drawer -->
<aside class="glass-panel queue-drawer" id="queue-drawer" aria-label="Antrian pemutaran">
    <div class="modal-header" style="margin-bottom:4px;">
        <h2 class="modal-title">Antrian Putar</h2>
        <button type="button" class="mini-btn" id="queue-close-btn">Tutup</button>
    </div>
    <div class="section-heading">Sedang Diputar</div>
    <div id="queue-now-playing"></div>
    <div style="display:flex;gap:6px;margin:6px 0;" id="multi-queue-tabs">
        <button type="button" class="mini-btn is-active" data-queue-slot="0">Antrian 1</button>
        <button type="button" class="mini-btn" data-queue-slot="1">Antrian 2</button>
        <button type="button" class="mini-btn" data-queue-slot="2">Antrian 3</button>
        <button type="button" class="mini-btn" id="add-bookmark-btn" title="Tandai menit ini">+ Bookmark</button>
    </div>
    <div id="queue-bookmarks-list" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px;"></div>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:4px;">
        <span class="section-heading" id="queue-mix-label">Berikutnya di Antrian</span>
        <div style="display:flex;gap:6px;">
            <button type="button" class="mini-btn" id="queue-mix-shuffle-btn">Mix Baru</button>
            <button type="button" class="mini-btn" id="queue-clear-btn">Kosongkan</button>
        </div>
    </div>
    <ul class="queue-list" id="queue-drawer-list"></ul>
</aside>

<!-- Context Menu -->
<div class="context-menu" id="track-context-menu" role="menu" aria-label="Menu aksi lagu">
    <button type="button" class="context-item" data-action="queue">Tambahkan ke Antrian</button>
    <button type="button" class="context-item" data-action="play-next">Putar Berikutnya (Play Next)</button>
    <button type="button" class="context-item" data-action="like">Simpan / Hapus dari Liked Songs</button>
    <div class="context-submenu-wrap" id="ctx-add-playlist-wrap">
        <button type="button" class="context-item" id="ctx-add-playlist-trigger" style="width:100%;display:flex;justify-content:space-between;align-items:center;">
            <span>Tambah ke Playlist</span>
            <span>&#9656;</span>
        </button>
        <div class="context-submenu" id="ctx-playlist-submenu"></div>
    </div>
    <button type="button" class="context-item" data-action="edit">Edit Metadata &amp; Lirik .LRC</button>
    <button type="button" class="context-item" data-action="artist">Buka Halaman Artis</button>
    <button type="button" class="context-item" data-action="album">Buka Album</button>
</div>

<!-- Dynamic Modal (Playlist CRUD, Edit Song) -->
<div class="glass-modal-backdrop" id="dynamic-modal-backdrop" role="dialog" aria-modal="true">
    <div class="glass-panel glass-modal">
        <div class="modal-header">
            <h2 class="modal-title" id="dynamic-modal-title">Detail</h2>
            <button type="button" class="mini-btn modal-close-trigger">Tutup</button>
        </div>
        <div class="modal-body" id="dynamic-modal-body"></div>
    </div>
</div>

<!-- DYSA Sound Lab: Vibe, 10-Band EQ, & Ambient Mixer Modal -->
<div class="glass-modal-backdrop" id="eq-modal-backdrop" role="dialog" aria-modal="true">
    <div class="glass-panel glass-modal">
        <div class="modal-header">
            <h2 class="modal-title">DYSA Sound Lab &amp; Audio Engine</h2>
            <button type="button" class="mini-btn modal-close-trigger">Tutup</button>
        </div>
        <div class="modal-body">
            <div class="soundlab-tabs" role="tablist">
                <button type="button" class="soundlab-tab is-active" data-soundlab-tab="vibe">Vibe &amp; Speed</button>
                <button type="button" class="soundlab-tab" data-soundlab-tab="eq">10-Band EQ</button>
                <button type="button" class="soundlab-tab" data-soundlab-tab="ambient">Ambient &amp; Karaoke</button>
            </div>

            <!-- Tab 1: Vibe & Speed -->
            <div class="soundlab-pane is-active" data-soundlab-pane="vibe">
                <div class="vibe-grid" id="vibe-presets-grid">
                    <button type="button" class="vibe-card is-active" data-vibe="normal">
                        <div class="vibe-card-title">Normal</div>
                        <div class="vibe-card-sub">1.00x · Studio Flat</div>
                    </button>
                    <button type="button" class="vibe-card" data-vibe="slowed">
                        <div class="vibe-card-title">Slowed + Reverb</div>
                        <div class="vibe-card-sub">0.85x · Deep Pitch &amp; Hall</div>
                    </button>
                    <button type="button" class="vibe-card" data-vibe="nightcore">
                        <div class="vibe-card-title">Sped Up / Nightcore</div>
                        <div class="vibe-card-sub">1.22x · High Energy</div>
                    </button>
                    <button type="button" class="vibe-card" data-vibe="8d">
                        <div class="vibe-card-title">8D Spatial Audio</div>
                        <div class="vibe-card-sub">Auto-Panning 360°</div>
                    </button>
                    <button type="button" class="vibe-card" data-vibe="karaoke">
                        <div class="vibe-card-title">Karaoke Mode</div>
                        <div class="vibe-card-sub">Vocal Cut Attenuation</div>
                    </button>
                </div>

                <div style="display:grid;gap:8px;border-top:1px solid rgba(255,255,255,.12);padding-top:10px;">
                    <div style="display:flex;justify-content:space-between;"><span>Reverb Mix (Dry/Wet)</span><span id="reverb-wet-val">0%</span></div>
                    <input type="range" id="reverb-wet-range" class="glass-range" min="0" max="0.85" step="0.05" value="0">
                    <div style="display:flex;justify-content:space-between;"><span>Room Size</span><span id="reverb-room-val">2.4s</span></div>
                    <input type="range" id="reverb-room-range" class="glass-range" min="0.8" max="4.5" step="0.2" value="2.4">
                    <div style="display:flex;justify-content:space-between;"><span>Crossfade (0-12 dtk)</span><span id="crossfade-val">3 dtk</span></div>
                    <input type="range" id="crossfade-range" class="glass-range" min="0" max="12" step="1" value="3">
                    <div style="display:flex;justify-content:space-between;"><span>Playback Speed</span><span id="speed-val">1.00x</span></div>
                    <input type="range" id="speed-range" class="glass-range" min="0.5" max="1.5" step="0.05" value="1">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span>Sleep Timer</span>
                        <select id="sleep-select" class="sort-select">
                            <option value="off">Mati</option><option value="15">15 menit</option><option value="30">30 menit</option>
                            <option value="45">45 menit</option><option value="60">1 jam</option><option value="end">Akhir lagu ini</option>
                            <option value="tracks:2">Setelah 2 lagu</option><option value="tracks:5">Setelah 5 lagu</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Tab 2: 10-Band EQ -->
            <div class="soundlab-pane" data-soundlab-pane="eq">
                <div class="eq-preset-pills" id="eq-preset-pills" role="group" aria-label="Preset EQ Cepat">
                    <button type="button" class="mobile-pill-btn is-active" data-eq-preset="Flat">Flat</button>
                    <button type="button" class="mobile-pill-btn" data-eq-preset="Bass Boost">Bass Boost</button>
                    <button type="button" class="mobile-pill-btn" data-eq-preset="Vocal Booster">Vocal Clarity</button>
                    <button type="button" class="mobile-pill-btn" data-eq-preset="Acoustic">Acoustic</button>
                    <button type="button" class="mobile-pill-btn" data-eq-preset="Electronic">Club</button>
                    <button type="button" class="mobile-pill-btn" data-eq-preset="Late Night">Late Night</button>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                    <label for="eq-preset-select">Preset EQ:</label>
                    <select id="eq-preset-select" class="sort-select">
                        <option>Flat</option><option>Bass Boost</option><option>Vocal Booster</option>
                        <option>Pop</option><option>Rock</option><option>Electronic</option>
                        <option>R&amp;B</option><option>Acoustic</option><option>Late Night</option>
                    </select>
                </div>
                <div class="eq-grid" id="eq-bands-grid"></div>
            </div>

            <!-- Tab 3: Ambient & Karaoke -->
            <div class="soundlab-pane" data-soundlab-pane="ambient">
                <div style="display:grid;gap:10px;">
                    <div style="display:flex;justify-content:space-between;"><span>Hujan Deras (Rain Ambience)</span><span id="ambient-rain-val">0%</span></div>
                    <input type="range" id="ambient-rain-range" class="glass-range" min="0" max="0.5" step="0.02" value="0">
                    <div style="display:flex;justify-content:space-between;"><span>Vinyl Crackle (Piringan Hitam)</span><span id="ambient-vinyl-val">0%</span></div>
                    <input type="range" id="ambient-vinyl-range" class="glass-range" min="0" max="0.4" step="0.02" value="0">
                    <div style="display:flex;justify-content:space-between;"><span>Lo-Fi Warm Hum</span><span id="ambient-lofi-val">0%</span></div>
                    <input type="range" id="ambient-lofi-range" class="glass-range" min="0" max="0.35" step="0.02" value="0">
                </div>
                <p style="font-size:11.5px;color:var(--text-muted);line-height:1.45;">
                    Ambient layer disintesis langsung secara prosedural via Web Audio API tanpa membutuhkan file audio tambahan.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Share Lyrics Quote Card Modal -->
<div class="glass-modal-backdrop" id="quote-modal-backdrop" role="dialog" aria-modal="true">
    <div class="glass-panel glass-modal">
        <div class="modal-header">
            <h2 class="modal-title">Bagikan Kutipan Lirik</h2>
            <button type="button" class="mini-btn modal-close-trigger">Tutup</button>
        </div>
        <div class="modal-body">
            <canvas id="quote-canvas" width="800" height="450" class="quote-canvas-preview"></canvas>
            <div class="form-field">
                <label class="form-label" for="quote-line-select">Pilih Baris Lirik:</label>
                <select id="quote-line-select" class="sort-select"></select>
            </div>
            <button type="button" class="btn-primary-mono" id="quote-download-btn" style="justify-content:center;">Unduh Kartu PNG</button>
        </div>
    </div>
</div>

<!-- Auth Modal (Login / Register / Demo) -->
<div class="glass-modal-backdrop" id="auth-modal-backdrop" role="dialog" aria-modal="true">
    <div class="glass-panel glass-modal" style="max-width:420px;">
        <div class="modal-header">
            <h2 class="modal-title">Akun DYSA</h2>
            <button type="button" class="mini-btn modal-close-trigger">Tutup</button>
        </div>
        <div class="modal-body">
            <div class="soundlab-tabs" role="tablist">
                <button type="button" class="soundlab-tab is-active" data-auth-tab="login">Masuk</button>
                <button type="button" class="soundlab-tab" data-auth-tab="register">Daftar Baru</button>
            </div>

            <form id="auth-login-form" class="soundlab-pane is-active" data-auth-pane="login">
                <input type="email" name="email" class="glass-input" placeholder="Email..." required>
                <input type="password" name="password" class="glass-input" placeholder="Password..." required>
                <button type="submit" class="btn-primary-mono" style="justify-content:center;">Masuk ke Akun</button>
            </form>

            <form id="auth-register-form" class="soundlab-pane" data-auth-pane="register">
                <input type="text" name="name" class="glass-input" placeholder="Nama lengkap..." required>
                <input type="email" name="email" class="glass-input" placeholder="Email..." required>
                <input type="password" name="password" class="glass-input" placeholder="Password (min. 6 karakter)..." required minlength="6">
                <button type="submit" class="btn-primary-mono" style="justify-content:center;">Buat Akun</button>
            </form>

            <div style="border-top:1px solid rgba(255,255,255,.12);padding-top:10px;display:flex;flex-direction:column;gap:8px;">
                <button type="button" class="btn-secondary-mono" id="demo-login-btn" style="justify-content:center;">Masuk sebagai Akun Demo</button>
            </div>
        </div>
    </div>
</div>

<!-- Upload Local Audio Modal -->
<div class="glass-modal-backdrop" id="upload-modal-backdrop" role="dialog" aria-modal="true">
    <div class="glass-panel glass-modal">
        <div class="modal-header">
            <h2 class="modal-title">Upload Lagu Lokal</h2>
            <button type="button" class="mini-btn modal-close-trigger">Tutup</button>
        </div>
        <form id="upload-song-form" class="modal-body">
            <input type="file" name="audio" accept=".mp3,.flac,.wav,.ogg,.m4a" required style="font-size:0.82rem;">
            <input type="text" name="title" class="glass-input" placeholder="Judul lagu (opsional, otomatis jika kosong)">
            <input type="text" name="artist_name" class="glass-input" placeholder="Nama artis (opsional)">
            <input type="text" name="album_name" class="glass-input" placeholder="Nama album (opsional)">
            <button type="submit" class="mini-btn is-active" style="justify-content:center;min-height:36px;">Upload &amp; Auto-Fetch Metadata</button>
        </form>
    </div>
</div>
