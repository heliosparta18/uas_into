<section class="view-section" id="view-artist-detail" aria-label="Halaman Artis">
    <div class="pl-detail-header">
        <img class="artist-avatar" id="artist-detail-cover" src="" alt="Foto artis" style="margin:0;">
        <div>
            <div class="section-heading" style="margin-bottom:4px;">ARTIS</div>
            <h1 style="margin:0 0 4px;font-size:1.8rem;" id="artist-detail-name">Artis</h1>
            <div id="artist-detail-meta" style="font-size:0.84rem;color:var(--text-secondary);margin-bottom:10px;"></div>
            <div style="display:flex;gap:8px;">
                <button type="button" class="mini-btn is-active" id="artist-play-btn">Putar Lagu Populer</button>
                <button type="button" class="mini-btn" id="artist-follow-btn">Ikuti</button>
            </div>
        </div>
    </div>
    <p id="artist-detail-bio" style="font-size:0.9rem;color:var(--text-secondary);margin:0 0 18px;"></p>
    <h2 class="section-heading" style="margin-bottom:10px;">Lagu Populer</h2>
    <div id="artist-tracks-list" style="display:grid;gap:6px;margin-bottom:20px;"></div>
    <h2 class="section-heading" style="margin-bottom:10px;">Diskografi / Album</h2>
    <div class="home-tracks-grid" id="artist-albums-grid"></div>
</section>
