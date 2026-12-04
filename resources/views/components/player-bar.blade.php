<footer class="glass-panel player-bar" aria-label="Kontrol pemutar musik">
    <div class="player-now">
        <img class="player-cover" id="player-cover" src="" alt="Cover lagu aktif" title="Buka Now Playing">
        <div class="player-now-meta">
            <div class="player-now-title" id="player-title">Merry Christmas, Please Don't Call</div>
            <button type="button" class="artist-link" id="player-artist-btn">Bleachers</button>
        </div>
        <button type="button" class="icon-btn" id="like-btn" aria-label="Sukai lagu" title="Like (L)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </button>
        <button type="button" class="icon-btn mobile-only-btn" id="mobile-queue-btn" aria-label="Antrian" title="Antrian &amp; Mix">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></svg>
        </button>
    </div>

    <div class="player-center">
        <div class="player-buttons">
            <button type="button" class="icon-btn" id="shuffle-btn" aria-label="Acak urutan lagu" title="Shuffle (S)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>
                <span class="active-dot"></span>
            </button>
            <button type="button" class="icon-btn" id="prev-btn" aria-label="Lagu sebelumnya" title="Sebelumnya">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><polygon points="19 20 9 12 19 4 19 20"/><rect x="5" y="4" width="2.5" height="16" rx="1"/></svg>
            </button>
            <button type="button" class="play-circle-btn" id="play-btn" aria-label="Putar atau jeda" title="Play / Pause (Space)"></button>
            <button type="button" class="icon-btn" id="next-btn" aria-label="Lagu berikutnya" title="Berikutnya">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 4 15 12 5 20 5 4"/><rect x="16.5" y="4" width="2.5" height="16" rx="1"/></svg>
            </button>
            <button type="button" class="icon-btn" id="repeat-btn" aria-label="Ulangi lagu" title="Repeat (R)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                <span class="repeat-badge" id="repeat-badge" style="display:none;">1</span>
                <span class="active-dot"></span>
            </button>
        </div>
        <div class="progress-row">
            <span id="current-time">0:00</span>
            <input type="range" class="glass-range" id="progress-range" min="0" max="100" value="0" step="0.1" aria-label="Posisi lagu">
            <span id="duration-time">0:00</span>
        </div>
    </div>

    <div class="player-right">
        <canvas class="visualizer-canvas" id="visualizer-canvas" width="64" height="24" aria-hidden="true"></canvas>
        <button type="button" class="icon-btn" id="lyrics-nav-btn" aria-label="Lirik" title="Now Playing &amp; Lirik">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
        </button>
        <button type="button" class="icon-btn" id="eq-open-btn" aria-label="Equalizer" title="Equalizer &amp; Audio (E)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/></svg>
        </button>
        <button type="button" class="icon-btn" id="queue-open-btn" aria-label="Antrian" title="Antrian (Q)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></svg>
            <span class="queue-badge" id="queue-count-badge">0</span>
        </button>
        <button type="button" class="icon-btn" id="right-toggle-btn" aria-label="Panel Kanan" title="Toggle Panel Kanan">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
        </button>
        <button type="button" class="icon-btn" id="pip-btn" aria-label="Mini Player PiP" title="Mini Player Picture-in-Picture">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><rect x="12" y="11" width="8" height="6" rx="1"/></svg>
        </button>
        <button type="button" class="icon-btn" id="mute-btn" aria-label="Mute atau unmute audio" title="Mute (M)"></button>
        <input type="range" class="glass-range" id="volume-range" min="0" max="1" value="0.9" step="0.01" style="max-width: 72px;" aria-label="Volume">
        <span class="vol-label" id="volume-label">90%</span>
    </div>
</footer>
