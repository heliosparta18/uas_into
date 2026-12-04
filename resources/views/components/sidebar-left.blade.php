<aside id="left-sidebar" class="glass-panel sidebar-left" aria-label="Koleksi dan daftar lagu">
    <div class="sidebar-head">
        <h2 class="section-heading">Koleksi</h2>
        <div style="display:flex;align-items:center;gap:6px;">
            <button type="button" class="mini-btn" id="mobile-import-songs-btn" title="Tambah MP3 dari HP">+ Lagu HP</button>
            <input type="file" id="local-audio-import-input" accept="audio/*" multiple style="display:none;">
            <button type="button" class="mini-btn" id="open-create-playlist-btn">+ Buat Playlist</button>
            <button type="button" class="icon-btn mobile-only-btn" id="mobile-close-left" aria-label="Tutup Koleksi">×</button>
        </div>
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
