(function () {
    const boot = window.__DYSA_BOOT__ || {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const songs = boot.songs || [];
    const artistsList = boot.artists || [];
    let playlists = boot.playlists || [];
    let likedIds = boot.likedSongIds || [];
    let histories = boot.histories || [];
    let stats = boot.stats || { total_minutes: 0, total_plays: 0, top_songs: [], top_artists: [] };
    let userProfile = boot.user || { name: 'DYSA Listener', bio: '', accent_theme: '#22C55E', audio_settings: {} };

    /* Dual-Deck Audio Engine + Web Audio 10-Band EQ + Analyser */
    const deckA = document.getElementById('dysa-deck-a');
    const deckB = document.getElementById('dysa-deck-b');
    let activeDeck = deckA;
    let standbyDeck = deckB;
    let audioCtx = null;
    let masterGain = null;
    let gainA = null;
    let gainB = null;
    let analyser = null;
    let eqFilters = [];
    const EQ_FREQS = [32, 64, 125, 250, 500, 1000, 2000, 4000, 8000, 16000];
    const EQ_PRESETS = {
        'Flat': [0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
        'Bass Boost': [6, 5, 4, 2, 0, 0, 0, 0, 0, 0],
        'Vocal Booster': [-2, -2, -1, 1, 3, 4, 4, 3, 1, 0],
        'Pop': [-1, 2, 4, 4, 2, 0, -1, -1, 1, 2],
        'Rock': [4, 3, 1, -1, -1, 1, 3, 4, 4, 3],
        'Electronic': [5, 4, 1, 0, -2, 1, 2, 4, 5, 5],
        'R&B': [3, 5, 3, 1, -1, 0, 2, 2, 3, 3],
        'Acoustic': [2, 2, 1, 0, 1, 2, 3, 3, 2, 1],
        'Late Night': [3, 2, 0, -1, 0, 2, 2, 1, 0, -1],
    };

    let currentEqGains = [...EQ_PRESETS['Flat']];
    let crossfadeSec = Number(userProfile.audio_settings?.crossfade ?? 3);
    let playbackSpeed = Number(userProfile.audio_settings?.speed ?? 1.0);
    let preservePitch = userProfile.audio_settings?.preserve_pitch !== false;
    let sleepTimerId = null;
    let sleepMode = 'off';
    let crossfadeTriggered = false;
    let preloadedNextIdx = null;

    let currentSongIdx = 0;
    let queue = songs.length > 2 ? [1, 2] : [];
    let shuffleOn = false;
    let repeatMode = 'off';
    let lastVolume = 0.9;
    let isMuted = false;
    let activePlaylistId = 'all';
    let activeAlbumFilter = null;
    let activeArtistName = songs[0]?.artist_name || 'Bleachers';
    let activeMainView = 'now-playing';
    let sidebarFilter = 'all';
    let sidebarSort = 'recent';
    let rightSidebarOpen = true;
    let cinemaMode = false;
    let viewHistory = [{ view: 'now-playing', pl: 'all', artist: activeArtistName, album: null }];
    let historyPos = 0;
    let trackRowEls = [];
    let lyricEls = [];
    let lastLyricIdx = -1;
    let contextSongIdx = 0;
    let searchDebounce = null;
    let playRecordedForCurrent = false;

    const PLAY_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 3 20 12 6 21 6 3"/></svg>';
    const PAUSE_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>';
    const SOUND_HIGH_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>';
    const SOUND_LOW_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>';
    const SOUND_MUTE_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>';

    function makeFallbackCover(label, bgHex) {
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="320" viewBox="0 0 320 320"><rect width="320" height="320" fill="' + (bgHex || '#1F2937') + '"/><circle cx="160" cy="140" r="62" fill="rgba(255,255,255,0.14)"/><circle cx="160" cy="140" r="16" fill="' + (bgHex || '#1F2937') + '"/><text x="160" y="256" text-anchor="middle" fill="#FFFFFF" font-family="system-ui,sans-serif" font-size="20" font-weight="700">' + String(label || 'DYSA').slice(0, 14) + '</text></svg>';
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    }

    function bindImg(imgEl, song) {
        if (!imgEl || !song) { return; }
        const fallback = makeFallbackCover(song.artist_name || song.title, '#1F2937');
        imgEl.onerror = function () { this.onerror = null; this.src = fallback; };
        imgEl.src = song.cover_url || fallback;
    }

    function showToast(msg) {
        const el = document.getElementById('toast-msg');
        if (!el) { return; }
        el.textContent = msg;
        el.classList.add('is-visible');
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.classList.remove('is-visible'); }, 2400);
    }

    async function apiRequest(url, method, body, isFormData) {
        const headers = { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' };
        if (!isFormData) { headers['Content-Type'] = 'application/json'; }
        const res = await fetch(url, {
            method: method,
            headers: headers,
            body: body ? (isFormData ? body : JSON.stringify(body)) : undefined,
        });
        const data = await res.json().catch(function () { return {}; });
        if (!res.ok) { throw new Error(data.message || 'Permintaan gagal'); }
        return data;
    }

    function initWebAudio() {
        if (audioCtx) {
            if (audioCtx.state === 'suspended') { audioCtx.resume().catch(function () {}); }
            return;
        }
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) { return; }
        audioCtx = new Ctx();
        const srcA = audioCtx.createMediaElementSource(deckA);
        const srcB = audioCtx.createMediaElementSource(deckB);
        gainA = audioCtx.createGain();
        gainB = audioCtx.createGain();
        masterGain = audioCtx.createGain();
        analyser = audioCtx.createAnalyser();
        analyser.fftSize = 64;

        srcA.connect(gainA);
        srcB.connect(gainB);

        let chain = audioCtx.createGain();
        gainA.connect(chain);
        gainB.connect(chain);

        eqFilters = EQ_FREQS.map(function (freq, i) {
            const filter = audioCtx.createBiquadFilter();
            filter.type = i === 0 ? 'lowshelf' : (i === EQ_FREQS.length - 1 ? 'highshelf' : 'peaking');
            filter.frequency.value = freq;
            filter.Q.value = 1.1;
            filter.gain.value = currentEqGains[i];
            chain.connect(filter);
            chain = filter;
            return filter;
        });

        chain.connect(masterGain);
        masterGain.connect(analyser);
        analyser.connect(audioCtx.destination);
        applyVolumeToDecks();
        startVisualizerLoop();
    }

    function applyVolumeToDecks() {
        const linear = isMuted ? 0 : Math.pow(lastVolume, 1.6);
        if (masterGain && audioCtx) {
            masterGain.gain.setTargetAtTime(linear, audioCtx.currentTime, 0.02);
        } else {
            activeDeck.volume = linear;
        }
        const uiVol = isMuted ? 0 : lastVolume;
        document.getElementById('volume-range').value = String(uiVol);
        document.getElementById('volume-label').textContent = Math.round(uiVol * 100) + '%';
        document.getElementById('mute-btn').innerHTML = (isMuted || uiVol === 0) ? SOUND_MUTE_SVG : (uiVol < 0.5 ? SOUND_LOW_SVG : SOUND_HIGH_SVG);
    }

    function startVisualizerLoop() {
        const canvas = document.getElementById('visualizer-canvas');
        if (!canvas || !analyser) { return; }
        const ctx = canvas.getContext('2d');
        const data = new Uint8Array(analyser.frequencyBinCount);
        function draw() {
            requestAnimationFrame(draw);
            analyser.getByteFrequencyData(data);
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const bars = 12;
            const barW = canvas.width / bars;
            for (let i = 0; i < bars; i++) {
                const v = data[i] / 255;
                const h = Math.max(2, v * canvas.height);
                ctx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#22C55E';
                ctx.fillRect(i * barW + 1, canvas.height - h, barW - 2, h);
            }
        }
        draw();
    }

    function parseLrc(lrcText) {
        if (!lrcText) { return [[0, 'Lirik belum tersedia. Klik ... untuk mengambil otomatis atau edit lirik.']]; }
        const lines = lrcText.split(/\r?\n/);
        const parsed = [];
        const re = /\[(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\]\s*(.*)/;
        lines.forEach(function (line) {
            const m = line.match(re);
            if (m) {
                const sec = Number(m[1]) * 60 + Number(m[2]) + (m[3] ? Number('0.' + m[3]) : 0);
                if (m[4].trim()) { parsed.push([sec, m[4].trim()]); }
            } else if (line.trim()) {
                parsed.push([parsed.length * 4, line.trim()]);
            }
        });
        return parsed.length > 0 ? parsed.sort(function (a, b) { return a[0] - b[0]; }) : [[0, '♪ Instrumental ♪']];
    }

    function formatTime(s) {
        if (!Number.isFinite(s) || s < 0) { return '0:00'; }
        const m = Math.floor(s / 60), sec = Math.floor(s % 60);
        return m + ':' + (sec < 10 ? '0' : '') + sec;
    }

    function getNextSongIdx(fromEnded) {
        if (fromEnded && repeatMode === 'one') { return currentSongIdx; }
        if (queue.length > 0) { return queue[0]; }
        if (shuffleOn && songs.length > 1) {
            let r = currentSongIdx;
            while (r === currentSongIdx) { r = Math.floor(Math.random() * songs.length); }
            return r;
        }
        const nextIdx = (currentSongIdx + 1) % songs.length;
        if (fromEnded && repeatMode === 'off' && nextIdx === 0) { return null; }
        return nextIdx;
    }

    function loadSong(idx, shouldPlay, useCrossfade) {
        if (!songs[idx]) { return; }
        currentSongIdx = idx;
        playRecordedForCurrent = false;
        crossfadeTriggered = false;
        preloadedNextIdx = null;
        const song = songs[idx];

        if (useCrossfade && crossfadeSec > 0 && gainA && gainB && audioCtx) {
            const incoming = standbyDeck;
            const outgoing = activeDeck;
            const inGain = incoming === deckA ? gainA : gainB;
            const outGain = outgoing === deckA ? gainA : gainB;
            incoming.src = song.file_url;
            incoming.playbackRate = playbackSpeed;
            incoming.preservesPitch = preservePitch;
            inGain.gain.setValueAtTime(0.01, audioCtx.currentTime);
            incoming.play().catch(function () {});
            inGain.gain.linearRampToValueAtTime(1, audioCtx.currentTime + crossfadeSec);
            outGain.gain.linearRampToValueAtTime(0.001, audioCtx.currentTime + crossfadeSec);
            setTimeout(function () { outgoing.pause(); outgoing.currentTime = 0; outGain.gain.value = 1; }, crossfadeSec * 1000);
            activeDeck = incoming;
            standbyDeck = outgoing;
        } else {
            standbyDeck.pause();
            activeDeck.src = song.file_url;
            activeDeck.playbackRate = playbackSpeed;
            activeDeck.preservesPitch = preservePitch;
            if (shouldPlay) {
                initWebAudio();
                activeDeck.play().catch(function () {});
            }
        }

        bindImg(document.getElementById('hero-cover'), song);
        document.getElementById('hero-title').textContent = song.title;
        document.getElementById('hero-artist-btn').textContent = song.artist_name;
        bindImg(document.getElementById('player-cover'), song);
        document.getElementById('player-title').textContent = song.title;
        document.getElementById('player-artist-btn').textContent = song.artist_name;
        document.getElementById('duration-time').textContent = formatTime(song.duration);
        document.getElementById('current-time').textContent = '0:00';
        document.getElementById('progress-range').value = 0;

        renderLyrics(song.lrc_lyrics);
        updateLyrics(0);
        syncLikeUi();
        renderTrackList();
        renderRightSidebar();
        renderQueueDrawer();
        syncMediaSession(song);
    }

    function playNext(fromEnded, withCrossfade) {
        if (fromEnded && sleepMode === 'end') {
            sleepMode = 'off';
            activeDeck.pause();
            showToast('Sleep Timer selesai.');
            return;
        }
        if (fromEnded && repeatMode === 'one') {
            activeDeck.currentTime = 0;
            activeDeck.play().catch(function () {});
            return;
        }
        let nextIdx = null;
        if (queue.length > 0) {
            nextIdx = queue.shift();
        } else {
            nextIdx = getNextSongIdx(fromEnded);
        }
        if (nextIdx === null) { return; }
        loadSong(nextIdx, true, withCrossfade);
    }

    function handlePrev() {
        if (activeDeck.currentTime > 3) { activeDeck.currentTime = 0; return; }
        loadSong((currentSongIdx - 1 + songs.length) % songs.length, true, false);
    }

    function syncMediaSession(song) {
        if (!('mediaSession' in navigator)) { return; }
        navigator.mediaSession.metadata = new MediaMetadata({
            title: song.title, artist: song.artist_name, album: song.album_name || 'DYSA',
            artwork: [{ src: song.cover_url || makeFallbackCover(song.artist_name), sizes: '320x320', type: 'image/png' }]
        });
        navigator.mediaSession.setActionHandler('play', function () { initWebAudio(); activeDeck.play().catch(function () {}); });
        navigator.mediaSession.setActionHandler('pause', function () { activeDeck.pause(); });
        navigator.mediaSession.setActionHandler('previoustrack', handlePrev);
        navigator.mediaSession.setActionHandler('nexttrack', function () { playNext(false, false); });
        navigator.mediaSession.setActionHandler('seekbackward', function () { activeDeck.currentTime = Math.max(0, activeDeck.currentTime - 5); });
        navigator.mediaSession.setActionHandler('seekforward', function () { activeDeck.currentTime = Math.min(activeDeck.duration || 999, activeDeck.currentTime + 5); });
    }

    function renderLyrics(lrcText) {
        const trackEl = document.getElementById('lyrics-track');
        trackEl.innerHTML = '';
        lyricEls = [];
        lastLyricIdx = -1;
        const parsed = parseLrc(lrcText);
        parsed.forEach(function (entry) {
            const div = document.createElement('div');
            div.className = 'lyric-line';
            div.dataset.sec = String(entry[0]);
            div.textContent = entry[1];
            div.title = 'Lompat ke ' + formatTime(entry[0]);
            div.addEventListener('click', function () {
                initWebAudio();
                activeDeck.currentTime = entry[0];
                if (activeDeck.paused) { activeDeck.play().catch(function () {}); }
                updateLyrics(entry[0]);
            });
            trackEl.appendChild(div);
            lyricEls.push(div);
        });
    }

    function updateLyrics(timeSec) {
        if (lyricEls.length === 0) { return; }
        let idx = 0;
        for (let i = 0; i < lyricEls.length; i++) {
            if (timeSec >= Number(lyricEls[i].dataset.sec)) { idx = i; } else { break; }
        }
        if (idx === lastLyricIdx) { return; }
        if (lastLyricIdx >= 0 && lyricEls[lastLyricIdx]) { lyricEls[lastLyricIdx].classList.remove('is-active'); }
        lastLyricIdx = idx;
        const el = lyricEls[idx];
        if (el) {
            el.classList.add('is-active');
            const stage = document.getElementById('lyrics-stage');
            stage.scrollTo({ top: Math.max(0, el.offsetTop - stage.clientHeight / 2 + el.clientHeight / 2), behavior: 'smooth' });
        }
        const preview = document.getElementById('right-lyrics-preview');
        if (preview) {
            preview.innerHTML = '<div style="font-weight:700;color:#FFF;">' + (el?.textContent || '') + '</div><div style="font-size:0.78rem;color:var(--text-muted);margin-top:4px;">' + (lyricEls[idx + 1]?.textContent || '') + '</div>';
        }
    }

    function syncLikeUi() {
        document.getElementById('liked-count').textContent = likedIds.length + ' lagu';
        const song = songs[currentSongIdx];
        const liked = song && likedIds.includes(song.id);
        const btn = document.getElementById('like-btn');
        btn.classList.toggle('is-active', !!liked);
        btn.querySelector('svg').setAttribute('fill', liked ? 'currentColor' : 'none');
    }

    async function toggleLike(idx) {
        const song = songs[idx];
        if (!song) { return; }
        const wasLiked = likedIds.includes(song.id);
        likedIds = wasLiked ? likedIds.filter(function (id) { return id !== song.id; }) : likedIds.concat(song.id);
        syncLikeUi();
        renderTrackList();
        try {
            await apiRequest('/dysa/songs/' + song.id + '/like', 'POST');
            showToast(wasLiked ? 'Dihapus dari Liked Songs' : 'Disimpan ke Liked Songs');
        } catch (e) { showToast(e.message); }
    }

    function navigateTo(view, opts, pushHistory) {
        if (opts && opts.pl !== undefined) { activePlaylistId = opts.pl; }
        if (opts && opts.artist !== undefined) { activeArtistName = opts.artist; }
        if (opts && opts.album !== undefined) { activeAlbumFilter = opts.album; } else if (view !== 'playlist-detail') { activeAlbumFilter = null; }

        if (pushHistory !== false) {
            viewHistory = viewHistory.slice(0, historyPos + 1);
            viewHistory.push({ view: view, pl: activePlaylistId, artist: activeArtistName, album: activeAlbumFilter });
            historyPos = viewHistory.length - 1;
        }
        document.getElementById('nav-back-btn').disabled = historyPos <= 0;
        document.getElementById('nav-fwd-btn').disabled = historyPos >= viewHistory.length - 1;

        activeMainView = view;
        ['now-playing', 'home', 'search', 'playlist-detail', 'artist-detail', 'profile'].forEach(function (v) {
            document.getElementById('view-' + v).classList.toggle('is-active', v === view);
        });
        document.getElementById('home-nav-btn').classList.toggle('is-active', view === 'home');
        document.getElementById('lyrics-nav-btn').classList.toggle('is-active', view === 'now-playing');

        if (view === 'home') { renderHomeView(); }
        if (view === 'search') { renderSearchView(); }
        if (view === 'playlist-detail') { renderPlaylistDetailView(); }
        if (view === 'artist-detail') { renderArtistDetailView(); }
        if (view === 'profile') { renderProfileView(); }
    }

    function getVisibleSongIndices() {
        let indices = songs.map(function (_, i) { return i; });
        if (activeAlbumFilter) {
            indices = indices.filter(function (i) { return songs[i].album_name === activeAlbumFilter; });
        } else if (activePlaylistId === 'liked') {
            indices = indices.filter(function (i) { return likedIds.includes(songs[i].id); });
        } else if (activePlaylistId !== 'all') {
            const pl = playlists.find(function (p) { return p.id === activePlaylistId; });
            indices = pl ? pl.song_ids.map(function (sid) { return songs.findIndex(function (s) { return s.id === sid; }); }).filter(function (i) { return i >= 0; }) : [];
        }
        if (sidebarSort === 'az') {
            indices.sort(function (a, b) { return songs[a].title.localeCompare(songs[b].title); });
        }
        return indices;
    }

    function renderPlaylistChips() {
        const seg = document.getElementById('view-segmented');
        const slider = document.getElementById('view-slider');
        seg.querySelectorAll('.view-tab-wrap').forEach(function (el) { el.remove(); });
        let activeWrap = null;

        const allWrap = document.createElement('span'); allWrap.className = 'view-tab-wrap';
        const allBtn = document.createElement('button'); allBtn.type = 'button'; allBtn.className = 'view-tab'; allBtn.textContent = 'Semua Lagu';
        allBtn.onclick = function () { activePlaylistId = 'all'; activeAlbumFilter = null; renderPlaylistChips(); renderTrackList(); };
        allWrap.appendChild(allBtn); seg.appendChild(allWrap);
        if (activePlaylistId === 'all') { activeWrap = allWrap; }

        playlists.forEach(function (pl) {
            const wrap = document.createElement('span'); wrap.className = 'view-tab-wrap';
            const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'view-tab';
            btn.textContent = (pl.pinned_order ? '★ ' : '') + pl.name + ' (' + pl.song_ids.length + ')';
            btn.onclick = function () { activePlaylistId = pl.id; renderPlaylistChips(); renderTrackList(); navigateTo('playlist-detail', { pl: pl.id, album: null }); };
            wrap.appendChild(btn); seg.appendChild(wrap);
            if (activePlaylistId === pl.id) { activeWrap = wrap; }
        });

        document.getElementById('back-to-all-btn').style.display = activePlaylistId === 'all' ? 'none' : 'inline-flex';
        requestAnimationFrame(function () {
            if (!activeWrap) { return; }
            slider.style.width = activeWrap.offsetWidth + 'px';
            slider.style.height = activeWrap.offsetHeight + 'px';
            slider.style.transform = 'translate3d(' + activeWrap.offsetLeft + 'px, 0, 0)';
        });
    }

    function renderTrackList() {
        const box = document.getElementById('playlist-box');
        box.querySelectorAll('.track-row, .empty-msg').forEach(function (el) { el.remove(); });
        trackRowEls = [];

        if (sidebarFilter === 'artists') {
            artistsList.forEach(function (a) {
                const row = document.createElement('div'); row.className = 'track-row';
                row.innerHTML = '<img class="track-cover-thumb" style="border-radius:9999px;" src="' + (a.avatar_url || makeFallbackCover(a.name)) + '" alt=""><button type="button" class="track-play-area"><div class="track-row-title">' + a.name + '</div><div style="font-size:0.72rem;color:var(--text-secondary);">' + (a.genre || 'Artis') + '</div></button><span class="track-row-dur">Artis</span>';
                row.onclick = function () { navigateTo('artist-detail', { artist: a.name }); };
                box.appendChild(row);
            });
            return;
        }

        const visible = getVisibleSongIndices();
        if (visible.length === 0) {
            const p = document.createElement('p'); p.className = 'empty-msg'; p.style.cssText = 'font-size:0.8rem;color:var(--text-secondary);margin:6px 0;'; p.textContent = 'Belum ada lagu.'; box.appendChild(p);
            return;
        }

        visible.forEach(function (idx) {
            const s = songs[idx], isPlaying = idx === currentSongIdx;
            const row = document.createElement('div'); row.className = 'track-row'; row.dataset.songIdx = String(idx);
            row.innerHTML =
                '<img class="track-cover-thumb" alt="">' +
                '<div style="min-width:0;"><button type="button" class="track-play-area" style="width:100%;"><div class="track-row-title' + (isPlaying ? ' is-playing' : '') + '">' + s.title + '</div></button><button type="button" class="artist-link">' + s.artist_name + '</button></div>' +
                '<div class="track-right-meta">' + (isPlaying ? '<span class="eq-bars' + (activeDeck.paused ? ' is-paused' : '') + '"><span></span><span></span><span></span></span>' : '<span class="track-row-dur">' + formatTime(s.duration) + '</span>') + '<button type="button" class="more-btn">...</button></div>';
            bindImg(row.querySelector('img'), s);
            row.querySelector('img').onclick = function () { loadSong(idx, true, false); };
            row.querySelector('.track-play-area').onclick = function () { loadSong(idx, true, false); };
            row.querySelector('.artist-link').onclick = function () { navigateTo('artist-detail', { artist: s.artist_name }); };
            row.querySelector('.more-btn').onclick = function (e) { e.stopPropagation(); const r = e.target.getBoundingClientRect(); openContextMenu(r.left, r.bottom + 4, idx); };
            row.oncontextmenu = function (e) { e.preventDefault(); openContextMenu(e.clientX, e.clientY, idx); };
            box.appendChild(row); trackRowEls.push(row);
        });

        const activeRow = trackRowEls.find(function (el) { return Number(el.dataset.songIdx) === currentSongIdx; });
        const slider = document.getElementById('playlist-slider');
        if (activeRow) {
            slider.style.opacity = '1'; slider.style.height = activeRow.offsetHeight + 'px'; slider.style.transform = 'translate3d(0,' + activeRow.offsetTop + 'px,0)';
        } else { slider.style.opacity = '0'; }
    }

    function renderRightSidebar() {
        const s = songs[currentSongIdx];
        if (!s) { return; }
        bindImg(document.getElementById('right-cover'), s);
        document.getElementById('right-title').textContent = s.title;
        document.getElementById('right-artist').textContent = s.artist_name;
        const a = artistsList.find(function (x) { return x.name === s.artist_name; });
        document.getElementById('right-artist-bio').textContent = a?.bio || 'Informasi artis.';
        const nextIdx = getNextSongIdx(false);
        const nextEl = document.getElementById('right-next-queue');
        if (nextIdx !== null && songs[nextIdx]) {
            nextEl.innerHTML = '<strong>' + songs[nextIdx].title + '</strong><div style="font-size:0.74rem;color:var(--text-secondary);">' + songs[nextIdx].artist_name + '</div>';
        } else {
            nextEl.textContent = 'Akhir daftar putar.';
        }
    }

    function renderHomeView() {
        const h = new Date().getHours();
        document.getElementById('home-greeting').textContent = h < 12 ? 'Selamat Pagi di DYSA' : (h < 18 ? 'Selamat Sore di DYSA' : 'Selamat Malam di DYSA');
        const qg = document.getElementById('home-quick-grid'); qg.innerHTML = '';
        [{ id: 'all', label: 'Semua Lagu (' + songs.length + ')' }, { id: 'liked', label: 'Liked Songs (' + likedIds.length + ')' }]
            .concat(playlists.map(function (p) { return { id: p.id, label: p.name + ' (' + p.song_ids.length + ')' }; }))
            .slice(0, 6)
            .forEach(function (item) {
                const c = document.createElement('button'); c.type = 'button'; c.className = 'home-quick-card';
                c.innerHTML = '<strong>' + item.label + '</strong><span style="font-size:0.74rem;color:var(--accent);">Buka</span>';
                c.onclick = function () { activePlaylistId = item.id; navigateTo('playlist-detail', { pl: item.id, album: null }); };
                qg.appendChild(c);
            });

        const tg = document.getElementById('home-tracks-grid'); tg.innerHTML = '';
        songs.forEach(function (s, idx) {
            const c = document.createElement('div'); c.className = 'home-track-card';
            c.innerHTML = '<img class="home-card-cover" alt=""><button type="button" class="home-play-fab">' + PLAY_SVG + '</button><div class="track-row-title">' + s.title + '</div><div style="font-size:0.74rem;color:var(--text-secondary);">' + s.artist_name + '</div>';
            bindImg(c.querySelector('img'), s);
            c.onclick = function () { loadSong(idx, true, false); navigateTo('now-playing'); };
            c.oncontextmenu = function (e) { e.preventDefault(); openContextMenu(e.clientX, e.clientY, idx); };
            tg.appendChild(c);
        });
    }

    async function renderSearchView() {
        const q = document.getElementById('search-input').value.trim();
        const container = document.getElementById('search-results-container');
        if (!q) { container.innerHTML = '<p style="color:var(--text-secondary);">Ketik judul lagu, artis, atau album.</p>'; return; }
        try {
            const res = await fetch('/dysa/search?q=' + encodeURIComponent(q));
            const data = await res.json();
            container.innerHTML = '';
            if (data.songs.length === 0 && data.artists.length === 0 && data.playlists.length === 0) {
                container.innerHTML = '<p style="color:var(--text-secondary);">Tidak ada hasil untuk "' + q + '".</p>'; return;
            }
            if (data.songs.length > 0) {
                const first = data.songs[0];
                const idx = songs.findIndex(function (x) { return x.id === first.id; });
                const topGrid = document.createElement('div'); topGrid.className = 'search-top-grid';
                const topCard = document.createElement('div'); topCard.className = 'top-result-card';
                topCard.innerHTML = '<div class="section-heading" style="margin-bottom:8px;">Top Result</div><img class="track-cover-thumb" style="width:82px;height:82px;border-radius:12px;margin-bottom:8px;" alt=""><div style="font-size:1.2rem;font-weight:800;">' + first.title + '</div><div style="font-size:0.82rem;color:var(--text-secondary);">' + first.artist_name + '</div>';
                bindImg(topCard.querySelector('img'), idx >= 0 ? songs[idx] : first);
                topCard.onclick = function () { if (idx >= 0) { loadSong(idx, true, false); navigateTo('now-playing'); } };

                const listBox = document.createElement('div'); listBox.innerHTML = '<div class="section-heading" style="margin-bottom:8px;">Songs</div>';
                data.songs.slice(0, 5).forEach(function (item) {
                    const sIdx = songs.findIndex(function (x) { return x.id === item.id; });
                    const r = document.createElement('div'); r.className = 'queue-item'; r.style.marginBottom = '6px'; r.style.cursor = 'pointer';
                    r.innerHTML = '<div><strong>' + item.title + '</strong><div style="font-size:0.74rem;color:var(--text-secondary);">' + item.artist_name + '</div></div><span>' + formatTime(item.duration) + '</span>';
                    r.onclick = function () { if (sIdx >= 0) { loadSong(sIdx, true, false); } };
                    listBox.appendChild(r);
                });
                topGrid.appendChild(topCard); topGrid.appendChild(listBox); container.appendChild(topGrid);
            }
        } catch (e) { container.innerHTML = '<p>Gagal memuat pencarian.</p>'; }
    }

    function renderPlaylistDetailView() {
        const filterQ = (document.getElementById('pl-filter-input').value || '').trim().toLowerCase();
        let visible = getVisibleSongIndices();
        if (filterQ) { visible = visible.filter(function (i) { return songs[i].title.toLowerCase().includes(filterQ) || songs[i].artist_name.toLowerCase().includes(filterQ); }); }

        const pl = playlists.find(function (p) { return p.id === activePlaylistId; });
        const isCustom = !activeAlbumFilter && pl;
        document.getElementById('pl-detail-type').textContent = activeAlbumFilter ? 'ALBUM' : 'PLAYLIST';
        document.getElementById('pl-detail-title').textContent = activeAlbumFilter || (activePlaylistId === 'liked' ? 'Liked Songs' : (pl ? pl.name : 'Semua Lagu'));
        document.getElementById('pl-detail-desc').textContent = isCustom ? (pl.description || 'Koleksi playlist DYSA.') : '';
        ['pl-detail-pin-btn', 'pl-detail-share-btn', 'pl-detail-edit-btn', 'pl-detail-del-btn'].forEach(function (id) {
            document.getElementById(id).style.display = isCustom ? 'inline-flex' : 'none';
        });
        if (isCustom) {
            document.getElementById('pl-detail-pin-btn').textContent = pl.pinned_order ? 'Unpin' : 'Pin';
        }

        const totalSec = visible.reduce(function (sum, i) { return sum + songs[i].duration; }, 0);
        document.getElementById('pl-detail-meta').textContent = visible.length + ' lagu, ' + Math.floor(totalSec / 60) + ' mnt ' + (totalSec % 60) + ' dtk';
        const coverEl = document.getElementById('pl-detail-cover');
        if (isCustom && pl.cover_url) { coverEl.src = pl.cover_url; } else if (songs[visible[0] ?? 0]) { bindImg(coverEl, songs[visible[0] ?? 0]); }

        const tbody = document.getElementById('pl-detail-tbody'); tbody.innerHTML = '';
        visible.forEach(function (idx, num) {
            const s = songs[idx], liked = likedIds.includes(s.id);
            const tr = document.createElement('tr');
            if (isCustom) { tr.draggable = true; tr.dataset.songId = String(s.id); }
            tr.innerHTML = '<td>' + (num + 1) + '</td><td><div style="display:flex;align-items:center;gap:10px;"><img class="track-cover-thumb" style="width:36px;height:36px;" alt=""><div><strong>' + (s.is_explicit ? '<span class="explicit-badge">E</span>' : '') + s.title + '</strong><div style="font-size:0.74rem;color:var(--text-secondary);">' + s.artist_name + '</div></div></div></td><td>' + s.album_name + '</td><td>' + (pl?.added_dates?.[s.id] || '2026-12-02') + '</td><td>' + (liked ? '♥ ' : '') + formatTime(s.duration) + '</td><td><button type="button" class="more-btn">...</button></td>';
            bindImg(tr.querySelector('img'), s);
            tr.onclick = function (e) { if (e.target.classList.contains('more-btn')) { const r = e.target.getBoundingClientRect(); openContextMenu(r.left, r.bottom + 4, idx); return; } loadSong(idx, true, false); };
            tbody.appendChild(tr);
        });

        document.getElementById('pl-detail-play-btn').onclick = function () { if (visible.length > 0) { loadSong(visible[0], true, false); } };
        document.getElementById('pl-detail-shuffle-btn').onclick = function () { if (visible.length > 0) { shuffleOn = true; document.getElementById('shuffle-btn').classList.add('is-active'); loadSong(visible[Math.floor(Math.random() * visible.length)], true, false); } };
        document.getElementById('pl-detail-pin-btn').onclick = async function () {
            if (!pl) { return; }
            try { const d = await apiRequest('/dysa/playlists/' + pl.id, 'PUT', { toggle_pin: true }); Object.assign(pl, d.playlist); renderPlaylistChips(); renderPlaylistDetailView(); } catch (e) { showToast(e.message); }
        };
        document.getElementById('pl-detail-share-btn').onclick = function () {
            if (!pl) { return; }
            const url = window.location.origin + '/playlist/' + pl.share_token;
            navigator.clipboard?.writeText(url);
            showToast('Link playlist disalin!');
        };
        document.getElementById('pl-detail-edit-btn').onclick = function () { if (pl) { showPlaylistModal(pl); } };
        document.getElementById('pl-detail-del-btn').onclick = async function () {
            if (!pl) { return; }
            await apiRequest('/dysa/playlists/' + pl.id, 'DELETE');
            playlists = playlists.filter(function (x) { return x.id !== pl.id; });
            activePlaylistId = 'all'; renderPlaylistChips(); renderTrackList(); navigateTo('home');
            showToast('Playlist dihapus.');
        };
    }

    function renderArtistDetailView() {
        const a = artistsList.find(function (x) { return x.name === activeArtistName; }) || { name: activeArtistName, origin: '-', genre: '-', bio: '-', monthly_listeners: 0, is_followed: false };
        document.getElementById('artist-detail-cover').src = a.avatar_url || makeFallbackCover(a.name);
        document.getElementById('artist-detail-name').textContent = a.name;
        document.getElementById('artist-detail-meta').textContent = (a.origin || '-') + ' | ' + (a.genre || '-') + ' | ' + Number(a.monthly_listeners || 0).toLocaleString('id-ID') + ' pendengar/bln';
        document.getElementById('artist-detail-bio').textContent = a.bio || '';
        const followBtn = document.getElementById('artist-follow-btn');
        followBtn.textContent = a.is_followed ? 'Mengikuti' : 'Ikuti';
        followBtn.onclick = async function () {
            if (!a.id) { return; }
            const d = await apiRequest('/dysa/artists/' + a.id + '/follow', 'POST');
            a.is_followed = d.is_followed;
            followBtn.textContent = a.is_followed ? 'Mengikuti' : 'Ikuti';
        };

        const aSongs = songs.map(function (s, i) { return { s: s, i: i }; }).filter(function (x) { return x.s.artist_name === a.name; });
        const list = document.getElementById('artist-tracks-list'); list.innerHTML = '';
        aSongs.forEach(function (x, n) {
            const r = document.createElement('div'); r.className = 'queue-item'; r.style.cursor = 'pointer';
            r.innerHTML = '<div style="display:flex;align-items:center;gap:10px;"><span>' + (n + 1) + '</span><img class="track-cover-thumb" style="width:34px;height:34px;" alt=""><strong>' + x.s.title + '</strong></div><span>' + formatTime(x.s.duration) + '</span>';
            bindImg(r.querySelector('img'), x.s);
            r.onclick = function () { loadSong(x.i, true, false); };
            list.appendChild(r);
        });
        document.getElementById('artist-play-btn').onclick = function () { if (aSongs.length > 0) { loadSong(aSongs[0].i, true, false); } };

        const ag = document.getElementById('artist-albums-grid'); ag.innerHTML = '';
        const seen = {};
        aSongs.forEach(function (x) {
            if (seen[x.s.album_name]) { return; } seen[x.s.album_name] = true;
            const c = document.createElement('div'); c.className = 'home-track-card';
            c.innerHTML = '<img class="home-card-cover" alt=""><div class="track-row-title">' + x.s.album_name + '</div><div style="font-size:0.74rem;color:var(--text-secondary);">' + (x.s.release_year || '') + '</div>';
            bindImg(c.querySelector('img'), x.s);
            c.onclick = function () { navigateTo('playlist-detail', { album: x.s.album_name }); };
            ag.appendChild(c);
        });
    }

    function renderProfileView() {
        document.getElementById('profile-name-input').value = userProfile.name || '';
        document.getElementById('profile-bio-input').value = userProfile.bio || '';
        document.getElementById('stat-minutes').textContent = (stats.total_minutes || 0) + ' mnt';
        document.getElementById('stat-plays').textContent = String(stats.total_plays || 0);
        document.getElementById('stat-likes').textContent = String(likedIds.length);
        const hEl = document.getElementById('profile-history-list'); hEl.innerHTML = '';
        (histories || []).slice(0, 10).forEach(function (h) {
            const li = document.createElement('li'); li.className = 'queue-item';
            li.innerHTML = '<span><strong>' + (h.title || '-') + '</strong> - ' + (h.artist_name || '-') + '</span><span style="font-size:0.74rem;color:var(--text-muted);">' + h.played_at + '</span>';
            hEl.appendChild(li);
        });
    }

    function renderQueueDrawer() {
        document.getElementById('queue-open-btn').textContent = 'Antrian (' + queue.length + ')';
        const nowEl = document.getElementById('queue-now-playing');
        const s = songs[currentSongIdx];
        if (s) {
            nowEl.innerHTML = '<div class="queue-item"><div><strong>' + s.title + '</strong><div style="font-size:0.74rem;color:var(--text-secondary);">' + s.artist_name + '</div></div><span style="font-size:0.72rem;color:var(--accent);font-weight:700;">Playing</span></div>';
        }
        const ul = document.getElementById('queue-drawer-list'); ul.innerHTML = '';
        if (queue.length === 0) { ul.innerHTML = '<li style="font-size:0.8rem;color:var(--text-secondary);">Antrian kosong.</li>'; return; }
        queue.forEach(function (idx, qPos) {
            const item = songs[idx];
            const li = document.createElement('li'); li.className = 'queue-item';
            li.innerHTML = '<div style="min-width:0;"><div style="font-weight:700;font-size:0.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + (qPos + 1) + '. ' + item.title + '</div><div style="font-size:0.72rem;color:var(--text-secondary);">' + item.artist_name + '</div></div>' +
                '<div style="display:flex;gap:4px;"><button type="button" class="mini-btn" data-up="' + qPos + '">&uarr;</button><button type="button" class="mini-btn" data-play="' + qPos + '">Putar</button><button type="button" class="chip-del" data-del="' + qPos + '">x</button></div>';
            ul.appendChild(li);
        });
        ul.onclick = function (e) {
            const up = e.target.getAttribute('data-up'), p = e.target.getAttribute('data-play'), d = e.target.getAttribute('data-del');
            if (up !== null && Number(up) > 0) { const i = Number(up); [queue[i - 1], queue[i]] = [queue[i], queue[i - 1]]; renderQueueDrawer(); }
            else if (p !== null) { const idx = queue.splice(Number(p), 1)[0]; renderQueueDrawer(); loadSong(idx, true, false); }
            else if (d !== null) { queue.splice(Number(d), 1); renderQueueDrawer(); }
        };
    }

    function openModal(id) { document.getElementById(id)?.classList.add('is-open'); }
    function closeAllModals() { document.querySelectorAll('.glass-modal-backdrop').forEach(function (m) { m.classList.remove('is-open'); }); }
    function openContextMenu(x, y, idx) {
        contextSongIdx = idx;
        const menu = document.getElementById('track-context-menu');
        menu.classList.add('is-open');
        menu.style.left = Math.max(12, Math.min(x, window.innerWidth - menu.offsetWidth - 12)) + 'px';
        menu.style.top = Math.max(12, Math.min(y, window.innerHeight - menu.offsetHeight - 12)) + 'px';
    }
    function closeContextMenu() { document.getElementById('track-context-menu').classList.remove('is-open'); }

    function showPlaylistModal(editPl) {
        const body = document.getElementById('dynamic-modal-body');
        document.getElementById('dynamic-modal-title').textContent = editPl ? 'Edit Playlist' : 'Buat Playlist Baru';
        body.innerHTML =
            '<form id="pl-form" style="display:grid;gap:10px;">' +
            '<input type="text" class="glass-input" id="pl-name" placeholder="Nama playlist..." value="' + (editPl ? editPl.name : '') + '" required>' +
            '<input type="text" class="glass-input" id="pl-desc" placeholder="Deskripsi..." value="' + (editPl ? (editPl.description || '') : '') + '">' +
            (editPl ? '' : '<div style="font-size:0.78rem;font-weight:700;">Pilih Lagu:</div><div id="pl-song-checks" style="display:grid;gap:6px;max-height:170px;overflow-y:auto;"></div>') +
            '<button type="submit" class="mini-btn is-active" style="justify-content:center;min-height:36px;">Simpan Playlist</button>' +
            '</form>';
        if (!editPl) {
            const box = body.querySelector('#pl-song-checks');
            songs.forEach(function (s) {
                const l = document.createElement('label'); l.className = 'rec-check-row';
                l.innerHTML = '<span><strong>' + s.title + '</strong> - ' + s.artist_name + '</span><input type="checkbox" value="' + s.id + '" checked>';
                box.appendChild(l);
            });
        }
        body.querySelector('#pl-form').onsubmit = async function (e) {
            e.preventDefault();
            const name = body.querySelector('#pl-name').value.trim(), desc = body.querySelector('#pl-desc').value.trim();
            if (editPl) {
                const d = await apiRequest('/dysa/playlists/' + editPl.id, 'PUT', { name: name, description: desc });
                Object.assign(editPl, d.playlist);
                renderPlaylistChips(); renderPlaylistDetailView(); closeAllModals(); showToast('Playlist diperbarui.');
                return;
            }
            const songIds = Array.from(body.querySelectorAll('input[type="checkbox"]:checked')).map(function (c) { return Number(c.value); });
            const d = await apiRequest('/dysa/playlists', 'POST', { name: name, description: desc, song_ids: songIds });
            playlists.unshift(d.playlist);
            activePlaylistId = d.playlist.id;
            renderPlaylistChips(); renderTrackList(); navigateTo('playlist-detail', { pl: d.playlist.id }); closeAllModals();
            showToast('Playlist dibuat.');
        };
        openModal('dynamic-modal-backdrop');
    }

    function showEditSongModal(idx) {
        const s = songs[idx];
        const body = document.getElementById('dynamic-modal-body');
        document.getElementById('dynamic-modal-title').textContent = 'Edit Lagu & Lirik .LRC';
        body.innerHTML =
            '<form id="edit-song-form" style="display:grid;gap:8px;">' +
            '<input type="text" class="glass-input" id="es-title" value="' + s.title + '" required>' +
            '<input type="text" class="glass-input" id="es-artist" value="' + s.artist_name + '" required>' +
            '<input type="text" class="glass-input" id="es-cover" placeholder="Cover URL (opsional)" value="' + (s.cover_url || '') + '">' +
            '<textarea class="glass-input" id="es-lrc" rows="6" style="border-radius:14px;padding:10px;" placeholder="[00:12.00] Lirik...">' + (s.lrc_lyrics || '') + '</textarea>' +
            '<div style="display:flex;gap:8px;"><button type="button" class="mini-btn" id="es-fetch-btn">Auto-Fetch Cover &amp; Lirik</button><button type="submit" class="mini-btn is-active" style="margin-left:auto;">Simpan</button></div>' +
            '</form>';
        body.querySelector('#es-fetch-btn').onclick = async function () {
            showToast('Mengambil metadata...');
            const d = await apiRequest('/dysa/songs/' + s.id + '/fetch-metadata', 'POST');
            Object.assign(s, d.song);
            body.querySelector('#es-cover').value = s.cover_url || '';
            body.querySelector('#es-lrc').value = s.lrc_lyrics || '';
            if (idx === currentSongIdx) { loadSong(idx, !activeDeck.paused, false); }
            showToast('Metadata diperbarui.');
        };
        body.querySelector('#edit-song-form').onsubmit = async function (e) {
            e.preventDefault();
            const d = await apiRequest('/dysa/songs/' + s.id, 'PUT', {
                title: body.querySelector('#es-title').value,
                artist_name: body.querySelector('#es-artist').value,
                cover_url: body.querySelector('#es-cover').value || null,
                lrc_lyrics: body.querySelector('#es-lrc').value,
            });
            Object.assign(s, d.song);
            if (idx === currentSongIdx) { loadSong(idx, !activeDeck.paused, false); }
            renderTrackList(); closeAllModals(); showToast('Lagu disimpan.');
        };
        openModal('dynamic-modal-backdrop');
    }

    function initEqualizerModal() {
        const grid = document.getElementById('eq-bands-grid');
        grid.innerHTML = '';
        EQ_FREQS.forEach(function (freq, i) {
            const div = document.createElement('div'); div.className = 'eq-band';
            const label = freq >= 1000 ? (freq / 1000) + 'k' : String(freq);
            div.innerHTML = '<input type="range" class="eq-slider" min="-12" max="12" step="0.5" value="' + currentEqGains[i] + '" data-band="' + i + '"><span>' + label + '</span>';
            div.querySelector('input').oninput = function () {
                initWebAudio();
                const g = parseFloat(this.value);
                currentEqGains[i] = g;
                if (eqFilters[i]) { eqFilters[i].gain.value = g; }
            };
            grid.appendChild(div);
        });
        document.getElementById('eq-preset-select').onchange = function () {
            initWebAudio();
            const preset = EQ_PRESETS[this.value] || EQ_PRESETS['Flat'];
            currentEqGains = [...preset];
            grid.querySelectorAll('input').forEach(function (inp, i) { inp.value = preset[i]; if (eqFilters[i]) { eqFilters[i].gain.value = preset[i]; } });
        };
        document.getElementById('crossfade-range').value = String(crossfadeSec);
        document.getElementById('crossfade-val').textContent = crossfadeSec + ' dtk';
        document.getElementById('crossfade-range').oninput = function () { crossfadeSec = Number(this.value); document.getElementById('crossfade-val').textContent = crossfadeSec + ' dtk'; };
        document.getElementById('speed-range').value = String(playbackSpeed);
        document.getElementById('speed-val').textContent = playbackSpeed.toFixed(2) + 'x';
        document.getElementById('speed-range').oninput = function () { playbackSpeed = parseFloat(this.value); activeDeck.playbackRate = playbackSpeed; document.getElementById('speed-val').textContent = playbackSpeed.toFixed(2) + 'x'; };
        document.getElementById('sleep-select').onchange = function () {
            clearTimeout(sleepTimerId);
            sleepMode = this.value;
            if (sleepMode !== 'off' && sleepMode !== 'end') {
                const mins = Number(sleepMode);
                sleepTimerId = setTimeout(function () { activeDeck.pause(); sleepMode = 'off'; showToast('Sleep Timer aktif: pemutaran dijeda.'); }, mins * 60000);
                showToast('Sleep Timer disetel ' + mins + ' menit.');
            }
        };
    }

    /* Event Wiring */
    document.getElementById('nav-back-btn').onclick = function () { if (historyPos > 0) { historyPos--; const h = viewHistory[historyPos]; navigateTo(h.view, h, false); } };
    document.getElementById('nav-fwd-btn').onclick = function () { if (historyPos < viewHistory.length - 1) { historyPos++; const h = viewHistory[historyPos]; navigateTo(h.view, h, false); } };
    document.getElementById('home-nav-btn').onclick = function () { navigateTo('home'); };
    document.getElementById('lyrics-nav-btn').onclick = function () { navigateTo('now-playing'); };
    document.getElementById('player-cover').onclick = function () { navigateTo('now-playing'); };
    document.getElementById('brand-home').onclick = function () { navigateTo('home'); };
    document.getElementById('profile-btn').onclick = function () { navigateTo('profile'); };
    document.getElementById('open-create-playlist-btn').onclick = function () { showPlaylistModal(null); };
    document.getElementById('open-upload-btn').onclick = function () { openModal('upload-modal-backdrop'); };
    document.getElementById('eq-open-btn').onclick = function () { openModal('eq-modal-backdrop'); };
    document.getElementById('liked-songs-btn').onclick = function () { activePlaylistId = 'liked'; renderPlaylistChips(); renderTrackList(); navigateTo('playlist-detail', { pl: 'liked', album: null }); };
    document.getElementById('back-to-all-btn').onclick = function () { activePlaylistId = 'all'; activeAlbumFilter = null; renderPlaylistChips(); renderTrackList(); };
    document.getElementById('cinema-btn').onclick = function () { cinemaMode = !cinemaMode; document.getElementById('workspace-grid').classList.toggle('cinema-mode', cinemaMode); };
    document.getElementById('right-toggle-btn').onclick = function () { rightSidebarOpen = !rightSidebarOpen; document.getElementById('workspace-grid').classList.toggle('no-right', !rightSidebarOpen); };
    document.getElementById('queue-open-btn').onclick = function () { document.getElementById('queue-drawer').classList.toggle('is-open'); };
    document.getElementById('queue-close-btn').onclick = function () { document.getElementById('queue-drawer').classList.remove('is-open'); };
    document.getElementById('queue-clear-btn').onclick = function () { queue = []; renderQueueDrawer(); };
    document.getElementById('pl-filter-input').oninput = renderPlaylistDetailView;

    document.getElementById('pip-btn').onclick = async function () {
        if ('documentPictureInPicture' in window) {
            const pipWin = await documentPictureInPicture.requestWindow({ width: 320, height: 140 });
            pipWin.document.body.style.cssText = 'margin:0;padding:16px;background:#0F172A;color:#FFF;font-family:system-ui,sans-serif;display:grid;gap:8px;';
            const s = songs[currentSongIdx];
            pipWin.document.body.innerHTML = '<strong>' + s.title + '</strong><span style="font-size:12px;opacity:.75;">' + s.artist_name + '</span><div style="display:flex;gap:8px;"><button id="pp-prev">Prev</button><button id="pp-play">Play/Pause</button><button id="pp-next">Next</button></div>';
            pipWin.document.getElementById('pp-prev').onclick = handlePrev;
            pipWin.document.getElementById('pp-play').onclick = function () { if (activeDeck.paused) { activeDeck.play(); } else { activeDeck.pause(); } };
            pipWin.document.getElementById('pp-next').onclick = function () { playNext(false, false); };
        } else {
            showToast('Mini-Player PiP tersedia di browser Chromium modern.');
        }
    };

    document.getElementById('upload-song-form').onsubmit = async function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        showToast('Mengunggah & mengambil metadata...');
        try {
            const d = await apiRequest('/dysa/songs/upload', 'POST', fd, true);
            songs.push(d.song);
            renderTrackList(); closeAllModals(); this.reset();
            loadSong(songs.length - 1, true, false);
            showToast('Lagu berhasil diunggah!');
        } catch (err) { showToast(err.message); }
    };

    document.getElementById('profile-form').onsubmit = async function (e) {
        e.preventDefault();
        const name = document.getElementById('profile-name-input').value.trim();
        const bio = document.getElementById('profile-bio-input').value.trim();
        const d = await apiRequest('/dysa/profile', 'PUT', { name: name, bio: bio, audio_settings: { crossfade: crossfadeSec, speed: playbackSpeed } });
        userProfile = d.user;
        showToast('Profil disimpan.');
    };

    document.getElementById('sidebar-filter-pills').onclick = function (e) {
        const f = e.target.getAttribute('data-filter'); if (!f) { return; }
        sidebarFilter = f; this.querySelectorAll('.mini-btn').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-filter') === f); });
        renderTrackList();
    };
    document.getElementById('sidebar-sort').onchange = function () { sidebarSort = this.value; renderTrackList(); };

    const sInput = document.getElementById('search-input'), sClear = document.getElementById('search-clear-btn');
    sInput.oninput = function () {
        sClear.classList.toggle('is-visible', sInput.value.length > 0);
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(function () { if (sInput.value.trim()) { navigateTo('search'); } else if (activeMainView === 'search') { navigateTo('home'); } }, 300);
    };
    sClear.onclick = function () { sInput.value = ''; sClear.classList.remove('is-visible'); navigateTo('home'); sInput.focus(); };

    document.getElementById('hero-artist-btn').onclick = function () { navigateTo('artist-detail', { artist: songs[currentSongIdx]?.artist_name }); };
    document.getElementById('player-artist-btn').onclick = function () { navigateTo('artist-detail', { artist: songs[currentSongIdx]?.artist_name }); };
    document.getElementById('like-btn').onclick = function () { toggleLike(currentSongIdx); };
    document.getElementById('shuffle-btn').onclick = function () { shuffleOn = !shuffleOn; this.classList.toggle('is-active', shuffleOn); };
    document.getElementById('repeat-btn').onclick = function () {
        repeatMode = repeatMode === 'off' ? 'all' : (repeatMode === 'all' ? 'one' : 'off');
        this.classList.toggle('is-active', repeatMode !== 'off');
        document.getElementById('repeat-badge').style.display = repeatMode === 'one' ? 'inline-flex' : 'none';
    };
    document.getElementById('play-btn').onclick = function () { initWebAudio(); if (activeDeck.paused) { activeDeck.play().catch(function () {}); } else { activeDeck.pause(); } };
    document.getElementById('prev-btn').onclick = handlePrev;
    document.getElementById('next-btn').onclick = function () { playNext(false, crossfadeSec > 0); };

    document.getElementById('progress-range').oninput = function () { activeDeck.currentTime = parseFloat(this.value) || 0; };
    document.getElementById('volume-range').oninput = function () {
        const val = parseFloat(this.value); lastVolume = val > 0 ? val : lastVolume; isMuted = val === 0; applyVolumeToDecks();
    };
    document.getElementById('mute-btn').onclick = function () { isMuted = !isMuted; if (!isMuted && lastVolume === 0) { lastVolume = 0.9; } applyVolumeToDecks(); };

    document.getElementById('track-context-menu').onclick = function (e) {
        const act = e.target.getAttribute('data-action'); if (!act) { return; }
        closeContextMenu();
        if (act === 'queue') { queue.push(contextSongIdx); renderQueueDrawer(); showToast('Ditambahkan ke antrian.'); }
        else if (act === 'play-next') { queue.unshift(contextSongIdx); renderQueueDrawer(); showToast('Akan diputar berikutnya.'); }
        else if (act === 'like') { toggleLike(contextSongIdx); }
        else if (act === 'edit') { showEditSongModal(contextSongIdx); }
        else if (act === 'artist') { navigateTo('artist-detail', { artist: songs[contextSongIdx].artist_name }); }
        else if (act === 'album') { navigateTo('playlist-detail', { album: songs[contextSongIdx].album_name }); }
    };

    document.querySelectorAll('.modal-close-trigger').forEach(function (b) { b.onclick = closeAllModals; });
    window.onclick = function (e) { if (!document.getElementById('track-context-menu').contains(e.target)) { closeContextMenu(); } if (e.target.classList.contains('glass-modal-backdrop')) { closeAllModals(); } };

    window.onkeydown = function (e) {
        if (e.key === 'Escape') { closeAllModals(); closeContextMenu(); document.getElementById('queue-drawer').classList.remove('is-open'); }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); sInput.focus(); return; }
        const tag = document.activeElement ? document.activeElement.tagName : '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') { return; }
        if (e.key === '/') { e.preventDefault(); sInput.focus(); }
        else if (e.code === 'Space') { e.preventDefault(); initWebAudio(); if (activeDeck.paused) { activeDeck.play().catch(function () {}); } else { activeDeck.pause(); } }
        else if (e.code === 'ArrowRight' && e.shiftKey) { e.preventDefault(); playNext(false, false); }
        else if (e.code === 'ArrowLeft' && e.shiftKey) { e.preventDefault(); handlePrev(); }
        else if (e.code === 'ArrowRight') { e.preventDefault(); activeDeck.currentTime = Math.min(activeDeck.duration || 999, activeDeck.currentTime + 5); }
        else if (e.code === 'ArrowLeft') { e.preventDefault(); activeDeck.currentTime = Math.max(0, activeDeck.currentTime - 5); }
        else if (e.code === 'ArrowUp') { e.preventDefault(); isMuted = false; lastVolume = Math.min(1, lastVolume + 0.05); applyVolumeToDecks(); }
        else if (e.code === 'ArrowDown') { e.preventDefault(); lastVolume = Math.max(0, lastVolume - 0.05); isMuted = lastVolume === 0; applyVolumeToDecks(); }
        else if (e.key.toLowerCase() === 'm') { isMuted = !isMuted; applyVolumeToDecks(); }
        else if (e.key.toLowerCase() === 'l') { toggleLike(currentSongIdx); }
        else if (e.key.toLowerCase() === 's') { document.getElementById('shuffle-btn').click(); }
        else if (e.key.toLowerCase() === 'r') { document.getElementById('repeat-btn').click(); }
        else if (e.key.toLowerCase() === 'e') { openModal('eq-modal-backdrop'); }
        else if (e.key.toLowerCase() === 'q') { document.getElementById('queue-drawer').classList.toggle('is-open'); }
    };

    [deckA, deckB].forEach(function (deck) {
        deck.addEventListener('play', function () { if (deck === activeDeck) { document.getElementById('play-btn').innerHTML = PAUSE_SVG; renderTrackList(); } });
        deck.addEventListener('pause', function () { if (deck === activeDeck) { document.getElementById('play-btn').innerHTML = PLAY_SVG; renderTrackList(); } });
        deck.addEventListener('ended', function () { if (deck === activeDeck) { playNext(true, false); } });
        deck.addEventListener('loadedmetadata', function () {
            if (deck === activeDeck && Number.isFinite(deck.duration)) {
                document.getElementById('progress-range').max = deck.duration;
                document.getElementById('duration-time').textContent = formatTime(deck.duration);
            }
        });
        deck.addEventListener('timeupdate', function () {
            if (deck !== activeDeck) { return; }
            const t = deck.currentTime || 0, dur = deck.duration || 0;
            if (Number.isFinite(dur) && dur > 0) {
                document.getElementById('progress-range').max = dur;
                document.getElementById('progress-range').value = t;
                if (!playRecordedForCurrent && t > 5 && songs[currentSongIdx]) {
                    playRecordedForCurrent = true;
                    apiRequest('/dysa/songs/' + songs[currentSongIdx].id + '/play', 'POST', { duration_listened: Math.round(dur) }).then(function (d) { stats = d.stats; }).catch(function () {});
                }
                const rem = dur - t;
                if (rem <= 10 && preloadedNextIdx === null) {
                    preloadedNextIdx = getNextSongIdx(true);
                    if (preloadedNextIdx !== null && songs[preloadedNextIdx]) { standbyDeck.src = songs[preloadedNextIdx].file_url; }
                }
                if (crossfadeSec > 0 && rem <= crossfadeSec && rem > 0.3 && !crossfadeTriggered) {
                    crossfadeTriggered = true;
                    playNext(true, true);
                }
            }
            document.getElementById('current-time').textContent = formatTime(t);
            updateLyrics(t);
        });
    });

    window.addEventListener('pointermove', function (e) {
        const nx = (e.clientX / window.innerWidth) * 2 - 1, ny = (e.clientY / window.innerHeight) * 2 - 1;
        document.getElementById('bg-3d-layer').style.transform = 'translate3d(' + (nx * -18).toFixed(1) + 'px, ' + (ny * -12).toFixed(1) + 'px, 0) rotateX(' + (ny * -2.2).toFixed(2) + 'deg) rotateY(' + (nx * 2.6).toFixed(2) + 'deg) scale(1.05)';
    });

    document.getElementById('play-btn').innerHTML = PLAY_SVG;
    initEqualizerModal();
    renderPlaylistChips();
    applyVolumeToDecks();

    if (boot.shareToken) {
        const shared = playlists.find(function (p) { return p.share_token === boot.shareToken; });
        if (shared) { activePlaylistId = shared.id; navigateTo('playlist-detail', { pl: shared.id }); }
    }

    const navEntry = performance.getEntriesByType('navigation')[0];
    let pendingAutoplay = !(navEntry && navEntry.type === 'reload');
    if (songs.length > 0) {
        loadSong(0, pendingAutoplay, false);
        if (pendingAutoplay) {
            const unlock = function () { if (pendingAutoplay && activeDeck.paused) { initWebAudio(); activeDeck.play().then(function () { pendingAutoplay = false; }).catch(function () {}); } };
            window.addEventListener('pointerdown', unlock, { once: true });
            window.addEventListener('keydown', unlock, { once: true });
        }
    }
})();
