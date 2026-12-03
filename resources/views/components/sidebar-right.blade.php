<aside id="right-sidebar" class="glass-panel sidebar-right" aria-label="Now Playing Sidebar">
    <div class="sidebar-head">
        <button type="button" class="icon-btn mobile-only-btn" id="mobile-close-right" aria-label="Tutup Panel Kanan">×</button>
        <h2 class="section-heading">Sedang Diputar</h2>
        <button type="button" class="mini-btn" id="cinema-btn" title="Mode Lirik Penuh">Cinema</button>
    </div>

    <div class="right-subcard hide-on-lyrics">
        <img class="right-cover" id="right-cover" src="" alt="Cover lagu aktif">
        <div style="font-weight:700;font-size:0.95rem;" id="right-title">-</div>
        <div style="font-size:0.78rem;color:var(--text-secondary);" id="right-artist">-</div>
    </div>

    <div class="right-subcard hide-on-lyrics">
        <div class="section-heading" style="margin-bottom:6px;">Preview Lirik</div>
        <div id="right-lyrics-preview" style="font-size:0.84rem;">Memuat...</div>
    </div>

    <div class="right-subcard artist-spotlight-card">
        <div class="section-heading" style="margin-bottom:6px;">Tentang Artis</div>
        <div class="artist-card-hero">
            <img id="right-artist-photo" src="" alt="Foto artis">
            <div class="artist-card-overlay">
                <div class="artist-card-name" id="right-artist-name">-</div>
                <div class="artist-card-listeners" id="right-artist-listeners">-</div>
            </div>
        </div>
        <div class="artist-tag-row" id="right-artist-tags"></div>
        <div id="right-artist-bio" style="font-size:0.78rem;line-height:1.45;color:var(--text-secondary);">-</div>
        <button type="button" class="mini-btn" id="right-open-artist-btn" style="justify-content:center;width:100%;">Lihat Profil Artis</button>
    </div>

    <div class="right-subcard">
        <div class="section-heading" style="margin-bottom:6px;">Berikutnya</div>
        <div id="right-next-queue" style="font-size:0.8rem;">-</div>
    </div>
</aside>
