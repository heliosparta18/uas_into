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
        <button type="button" class="mini-btn" id="pl-detail-pin-btn" style="display:none;">Pin</button>
        <button type="button" class="mini-btn" id="pl-detail-share-btn" style="display:none;">Bagikan</button>
        <button type="button" class="mini-btn" id="pl-detail-edit-btn" style="display:none;">Edit</button>
        <button type="button" class="mini-btn" id="pl-detail-del-btn" style="display:none;color:#FCA5A5;">Hapus</button>
        <input type="search" class="glass-input" id="pl-filter-input" placeholder="Filter di playlist ini..." style="max-width:210px;margin-left:auto;">
    </div>
    <table class="pl-table">
        <thead>
            <tr><th>#</th><th>Judul &amp; Artis</th><th>Album</th><th>Ditambahkan</th><th>Durasi</th><th></th></tr>
        </thead>
        <tbody id="pl-detail-tbody"></tbody>
    </table>
</section>
