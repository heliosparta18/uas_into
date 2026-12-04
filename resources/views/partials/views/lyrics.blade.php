<section class="view-section is-active" id="view-now-playing" aria-label="Lagu sedang diputar dan lirik">
    <div class="now-playing-grid">
        <div class="hero-cover-wrap">
            <img class="hero-cover" id="hero-cover" src="" alt="Cover lagu">
            <div>
                <h1 class="hero-title" id="hero-title">Merry Christmas, Please Don't Call</h1>
                <button type="button" class="artist-link" id="hero-artist-btn" style="font-size:0.92rem;margin-top:2px;">Bleachers</button>
            </div>
        </div>
        <div class="lyrics-column">
            <div class="lyrics-toolbar">
                <div class="offset-pill" title="Sesuaikan sinkronisasi lirik (.lrc)">
                    <span>Sync Offset</span>
                    <button type="button" class="offset-btn" id="lyric-offset-dec" aria-label="Kurangi offset 0.1 detik">-</button>
                    <span id="lyric-offset-val" style="min-width:44px;text-align:center;font-variant-numeric:tabular-nums;">0.0s</span>
                    <button type="button" class="offset-btn" id="lyric-offset-inc" aria-label="Tambah offset 0.1 detik">+</button>
                </div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button type="button" class="mini-btn" id="lyric-source-btn" title="Pilih versi lirik alternatif">Ganti Sumber Lirik</button>
                    <button type="button" class="mini-btn" id="share-quote-btn" title="Buat Kartu Kutipan Lirik">Share Quote</button>
                </div>
            </div>
            <div class="lyrics-stage" id="lyrics-stage" aria-live="polite">
                <div class="lyrics-track" id="lyrics-track"></div>
            </div>
            <div class="np-mobile-controls" id="np-mobile-controls">
                <div class="np-seek-row">
                    <span id="np-cur-time">0:00</span>
                    <input type="range" class="glass-range" id="np-seek-range" min="0" max="100" value="0" step="0.1" aria-label="Posisi lagu">
                    <span id="np-dur-time">0:00</span>
                </div>
                <div class="np-btn-row">
                    <button type="button" class="icon-btn" id="np-shuffle-btn" aria-label="Shuffle">S</button>
                    <button type="button" class="icon-btn" id="np-prev-btn" aria-label="Sebelumnya">&laquo;</button>
                    <button type="button" class="play-circle-btn" id="np-play-btn" aria-label="Putar atau jeda"></button>
                    <button type="button" class="icon-btn" id="np-next-btn" aria-label="Berikutnya">&raquo;</button>
                    <button type="button" class="icon-btn" id="np-repeat-btn" aria-label="Repeat">R</button>
                    <button type="button" class="mini-btn" id="np-lyrics-toggle">Fokus Lirik</button>
                </div>
            </div>
        </div>
    </div>
</section>
