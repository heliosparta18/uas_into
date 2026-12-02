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

<!-- Context Menu -->
<div class="context-menu" id="track-context-menu" role="menu" aria-label="Menu aksi lagu">
    <button type="button" class="context-item" data-action="queue">Tambahkan ke Antrian</button>
    <button type="button" class="context-item" data-action="play-next">Putar Berikutnya (Play Next)</button>
    <button type="button" class="context-item" data-action="like">Simpan / Hapus dari Liked Songs</button>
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

<!-- 10-Band Equalizer & Audio Settings Modal -->
<div class="glass-modal-backdrop" id="eq-modal-backdrop" role="dialog" aria-modal="true">
    <div class="glass-panel glass-modal">
        <div class="modal-header">
            <h2 class="modal-title">10-Band Equalizer &amp; Audio Engine</h2>
            <button type="button" class="mini-btn modal-close-trigger">Tutup</button>
        </div>
        <div class="modal-body">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <label for="eq-preset-select">Preset EQ:</label>
                <select id="eq-preset-select" class="sort-select">
                    <option>Flat</option><option>Bass Boost</option><option>Vocal Booster</option>
                    <option>Pop</option><option>Rock</option><option>Electronic</option>
                    <option>R&amp;B</option><option>Acoustic</option><option>Late Night</option>
                </select>
            </div>
            <div class="eq-grid" id="eq-bands-grid"></div>
            <div style="display:grid;gap:8px;border-top:1px solid rgba(255,255,255,.16);padding-top:10px;">
                <div style="display:flex;justify-content:space-between;"><span>Crossfade (0-12 dtk)</span><span id="crossfade-val">3 dtk</span></div>
                <input type="range" id="crossfade-range" class="glass-range" min="0" max="12" step="1" value="3">
                <div style="display:flex;justify-content:space-between;"><span>Playback Speed</span><span id="speed-val">1.00x</span></div>
                <input type="range" id="speed-range" class="glass-range" min="0.5" max="1.5" step="0.05" value="1">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span>Sleep Timer</span>
                    <select id="sleep-select" class="sort-select">
                        <option value="off">Mati</option><option value="15">15 menit</option><option value="30">30 menit</option>
                        <option value="45">45 menit</option><option value="60">1 jam</option><option value="end">Akhir lagu ini</option>
                    </select>
                </div>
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
