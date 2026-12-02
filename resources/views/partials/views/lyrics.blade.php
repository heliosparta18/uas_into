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
        </div>
    </div>
</section>
