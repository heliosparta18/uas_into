(() => {
    'use strict';

    const boot = window.__DYSA_BOOT__ || {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const isStandalone = Boolean(
        boot.isStandalone
        || window.Capacitor
        || window.location.protocol === 'file:'
        || window.location.protocol === 'capacitor:'
    );
    const isCapacitorNative = Boolean(window.Capacitor?.isNativePlatform?.())
        || /wv|Android.*Version\/[\d.]+/i.test(navigator.userAgent);
    const hasNativeAudio = Boolean(window.DysaMediaBridge && typeof window.DysaMediaBridge.playNative === 'function');
    let nativePosSec = 0;
    let nativeDurSec = 0;
    let wakeLockSentinel = null;
    const artworkDataUrlCache = new Map();

    function extractDominantHexFromCanvas(ctx, width, height) {
        try {
            const data = ctx.getImageData(0, 0, width, height).data;
            let rSum = 0;
            let gSum = 0;
            let bSum = 0;
            let count = 0;
            let bestVibrant = { r: 225, g: 75, b: 90, score: 0 };

            for (let i = 0; i < data.length; i += 4 * 24) {
                const r = data[i];
                const g = data[i + 1];
                const b = data[i + 2];
                const max = Math.max(r, g, b);
                const min = Math.min(r, g, b);
                const sat = max === 0 ? 0 : (max - min) / max;
                const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;

                if (lum > 0.14 && lum < 0.88) {
                    rSum += r;
                    gSum += g;
                    bSum += b;
                    count += 1;
                    const score = sat * (1 - Math.abs(lum - 0.5));
                    if (score > bestVibrant.score) {
                        bestVibrant = { r, g, b, score };
                    }
                }
            }

            let fr = bestVibrant.score > 0.18 ? bestVibrant.r : (count > 0 ? Math.round(rSum / count) : 225);
            let fg = bestVibrant.score > 0.18 ? bestVibrant.g : (count > 0 ? Math.round(gSum / count) : 75);
            let fb = bestVibrant.score > 0.18 ? bestVibrant.b : (count > 0 ? Math.round(bSum / count) : 90);

            const lumFinal = (0.299 * fr + 0.587 * fg + 0.114 * fb) / 255;
            if (lumFinal < 0.25) {
                fr = Math.min(255, Math.round(fr + (255 - fr) * 0.35));
                fg = Math.min(255, Math.round(fg + (255 - fg) * 0.35));
                fb = Math.min(255, Math.round(fb + (255 - fb) * 0.35));
            }
            const toHex = (n) => n.toString(16).padStart(2, '0');
            return `#${toHex(fr)}${toHex(fg)}${toHex(fb)}`;
        } catch {
            return '#E14B5A';
        }
    }

    async function getResizedArtworkDataUrl(rawCoverUrl, fallbackArtistUrl = '') {
        const cacheKey = `${rawCoverUrl || ''}|${fallbackArtistUrl || ''}`;
        if (artworkDataUrlCache.has(cacheKey)) {
            return artworkDataUrlCache.get(cacheKey);
        }

        const candidates = [
            rawCoverUrl,
            fallbackArtistUrl,
            isStandalone ? './assets/brand/apple-touch-icon.png' : '/images/brand/apple-touch-icon.png',
        ].filter((u) => typeof u === 'string' && u.trim() !== '' && !u.startsWith('data:image/svg'));

        const loadImage = (src) => new Promise((resolve, reject) => {
            const img = new Image();
            if (!src.startsWith('data:') && !src.startsWith('./') && !src.startsWith('/')) {
                img.crossOrigin = 'anonymous';
            }
            img.onload = () => resolve(img);
            img.onerror = () => reject(new Error('Image load failed'));
            img.src = src;
        });

        let loadedImg = null;
        for (const src of candidates) {
            try {
                loadedImg = await loadImage(src);
                break;
            } catch {}
        }

        try {
            const canvas = document.createElement('canvas');
            canvas.width = 512;
            canvas.height = 512;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#121216';
            ctx.fillRect(0, 0, 512, 512);
            if (loadedImg && loadedImg.naturalWidth > 0 && loadedImg.naturalHeight > 0) {
                const iw = loadedImg.naturalWidth;
                const ih = loadedImg.naturalHeight;
                const side = Math.min(iw, ih);
                const sx = Math.floor((iw - side) / 2);
                const sy = Math.floor((ih - side) / 2);
                ctx.drawImage(loadedImg, sx, sy, side, side, 0, 0, 512, 512);
            }
            const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            const dominantHex = extractDominantHexFromCanvas(ctx, 512, 512);
            const result = { dataUrl, dominantHex, key: cacheKey };
            artworkDataUrlCache.set(cacheKey, result);
            return result;
        } catch {
            return { dataUrl: '', dominantHex: '#E14B5A' };
        }
    }

    let lastSentArtworkKey = '';

    async function syncNativeMediaState(songOverride = null, playingOverride = null) {
        const song = songOverride || getSongById(state.currentSongId) || state.activeOnlineTrack;
        const playing = playingOverride !== null ? Boolean(playingOverride) : Boolean(state.isPlaying);
        const artistObj = song?.artist_name
            ? state.artists.find((a) => String(a.name || '').toLowerCase() === String(song.artist_name).toLowerCase())
            : null;
        const rawCover = song?.cover_url ? safeCover(song.cover_url) : '';
        const fallbackArtist = artistObj?.avatar_url ? safeCover(artistObj.avatar_url) : '';
        const art = await getResizedArtworkDataUrl(rawCover, fallbackArtist);
        const shouldSendArtwork = Boolean(art?.dataUrl && art?.key !== lastSentArtworkKey);
        if (shouldSendArtwork) {
            lastSentArtworkKey = art.key;
        }

        const deck = currentDeck();
        const durationMs = hasNativeAudio
            ? Math.round((nativeDurSec || Number(song?.duration_seconds || 0)) * 1000)
            : (deck && Number.isFinite(deck.duration) && deck.duration > 0
                ? Math.round(deck.duration * 1000)
                : Math.round(Number(song?.duration_seconds || 0) * 1000));
        const positionMs = hasNativeAudio
            ? Math.round((nativePosSec || 0) * 1000)
            : (deck && Number.isFinite(deck.currentTime) ? Math.round(deck.currentTime * 1000) : 0);
        const isLiked = Boolean(song?.id && state.likedIds.has(Number(song.id)));

        try {
            if (art?.dominantHex) {
                document.documentElement.style.setProperty('--dysa-accent-bg', art.dominantHex);
            }
            if (window.DysaMediaBridge && typeof window.DysaMediaBridge.syncState === 'function') {
                window.DysaMediaBridge.syncState(JSON.stringify({
                    title: String(song?.title || 'DYSA'),
                    artist: String(song?.artist_name || 'Dynamic Yield Streaming Audio'),
                    album: String(song?.album_name || 'DYSA Audio'),
                    isPlaying: playing,
                    isLiked,
                    repeatMode: state.repeatMode || 'off',
                    eqPreset: state.eqPreset || 'Flat',
                    durationMs,
                    positionMs,
                    artworkBase64: shouldSendArtwork ? art.dataUrl : '',
                    dominantColorHex: art.dominantHex || '#E14B5A',
                }));
            }
        } catch {}

        if (playing && 'wakeLock' in navigator && !wakeLockSentinel) {
            navigator.wakeLock.request('screen').then((s) => {
                wakeLockSentinel = s;
                s.addEventListener?.('release', () => { wakeLockSentinel = null; });
            }).catch(() => {});
        } else if (!playing && wakeLockSentinel) {
            wakeLockSentinel.release().catch(() => {});
            wakeLockSentinel = null;
        }
    }

    function notifyNativeAudioState(song, playing) {
        syncNativeMediaState(song, playing);
    }
    const OFFLINE_STORAGE_KEY = 'dysa_offline_state_v1';
    const RESUME_STORAGE_KEY = 'dysa_playback_resume_v1';
    let lastResumeSaveAt = 0;

    const QUEUE_MIX_BLUEPRINTS = [
        { id: 'late-night', name: 'Late Night Chill', keywords: ['night', 'moon', 'midnight', 'call', 'slow', 'sleep'] },
        { id: 'upbeat-pop', name: 'Upbeat Pop Mix', keywords: ['espresso', 'feather', 'birds', 'happy', 'love', 'dance'] },
        { id: 'indie-acoustic', name: 'Indie & Acoustic', keywords: ['banda', 'hindia', 'tulus', 'nadhif', 'bleachers', 'crichton'] },
        { id: 'sad-hours', name: 'Sad Hours', keywords: ['miss', 'cry', 'patah', 'hilang', 'hurt', 'goodbye', 'bye'] },
        { id: 'deep-focus', name: 'Deep Focus', keywords: ['intro', 'ambient', 'instrumental', 'calm', 'ocean'] },
        { id: 'morning-coffee', name: 'Morning Coffee', keywords: ['sun', 'morning', 'coffee', 'espresso', 'golden'] },
        { id: 'workout-energy', name: 'Workout Energy', keywords: ['weeknd', 'carti', 'mau', 'beat', 'timeless', 'sao'] },
        { id: 'throwback-vibes', name: 'Throwback Vibes', keywords: ['505', 'arctic', 'coldplay', 'sparks', 'lana'] },
        { id: 'rnb-soul', name: 'R&B & Soul', keywords: ['frank', 'sza', 'her', 'bruno', 'weeknd', 'pink'] },
        { id: 'rainy-day', name: 'Rainy Day Vibes', keywords: ['rain', 'cigarette', 'after', 'cold', 'grey'] },
        { id: 'road-trip', name: 'Road Trip Mix', keywords: ['drive', 'highway', 'rollercoaster', 'free', 'sky'] },
        { id: 'party-club', name: 'Party & Club', keywords: ['club', 'party', 'bass', 'mau', 'charlie'] },
        { id: 'sleep-ambient', name: 'Sleep & Ambient', keywords: ['sleep', 'dream', 'stars', 'sparks', 'quiet'] },
        { id: 'vocal-showcase', name: 'Vocal Showcase', keywords: ['billie', 'sabrina', 'taylor', 'bruno', 'arthur'] },
        { id: 'bass-heavy', name: 'Bass Heavy', keywords: ['carti', 'magnolia', 'timeless', 'weeknd', 'beat'] },
        { id: 'dreamy-glow', name: 'Dreamy Glow', keywords: ['cigarettes', 'lana', 'lany', 'pink', 'white'] },
        { id: 'golden-hour', name: 'Golden Hour', keywords: ['golden', 'selamanya', 'bergema', 'love', 'into'] },
        { id: 'midnight-drive', name: 'Midnight Drive', keywords: ['midnight', 'weeknd', '505', 'after', 'dark'] },
        { id: 'study-beats', name: 'Study Beats', keywords: ['lofi', 'beat', 'chill', 'karaoke', 'acoustic'] },
        { id: 'unplugged', name: 'Acoustic Unplugged', keywords: ['sparks', 'banda', 'tulus', 'hindia', 'neck'] },
        { id: 'heartbreak', name: 'Heartbreak Ballads', keywords: ['miss', 'call', 'bye', 'patah', 'cinderella'] },
        { id: 'feel-good', name: 'Feel Good Hits', keywords: ['espresso', 'birds', 'happy', 'bergema', 'justin'] },
        { id: 'lokal-pilihan', name: 'Lokal Pilihan', keywords: ['hindia', 'tulus', 'banda', 'nadhif', 'aldo'] },
        { id: 'discovery-mix', name: 'Discovery Shuffle', keywords: [] },
        { id: 'all-favorites', name: 'All-Time Favorites', keywords: [] },
    ];
    let activeMixId = null;

    function buildMixSongs(blueprint) {
        if (!state.songs.length) return [];
        const kw = blueprint.keywords || [];
        let matched = [];
        if (blueprint.id === 'all-favorites' && state.likedIds.size > 0) {
            matched = state.songs.filter((s) => state.likedIds.has(Number(s.id)));
        } else if (kw.length > 0) {
            matched = state.songs.filter((s) => {
                const hay = `${s.title || ''} ${s.artist_name || ''} ${s.album_name || ''}`.toLowerCase();
                return kw.some((k) => hay.includes(k));
            });
        }
        const rest = state.songs.filter((s) => !matched.includes(s));
        const shuffledRest = [...rest].sort(() => Math.random() - 0.5);
        return [...matched, ...shuffledRest].slice(0, 12);
    }

    function pickNextBlueprint() {
        const candidates = QUEUE_MIX_BLUEPRINTS.filter((m) => m.id !== activeMixId);
        return candidates[Math.floor(Math.random() * candidates.length)] || QUEUE_MIX_BLUEPRINTS[0];
    }

    function refreshAutoQueueMix(autoplayFirst = false) {
        const bp = pickNextBlueprint();
        const tracks = buildMixSongs(bp).filter((s) => Number(s.id) !== Number(state.currentSongId));
        if (!tracks.length) return;
        activeMixId = bp.id;
        state.queue = tracks.map((s) => Number(s.id));
        renderQueueDrawer();
        savePlaybackResume(true);
        if (autoplayFirst) {
            loadSong(tracks[0].id, true);
        }
        showToast(`Auto Mix: ${bp.name}`);
    }

    function savePlaybackResume(force = false) {
        const now = Date.now();
        if (!force && now - lastResumeSaveAt < 1000) return;
        lastResumeSaveAt = now;
        try {
            const deck = currentDeck();
            const pos = hasNativeAudio ? nativePosSec : (deck && Number.isFinite(deck.currentTime) ? deck.currentTime : 0);
            const payload = {
                songId: state.currentSongId ? Number(state.currentSongId) : null,
                positionSec: Number((pos || 0).toFixed(2)),
                queue: Array.isArray(state.queue) ? state.queue.slice(0, 40) : [],
                shuffle: Boolean(state.shuffle),
                repeatMode: state.repeatMode || 'off',
            };
            localStorage.setItem(RESUME_STORAGE_KEY, JSON.stringify(payload));
        } catch {}
    }

    function readOfflineStore() {
        try {
            const raw = localStorage.getItem(OFFLINE_STORAGE_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch {
            return {};
        }
    }

    function writeOfflineStore(patch = {}) {
        if (!isStandalone) return;
        try {
            const current = readOfflineStore();
            const next = {
                ...current,
                likedIds: Array.from(state.likedIds),
                playlists: state.playlists,
                history: state.history.slice(0, 60),
                stats: state.stats,
                profile: state.profile,
                offsets: Object.fromEntries(
                    state.songs
                        .filter((s) => Number(s.lyrics_offset || 0) !== 0)
                        .map((s) => [String(s.id), Number(s.lyrics_offset)])
                ),
                followedArtistIds: state.artists.filter((a) => a.is_followed).map((a) => Number(a.id)),
                ...patch,
            };
            localStorage.setItem(OFFLINE_STORAGE_KEY, JSON.stringify(next));
        } catch {}
    }

    function hydrateOfflineState() {
        if (!isStandalone) return;
        const saved = readOfflineStore();
        if (Array.isArray(saved.likedIds)) {
            state.likedIds = new Set(saved.likedIds.map(Number));
        }
        if (Array.isArray(saved.playlists)) {
            state.playlists = saved.playlists;
        }
        if (Array.isArray(saved.history)) {
            state.history = saved.history;
        }
        if (saved.stats && typeof saved.stats === 'object') {
            state.stats = saved.stats;
        }
        if (saved.profile && typeof saved.profile === 'object') {
            state.profile = { ...state.profile, ...saved.profile };
        }
        if (saved.offsets && typeof saved.offsets === 'object') {
            state.songs.forEach((s) => {
                if (saved.offsets[String(s.id)] !== undefined) {
                    s.lyrics_offset = Number(saved.offsets[String(s.id)]);
                }
            });
        }
        if (Array.isArray(saved.followedArtistIds)) {
            const followedSet = new Set(saved.followedArtistIds.map(Number));
            state.artists.forEach((a) => {
                a.is_followed = followedSet.has(Number(a.id));
            });
        }
    }

    const SVG = {
        play: '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>',
        pause: '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/></svg>',
        volOn: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>',
        volMute: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>',
        heart: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
        heartFill: '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
        prev: '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><polygon points="19 20 9 12 19 4 19 20"/><rect x="5" y="4" width="2.5" height="16" rx="1"/></svg>',
        next: '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 4 15 12 5 20 5 4"/><rect x="16.5" y="4" width="2.5" height="16" rx="1"/></svg>',
        shuffle: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>',
        repeat: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>',
    };

    const EQ_FREQS = [32, 64, 125, 250, 500, 1000, 2000, 4000, 8000, 16000];
    const EQ_PRESETS = {
        'Flat': [0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
        'Bass Boost': [6, 5, 4, 2, 0, 0, 0, 0, 1, 2],
        'Vocal Booster': [-2, -2, -1, 1, 3, 5, 5, 3, 1, 0],
        'Pop': [-1, 1, 3, 4, 2, 0, -1, 1, 3, 4],
        'Rock': [4, 3, 1, -1, -2, 0, 2, 4, 5, 5],
        'Electronic': [5, 4, 1, 0, -2, 1, 3, 4, 5, 5],
        'R&B': [5, 4, 2, -1, -1, 1, 2, 3, 4, 4],
        'Acoustic': [2, 2, 1, 0, 1, 2, 3, 2, 2, 1],
        'Late Night': [3, 2, 0, -1, -1, 0, 1, 2, 2, 1],
    };

    const FALLBACK_COVER = 'data:image/svg+xml;utf8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 300 300">' +
        '<rect width="300" height="300" fill="#161920"/>' +
        '<circle cx="150" cy="150" r="64" fill="none" stroke="#334155" stroke-width="6"/>' +
        '<circle cx="150" cy="150" r="14" fill="#64748B"/>' +
        '</svg>'
    );

    const state = {
        songs: Array.isArray(boot.songs) ? boot.songs : [],
        onlineTracks: new Map(),
        trendingTracks: [],
        activeOnlineTrack: null,
        playlists: Array.isArray(boot.playlists) ? boot.playlists : [],
        artists: Array.isArray(boot.artists) ? boot.artists : [],
        likedIds: new Set(Array.isArray(boot.likedSongIds) ? boot.likedSongIds.map(Number) : (Array.isArray(boot.likedIds) ? boot.likedIds.map(Number) : [])),
        profile: boot.user || boot.profile || { name: 'DYSA Listener', bio: '' },
        history: Array.isArray(boot.histories) ? boot.histories : (Array.isArray(boot.history) ? boot.history : []),
        stats: boot.stats || { total_minutes: 0, total_plays: 0, liked_count: 0 },

        currentSongId: null,
        activeDeck: 'a',
        isPlaying: false,
        shuffle: false,
        repeatMode: 'off', // off | all | one
        volume: 0.9,
        muted: false,
        crossfadeSec: 3,
        speed: 1.0,
        preservesPitch: true,
        vibe: 'normal',
        reverbWet: 0,
        reverbRoom: 2.4,
        karaokeActive: false,
        spatial8DActive: false,
        sleepTimerMode: 'off',
        sleepTimerTimeout: null,

        activeView: 'now-playing',
        navStack: ['now-playing'],
        navIndex: 0,
        sidebarFilter: 'all', // all | artists
        sidebarSort: 'recent',
        activePlaylistTab: 'all', // all | liked | playlist:<id>
        selectedPlaylistId: null,
        selectedArtistName: null,

        queue: [],
        parsedLyrics: [],
        activeLyricIndex: -1,
        contextSongId: null,
        pipWindow: null,
        offsetSaveTimer: null,
    };

    const dom = {
        workspace: document.getElementById('workspace-grid'),
        deckA: document.getElementById('dysa-deck-a'),
        deckB: document.getElementById('dysa-deck-b'),
        toast: document.getElementById('toast-msg'),

        playBtn: document.getElementById('play-btn'),
        prevBtn: document.getElementById('prev-btn'),
        nextBtn: document.getElementById('next-btn'),
        shuffleBtn: document.getElementById('shuffle-btn'),
        repeatBtn: document.getElementById('repeat-btn'),
        repeatBadge: document.getElementById('repeat-badge'),
        likeBtn: document.getElementById('like-btn'),
        muteBtn: document.getElementById('mute-btn'),
        progressRange: document.getElementById('progress-range'),
        currentTime: document.getElementById('current-time'),
        durationTime: document.getElementById('duration-time'),
        volumeRange: document.getElementById('volume-range'),
        volumeLabel: document.getElementById('volume-label'),
        playerCover: document.getElementById('player-cover'),
        playerTitle: document.getElementById('player-title'),
        playerArtistBtn: document.getElementById('player-artist-btn'),
        visualizer: document.getElementById('visualizer-canvas'),

        heroCover: document.getElementById('hero-cover'),
        heroTitle: document.getElementById('hero-title'),
        heroArtistBtn: document.getElementById('hero-artist-btn'),
        lyricsStage: document.getElementById('lyrics-stage'),
        lyricsTrack: document.getElementById('lyrics-track'),
        offsetDec: document.getElementById('lyric-offset-dec'),
        offsetInc: document.getElementById('lyric-offset-inc'),
        offsetVal: document.getElementById('lyric-offset-val'),
        lyricSourceBtn: document.getElementById('lyric-source-btn'),
        shareQuoteBtn: document.getElementById('share-quote-btn'),

        rightCover: document.getElementById('right-cover'),
        rightTitle: document.getElementById('right-title'),
        rightArtist: document.getElementById('right-artist'),
        rightLyricsPreview: document.getElementById('right-lyrics-preview'),
        rightArtistBio: document.getElementById('right-artist-bio'),
        rightArtistPhoto: document.getElementById('right-artist-photo'),
        rightArtistName: document.getElementById('right-artist-name'),
        rightArtistListeners: document.getElementById('right-artist-listeners'),
        rightArtistTags: document.getElementById('right-artist-tags'),
        rightOpenArtistBtn: document.getElementById('right-open-artist-btn'),
        rightNextQueue: document.getElementById('right-next-queue'),
        rightToggleBtn: document.getElementById('right-toggle-btn'),
        cinemaBtn: document.getElementById('cinema-btn'),

        playlistBox: document.getElementById('playlist-box'),
        viewSegmented: document.getElementById('view-segmented'),
        viewSlider: document.getElementById('view-slider'),
        backToAllBtn: document.getElementById('back-to-all-btn'),
        activePlaylistHeading: document.getElementById('active-playlist-heading'),
        likedCount: document.getElementById('liked-count'),
        likedSongsBtn: document.getElementById('liked-songs-btn'),
        sidebarSort: document.getElementById('sidebar-sort'),

        homeQuickGrid: document.getElementById('home-quick-grid'),
        homeSmartMixes: document.getElementById('home-smart-mixes'),
        homeTrendingGrid: document.getElementById('home-trending-grid'),
        homeTracksGrid: document.getElementById('home-tracks-grid'),

        searchInput: document.getElementById('search-input'),
        searchClearBtn: document.getElementById('search-clear-btn'),
        searchResultsSummary: document.getElementById('search-results-summary'),
        searchSongsList: document.getElementById('search-songs-list'),
        searchArtistsList: document.getElementById('search-artists-list'),
        searchPlaylistsList: document.getElementById('search-playlists-list'),

        plDetailCover: document.getElementById('pl-detail-cover'),
        plDetailType: document.getElementById('pl-detail-type'),
        plDetailTitle: document.getElementById('pl-detail-title'),
        plDetailDesc: document.getElementById('pl-detail-desc'),
        plDetailMeta: document.getElementById('pl-detail-meta'),
        plDetailPlayBtn: document.getElementById('pl-detail-play-btn'),
        plDetailShuffleBtn: document.getElementById('pl-detail-shuffle-btn'),
        plDetailPinBtn: document.getElementById('pl-detail-pin-btn'),
        plDetailShareBtn: document.getElementById('pl-detail-share-btn'),
        plDetailEditBtn: document.getElementById('pl-detail-edit-btn'),
        plDetailDelBtn: document.getElementById('pl-detail-del-btn'),
        plFilterInput: document.getElementById('pl-filter-input'),
        plDetailTbody: document.getElementById('pl-detail-tbody'),
        artistDetailCover: document.getElementById('artist-detail-cover'),
        artistDetailName: document.getElementById('artist-detail-name'),
        artistDetailMeta: document.getElementById('artist-detail-meta'),
        artistDetailBio: document.getElementById('artist-detail-bio'),
        artistTracksList: document.getElementById('artist-tracks-list'),
        artistAlbumsGrid: document.getElementById('artist-albums-grid'),
        artistPlayBtn: document.getElementById('artist-play-btn'),
        artistFollowBtn: document.getElementById('artist-follow-btn'),

        albumDetailHeader: document.getElementById('album-detail-header'),
        albumDetailTracks: document.getElementById('album-detail-tracks'),

        openAuthBtn: document.getElementById('open-auth-btn'),
        profileAuthBtn: document.getElementById('profile-auth-btn'),
        logoutBtn: document.getElementById('logout-btn'),
        authModal: document.getElementById('auth-modal-backdrop'),
        authLoginForm: document.getElementById('auth-login-form'),
        authRegisterForm: document.getElementById('auth-register-form'),
        demoLoginBtn: document.getElementById('demo-login-btn'),

        ctxAddPlaylistWrap: document.getElementById('ctx-add-playlist-wrap'),
        ctxPlaylistSubmenu: document.getElementById('ctx-playlist-submenu'),

        mobileBottomNav: document.getElementById('mobile-bottom-nav'),
        mobileDrawerBackdrop: document.getElementById('mobile-drawer-backdrop'),
        mobileToggleLeft: document.getElementById('mobile-toggle-left'),
        mobileToggleRight: document.getElementById('mobile-toggle-right'),
        mobileCloseLeft: document.getElementById('mobile-close-left'),
        mobileCloseRight: document.getElementById('mobile-close-right'),

        queueDrawer: document.getElementById('queue-drawer'),
        queueOpenBtn: document.getElementById('queue-open-btn'),
        queueCloseBtn: document.getElementById('queue-close-btn'),
        queueClearBtn: document.getElementById('queue-clear-btn'),
        queueCountBadge: document.getElementById('queue-count-badge'),
        queueNowPlaying: document.getElementById('queue-now-playing'),
        queueDrawerList: document.getElementById('queue-drawer-list'),

        pipBtn: document.getElementById('pip-btn'),
        eqOpenBtn: document.getElementById('eq-open-btn'),
        lyricsNavBtn: document.getElementById('lyrics-nav-btn'),
        homeNavBtn: document.getElementById('home-nav-btn'),
        navBackBtn: document.getElementById('nav-back-btn'),
        navFwdBtn: document.getElementById('nav-fwd-btn'),
        brandHome: document.getElementById('brand-home'),

        eqModal: document.getElementById('eq-modal-backdrop'),
        eqPresetSelect: document.getElementById('eq-preset-select'),
        eqBandsGrid: document.getElementById('eq-bands-grid'),
        crossfadeRange: document.getElementById('crossfade-range'),
        crossfadeVal: document.getElementById('crossfade-val'),
        speedRange: document.getElementById('speed-range'),
        speedVal: document.getElementById('speed-val'),
        sleepSelect: document.getElementById('sleep-select'),
        reverbWetRange: document.getElementById('reverb-wet-range'),
        reverbWetVal: document.getElementById('reverb-wet-val'),
        reverbRoomRange: document.getElementById('reverb-room-range'),
        reverbRoomVal: document.getElementById('reverb-room-val'),

        ambientRainRange: document.getElementById('ambient-rain-range'),
        ambientRainVal: document.getElementById('ambient-rain-val'),
        ambientVinylRange: document.getElementById('ambient-vinyl-range'),
        ambientVinylVal: document.getElementById('ambient-vinyl-val'),
        ambientLofiRange: document.getElementById('ambient-lofi-range'),
        ambientLofiVal: document.getElementById('ambient-lofi-val'),

        quoteModal: document.getElementById('quote-modal-backdrop'),
        quoteCanvas: document.getElementById('quote-canvas'),
        quoteLineSelect: document.getElementById('quote-line-select'),
        quoteDownloadBtn: document.getElementById('quote-download-btn'),

        uploadModal: document.getElementById('upload-modal-backdrop'),
        uploadForm: document.getElementById('upload-song-form'),
        openUploadBtn: document.getElementById('open-upload-btn'),
        openCreatePlaylistBtn: document.getElementById('open-create-playlist-btn'),
        dynamicModal: document.getElementById('dynamic-modal-backdrop'),
        dynamicModalTitle: document.getElementById('dynamic-modal-title'),
        dynamicModalBody: document.getElementById('dynamic-modal-body'),
        contextMenu: document.getElementById('track-context-menu'),

        profileBtn: document.getElementById('profile-btn'),
        profileForm: document.getElementById('profile-form'),
        profileNameInput: document.getElementById('profile-name-input'),
        profileBioInput: document.getElementById('profile-bio-input'),
        statMinutes: document.getElementById('stat-minutes'),
        statPlays: document.getElementById('stat-plays'),
        statLikes: document.getElementById('stat-likes'),
        profileHistoryList: document.getElementById('profile-history-list'),
    };

    // =========================================================================
    // WEB AUDIO DSP ENGINE (10-Band EQ, Convolver Reverb, 8D Pan, Karaoke, Ambient)
    // =========================================================================
    const dsp = {
        ctx: null,
        initialized: false,
        dryGain: null,
        wetGain: null,
        convolver: null,
        panner: null,
        karaokeNotch: null,
        analyser: null,
        eqFilters: [],
        panTimer: null,
        panPhase: 0,
        ambient: {
            rainGain: null,
            vinylGain: null,
            lofiGain: null,
        },
    };

    function buildImpulseResponse(ctx, seconds = 2.4, decay = 2.6) {
        const rate = ctx.sampleRate;
        const length = Math.max(1, Math.floor(rate * seconds));
        const impulse = ctx.createBuffer(2, length, rate);
        for (let ch = 0; ch < 2; ch += 1) {
            const data = impulse.getChannelData(ch);
            for (let i = 0; i < length; i += 1) {
                const env = Math.pow(1 - i / length, decay);
                data[i] = (Math.random() * 2 - 1) * env;
            }
        }
        return impulse;
    }

    function initAmbientLayers(ctx) {
        const bufSize = ctx.sampleRate * 3;
        const rainBuf = ctx.createBuffer(1, bufSize, ctx.sampleRate);
        const rainData = rainBuf.getChannelData(0);
        let b0 = 0, b1 = 0, b2 = 0;
        for (let i = 0; i < bufSize; i += 1) {
            const white = Math.random() * 2 - 1;
            b0 = 0.997 * b0 + white * 0.029;
            b1 = 0.985 * b1 + white * 0.032;
            b2 = 0.950 * b2 + white * 0.048;
            rainData[i] = (b0 + b1 + b2) * 0.25;
        }
        const rainSrc = ctx.createBufferSource();
        rainSrc.buffer = rainBuf;
        rainSrc.loop = true;
        const rainFilter = ctx.createBiquadFilter();
        rainFilter.type = 'bandpass';
        rainFilter.frequency.value = 1100;
        rainFilter.Q.value = 0.6;
        dsp.ambient.rainGain = ctx.createGain();
        dsp.ambient.rainGain.gain.value = 0;
        rainSrc.connect(rainFilter).connect(dsp.ambient.rainGain).connect(ctx.destination);
        rainSrc.start();

        const vinylBuf = ctx.createBuffer(1, bufSize, ctx.sampleRate);
        const vinylData = vinylBuf.getChannelData(0);
        for (let i = 0; i < bufSize; i += 1) {
            vinylData[i] = Math.random() < 0.0014 ? (Math.random() * 2 - 1) * 0.75 : (Math.random() * 2 - 1) * 0.012;
        }
        const vinylSrc = ctx.createBufferSource();
        vinylSrc.buffer = vinylBuf;
        vinylSrc.loop = true;
        const vinylFilter = ctx.createBiquadFilter();
        vinylFilter.type = 'highpass';
        vinylFilter.frequency.value = 1800;
        dsp.ambient.vinylGain = ctx.createGain();
        dsp.ambient.vinylGain.gain.value = 0;
        vinylSrc.connect(vinylFilter).connect(dsp.ambient.vinylGain).connect(ctx.destination);
        vinylSrc.start();

        const lofiOsc = ctx.createOscillator();
        lofiOsc.type = 'triangle';
        lofiOsc.frequency.value = 110;
        const lofiFilter = ctx.createBiquadFilter();
        lofiFilter.type = 'lowpass';
        lofiFilter.frequency.value = 220;
        dsp.ambient.lofiGain = ctx.createGain();
        dsp.ambient.lofiGain.gain.value = 0;
        lofiOsc.connect(lofiFilter).connect(dsp.ambient.lofiGain).connect(ctx.destination);
        lofiOsc.start();
    }

    function ensureAudioGraph(forceConnect = false) {
        if (isCapacitorNative && !forceConnect && !dsp.initialized) {
            return;
        }
        if (dsp.initialized) {
            if (dsp.ctx && dsp.ctx.state === 'suspended') {
                dsp.ctx.resume().catch(() => {});
            }
            return;
        }

        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) {
                return;
            }

            let ctx;
            try {
                ctx = new AudioCtx({ latencyHint: 'playback', sampleRate: 48000 });
            } catch {
                ctx = new AudioCtx();
            }
            dsp.ctx = ctx;

            const srcA = ctx.createMediaElementSource(dom.deckA);
            const srcB = ctx.createMediaElementSource(dom.deckB);
            const inputBus = ctx.createGain();
            srcA.connect(inputBus);
            srcB.connect(inputBus);

            let chainHead = inputBus;
            dsp.eqFilters = EQ_FREQS.map((freq) => {
                const filter = ctx.createBiquadFilter();
                filter.type = 'peaking';
                filter.frequency.value = freq;
                filter.Q.value = 1.1;
                filter.gain.value = 0;
                chainHead.connect(filter);
                chainHead = filter;
                return filter;
            });

            dsp.karaokeNotch = ctx.createBiquadFilter();
            dsp.karaokeNotch.type = 'peaking';
            dsp.karaokeNotch.frequency.value = 1250;
            dsp.karaokeNotch.Q.value = 0.7;
            dsp.karaokeNotch.gain.value = 0;
            chainHead.connect(dsp.karaokeNotch);

            dsp.panner = ctx.createStereoPanner();
            dsp.panner.pan.value = 0;
            dsp.karaokeNotch.connect(dsp.panner);

            dsp.dryGain = ctx.createGain();
            dsp.dryGain.gain.value = 1;
            dsp.wetGain = ctx.createGain();
            dsp.wetGain.gain.value = state.reverbWet;

            dsp.convolver = ctx.createConvolver();
            dsp.convolver.buffer = buildImpulseResponse(ctx, state.reverbRoom, 2.5);

            dsp.analyser = ctx.createAnalyser();
            dsp.analyser.fftSize = 64;

            dsp.panner.connect(dsp.dryGain);
            dsp.panner.connect(dsp.convolver);
            dsp.convolver.connect(dsp.wetGain);

            dsp.dryGain.connect(dsp.analyser);
            dsp.wetGain.connect(dsp.analyser);

            const compressor = ctx.createDynamicsCompressor();
            compressor.threshold.value = -12;
            compressor.knee.value = 18;
            compressor.ratio.value = 6;
            compressor.attack.value = 0.003;
            compressor.release.value = 0.2;

            const masterGain = ctx.createGain();
            masterGain.gain.value = 0.85;

            dsp.analyser.connect(compressor);
            compressor.connect(masterGain);
            masterGain.connect(ctx.destination);

            initAmbientLayers(ctx);
            dsp.initialized = true;
        } catch {
            dsp.initialized = false;
        }
    }

    function applyDspState() {
        const deck = currentDeck();
        [dom.deckA, dom.deckB].forEach((el) => {
            if (!el) return;
            el.playbackRate = state.speed;
            if ('preservesPitch' in el) {
                el.preservesPitch = state.preservesPitch;
            }
        });
        if (deck) {
            deck.volume = state.muted ? 0 : state.volume;
        }
        if (dsp.initialized) {
            dsp.wetGain.gain.setTargetAtTime(state.reverbWet, dsp.ctx.currentTime, 0.04);
            dsp.dryGain.gain.setTargetAtTime(Math.max(0.45, 1 - state.reverbWet * 0.4), dsp.ctx.currentTime, 0.04);
            dsp.karaokeNotch.gain.setTargetAtTime(state.karaokeActive ? -14 : 0, dsp.ctx.currentTime, 0.05);
        }
        if (hasNativeAudio) {
            const pitch = state.preservesPitch
                ? 1.0
                : (state.speed < 1.0 ? Math.max(0.75, state.speed * 1.02) : Math.min(1.25, state.speed * 0.96));
            const reverbPreset = state.reverbWet >= 0.3 ? 5 : (state.reverbWet > 0.05 ? 1 : 0);
            window.DysaMediaBridge.setDspNative?.(
                Number(state.speed || 1),
                Number(pitch),
                state.vibe === 'slowed' ? 700 : 0,
                state.spatial8DActive ? 800 : 0,
                reverbPreset
            );
        }
        if (state.spatial8DActive && !dsp.panTimer) {
            dsp.panTimer = setInterval(() => {
                dsp.panPhase += 0.045;
                if (dsp.initialized && dsp.panner) {
                    dsp.panner.pan.setTargetAtTime(Math.sin(dsp.panPhase) * 0.85, dsp.ctx.currentTime, 0.04);
                }
            }, 60);
        } else if (!state.spatial8DActive && dsp.panTimer) {
            clearInterval(dsp.panTimer);
            dsp.panTimer = null;
            if (dsp.initialized && dsp.panner) {
                dsp.panner.pan.setTargetAtTime(0, dsp.ctx.currentTime, 0.05);
            }
        }
    }

    function applyVibePreset(vibe) {
        state.vibe = vibe;
        document.querySelectorAll('.vibe-card').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.vibe === vibe);
        });

        if (vibe === 'normal') {
            state.speed = 1.0;
            state.preservesPitch = true;
            state.reverbWet = 0;
            state.spatial8DActive = false;
            state.karaokeActive = false;
        } else if (vibe === 'slowed') {
            state.speed = 0.85;
            state.preservesPitch = false;
            state.reverbWet = 0.45;
            state.spatial8DActive = false;
            state.karaokeActive = false;
        } else if (vibe === 'nightcore') {
            state.speed = 1.22;
            state.preservesPitch = false;
            state.reverbWet = 0.1;
            state.spatial8DActive = false;
            state.karaokeActive = false;
        } else if (vibe === '8d') {
            state.speed = 1.0;
            state.preservesPitch = true;
            state.reverbWet = 0.28;
            state.spatial8DActive = true;
            state.karaokeActive = false;
        } else if (vibe === 'karaoke') {
            state.speed = 1.0;
            state.preservesPitch = true;
            state.reverbWet = 0.15;
            state.spatial8DActive = false;
            state.karaokeActive = true;
        }

        if (dom.speedRange) dom.speedRange.value = String(state.speed);
        if (dom.speedVal) dom.speedVal.textContent = `${state.speed.toFixed(2)}x`;
        if (dom.reverbWetRange) dom.reverbWetRange.value = String(state.reverbWet);
        if (dom.reverbWetVal) dom.reverbWetVal.textContent = `${Math.round(state.reverbWet * 100)}%`;

        applyDspState();
        syncPipState();
        showToast(`Vibe aktif: ${vibeLabel(vibe)}`);
    }

    function vibeLabel(vibe) {
        const map = {
            normal: 'Normal',
            slowed: 'Slowed + Reverb',
            nightcore: 'Nightcore 1.22x',
            '8d': '8D Spatial',
            karaoke: 'Karaoke Mode',
        };
        return map[vibe] || 'Normal';
    }

    // =========================================================================
    // HELPERS
    // =========================================================================
    function showToast(msg) {
        if (!dom.toast) return;
        dom.toast.textContent = msg;
        dom.toast.classList.add('is-visible');
        clearTimeout(showToast._t);
        showToast._t = setTimeout(() => dom.toast.classList.remove('is-visible'), 2400);
    }

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatTime(sec) {
        const s = Math.max(0, Math.floor(Number(sec) || 0));
        const m = Math.floor(s / 60);
        const r = s % 60;
        return `${m}:${r < 10 ? '0' : ''}${r}`;
    }

    function currentDeck() {
        return state.activeDeck === 'a' ? dom.deckA : dom.deckB;
    }

    function getSongById(id) {
        if (id && state.activeOnlineTrack && String(state.activeOnlineTrack.external_id) === String(id)) {
            return state.activeOnlineTrack;
        }
        return state.songs.find((s) => Number(s.id) === Number(id)) || null;
    }

    function registerOnlineTracks(tracks) {
        (tracks || []).forEach((t) => {
            const key = t.external_id || t.file_url;
            if (key) {
                t._onlineKey = key;
                state.onlineTracks.set(key, t);
            }
        });
    }

    async function ensureTrackPersisted(track) {
        if (!track) return null;
        if (track.id) return track;
        const existing = state.songs.find((s) => s.file_path === track.file_url || s.file_url === track.file_url);
        if (existing) {
            track.id = existing.id;
            return existing;
        }
        try {
            const res = await apiFetch('/dysa/songs/on-demand', {
                method: 'POST',
                body: JSON.stringify({
                    title: track.title,
                    artist_name: track.artist_name,
                    album_name: track.album_name,
                    genre: track.genre,
                    release_year: track.release_year,
                    duration: track.duration,
                    file_url: track.file_url,
                    cover_url: track.cover_url,
                    lrc_lyrics: track.lrc_lyrics,
                    is_explicit: Boolean(track.is_explicit),
                }),
            });
            if (res.song) {
                track.id = res.song.id;
                if (!getSongById(res.song.id)) {
                    state.songs.unshift(res.song);
                }
                if (state.activeOnlineTrack === track) {
                    state.currentSongId = Number(res.song.id);
                    state.activeOnlineTrack = null;
                }
                renderSidebarList();
                return res.song;
            }
        } catch {}
        return null;
    }

    async function fetchLyricsAsync(track) {
        if (!track || track.lrc_lyrics) return;
        try {
            const params = new URLSearchParams({
                title: track.title,
                artist: track.artist_name,
            });
            if (track.id) params.set('song_id', String(track.id));
            const res = await apiFetch(`/dysa/lyrics/fetch?${params.toString()}`);
            if (res.lrc_lyrics) {
                track.lrc_lyrics = res.lrc_lyrics;
                const current = getSongById(state.currentSongId);
                if (current && current.title === track.title && current.artist_name === track.artist_name) {
                    current.lrc_lyrics = res.lrc_lyrics;
                    renderLyricsForSong(current);
                }
            }
        } catch {}
    }

    function safeCover(url) {
        return url && String(url).trim() !== '' ? url : FALLBACK_COVER;
    }

    function renderPlaylistMosaicHtml(playlist, sizePx = 58) {
        const songs = (playlist?.song_ids || []).map(getSongById).filter(Boolean);
        const covers = songs.map((s) => safeCover(s.cover_url)).filter((c) => c !== FALLBACK_COVER);
        if (covers.length >= 4) {
            return `<div class="mosaic-cover" style="width:${sizePx}px;height:${sizePx}px;">` +
                covers.slice(0, 4).map((c) => `<img src="${esc(c)}" alt="" onerror="this.src='${FALLBACK_COVER}'">`).join('') +
                `</div>`;
        }
        const single = safeCover(playlist?.cover_url || covers[0]);
        return `<img src="${esc(single)}" alt="" style="width:${sizePx}px;height:${sizePx}px;object-fit:cover;border-radius:10px;border:var(--glass-border);" onerror="this.src='${FALLBACK_COVER}'">`;
    }

    function handleOfflineApi(url, options = {}) {
        const method = String(options.method || 'GET').toUpperCase();
        let body = {};
        if (typeof options.body === 'string') {
            try { body = JSON.parse(options.body); } catch { body = {}; }
        }
        const parsedUrl = new URL(url, 'http://localhost');
        const path = parsedUrl.pathname;

        if (path === '/dysa/search') {
            const q = (parsedUrl.searchParams.get('q') || '').trim().toLowerCase();
            const songs = state.songs.filter((s) =>
                (s.title || '').toLowerCase().includes(q)
                || (s.artist_name || '').toLowerCase().includes(q)
                || (s.album_name || '').toLowerCase().includes(q)
            );
            const artists = state.artists.filter((a) => (a.name || '').toLowerCase().includes(q));
            const playlists = state.playlists.filter((p) => (p.name || '').toLowerCase().includes(q));
            return { songs, artists, playlists };
        }

        const likeMatch = path.match(/^\/dysa\/songs\/(\d+)\/like$/);
        if (likeMatch && method === 'POST') {
            const id = Number(likeMatch[1]);
            let liked = false;
            if (state.likedIds.has(id)) {
                state.likedIds.delete(id);
            } else {
                state.likedIds.add(id);
                liked = true;
            }
            state.stats.liked_count = state.likedIds.size;
            writeOfflineStore();
            return { liked };
        }

        const playMatch = path.match(/^\/dysa\/songs\/(\d+)\/play$/);
        if (playMatch && method === 'POST') {
            const id = Number(playMatch[1]);
            const song = getSongById(id);
            if (song) {
                state.history = [{ song_id: id, title: song.title, artist_name: song.artist_name, cover_url: song.cover_url, played_at: new Date().toISOString() }, ...state.history.filter((h) => Number(h.song_id) !== id)].slice(0, 60);
            }
            state.stats.total_plays = Number(state.stats.total_plays || 0) + 1;
            state.stats.total_minutes = Number(state.stats.total_minutes || 0) + 1;
            writeOfflineStore();
            return { stats: state.stats };
        }

        const songUpdateMatch = path.match(/^\/dysa\/songs\/(\d+)$/);
        if (songUpdateMatch && method === 'PUT') {
            const id = Number(songUpdateMatch[1]);
            const song = getSongById(id);
            if (song) {
                Object.assign(song, body);
                writeOfflineStore();
            }
            return { song };
        }

        if (path === '/dysa/playlists' && method === 'POST') {
            const pl = {
                id: Date.now(),
                name: body.name || 'Playlist Baru',
                description: body.description || '',
                cover_url: body.cover_url || null,
                song_ids: Array.isArray(body.song_ids) ? body.song_ids.map(Number) : [],
                pinned_order: null,
            };
            writeOfflineStore({ playlists: [...state.playlists, pl] });
            return { playlist: pl };
        }

        const plDetailMatch = path.match(/^\/dysa\/playlists\/(\d+)$/);
        if (plDetailMatch) {
            const plId = Number(plDetailMatch[1]);
            const pl = state.playlists.find((p) => Number(p.id) === plId);
            if (method === 'DELETE') {
                writeOfflineStore({ playlists: state.playlists.filter((p) => Number(p.id) !== plId) });
                return { ok: true };
            }
            if (method === 'PUT' && pl) {
                if (body.toggle_pin) {
                    pl.pinned_order = pl.pinned_order ? null : Date.now();
                } else {
                    if (body.name !== undefined) pl.name = body.name;
                    if (body.description !== undefined) pl.description = body.description;
                    if (body.cover_url !== undefined) pl.cover_url = body.cover_url;
                }
                writeOfflineStore();
                return { playlist: pl };
            }
        }

        const plSongsMatch = path.match(/^\/dysa\/playlists\/(\d+)\/songs$/);
        if (plSongsMatch && method === 'POST') {
            const plId = Number(plSongsMatch[1]);
            const pl = state.playlists.find((p) => Number(p.id) === plId);
            const songId = Number(body.song_id);
            if (pl && songId) {
                pl.song_ids = Array.isArray(pl.song_ids) ? pl.song_ids : [];
                if (!pl.song_ids.includes(songId)) pl.song_ids.push(songId);
                writeOfflineStore();
            }
            return { playlist: pl };
        }

        const plRemoveSongMatch = path.match(/^\/dysa\/playlists\/(\d+)\/songs\/(\d+)$/);
        if (plRemoveSongMatch && method === 'DELETE') {
            const plId = Number(plRemoveSongMatch[1]);
            const songId = Number(plRemoveSongMatch[2]);
            const pl = state.playlists.find((p) => Number(p.id) === plId);
            if (pl) {
                pl.song_ids = (pl.song_ids || []).filter((id) => Number(id) !== songId);
                writeOfflineStore();
            }
            return { playlist: pl };
        }

        const plReorderMatch = path.match(/^\/dysa\/playlists\/(\d+)\/reorder$/);
        if (plReorderMatch && method === 'PUT') {
            const plId = Number(plReorderMatch[1]);
            const pl = state.playlists.find((p) => Number(p.id) === plId);
            if (pl && Array.isArray(body.song_ids)) {
                pl.song_ids = body.song_ids.map(Number);
                writeOfflineStore();
            }
            return { playlist: pl };
        }

        if (path === '/dysa/profile' && method === 'PUT') {
            state.profile = { ...state.profile, name: body.name || state.profile.name, bio: body.bio ?? state.profile.bio };
            writeOfflineStore();
            return { profile: state.profile };
        }

        const followMatch = path.match(/^\/dysa\/artists\/(\d+)\/follow$/);
        if (followMatch && method === 'POST') {
            const artistId = Number(followMatch[1]);
            const artist = state.artists.find((a) => Number(a.id) === artistId);
            if (artist) {
                artist.is_followed = !artist.is_followed;
                writeOfflineStore();
            }
            return { followed: Boolean(artist?.is_followed) };
        }

        if (path === '/dysa/artist/info') {
            const name = (parsedUrl.searchParams.get('name') || '').toLowerCase();
            const artist = state.artists.find((a) => (a.name || '').toLowerCase() === name) || null;
            return { artist };
        }

        if (path === '/dysa/catalog/trending') {
            return { tracks: [] };
        }

        if (path === '/dysa/lyrics/fetch' || path === '/dysa/lyrics/candidates') {
            return { lrc_lyrics: null, candidates: [] };
        }

        return { ok: true, offline: true };
    }

    async function apiFetch(url, options = {}) {
        if (isStandalone && String(url).startsWith('/dysa/')) {
            return handleOfflineApi(url, options);
        }
        const headers = {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            ...(options.headers || {}),
        };
        if (options.body && !(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, { ...options, headers });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
            dom.authModal?.classList.add('is-open');
            throw new Error(data.message || 'Silakan masuk terlebih dahulu untuk menyimpan perubahan.');
        }
        if (!res.ok) {
            throw new Error(data.message || `HTTP ${res.status}`);
        }
        return data;
    }

    // =========================================================================
    // LRC LYRICS PARSER & APPLE MUSIC DEPTH RENDERER
    // =========================================================================
    function parseLrc(raw) {
        if (!raw || typeof raw !== 'string') return [];
        const lines = raw.split(/\r?\n/);
        const out = [];
        const timeTagRegex = /\[(\d{1,2}):(\d{2})(?:[.:](\d{1,3}))?(?:-\d+)?\]/g;
        const stripAllTags = (str) => str
            .replace(/\[\s*(?:ti|ar|al|by|offset|length):[^\]]*\]/gi, '')
            .replace(/\[?\d{1,2}:\d{2}(?:[.:]\d{1,3})?(?:-\d+)?\]?/g, '')
            .replace(/<\d{1,2}:\d{2}(?:[.:]\d{1,3})?>/g, '')
            .trim();
        const isCreditLine = (txt) => /^(?:作[词詞]|作曲|编曲|ti:|ar:|al:|by:)/i.test(txt);

        for (const line of lines) {
            let match;
            const text = stripAllTags(line);
            timeTagRegex.lastIndex = 0;
            let hadTimestamp = false;
            while ((match = timeTagRegex.exec(line)) !== null) {
                hadTimestamp = true;
                const min = Number(match[1]);
                const sec = Number(match[2]);
                const ms = match[3] ? Number(match[3].padEnd(3, '0')) / 1000 : 0;
                if (text !== '' && !isCreditLine(text)) {
                    out.push({ time: min * 60 + sec + ms, text });
                }
            }
            if (!hadTimestamp && text !== '' && !isCreditLine(text)) {
                // Skip non-timed lines when timed LRC lines exist; handled below if plain lyrics
            }
        }
        if (out.length === 0 && raw.trim() !== '') {
            return raw.split(/\r?\n/)
                .map((t) => stripAllTags(t))
                .filter((t) => t !== '' && !isCreditLine(t))
                .map((t, i) => ({ time: i * 5, text: t }));
        }
        return out.sort((a, b) => a.time - b.time);
    }

    function renderLyricsForSong(song) {
        state.parsedLyrics = parseLrc(song?.lrc_lyrics || '');
        state.activeLyricIndex = -1;
        if (dom.offsetVal) {
            const off = Number(song?.lyrics_offset || 0);
            dom.offsetVal.textContent = `${off >= 0 ? '+' : ''}${off.toFixed(1)}s`;
        }
        if (!dom.lyricsTrack) return;
        if (state.parsedLyrics.length === 0) {
            dom.lyricsTrack.innerHTML = '<div class="lyric-line is-active">Lirik sinkronisasi belum tersedia untuk lagu ini.</div>';
            return;
        }
        dom.lyricsTrack.innerHTML = state.parsedLyrics
            .map((line, idx) => `<div class="lyric-line is-far" data-lyric-idx="${idx}" data-time="${line.time}">${esc(line.text)}</div>`)
            .join('');
    }

    function updateLyricSync(currentSec) {
        if (!state.parsedLyrics.length) return;
        const song = getSongById(state.currentSongId);
        const offset = Number(song?.lyrics_offset || 0);
        const effectiveTime = currentSec + offset;

        let active = -1;
        for (let i = 0; i < state.parsedLyrics.length; i += 1) {
            if (effectiveTime >= state.parsedLyrics[i].time) {
                active = i;
            } else {
                break;
            }
        }

        if (active === state.activeLyricIndex) return;
        state.activeLyricIndex = active;

        const nodes = dom.lyricsTrack?.querySelectorAll('.lyric-line') || [];
        nodes.forEach((node, idx) => {
            const dist = Math.abs(idx - active);
            node.classList.toggle('is-active', idx === active);
            node.classList.toggle('is-near', idx !== active && dist <= 2);
            node.classList.toggle('is-far', idx !== active && dist > 2);
        });

        if (active >= 0 && nodes[active] && state.activeView === 'now-playing' && dom.lyricsStage) {
            const targetNode = nodes[active];
            requestAnimationFrame(() => {
                const top = targetNode.offsetTop - (dom.lyricsStage.clientHeight / 2) + (targetNode.offsetHeight / 2);
                dom.lyricsStage.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            });
        }

        if (dom.rightLyricsPreview) {
            const snippet = active >= 0
                ? [state.parsedLyrics[active]?.text, state.parsedLyrics[active + 1]?.text].filter(Boolean).join('<br>')
                : (state.parsedLyrics[0]?.text || 'Instrumentalia...');
            dom.rightLyricsPreview.innerHTML = snippet;
        }
        syncPipLyrics();
    }

    function adjustLyricOffset(delta) {
        const song = getSongById(state.currentSongId);
        if (!song) return;
        const nextOffset = Math.max(-15, Math.min(15, Math.round(((Number(song.lyrics_offset || 0)) + delta) * 10) / 10));
        song.lyrics_offset = nextOffset;
        if (dom.offsetVal) {
            dom.offsetVal.textContent = `${nextOffset >= 0 ? '+' : ''}${nextOffset.toFixed(1)}s`;
        }
        state.activeLyricIndex = -2;
        updateLyricSync(currentDeck()?.currentTime || 0);

        clearTimeout(state.offsetSaveTimer);
        state.offsetSaveTimer = setTimeout(() => {
            apiFetch(`/dysa/songs/${song.id}`, {
                method: 'PUT',
                body: JSON.stringify({ lyrics_offset: nextOffset }),
            }).catch(() => {});
        }, 450);
    }

    // =========================================================================
    // PLAYBACK & CROSSFADE ENGINE
    // =========================================================================
    async function playTrackObject(song, autoplay = true) {
        if (!song) return;

        ensureAudioGraph();
        const prevDeck = currentDeck();
        state.activeDeck = state.activeDeck === 'a' ? 'b' : 'a';
        const nextDeck = currentDeck();

        if (prevDeck && !prevDeck.paused) {
            if (state.crossfadeSec > 0) {
                const startVol = prevDeck.volume;
                const steps = 12;
                let step = 0;
                const fadeTimer = setInterval(() => {
                    step += 1;
                    prevDeck.volume = Math.max(0, startVol * (1 - step / steps));
                    if (step >= steps) {
                        clearInterval(fadeTimer);
                        prevDeck.pause();
                        prevDeck.currentTime = 0;
                    }
                }, Math.max(30, (state.crossfadeSec * 1000) / steps));
            } else {
                prevDeck.pause();
                prevDeck.currentTime = 0;
            }
        }

        if (song.id) {
            state.currentSongId = Number(song.id);
            state.activeOnlineTrack = null;
        } else {
            state.activeOnlineTrack = song;
            state.currentSongId = song.external_id || song.title;
        }

        updateNowPlayingUI(song);
        renderLyricsForSong(song);
        updateActiveTrackHighlight();
        renderQueueDrawer();
        updateMediaSession(song);
        syncPipState();

        if (!song.lrc_lyrics && !isStandalone) {
            fetchLyricsAsync(song);
        }

        let audioSrc = song.id ? (song.file_url || (isStandalone ? '' : `/stream/proxy/${song.id}`)) : '';
        if (!audioSrc && autoplay && !isStandalone) {
            setBuffering(true);
            const saved = await ensureTrackPersisted(song);
            if (saved && saved.file_url) {
                audioSrc = saved.file_url;
                song = saved;
            }
        } else if (!audioSrc && (song.file_url || song.audio_url)) {
            audioSrc = song.file_url || song.audio_url;
        }

        if (hasNativeAudio && audioSrc && !audioSrc.startsWith('http') && !audioSrc.startsWith('blob:')) {
            const resumeMs = Math.round(Number(state.pendingResumeTime || 0) * 1000);
            state.pendingResumeTime = null;
            nativePosSec = resumeMs / 1000;
            nativeDurSec = Number(song?.duration_seconds || 0);
            nextDeck.pause();
            nextDeck.removeAttribute('src');
            window.DysaMediaBridge.playNative(audioSrc, Boolean(autoplay), resumeMs);
            setBuffering(false);
            state.isPlaying = Boolean(autoplay);
            updatePlayButtonUI();
            if (autoplay && song.id) recordPlay(song.id);
            return;
        }

        if (audioSrc) {
            const sep = audioSrc.includes('?') ? '&' : '?';
            const finalSrc = isStandalone ? audioSrc : `${audioSrc}${sep}_t=${Date.now()}`;
            if (autoplay) setBuffering(true);
            nextDeck.src = finalSrc;
            nextDeck.load();
        }
        nextDeck.playbackRate = state.speed;
        if ('preservesPitch' in nextDeck) {
            nextDeck.preservesPitch = state.preservesPitch;
        }
        nextDeck.volume = state.muted ? 0 : state.volume;

        if (autoplay && audioSrc) {
            nextDeck.play().then(() => {
                setBuffering(false);
                state.isPlaying = true;
                updatePlayButtonUI();
                if (song.id) {
                    recordPlay(song.id);
                } else {
                    ensureTrackPersisted(song).then((saved) => {
                        if (saved) recordPlay(saved.id);
                    });
                }
            }).catch(() => {
                setBuffering(false);
                state.isPlaying = false;
                updatePlayButtonUI();
            });
        } else {
            setBuffering(false);
            state.isPlaying = false;
            updatePlayButtonUI();
        }
    }

    function loadSong(songId, autoplay = true) {
        const song = getSongById(songId);
        if (!song) return;
        playTrackObject(song, autoplay);
    }

    function togglePlay() {
        ensureAudioGraph();
        const deck = currentDeck();
        if (!deck || !state.currentSongId) {
            if (boot.shareToken) {
            const shared = state.playlists.find((p) => p.share_token === boot.shareToken);
            if (shared) {
                openPlaylistDetail(shared.id);
            }
        }

        if (state.songs.length > 0) {
                loadSong(state.songs[0].id, true);
            }
            return;
        }
        if (hasNativeAudio && !getSongById(state.currentSongId)?.isLocalImport) {
            if (state.isPlaying) {
                window.DysaMediaBridge.pauseNative();
                state.isPlaying = false;
            } else {
                window.DysaMediaBridge.resumeNative();
                state.isPlaying = true;
            }
            updatePlayButtonUI();
            syncPipState();
            return;
        }
        if (deck.paused) {
            deck.play().then(() => {
                state.isPlaying = true;
                updatePlayButtonUI();
                syncPipState();
            }).catch(() => {});
        } else {
            deck.pause();
            state.isPlaying = false;
            updatePlayButtonUI();
            syncPipState();
        }
    }

    function getActiveSongPool() {
        if (state.activePlaylistTab === 'liked') {
            return state.songs.filter((s) => state.likedIds.has(Number(s.id)));
        }
        if (state.activePlaylistTab.startsWith('playlist:')) {
            const pid = Number(state.activePlaylistTab.split(':')[1]);
            const pl = state.playlists.find((p) => Number(p.id) === pid);
            if (pl) {
                return (pl.song_ids || []).map(getSongById).filter(Boolean);
            }
        }
        return state.songs;
    }

    function playNext(fromEnded = false) {
        const deck = currentDeck();
        if (fromEnded && state.repeatMode === 'one' && deck) {
            deck.currentTime = 0;
            deck.play().catch(() => {});
            return;
        }

        if (state.queue.length > 0) {
            const nextId = state.queue.shift();
            loadSong(nextId, true);
            if (state.queue.length <= 1 && state.songs.length > 1) {
                refreshAutoQueueMix(false);
            }
            return;
        }

        const pool = getActiveSongPool();
        if (pool.length === 0) return;

        if (state.shuffle) {
            const others = pool.filter((s) => Number(s.id) !== state.currentSongId);
            const pick = others.length ? others[Math.floor(Math.random() * others.length)] : pool[0];
            loadSong(pick.id, true);
            return;
        }

        const idx = pool.findIndex((s) => Number(s.id) === state.currentSongId);
        const nextIdx = idx + 1;
        if (nextIdx < pool.length) {
            loadSong(pool[nextIdx].id, true);
        } else if (state.repeatMode === 'all' || !fromEnded) {
            loadSong(pool[0].id, true);
        } else {
            state.isPlaying = false;
            updatePlayButtonUI();
        }
    }

    function playPrev() {
        const deck = currentDeck();
        if (deck && deck.currentTime > 3) {
            deck.currentTime = 0;
            return;
        }
        const pool = getActiveSongPool();
        if (!pool.length) return;
        const idx = pool.findIndex((s) => Number(s.id) === state.currentSongId);
        const prevIdx = idx > 0 ? idx - 1 : pool.length - 1;
        loadSong(pool[prevIdx].id, true);
    }

    function recordPlay(songId) {
        apiFetch(`/dysa/songs/${songId}/play`, { method: 'POST', body: JSON.stringify({ duration_listened: 30 }) })
            .then((res) => {
                if (res.stats) {
                    state.stats = res.stats;
                    renderProfileStats();
                }
            })
            .catch(() => {});
    }

    async function toggleLike(songId = state.currentSongId) {
        if (!songId) return;
        if (state.activeOnlineTrack && String(songId) === String(state.currentSongId) && !state.activeOnlineTrack.id) {
            const saved = await ensureTrackPersisted(state.activeOnlineTrack);
            if (!saved) return;
            songId = saved.id;
        }
        try {
            const res = await apiFetch(`/dysa/songs/${songId}/like`, { method: 'POST' });
            if (res.liked) {
                state.likedIds.add(Number(songId));
                showToast('Disimpan ke Liked Songs');
            } else {
                state.likedIds.delete(Number(songId));
                showToast('Dihapus dari Liked Songs');
            }
            updateLikeUI();
            renderSidebarList();
            syncPipState();
            syncNativeMediaState();
        } catch (err) {
            showToast(err.message);
        }
    }

    // =========================================================================
    // UI RENDERERS
    // =========================================================================
    function setBuffering(active) {
        if (dom.playBtn) {
            dom.playBtn.classList.toggle('is-buffering', Boolean(active));
        }
    }

    function updatePlayButtonUI() {
        if (dom.playBtn) {
            dom.playBtn.innerHTML = state.isPlaying ? SVG.pause : SVG.play;
        }
        const npPlay = document.getElementById('np-play-btn');
        if (npPlay) {
            npPlay.innerHTML = state.isPlaying ? SVG.pause : SVG.play;
        }
        [dom.playerCover, dom.heroCover, dom.rightCover].forEach((img) => {
            if (!img) return;
            img.classList.add('dysa-spinning-disc');
            img.classList.toggle('is-playing', Boolean(state.isPlaying));
        });
        const activeSong = getSongById(state.currentSongId) || state.activeOnlineTrack;
        if ('mediaSession' in navigator) {
            navigator.mediaSession.playbackState = state.isPlaying ? 'playing' : 'paused';
        }
        notifyNativeAudioState(activeSong, state.isPlaying);
    }

    function updateLikeUI() {
        const liked = state.currentSongId && state.likedIds.has(Number(state.currentSongId));
        if (dom.likeBtn) {
            dom.likeBtn.innerHTML = liked ? SVG.heartFill : SVG.heart;
            dom.likeBtn.classList.toggle('is-liked', Boolean(liked));
        }
        if (dom.likedCount) {
            dom.likedCount.textContent = `${state.likedIds.size} lagu`;
        }
    }

    function conciseBio(raw, maxSentences = 3) {
        if (!raw) return 'Memuat biografi artis...';
        const sentences = String(raw).replace(/\s+/g, ' ').trim().match(/[^.!?]+[.!?]+/g);
        if (!sentences || sentences.length === 0) return String(raw).slice(0, 220);
        return sentences.slice(0, maxSentences).join(' ').trim();
    }

    function renderRightArtistCard(song, artist) {
        const photo = safeCover(artist?.avatar_url || song?.cover_url);
        if (dom.rightArtistPhoto) {
            dom.rightArtistPhoto.src = photo;
            dom.rightArtistPhoto.onerror = () => { dom.rightArtistPhoto.src = FALLBACK_COVER; };
        }
        if (dom.rightArtistName) dom.rightArtistName.textContent = artist?.name || song?.artist_name || '-';
        if (dom.rightArtistListeners) {
            const count = Number(artist?.monthly_listeners || 0);
            dom.rightArtistListeners.textContent = count > 0
                ? `${count.toLocaleString('id-ID')} pendengar bulanan`
                : 'Artis DYSA';
        }
        if (dom.rightArtistTags) {
            const tags = [artist?.genre || song?.genre, artist?.origin].filter(Boolean);
            dom.rightArtistTags.innerHTML = tags.map((t) => `<span class="artist-tag-pill">${esc(t)}</span>`).join('');
        }
        if (dom.rightArtistBio) {
            dom.rightArtistBio.textContent = conciseBio(artist?.bio || `${song?.artist_name} — ${song?.genre || 'Music'}`);
        }
    }

    function updateActiveTrackHighlight() {
        document.querySelectorAll('#playlist-box [data-song-id]').forEach((el) => {
            el.classList.toggle('is-active', Number(el.dataset.songId) === Number(state.currentSongId));
        });
    }

    function updateNowPlayingUI(song) {
        const cover = safeCover(song.cover_url);
        [dom.playerCover, dom.heroCover, dom.rightCover].forEach((img) => {
            if (!img) return;
            img.classList.add('dysa-spinning-disc');
            img.classList.toggle('is-playing', Boolean(state.isPlaying));
            if (img.getAttribute('src') !== cover) {
                img.classList.add('cover-updating');
                img.src = cover;
                img.onerror = () => { img.src = FALLBACK_COVER; };
                requestAnimationFrame(() => requestAnimationFrame(() => img.classList.remove('cover-updating')));
            }
        });
        if (dom.playerTitle) dom.playerTitle.textContent = song.title;
        if (dom.playerArtistBtn) dom.playerArtistBtn.textContent = song.artist_name;
        if (dom.heroTitle) dom.heroTitle.textContent = song.title;
        if (dom.heroArtistBtn) dom.heroArtistBtn.textContent = song.artist_name;
        if (dom.rightTitle) dom.rightTitle.textContent = song.title;
        if (dom.rightArtist) dom.rightArtist.textContent = `${song.artist_name} · ${song.album_name || 'Single'}`;

        const artist = state.artists.find((a) => a.name.toLowerCase() === String(song.artist_name).toLowerCase());
        renderRightArtistCard(song, artist);

        if (!artist || !artist.bio || artist.bio.includes('katalog DYSA') || artist.bio.includes('katalog streaming DYSA')) {
            apiFetch(`/dysa/artist/info?name=${encodeURIComponent(song.artist_name)}`)
                .then((res) => {
                    if (res.artist) {
                        const idx = state.artists.findIndex((a) => a.name.toLowerCase() === res.artist.name.toLowerCase());
                        if (idx >= 0) state.artists[idx] = res.artist;
                        else state.artists.push(res.artist);
                        if (getSongById(state.currentSongId)?.artist_name === song.artist_name) {
                            renderRightArtistCard(song, res.artist);
                        }
                    }
                })
                .catch(() => {});
        }

        updateLikeUI();
    }

    function setView(viewName, pushHistory = true, direction = 'auto') {
        const prevView = state.activeView;
        state.activeView = viewName;
        if (pushHistory && state.navStack[state.navIndex] !== viewName) {
            state.navStack = state.navStack.slice(0, state.navIndex + 1);
            state.navStack.push(viewName);
            state.navIndex = state.navStack.length - 1;
        }

        const enterClass = direction === 'back'
            ? 'dysa-view-enter-back'
            : direction === 'fwd'
                ? 'dysa-view-enter-fwd'
                : 'dysa-view-enter';

        document.querySelectorAll('.view-section').forEach((sec) => {
            const isTarget = sec.id === `view-${viewName}`;
            sec.classList.remove('dysa-view-enter', 'dysa-view-enter-back', 'dysa-view-enter-fwd', 'dysa-view-active');
            sec.classList.toggle('is-active', isTarget);
            if (isTarget) {
                if (prevView !== viewName) {
                    sec.classList.add(enterClass);
                    requestAnimationFrame(() => requestAnimationFrame(() => sec.classList.add('dysa-view-active')));
                } else {
                    sec.classList.add('dysa-view-active');
                }
            }
        });

        if (dom.workspace) {
            dom.workspace.classList.toggle('on-lyrics-view', viewName === 'now-playing');
        }
        if (dom.navBackBtn) dom.navBackBtn.disabled = state.navIndex <= 0;
        if (dom.navFwdBtn) dom.navFwdBtn.disabled = state.navIndex >= state.navStack.length - 1;
        if (dom.homeNavBtn) dom.homeNavBtn.classList.toggle('is-active', viewName === 'home');
        if (dom.lyricsNavBtn) dom.lyricsNavBtn.classList.toggle('is-active', viewName === 'now-playing');
    }

    function renderPlaylistTabs() {
        if (!dom.viewSegmented) return;
        const tabs = [
            { id: 'all', label: 'Semua Lagu' },
            ...state.playlists.map((p) => ({ id: `playlist:${p.id}`, label: `${p.name} (${(p.song_ids || []).length})` })),
        ];

        const sliderHtml = '<div class="view-slider" id="view-slider" aria-hidden="true"></div>';
        dom.viewSegmented.innerHTML = sliderHtml + tabs.map((t) =>
            `<button type="button" class="view-tab-btn ${state.activePlaylistTab === t.id ? 'is-active' : ''}" data-tab="${esc(t.id)}">${esc(t.label)}</button>`
        ).join('');

        if (dom.backToAllBtn) {
            dom.backToAllBtn.style.display = state.activePlaylistTab === 'all' ? 'none' : 'inline-flex';
        }
        positionViewSlider();
    }

    function positionViewSlider() {
        const slider = document.getElementById('view-slider');
        const activeBtn = dom.viewSegmented?.querySelector('.view-tab-btn.is-active');
        if (!slider || !activeBtn) return;
        slider.style.width = `${activeBtn.offsetWidth}px`;
        slider.style.transform = `translateX(${activeBtn.offsetLeft - 4}px)`;
    }

    function renderSidebarList() {
        if (!dom.playlistBox) return;

        if (state.sidebarFilter === 'artists') {
            if (dom.activePlaylistHeading) dom.activePlaylistHeading.textContent = 'Daftar Artis';
            const list = [...state.artists].sort((a, b) => a.name.localeCompare(b.name));
            dom.playlistBox.innerHTML = list.map((a) => `
                <button type="button" class="track-item" data-open-artist="${esc(a.name)}">
                    <img class="track-item-cover" src="${esc(safeCover(a.avatar_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                    <div class="library-meta">
                        <div class="library-title">${esc(a.name)}</div>
                        <div class="library-sub">${esc(a.genre || 'Artis')}</div>
                    </div>
                </button>
            `).join('');
            return;
        }

        let pool = getActiveSongPool();
        if (state.sidebarSort === 'az') {
            pool = [...pool].sort((a, b) => a.title.localeCompare(b.title));
        }

        if (dom.activePlaylistHeading) {
            if (state.activePlaylistTab === 'liked') {
                dom.activePlaylistHeading.textContent = 'Liked Songs';
            } else if (state.activePlaylistTab.startsWith('playlist:')) {
                const pid = Number(state.activePlaylistTab.split(':')[1]);
                const pl = state.playlists.find((p) => Number(p.id) === pid);
                dom.activePlaylistHeading.textContent = pl ? pl.name : 'Playlist';
            } else {
                dom.activePlaylistHeading.textContent = 'Daftar Lagu';
            }
        }

        if (!pool.length) {
            dom.playlistBox.innerHTML = '<div style="padding:14px;font-size:12px;color:var(--text-muted);">Belum ada lagu di koleksi ini.</div>';
            return;
        }

        dom.playlistBox.innerHTML = pool.map((s, idx) => `
            <div class="track-item song-item ${Number(s.id) === state.currentSongId ? 'is-active' : ''}" data-song-id="${s.id}" data-song-index="${idx}" role="button" tabindex="0">
                <img class="track-item-cover" src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                <div class="library-meta">
                    <div class="library-title">${esc(s.title)}</div>
                    <div class="library-sub">${esc(s.artist_name)}</div>
                </div>
                <button type="button" class="icon-btn track-more-btn" data-song-menu="${s.id}" aria-label="Menu lagu">⋮</button>
            </div>
        `).join('');
    }

    function renderHomeView() {
        const hour = new Date().getHours();
        const greet = hour < 11 ? 'Selamat Pagi' : hour < 15 ? 'Selamat Siang' : hour < 19 ? 'Selamat Sore' : 'Selamat Malam';
        const gEl = document.getElementById('home-greeting');
        if (gEl) gEl.textContent = `${greet}, ${state.profile.name || 'Pendengar DYSA'}`;

        if (dom.homeQuickGrid) {
            const quickItems = [
                { type: 'liked', title: 'Liked Songs', cover: safeCover(state.songs[0]?.cover_url) },
                ...state.playlists.slice(0, 5).map((p) => ({ type: 'playlist', id: p.id, title: p.name, playlist: p })),
            ];
            dom.homeQuickGrid.innerHTML = quickItems.map((item) => {
                if (item.type === 'playlist') {
                    return `<button type="button" class="quick-card" data-open-playlist="${item.id}">
                        ${renderPlaylistMosaicHtml(item.playlist, 58)}
                        <span class="quick-card-title">${esc(item.title)}</span>
                    </button>`;
                }
                return `<button type="button" class="quick-card" id="home-liked-card">
                    <img src="${esc(item.cover)}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                    <span class="quick-card-title">Liked Songs (${state.likedIds.size})</span>
                </button>`;
            }).join('');
        }

        if (dom.homeSmartMixes) {
            const mixes = [
                {
                    id: 'on-repeat',
                    title: 'On Repeat',
                    sub: 'Lagu paling sering diputar',
                    songs: [...state.songs].sort((a, b) => (b.play_count || 0) - (a.play_count || 0)).slice(0, 6),
                },
                {
                    id: 'recent-adds',
                    title: 'Baru Ditambahkan',
                    sub: 'Rilisan terbaru di DYSA',
                    songs: [...state.songs].slice(-6).reverse(),
                },
                {
                    id: 'chill-mix',
                    title: 'DYSA Chill Mix',
                    sub: 'Kurasi atmosferik & santai',
                    songs: [...state.songs].slice(0, 6),
                },
                {
                    id: 'liked-radio',
                    title: 'Liked Songs Radio',
                    sub: `${state.likedIds.size} lagu favoritmu`,
                    songs: state.songs.filter((s) => state.likedIds.has(Number(s.id))),
                },
            ];

            dom.homeSmartMixes.innerHTML = mixes.map((mix) => {
                const covers = mix.songs.map((s) => safeCover(s.cover_url));
                const mosaic = covers.length >= 4
                    ? `<div class="mosaic-cover" style="width:100%;height:100%;">${covers.slice(0, 4).map((c) => `<img src="${esc(c)}" alt="" onerror="this.src='${FALLBACK_COVER}'">`).join('')}</div>`
                    : `<img src="${esc(covers[0] || FALLBACK_COVER)}" alt="" onerror="this.src='${FALLBACK_COVER}'">`;

                return `<button type="button" class="media-card" data-smart-mix="${mix.id}">
                    <div class="media-card-cover-wrap">
                        ${mosaic}
                        <span class="media-card-play">${SVG.play}</span>
                    </div>
                    <div class="media-card-title">${esc(mix.title)}</div>
                    <div class="media-card-sub">${esc(mix.sub)}</div>
                </button>`;
            }).join('');
        }

        if (dom.homeTrendingGrid) {
            dom.homeTrendingGrid.innerHTML = state.trendingTracks.length
                ? state.trendingTracks.map((t) => `
                    <button type="button" class="media-card" data-online-key="${esc(t._onlineKey)}">
                        <div class="media-card-cover-wrap">
                            <img src="${esc(safeCover(t.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                            <span class="media-card-play">${SVG.play}</span>
                        </div>
                        <div class="media-card-title">${esc(t.title)}</div>
                        <div class="media-card-sub">${esc(t.artist_name)}</div>
                    </button>
                `).join('')
                : '<div style="font-size:12px;color:var(--text-muted);">Memuat lagu trending...</div>';
        }

        if (dom.homeTracksGrid) {
            dom.homeTracksGrid.innerHTML = state.songs.map((s, idx) => `
                <button type="button" class="media-card is-stagger-in" style="--stagger-i:${Math.min(idx, 12)}" data-song-id="${s.id}">
                    <div class="media-card-cover-wrap">
                        <img src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                        <span class="media-card-play">${SVG.play}</span>
                    </div>
                    <div class="media-card-title">${esc(s.title)}</div>
                    <div class="media-card-sub">${esc(s.artist_name)}</div>
                </button>
            `).join('');
        }
    }

    function openPlaylistDetail(playlistId) {
        const pl = state.playlists.find((p) => Number(p.id) === Number(playlistId));
        if (!pl) return;
        state.selectedPlaylistId = pl.id;
        const songs = (pl.song_ids || []).map(getSongById).filter(Boolean);
        const totalMin = Math.max(1, Math.round(songs.reduce((acc, s) => acc + (Number(s.duration) || 0), 0) / 60));

        if (dom.plDetailCover) {
            dom.plDetailCover.src = safeCover(pl.cover_url || songs[0]?.cover_url);
            dom.plDetailCover.onerror = () => { dom.plDetailCover.src = FALLBACK_COVER; };
        }
        if (dom.plDetailType) dom.plDetailType.textContent = pl.pinned_order ? 'PLAYLIST · DISEMATKAN' : 'PLAYLIST';
        if (dom.plDetailTitle) dom.plDetailTitle.textContent = pl.name;
        if (dom.plDetailDesc) dom.plDetailDesc.textContent = pl.description || 'Koleksi playlist pribadi DYSA';
        if (dom.plDetailMeta) dom.plDetailMeta.textContent = `${songs.length} lagu · ~${totalMin} mnt`;

        if (dom.plDetailPlayBtn) {
            dom.plDetailPlayBtn.onclick = () => {
                if (!songs.length) return;
                state.activePlaylistTab = `playlist:${pl.id}`;
                state.queue = songs.slice(1).map((s) => Number(s.id));
                loadSong(songs[0].id, true);
            };
        }

        if (dom.plDetailShuffleBtn) {
            dom.plDetailShuffleBtn.onclick = () => {
                if (!songs.length) return;
                const shuffled = [...songs].sort(() => Math.random() - 0.5);
                state.activePlaylistTab = `playlist:${pl.id}`;
                state.queue = shuffled.slice(1).map((s) => Number(s.id));
                loadSong(shuffled[0].id, true);
            };
        }

        if (dom.plDetailPinBtn) {
            dom.plDetailPinBtn.style.display = 'inline-flex';
            dom.plDetailPinBtn.textContent = pl.pinned_order ? 'Unpin' : 'Pin';
            dom.plDetailPinBtn.classList.toggle('is-active', Boolean(pl.pinned_order));
            dom.plDetailPinBtn.onclick = async () => {
                try {
                    const res = await apiFetch(`/dysa/playlists/${pl.id}`, {
                        method: 'PUT',
                        body: JSON.stringify({ toggle_pin: true }),
                    });
                    if (res.playlist) {
                        pl.pinned_order = res.playlist.pinned_order;
                        openPlaylistDetail(pl.id);
                        renderPlaylistTabs();
                        showToast(pl.pinned_order ? 'Playlist disematkan' : 'Sematan dilepas');
                    }
                } catch (err) {
                    showToast(err.message);
                }
            };
        }

        if (dom.plDetailShareBtn) {
            dom.plDetailShareBtn.style.display = pl.share_token ? 'inline-flex' : 'none';
            dom.plDetailShareBtn.onclick = async () => {
                const url = `${window.location.origin}/playlist/${pl.share_token}`;
                try {
                    await navigator.clipboard.writeText(url);
                    showToast('Link playlist disalin ke clipboard');
                } catch {
                    showToast(url);
                }
            };
        }

        if (dom.plDetailEditBtn) {
            dom.plDetailEditBtn.style.display = 'inline-flex';
            dom.plDetailEditBtn.onclick = () => {
                if (!dom.dynamicModal || !dom.dynamicModalTitle || !dom.dynamicModalBody) return;
                dom.dynamicModalTitle.textContent = `Edit Playlist: ${pl.name}`;
                dom.dynamicModalBody.innerHTML = `
                    <form id="edit-playlist-form" style="display:flex;flex-direction:column;gap:10px;">
                        <input type="text" name="name" class="glass-input" value="${esc(pl.name)}" required placeholder="Nama playlist">
                        <input type="text" name="description" class="glass-input" value="${esc(pl.description || '')}" placeholder="Deskripsi">
                        <input type="url" name="cover_url" class="glass-input" value="${esc(pl.cover_url || '')}" placeholder="URL Cover (opsional)">
                        <button type="submit" class="btn-primary-mono" style="justify-content:center;">Simpan Perubahan</button>
                    </form>
                `;
                dom.dynamicModal.classList.add('is-open');
                document.getElementById('edit-playlist-form')?.addEventListener('submit', async (ev) => {
                    ev.preventDefault();
                    const fd = new FormData(ev.target);
                    try {
                        const res = await apiFetch(`/dysa/playlists/${pl.id}`, {
                            method: 'PUT',
                            body: JSON.stringify({
                                name: fd.get('name'),
                                description: fd.get('description'),
                                cover_url: fd.get('cover_url') || null,
                            }),
                        });
                        if (res.playlist) {
                            Object.assign(pl, res.playlist);
                            openPlaylistDetail(pl.id);
                            renderPlaylistTabs();
                            renderHomeView();
                            dom.dynamicModal.classList.remove('is-open');
                            showToast('Playlist diperbarui');
                        }
                    } catch (err) {
                        showToast(err.message);
                    }
                });
            };
        }

        if (dom.plDetailDelBtn) {
            dom.plDetailDelBtn.style.display = 'inline-flex';
            dom.plDetailDelBtn.onclick = () => deletePlaylist(pl.id);
        }

        const renderRows = (filterText = '') => {
            if (!dom.plDetailTbody) return;
            const q = filterText.trim().toLowerCase();
            const filtered = q
                ? songs.filter((s) => `${s.title} ${s.artist_name} ${s.album_name || ''}`.toLowerCase().includes(q))
                : songs;

            if (!filtered.length) {
                dom.plDetailTbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:18px;">Tidak ada lagu di playlist ini.</td></tr>';
                return;
            }

            dom.plDetailTbody.innerHTML = filtered.map((s, idx) => `
                <tr class="${Number(s.id) === state.currentSongId ? 'is-active' : ''}" draggable="true" data-pl-song-id="${s.id}" data-song-id="${s.id}">
                    <td style="color:var(--text-muted);">${idx + 1}</td>
                    <td>
                        <div class="track-main">
                            <img src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                            <div style="min-width:0;">
                                <div class="track-title">${esc(s.title)}</div>
                                <div class="track-artist">${esc(s.artist_name)}</div>
                            </div>
                        </div>
                    </td>
                    <td style="color:var(--text-secondary);">${esc(s.album_name || '-')}</td>
                    <td style="color:var(--text-muted);font-size:12px;">${esc((pl.added_dates && pl.added_dates[s.id]) || 'Baru saja')}</td>
                    <td class="track-duration">${formatTime(s.duration)}</td>
                    <td style="text-align:right;">
                        <button type="button" class="icon-btn" data-remove-from-pl="${s.id}" title="Hapus dari playlist">×</button>
                    </td>
                </tr>
            `).join('');

            let dragSrcId = null;
            dom.plDetailTbody.querySelectorAll('tr[draggable="true"]').forEach((row) => {
                row.addEventListener('dragstart', () => {
                    dragSrcId = Number(row.dataset.plSongId);
                    row.classList.add('is-dragging');
                });
                row.addEventListener('dragend', () => row.classList.remove('is-dragging'));
                row.addEventListener('dragover', (e) => e.preventDefault());
                row.addEventListener('drop', async (e) => {
                    e.preventDefault();
                    const targetId = Number(row.dataset.plSongId);
                    if (!dragSrcId || !targetId || dragSrcId === targetId) return;
                    const ids = [...(pl.song_ids || [])].map(Number);
                    const fromIdx = ids.indexOf(dragSrcId);
                    const toIdx = ids.indexOf(targetId);
                    if (fromIdx < 0 || toIdx < 0) return;
                    ids.splice(fromIdx, 1);
                    ids.splice(toIdx, 0, dragSrcId);
                    pl.song_ids = ids;
                    openPlaylistDetail(pl.id);
                    try {
                        await apiFetch(`/dysa/playlists/${pl.id}/reorder`, {
                            method: 'PUT',
                            body: JSON.stringify({ song_ids: ids }),
                        });
                        renderSidebarList();
                        showToast('Urutan playlist disimpan');
                    } catch (err) {
                        showToast(err.message);
                    }
                });
            });
        };

        if (dom.plFilterInput) {
            dom.plFilterInput.value = '';
            dom.plFilterInput.oninput = (e) => renderRows(e.target.value);
        }
        renderRows();
        setView('playlist-detail', true, 'fwd');
    }

    function openAlbumDetail(albumName, artistName = '') {
        const targetAlbum = String(albumName || 'Single').trim();
        const songs = state.songs.filter((s) =>
            String(s.album_name || 'Single').toLowerCase() === targetAlbum.toLowerCase()
            && (!artistName || String(s.artist_name).toLowerCase() === String(artistName).toLowerCase())
        );
        const first = songs[0];

        if (dom.albumDetailHeader) {
            dom.albumDetailHeader.innerHTML = `
                <div class="detail-hero">
                    <img class="detail-cover" src="${esc(safeCover(first?.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                    <div class="detail-info">
                        <div class="detail-kicker">Album</div>
                        <h1 class="detail-title">${esc(targetAlbum)}</h1>
                        <div class="detail-sub">${esc(first?.artist_name || artistName || 'DYSA')} · ${esc(first?.release_year || '')} · ${songs.length} lagu</div>
                        <div class="detail-actions">
                            <button type="button" class="btn-primary-mono" id="album-play-all-btn">${SVG.play} Putar Album</button>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('album-play-all-btn')?.addEventListener('click', () => {
                if (songs.length) loadSong(songs[0].id, true);
            });
        }

        if (dom.albumDetailTracks) {
            dom.albumDetailTracks.innerHTML = `<div class="track-table">${songs.map((s, idx) => `
                <div class="track-row ${Number(s.id) === state.currentSongId ? 'is-active' : ''}" data-song-id="${s.id}">
                    <span class="track-num">${idx + 1}</span>
                    <div class="track-main">
                        <img src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                        <div style="min-width:0;">
                            <div class="track-title">${esc(s.title)}</div>
                            <div class="track-artist">${esc(s.artist_name)}</div>
                        </div>
                    </div>
                    <div class="track-album">${esc(s.genre || '-')}</div>
                    <div class="track-duration">${formatTime(s.duration)}</div>
                    <span></span>
                </div>
            `).join('')}</div>`;
        }
        setView('album-detail', true, 'fwd');
    }

    function openArtistDetail(artistName) {
        let artist = state.artists.find((a) => a.name.toLowerCase() === String(artistName).toLowerCase()) || {
            name: artistName,
            bio: 'Memuat biografi artis...',
            monthly_listeners: 185000,
        };
        const songs = state.songs.filter((s) => s.artist_name.toLowerCase() === String(artistName).toLowerCase());
        state.selectedArtistName = artist.name;

        const renderDetail = (art) => {
            if (dom.artistDetailCover) {
                dom.artistDetailCover.src = safeCover(art.avatar_url || songs[0]?.cover_url);
                dom.artistDetailCover.onerror = () => { dom.artistDetailCover.src = FALLBACK_COVER; };
            }
            if (dom.artistDetailName) dom.artistDetailName.textContent = art.name;
            if (dom.artistDetailMeta) {
                const listeners = Number(art.monthly_listeners || 0).toLocaleString('id-ID');
                dom.artistDetailMeta.textContent = [
                    `${listeners} pendengar bulanan`,
                    art.genre,
                    art.origin,
                ].filter(Boolean).join(' · ');
            }
            if (dom.artistDetailBio) {
                dom.artistDetailBio.textContent = art.bio || 'Belum ada biografi.';
            }
            if (dom.artistFollowBtn) {
                dom.artistFollowBtn.textContent = art.is_followed ? 'Mengikuti' : 'Ikuti';
                dom.artistFollowBtn.classList.toggle('is-active', Boolean(art.is_followed));
            }
        };

        renderDetail(artist);

        if (dom.artistPlayBtn) {
            dom.artistPlayBtn.onclick = () => {
                if (songs.length) loadSong(songs[0].id, true);
            };
        }

        if (dom.artistFollowBtn) {
            dom.artistFollowBtn.onclick = async () => {
                let target = state.artists.find((a) => a.name.toLowerCase() === String(artistName).toLowerCase());
                if (!target?.id) {
                    const fetched = await apiFetch(`/dysa/artist/info?name=${encodeURIComponent(artistName)}`).catch(() => ({}));
                    if (fetched.artist) {
                        target = fetched.artist;
                        state.artists.push(target);
                    }
                }
                if (!target?.id) return;
                try {
                    const res = await apiFetch(`/dysa/artists/${target.id}/follow`, { method: 'POST' });
                    target.is_followed = Boolean(res.is_followed);
                    renderDetail(target);
                    showToast(target.is_followed ? `Mengikuti ${target.name}` : `Berhenti mengikuti ${target.name}`);
                } catch (err) {
                    showToast(err.message);
                }
            };
        }

        if (dom.artistTracksList) {
            dom.artistTracksList.innerHTML = songs.map((s, idx) => `
                <div class="track-row ${Number(s.id) === state.currentSongId ? 'is-active' : ''}" data-song-id="${s.id}">
                    <span class="track-num">${idx + 1}</span>
                    <div class="track-main">
                        <img src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                        <div style="min-width:0;">
                            <div class="track-title">${esc(s.title)}</div>
                            <div class="track-artist">${esc(s.album_name || 'Single')}</div>
                        </div>
                    </div>
                    <div class="track-album">${esc(s.genre || '-')}</div>
                    <div class="track-duration">${formatTime(s.duration)}</div>
                    <span></span>
                </div>
            `).join('');
        }

        if (dom.artistAlbumsGrid) {
            const albums = new Map();
            songs.forEach((s) => {
                const key = s.album_name || 'Single';
                if (!albums.has(key)) albums.set(key, s);
            });
            dom.artistAlbumsGrid.innerHTML = Array.from(albums.entries()).map(([albumName, s]) => `
                <button type="button" class="media-card" data-song-id="${s.id}">
                    <div class="media-card-cover-wrap">
                        <img src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                        <span class="media-card-play">${SVG.play}</span>
                    </div>
                    <div class="media-card-title">${esc(albumName)}</div>
                    <div class="media-card-sub">${esc(s.release_year || '')}</div>
                </button>
            `).join('');
        }

        setView('artist-detail', true, 'fwd');

        if (!artist.id || !artist.bio || artist.bio.includes('katalog')) {
            apiFetch(`/dysa/artist/info?name=${encodeURIComponent(artistName)}`)
                .then((res) => {
                    if (res.artist) {
                        const idx = state.artists.findIndex((a) => a.name.toLowerCase() === res.artist.name.toLowerCase());
                        if (idx >= 0) state.artists[idx] = res.artist;
                        else state.artists.push(res.artist);
                        if (state.selectedArtistName === res.artist.name) {
                            renderDetail(res.artist);
                        }
                    }
                })
                .catch(() => {});
        }
    }

    function renderQueueDrawer() {
        const mixLabel = document.getElementById('queue-mix-label');
        if (mixLabel) {
            const bp = QUEUE_MIX_BLUEPRINTS.find((m) => m.id === activeMixId);
            mixLabel.textContent = bp ? `Auto Mix: ${bp.name}` : 'Berikutnya di Antrian';
        }
        if (dom.queueCountBadge) {
            dom.queueCountBadge.textContent = String(state.queue.length);
        }
        const cur = getSongById(state.currentSongId);
        if (dom.queueNowPlaying) {
            dom.queueNowPlaying.innerHTML = cur ? `
                <div class="right-queue-item" style="background:var(--glass-bg-subtle);border:var(--glass-border);">
                    <img src="${esc(safeCover(cur.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                    <div class="library-meta">
                        <div class="library-title">${esc(cur.title)}</div>
                        <div class="library-sub">${esc(cur.artist_name)}</div>
                    </div>
                </div>
            ` : '-';
        }
        if (dom.queueDrawerList) {
            dom.queueDrawerList.innerHTML = state.queue.length
                ? state.queue.map((id, i) => {
                    const s = getSongById(id);
                    if (!s) return '';
                    return `<li class="right-queue-item" data-queue-idx="${i}">
                        <img src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                        <div class="library-meta">
                            <div class="library-title">${esc(s.title)}</div>
                            <div class="library-sub">${esc(s.artist_name)}</div>
                        </div>
                        <button type="button" class="icon-btn" data-queue-remove="${i}">×</button>
                    </li>`;
                }).join('')
                : '<li style="font-size:12px;color:var(--text-muted);padding:8px;">Antrian kosong. Klik kanan lagu untuk menambah ke antrian.</li>';
        }
        if (dom.rightNextQueue) {
            const nextId = state.queue[0] || (() => {
                const pool = getActiveSongPool();
                const idx = pool.findIndex((s) => Number(s.id) === state.currentSongId);
                return pool[(idx + 1) % Math.max(1, pool.length)]?.id;
            })();
            const nextSong = getSongById(nextId);
            dom.rightNextQueue.innerHTML = nextSong ? `
                <button type="button" class="right-queue-item" data-song-id="${nextSong.id}" style="width:100%;">
                    <img src="${esc(safeCover(nextSong.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                    <div class="library-meta">
                        <div class="library-title">${esc(nextSong.title)}</div>
                        <div class="library-sub">${esc(nextSong.artist_name)}</div>
                    </div>
                </button>
            ` : '-';
        }
    }

    function renderProfileStats() {
        if (dom.statMinutes) dom.statMinutes.textContent = `${state.stats.total_minutes || 0} mnt`;
        if (dom.statPlays) dom.statPlays.textContent = String(state.stats.total_plays || 0);
        if (dom.statLikes) dom.statLikes.textContent = String(state.likedIds.size);
        if (dom.profileNameInput) dom.profileNameInput.value = state.profile.name || '';
        if (dom.profileBioInput) dom.profileBioInput.value = state.profile.bio || '';
        if (dom.profileHistoryList) {
            dom.profileHistoryList.innerHTML = state.history.map((h) => `
                <li class="right-queue-item" data-song-id="${h.song_id}">
                    <div class="library-meta">
                        <div class="library-title">${esc(h.title || 'Lagu')}</div>
                        <div class="library-sub">${esc(h.artist_name || '')} · ${esc(h.played_at || '')}</div>
                    </div>
                </li>
            `).join('');
        }
    }

    // =========================================================================
    // DOCUMENT PICTURE-IN-PICTURE (360x220 MONOCHROME GLASS)
    // =========================================================================
    async function openDocumentPip() {
        if (!('documentPictureInPicture' in window)) {
            showToast('Browser ini belum mendukung Document Picture-in-Picture.');
            return;
        }
        if (state.pipWindow && !state.pipWindow.closed) {
            state.pipWindow.focus();
            return;
        }
        try {
            const pip = await window.documentPictureInPicture.requestWindow({ width: 360, height: 220 });
            state.pipWindow = pip;

            const style = pip.document.createElement('style');
            style.textContent = `
                * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', -apple-system, sans-serif; }
                body {
                    background: #0D0F14;
                    color: #F8FAFC;
                    height: 100vh;
                    padding: 12px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    gap: 8px;
                    overflow: hidden;
                    user-select: none;
                }
                .pip-card {
                    flex: 1;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    padding: 12px;
                    border-radius: 16px;
                    background: rgba(18, 20, 24, 0.72);
                    border: 1px solid rgba(255, 255, 255, 0.14);
                    backdrop-filter: blur(20px);
                }
                .pip-top { display: flex; align-items: center; gap: 10px; min-width: 0; }
                .pip-cover { width: 56px; height: 56px; border-radius: 10px; object-fit: cover; border: 1px solid rgba(255,255,255,0.18); flex-shrink: 0; }
                .pip-meta { flex: 1; min-width: 0; }
                .pip-title { font-size: 13.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                .pip-artist { font-size: 11.5px; color: #CBD5E1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
                .pip-vibe { display: inline-block; margin-top: 4px; padding: 2px 8px; border-radius: 9999px; font-size: 10px; font-weight: 600; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.14); color: #CBD5E1; }
                .pip-lyric { font-size: 11.5px; color: #CBD5E1; text-align: center; line-height: 1.3; min-height: 30px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
                .pip-progress { display: flex; align-items: center; gap: 8px; font-size: 10px; color: #94A3B8; font-variant-numeric: tabular-nums; }
                .pip-range { -webkit-appearance: none; flex: 1; height: 4px; border-radius: 9999px; background: rgba(255,255,255,0.2); outline: none; cursor: pointer; }
                .pip-range::-webkit-slider-thumb { -webkit-appearance: none; width: 10px; height: 10px; border-radius: 50%; background: #FFFFFF; }
                .pip-controls { display: flex; align-items: center; justify-content: center; gap: 14px; }
                .pip-btn { width: 28px; height: 28px; border-radius: 50%; border: none; background: transparent; color: #CBD5E1; display: grid; place-items: center; cursor: pointer; }
                .pip-btn:hover { color: #FFFFFF; background: rgba(255,255,255,0.08); }
                .pip-btn.is-active { color: #FFFFFF; }
                .pip-btn.is-liked { color: #22C55E; }
                .pip-play { width: 34px; height: 34px; border-radius: 50%; border: none; background: #FFFFFF; color: #0F172A; display: grid; place-items: center; cursor: pointer; }
            `;
            pip.document.head.appendChild(style);
            pip.document.body.innerHTML = `
                <div class="pip-card">
                    <div class="pip-top">
                        <img class="pip-cover" id="pip-cover" src="${FALLBACK_COVER}" alt="">
                        <div class="pip-meta">
                            <div class="pip-title" id="pip-title">-</div>
                            <div class="pip-artist" id="pip-artist">-</div>
                            <span class="pip-vibe" id="pip-vibe">Normal</span>
                        </div>
                        <button type="button" class="pip-btn" id="pip-like">${SVG.heart}</button>
                    </div>
                    <div class="pip-lyric" id="pip-lyric">Memuat lirik...</div>
                    <div class="pip-progress">
                        <span id="pip-cur">0:00</span>
                        <input type="range" class="pip-range" id="pip-range" min="0" max="100" value="0" step="0.5">
                        <span id="pip-dur">0:00</span>
                    </div>
                    <div class="pip-controls">
                        <button type="button" class="pip-btn" id="pip-shuffle">${SVG.shuffle}</button>
                        <button type="button" class="pip-btn" id="pip-prev">${SVG.prev}</button>
                        <button type="button" class="pip-play" id="pip-play">${SVG.play}</button>
                        <button type="button" class="pip-btn" id="pip-next">${SVG.next}</button>
                        <button type="button" class="pip-btn" id="pip-repeat">${SVG.repeat}</button>
                    </div>
                </div>
            `;

            pip.document.getElementById('pip-play').addEventListener('click', togglePlay);
            pip.document.getElementById('pip-prev').addEventListener('click', playPrev);
            pip.document.getElementById('pip-next').addEventListener('click', () => playNext(false));
            pip.document.getElementById('pip-like').addEventListener('click', () => toggleLike());
            pip.document.getElementById('pip-shuffle').addEventListener('click', () => dom.shuffleBtn?.click());
            pip.document.getElementById('pip-repeat').addEventListener('click', () => dom.repeatBtn?.click());
            pip.document.getElementById('pip-range').addEventListener('input', (e) => {
                const deck = currentDeck();
                if (deck && deck.duration) {
                    deck.currentTime = (Number(e.target.value) / 100) * deck.duration;
                }
            });

            pip.addEventListener('pagehide', () => { state.pipWindow = null; });
            syncPipState();
            syncPipLyrics();
        } catch (err) {
            showToast('Gagal membuka Mini Player PiP.');
        }
    }

    function syncPipState() {
        const pip = state.pipWindow;
        if (!pip || pip.closed) return;
        const song = getSongById(state.currentSongId);
        if (!song) return;
        const doc = pip.document;
        const cov = doc.getElementById('pip-cover');
        if (cov) cov.src = safeCover(song.cover_url);
        const ttl = doc.getElementById('pip-title');
        if (ttl) ttl.textContent = song.title;
        const art = doc.getElementById('pip-artist');
        if (art) art.textContent = song.artist_name;
        const vib = doc.getElementById('pip-vibe');
        if (vib) vib.textContent = vibeLabel(state.vibe);
        const playBtn = doc.getElementById('pip-play');
        if (playBtn) playBtn.innerHTML = state.isPlaying ? SVG.pause : SVG.play;
        const likeBtn = doc.getElementById('pip-like');
        if (likeBtn) {
            const liked = state.likedIds.has(Number(song.id));
            likeBtn.innerHTML = liked ? SVG.heartFill : SVG.heart;
            likeBtn.classList.toggle('is-liked', liked);
        }
        doc.getElementById('pip-shuffle')?.classList.toggle('is-active', state.shuffle);
        doc.getElementById('pip-repeat')?.classList.toggle('is-active', state.repeatMode !== 'off');
    }

    function syncPipLyrics() {
        const pip = state.pipWindow;
        if (!pip || pip.closed) return;
        const el = pip.document.getElementById('pip-lyric');
        if (!el) return;
        const text = state.activeLyricIndex >= 0
            ? state.parsedLyrics[state.activeLyricIndex]?.text
            : (state.parsedLyrics[0]?.text || 'DYSA Streaming Audio');
        el.textContent = text || 'DYSA Streaming Audio';
    }

    // =========================================================================
    // SHARE LYRICS QUOTE CARD (CANVAS PNG)
    // =========================================================================
    function openShareQuoteModal() {
        const song = getSongById(state.currentSongId);
        if (!song || !dom.quoteModal) return;

        if (dom.quoteLineSelect) {
            const lines = state.parsedLyrics.length
                ? state.parsedLyrics.map((l) => l.text)
                : [`Mendengarkan ${song.title} oleh ${song.artist_name}`];
            dom.quoteLineSelect.innerHTML = lines.map((txt, idx) =>
                `<option value="${esc(txt)}" ${idx === Math.max(0, state.activeLyricIndex) ? 'selected' : ''}>${esc(txt)}</option>`
            ).join('');
        }
        dom.quoteModal.classList.add('is-open');
        drawQuoteCanvas();
    }

    function drawQuoteCanvas() {
        const canvas = dom.quoteCanvas;
        const song = getSongById(state.currentSongId);
        if (!canvas || !song) return;
        const ctx = canvas.getContext('2d');
        const w = canvas.width;
        const h = canvas.height;

        ctx.fillStyle = '#0E1015';
        ctx.fillRect(0, 0, w, h);

        ctx.strokeStyle = 'rgba(255,255,255,0.16)';
        ctx.lineWidth = 2;
        ctx.strokeRect(20, 20, w - 40, h - 40);

        const quote = dom.quoteLineSelect?.value || song.title;
        ctx.fillStyle = '#F8FAFC';
        ctx.font = '700 30px "Plus Jakarta Sans", sans-serif';
        const words = quote.split(' ');
        const lines = [];
        let line = '';
        for (const word of words) {
            const test = line ? `${line} ${word}` : word;
            if (ctx.measureText(test).width > w - 120) {
                lines.push(line);
                line = word;
            } else {
                line = test;
            }
        }
        if (line) lines.push(line);

        let y = 145;
        for (const l of lines.slice(0, 4)) {
            ctx.fillText(l, 60, y);
            y += 44;
        }

        ctx.fillStyle = '#CBD5E1';
        ctx.font = '600 18px "Plus Jakarta Sans", sans-serif';
        ctx.fillText(`${song.title} — ${song.artist_name}`, 60, h - 78);

        ctx.fillStyle = '#94A3B8';
        ctx.font = '600 13px "Plus Jakarta Sans", sans-serif';
        ctx.fillText('DYSA · Dynamic Yield Streaming Audio', 60, h - 48);
    }

    // =========================================================================
    // PLAYLIST & SONG CRUD MODALS
    // =========================================================================
    function openCreatePlaylistModal() {
        if (!dom.dynamicModal || !dom.dynamicModalTitle || !dom.dynamicModalBody) return;
        dom.dynamicModalTitle.textContent = 'Buat Playlist Baru';
        dom.dynamicModalBody.innerHTML = `
            <form id="create-playlist-form" style="display:flex;flex-direction:column;gap:12px;">
                <input type="text" name="name" class="glass-input" placeholder="Nama playlist..." required>
                <input type="text" name="description" class="glass-input" placeholder="Deskripsi singkat (opsional)">
                <div style="max-height:180px;overflow-y:auto;display:flex;flex-direction:column;gap:6px;padding:8px;border-radius:10px;background:var(--glass-bg-subtle);border:var(--glass-border);">
                    ${state.songs.map((s) => `
                        <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;cursor:pointer;">
                            <input type="checkbox" name="song_ids[]" value="${s.id}">
                            <span>${esc(s.title)} — <span style="color:var(--text-muted);">${esc(s.artist_name)}</span></span>
                        </label>
                    `).join('')}
                </div>
                <button type="submit" class="btn-primary-mono" style="justify-content:center;">Simpan Playlist</button>
            </form>
        `;
        dom.dynamicModal.classList.add('is-open');

        document.getElementById('create-playlist-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const payload = {
                name: fd.get('name'),
                description: fd.get('description'),
                song_ids: fd.getAll('song_ids[]').map(Number),
            };
            try {
                const res = await apiFetch('/dysa/playlists', { method: 'POST', body: JSON.stringify(payload) });
                if (res.playlist) {
                    state.playlists.push(res.playlist);
                    state.activePlaylistTab = `playlist:${res.playlist.id}`;
                    renderPlaylistTabs();
                    renderSidebarList();
                    renderHomeView();
                    dom.dynamicModal.classList.remove('is-open');
                    showToast(`Playlist "${res.playlist.name}" dibuat`);
                }
            } catch (err) {
                showToast(err.message);
            }
        });
    }

    async function deletePlaylist(playlistId) {
        try {
            await apiFetch(`/dysa/playlists/${playlistId}`, { method: 'DELETE' });
            state.playlists = state.playlists.filter((p) => Number(p.id) !== Number(playlistId));
            state.activePlaylistTab = 'all';
            renderPlaylistTabs();
            renderSidebarList();
            renderHomeView();
            setView('home');
            showToast('Playlist dihapus');
        } catch (err) {
            showToast(err.message);
        }
    }

    function openEditSongModal(songId) {
        const song = getSongById(songId);
        if (!song || !dom.dynamicModal) return;
        dom.dynamicModalTitle.textContent = `Edit Metadata: ${song.title}`;
        dom.dynamicModalBody.innerHTML = `
            <form id="edit-song-form" style="display:flex;flex-direction:column;gap:10px;">
                <input type="text" name="title" class="glass-input" value="${esc(song.title)}" required placeholder="Judul">
                <input type="text" name="artist_name" class="glass-input" value="${esc(song.artist_name)}" required placeholder="Artis">
                <input type="text" name="album_name" class="glass-input" value="${esc(song.album_name || '')}" placeholder="Album">
                <textarea name="lrc_lyrics" class="form-textarea" rows="6" placeholder="Lirik .LRC...">${esc(song.lrc_lyrics || '')}</textarea>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn-primary-mono" style="flex:1;justify-content:center;">Simpan</button>
                    <button type="button" class="btn-secondary-mono" id="auto-fetch-meta-btn">Auto-Fetch Cover &amp; Lirik</button>
                </div>
            </form>
        `;
        dom.dynamicModal.classList.add('is-open');

        document.getElementById('edit-song-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                const res = await apiFetch(`/dysa/songs/${song.id}`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        title: fd.get('title'),
                        artist_name: fd.get('artist_name'),
                        album_name: fd.get('album_name'),
                        lrc_lyrics: fd.get('lrc_lyrics'),
                    }),
                });
                if (res.song) {
                    Object.assign(song, res.song);
                    if (state.currentSongId === Number(song.id)) {
                        updateNowPlayingUI(song);
                        renderLyricsForSong(song);
                    }
                    renderSidebarList();
                    dom.dynamicModal.classList.remove('is-open');
                    showToast('Metadata lagu diperbarui');
                }
            } catch (err) {
                showToast(err.message);
            }
        });

        document.getElementById('auto-fetch-meta-btn')?.addEventListener('click', async () => {
            try {
                showToast('Mengambil cover & lirik...');
                const res = await apiFetch(`/dysa/songs/${song.id}/fetch-metadata`, { method: 'POST' });
                if (res.song) {
                    Object.assign(song, res.song);
                    if (state.currentSongId === Number(song.id)) {
                        updateNowPlayingUI(song);
                        renderLyricsForSong(song);
                    }
                    dom.dynamicModal.classList.remove('is-open');
                    showToast('Metadata otomatis berhasil diambil');
                }
            } catch (err) {
                showToast(err.message);
            }
        });
    }

    // =========================================================================
    // MEDIA SESSION, VISUALIZER & EVENT WIRING
    // =========================================================================
    async function updateMediaSession(song) {
        if (!('mediaSession' in navigator)) return;
        const artistObj = song?.artist_name
            ? state.artists.find((a) => String(a.name || '').toLowerCase() === String(song.artist_name).toLowerCase())
            : null;
        const art = await getResizedArtworkDataUrl(
            song?.cover_url ? safeCover(song.cover_url) : '',
            artistObj?.avatar_url ? safeCover(artistObj.avatar_url) : ''
        );
        const artworkSrc = art?.dataUrl || safeCover(song.cover_url);
        navigator.mediaSession.metadata = new MediaMetadata({
            title: song.title,
            artist: song.artist_name,
            album: song.album_name || 'DYSA',
            artwork: [{ src: artworkSrc, sizes: '512x512', type: 'image/png' }],
        });
        navigator.mediaSession.setActionHandler('play', togglePlay);
        navigator.mediaSession.setActionHandler('pause', togglePlay);
        navigator.mediaSession.setActionHandler('previoustrack', playPrev);
        navigator.mediaSession.setActionHandler('nexttrack', () => playNext(false));
        try {
            navigator.mediaSession.setActionHandler('seekto', (details) => {
                const deck = currentDeck();
                if (deck && typeof details?.seekTime === 'number') {
                    deck.currentTime = details.seekTime;
                }
            });
        } catch {}
    }

    function startVisualizerLoop() {
        const canvas = dom.visualizer;
        const ctx = canvas ? canvas.getContext('2d') : null;
        const bins = new Uint8Array(32);

        const draw = () => {
            requestAnimationFrame(draw);

            // 60fps high-precision lyric sync loop
            if (state.isPlaying) {
                const deck = currentDeck();
                if (deck && !deck.paused) {
                    updateLyricSync(deck.currentTime || 0);
                }
            }

            if (!ctx || !canvas) return;
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            if (!state.isPlaying) return;

            if (dsp.initialized && dsp.analyser) {
                dsp.analyser.getByteFrequencyData(bins);
            }
            const barCount = 12;
            const barW = 3;
            const gap = 2;
            for (let i = 0; i < barCount; i += 1) {
                const raw = dsp.initialized ? bins[i] : (Math.sin(Date.now() * 0.008 + i) * 0.5 + 0.5) * 180;
                const h = Math.max(3, (raw / 255) * canvas.height);
                ctx.fillStyle = 'rgba(248, 250, 252, 0.82)';
                ctx.fillRect(i * (barW + gap), canvas.height - h, barW, h);
            }
        };
        requestAnimationFrame(draw);
    }

    function wireDeckEvents(deckEl, deckName) {
        if (!deckEl) return;
        deckEl.addEventListener('waiting', () => {
            if (state.activeDeck === deckName) setBuffering(true);
        });
        deckEl.addEventListener('canplay', () => {
            if (state.activeDeck === deckName) setBuffering(false);
        });
        deckEl.addEventListener('playing', () => {
            if (state.activeDeck === deckName) setBuffering(false);
        });
        deckEl.addEventListener('error', async () => {
            if (state.activeDeck === deckName) {
                setBuffering(false);
                state.isPlaying = false;
                updatePlayButtonUI();
                let errMsg = 'Gagal memuat audio penuh. Cek storage/logs/laravel.log.';
                try {
                    if (deckEl.src) {
                        const probe = await fetch(deckEl.src, { method: 'GET' });
                        if (!probe.ok) {
                            const data = await probe.json().catch(() => ({}));
                            if (data.message) errMsg = data.message;
                        }
                    }
                } catch {}
                showToast(errMsg);
            }
        });
        deckEl.addEventListener('loadedmetadata', () => {
            if (state.activeDeck === deckName && Number.isFinite(deckEl.duration)) {
                if (state.pendingResumeTime !== null && deckEl.duration > 0) {
                    const target = Math.max(0, Math.min(deckEl.duration - 0.5, Number(state.pendingResumeTime)));
                    state.pendingResumeTime = null;
                    deckEl.currentTime = target;
                    if (dom.currentTime) dom.currentTime.textContent = formatTime(target);
                    if (dom.progressRange) dom.progressRange.value = String((target / deckEl.duration) * 100);
                    updateLyricSync(target);
                }
                if (dom.durationTime) {
                    dom.durationTime.textContent = formatTime(deckEl.duration);
                }
                syncNativeMediaState();
            }
        });
        deckEl.addEventListener('seeked', () => {
            if (state.activeDeck === deckName) {
                syncNativeMediaState();
                savePlaybackResume(true);
            }
        });
        deckEl.addEventListener('play', () => {
            if (state.activeDeck === deckName) {
                syncNativeMediaState();
                savePlaybackResume(true);
            }
        });
        deckEl.addEventListener('playing', () => {
            if (state.activeDeck === deckName) {
                syncNativeMediaState();
            }
        });
        deckEl.addEventListener('pause', () => {
            if (state.activeDeck === deckName) {
                syncNativeMediaState();
                savePlaybackResume(true);
            }
        });
        deckEl.addEventListener('durationchange', () => {
            if (state.activeDeck === deckName && dom.durationTime && Number.isFinite(deckEl.duration)) {
                dom.durationTime.textContent = formatTime(deckEl.duration);
            }
        });
        deckEl.addEventListener('timeupdate', () => {
            if (state.activeDeck !== deckName) return;
            const cur = deckEl.currentTime || 0;
            const dur = deckEl.duration || 0;
            if (dom.currentTime) dom.currentTime.textContent = formatTime(cur);
            if (dom.durationTime) dom.durationTime.textContent = formatTime(dur);
            if (dom.progressRange && dur > 0) {
                dom.progressRange.value = String((cur / dur) * 100);
            }
            const npCur = document.getElementById('np-cur-time');
            const npDur = document.getElementById('np-dur-time');
            const npSeek = document.getElementById('np-seek-range');
            if (npCur) npCur.textContent = formatTime(cur);
            if (npDur) npDur.textContent = formatTime(dur);
            if (npSeek && dur > 0) npSeek.value = String((cur / dur) * 100);
            updateLyricSync(cur);
            savePlaybackResume(false);

            if (state.pipWindow && !state.pipWindow.closed) {
                const doc = state.pipWindow.document;
                const pCur = doc.getElementById('pip-cur');
                const pDur = doc.getElementById('pip-dur');
                const pRng = doc.getElementById('pip-range');
                if (pCur) pCur.textContent = formatTime(cur);
                if (pDur) pDur.textContent = formatTime(dur);
                if (pRng && dur > 0) pRng.value = String((cur / dur) * 100);
            }
        });
        deckEl.addEventListener('ended', () => {
            if (state.activeDeck !== deckName) return;
            if (state.sleepTimerMode === 'end') {
                state.sleepTimerMode = 'off';
                if (dom.sleepSelect) dom.sleepSelect.value = 'off';
                state.isPlaying = false;
                updatePlayButtonUI();
                showToast('Sleep timer: pemutaran dihentikan');
                return;
            }
            playNext(true);
        });
    }

    function buildEqBands() {
        if (!dom.eqBandsGrid) return;
        dom.eqBandsGrid.innerHTML = EQ_FREQS.map((freq, idx) => `
            <div class="eq-band-col">
                <span id="eq-val-${idx}">0dB</span>
                <input type="range" class="glass-range" data-eq-band="${idx}" min="-12" max="12" step="1" value="0">
                <span>${freq >= 1000 ? `${freq / 1000}k` : freq}</span>
            </div>
        `).join('');

        dom.eqBandsGrid.addEventListener('input', (e) => {
            const idx = e.target.dataset?.eqBand;
            if (idx === undefined) return;
            const val = Number(e.target.value);
            const lbl = document.getElementById(`eq-val-${idx}`);
            if (lbl) lbl.textContent = `${val > 0 ? '+' : ''}${val}dB`;
            ensureAudioGraph();
            if (dsp.eqFilters[idx]) {
                dsp.eqFilters[idx].gain.setTargetAtTime(val, dsp.ctx.currentTime, 0.03);
            }
        });
    }

    function bindEvents() {
        wireDeckEvents(dom.deckA, 'a');
        wireDeckEvents(dom.deckB, 'b');

        dom.playBtn?.addEventListener('click', togglePlay);
        dom.prevBtn?.addEventListener('click', playPrev);
        dom.nextBtn?.addEventListener('click', () => playNext(false));
        dom.likeBtn?.addEventListener('click', () => toggleLike());
        dom.pipBtn?.addEventListener('click', openDocumentPip);

        dom.shuffleBtn?.addEventListener('click', () => {
            state.shuffle = !state.shuffle;
            dom.shuffleBtn.classList.toggle('is-active', state.shuffle);
            syncPipState();
            showToast(state.shuffle ? 'Shuffle aktif' : 'Shuffle mati');
        });

        const cycleRepeatMode = () => {
            const order = ['off', 'all', 'one'];
            state.repeatMode = order[(order.indexOf(state.repeatMode) + 1) % order.length];
            dom.repeatBtn?.classList.toggle('is-active', state.repeatMode !== 'off');
            if (dom.repeatBadge) {
                dom.repeatBadge.style.display = state.repeatMode === 'one' ? 'block' : 'none';
            }
            syncPipState();
            syncNativeMediaState();
            showToast(`Repeat: ${state.repeatMode.toUpperCase()}`);
        };
        dom.repeatBtn?.addEventListener('click', cycleRepeatMode);
        window.__dysaCycleRepeat = cycleRepeatMode;

        dom.muteBtn?.addEventListener('click', () => {
            state.muted = !state.muted;
            dom.muteBtn.innerHTML = state.muted ? SVG.volMute : SVG.volOn;
            applyDspState();
        });

        dom.volumeRange?.addEventListener('input', (e) => {
            state.volume = Number(e.target.value);
            state.muted = state.volume === 0;
            if (dom.volumeLabel) dom.volumeLabel.textContent = `${Math.round(state.volume * 100)}%`;
            if (dom.muteBtn) dom.muteBtn.innerHTML = state.muted ? SVG.volMute : SVG.volOn;
            applyDspState();
        });

        dom.progressRange?.addEventListener('input', (e) => {
            if (hasNativeAudio && nativeDurSec > 0) {
                const targetSec = (Number(e.target.value) / 100) * nativeDurSec;
                nativePosSec = targetSec;
                window.DysaMediaBridge.seekNative(Math.round(targetSec * 1000));
                updateLyricSync(targetSec);
                return;
            }
            const deck = currentDeck();
            if (deck && deck.duration) {
                deck.currentTime = (Number(e.target.value) / 100) * deck.duration;
            }
        });

        dom.lyricsTrack?.addEventListener('click', (e) => {
            const line = e.target.closest('.lyric-line');
            const deck = currentDeck();
            if (line && line.dataset.time !== undefined) {
                const song = getSongById(state.currentSongId);
                const offset = parseFloat(song?.lyrics_offset) || 0;
                const targetSec = Math.max(0, Number(line.dataset.time) - offset);
                if (hasNativeAudio && !getSongById(state.currentSongId)?.isLocalImport) {
                    nativePosSec = targetSec;
                    window.DysaMediaBridge.seekNative(Math.round(targetSec * 1000));
                    updateLyricSync(targetSec);
                } else if (deck) {
                    deck.currentTime = targetSec;
                    updateLyricSync(deck.currentTime);
                }
            }
        });

        const wireHoldOffset = (btn, stepClick, stepHold) => {
            if (!btn) return;
            let holdDelay = null;
            let holdInterval = null;
            let didHold = false;

            const startHold = () => {
                didHold = false;
                holdDelay = setTimeout(() => {
                    didHold = true;
                    adjustLyricOffset(stepHold);
                    holdInterval = setInterval(() => adjustLyricOffset(stepHold), 120);
                }, 350);
            };
            const stopHold = () => {
                clearTimeout(holdDelay);
                clearInterval(holdInterval);
                holdDelay = null;
                holdInterval = null;
            };

            btn.addEventListener('mousedown', startHold);
            btn.addEventListener('touchstart', startHold, { passive: true });
            ['mouseup', 'mouseleave', 'touchend', 'touchcancel'].forEach((ev) => btn.addEventListener(ev, stopHold));
            btn.addEventListener('click', () => {
                if (!didHold) adjustLyricOffset(stepClick);
            });
        };

        wireHoldOffset(dom.offsetDec, -0.1, -0.5);
        wireHoldOffset(dom.offsetInc, 0.1, 0.5);

        dom.lyricSourceBtn?.addEventListener('click', async () => {
            const song = getSongById(state.currentSongId);
            if (!song || !dom.dynamicModal || !dom.dynamicModalTitle || !dom.dynamicModalBody) return;
            dom.dynamicModalTitle.textContent = `Pilih Versi Lirik: ${song.title}`;
            dom.dynamicModalBody.innerHTML = '<div style="font-size:12.5px;color:var(--text-secondary);">Mencari kandidat lirik di LRCLIB...</div>';
            dom.dynamicModal.classList.add('is-open');

            try {
                const res = await apiFetch(`/dysa/lyrics/candidates?title=${encodeURIComponent(song.title)}&artist=${encodeURIComponent(song.artist_name)}`);
                const list = Array.isArray(res.candidates) ? res.candidates : [];
                if (!list.length) {
                    dom.dynamicModalBody.innerHTML = '<div style="font-size:12.5px;color:var(--text-muted);">Tidak ditemukan kandidat lirik alternatif untuk lagu ini.</div>';
                    return;
                }

                dom.dynamicModalBody.innerHTML = `<div style="display:flex;flex-direction:column;gap:8px;max-height:320px;overflow-y:auto;">` +
                    list.map((c, idx) => `
                        <button type="button" class="track-item" data-pick-lrc-idx="${idx}" style="border:var(--glass-border);background:var(--glass-bg-subtle);">
                            <div class="library-meta">
                                <div class="library-title">${esc(c.track_name)} — ${esc(c.artist_name)}</div>
                                <div class="library-sub">Album: ${esc(c.album_name)} · Durasi: ${formatTime(c.duration)}</div>
                            </div>
                        </button>
                    `).join('') +
                    `</div>`;

                dom.dynamicModalBody.querySelectorAll('[data-pick-lrc-idx]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const chosen = list[Number(btn.dataset.pickLrcIdx)];
                        if (!chosen) return;
                        song.lrc_lyrics = chosen.synced_lyrics;
                        renderLyricsForSong(song);
                        updateLyricSync(currentDeck()?.currentTime || 0);
                        dom.dynamicModal.classList.remove('is-open');
                        showToast(`Versi lirik "${chosen.album_name}" diterapkan`);
                        if (song.id) {
                            apiFetch(`/dysa/songs/${song.id}`, {
                                method: 'PUT',
                                body: JSON.stringify({ lrc_lyrics: chosen.synced_lyrics }),
                            }).catch(() => {});
                        }
                    });
                });
            } catch (err) {
                dom.dynamicModalBody.innerHTML = `<div style="font-size:12.5px;color:var(--danger-red);">${esc(err.message)}</div>`;
            }
        });

        dom.shareQuoteBtn?.addEventListener('click', openShareQuoteModal);
        dom.quoteLineSelect?.addEventListener('change', drawQuoteCanvas);
        dom.quoteDownloadBtn?.addEventListener('click', () => {
            const fileName = `dysa-quote-${state.currentSongId || 'track'}.png`;
            if (isCapacitorNative && navigator.share && dom.quoteCanvas?.toBlob) {
                dom.quoteCanvas.toBlob(async (blob) => {
                    if (!blob) return;
                    const file = new File([blob], fileName, { type: 'image/png' });
                    if (navigator.canShare?.({ files: [file] })) {
                        try { await navigator.share({ files: [file], title: 'DYSA Quote' }); return; } catch {}
                    }
                    const link = document.createElement('a');
                    link.download = fileName;
                    link.href = URL.createObjectURL(blob);
                    link.click();
                }, 'image/png');
                return;
            }
            const link = document.createElement('a');
            link.download = fileName;
            link.href = dom.quoteCanvas.toDataURL('image/png');
            link.click();
        });

        // Navigation
        dom.brandHome?.addEventListener('click', () => setView('home'));
        dom.homeNavBtn?.addEventListener('click', () => setView('home'));
        dom.lyricsNavBtn?.addEventListener('click', () => setView('now-playing'));
        dom.playerCover?.addEventListener('click', () => setView('now-playing'));
        dom.profileBtn?.addEventListener('click', () => { renderProfileStats(); setView('profile'); });
        dom.navBackBtn?.addEventListener('click', () => {
            if (state.navIndex > 0) {
                state.navIndex -= 1;
                setView(state.navStack[state.navIndex], false, 'back');
            }
        });
        dom.navFwdBtn?.addEventListener('click', () => {
            if (state.navIndex < state.navStack.length - 1) {
                state.navIndex += 1;
                setView(state.navStack[state.navIndex], false, 'fwd');
            }
        });
        dom.playerArtistBtn?.addEventListener('click', () => {
            const s = getSongById(state.currentSongId);
            if (s) openArtistDetail(s.artist_name);
        });
        dom.heroArtistBtn?.addEventListener('click', () => {
            const s = getSongById(state.currentSongId);
            if (s) openArtistDetail(s.artist_name);
        });
        dom.rightOpenArtistBtn?.addEventListener('click', () => {
            const s = getSongById(state.currentSongId);
            if (s) openArtistDetail(s.artist_name);
        });

        // Sidebar tabs & filters
        dom.viewSegmented?.addEventListener('click', (e) => {
            const btn = e.target.closest('.view-tab-btn');
            if (!btn) return;
            state.activePlaylistTab = btn.dataset.tab;
            renderPlaylistTabs();
            renderSidebarList();
        });
        dom.backToAllBtn?.addEventListener('click', () => {
            state.activePlaylistTab = 'all';
            renderPlaylistTabs();
            renderSidebarList();
        });
        dom.likedSongsBtn?.addEventListener('click', () => {
            state.activePlaylistTab = 'liked';
            renderPlaylistTabs();
            renderSidebarList();
        });
        document.getElementById('sidebar-filter-pills')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-filter]');
            if (!btn) return;
            state.sidebarFilter = btn.dataset.filter;
            document.querySelectorAll('#sidebar-filter-pills [data-filter]').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
            });
            renderSidebarList();
        });
        dom.sidebarSort?.addEventListener('change', (e) => {
            state.sidebarSort = e.target.value;
            renderSidebarList();
        });

        // Delegated song/artist/playlist clicks
        document.addEventListener('click', async (e) => {
            const remPlBtn = e.target.closest('[data-remove-from-pl]');
            if (remPlBtn && state.selectedPlaylistId) {
                const songId = Number(remPlBtn.dataset.removeFromPl);
                try {
                    const res = await apiFetch(`/dysa/playlists/${state.selectedPlaylistId}/songs/${songId}`, { method: 'DELETE' });
                    const pl = state.playlists.find((p) => Number(p.id) === Number(state.selectedPlaylistId));
                    if (pl && res.playlist) {
                        pl.song_ids = res.playlist.song_ids;
                    }
                    openPlaylistDetail(state.selectedPlaylistId);
                    renderPlaylistTabs();
                    renderSidebarList();
                    renderHomeView();
                    showToast('Lagu dihapus dari playlist');
                } catch (err) {
                    showToast(err.message);
                }
                return;
            }
            const onlineEl = e.target.closest('[data-online-key]');
            if (onlineEl) {
                const track = state.onlineTracks.get(onlineEl.dataset.onlineKey);
                if (track) {
                    playTrackObject(track, true);
                }
                return;
            }
            const songEl = e.target.closest('[data-song-id]');
            if (songEl && !e.target.closest('[data-remove-from-pl]') && !e.target.closest('[data-queue-remove]')) {
                loadSong(Number(songEl.dataset.songId), true);
                return;
            }
            const artEl = e.target.closest('[data-open-artist]');
            if (artEl) {
                openArtistDetail(artEl.dataset.openArtist);
                return;
            }
            const plEl = e.target.closest('[data-open-playlist]');
            if (plEl) {
                openPlaylistDetail(Number(plEl.dataset.openPlaylist));
                return;
            }
            const mixEl = e.target.closest('[data-smart-mix]');
            if (mixEl) {
                const id = mixEl.dataset.smartMix;
                let list = state.songs;
                if (id === 'on-repeat') list = [...state.songs].sort((a, b) => (b.play_count || 0) - (a.play_count || 0));
                if (id === 'recent-adds') list = [...state.songs].reverse();
                if (id === 'liked-radio') list = state.songs.filter((s) => state.likedIds.has(Number(s.id)));
                if (list.length) {
                    state.queue = list.slice(1, 6).map((s) => Number(s.id));
                    loadSong(list[0].id, true);
                    showToast('Smart Mix diputar');
                }
                return;
            }
            if (e.target.closest('#home-liked-card')) {
                state.activePlaylistTab = 'liked';
                renderPlaylistTabs();
                renderSidebarList();
                return;
            }
            if (!e.target.closest('#track-context-menu')) {
                dom.contextMenu?.classList.remove('is-open');
            }
        });

        // Context Menu
        document.addEventListener('contextmenu', (e) => {
            const songEl = e.target.closest('[data-song-id]');
            if (!songEl || !dom.contextMenu) return;
            e.preventDefault();
            state.contextSongId = Number(songEl.dataset.songId);
            if (dom.ctxPlaylistSubmenu) {
                dom.ctxPlaylistSubmenu.innerHTML = state.playlists.length
                    ? state.playlists.map((p) => `<button type="button" class="context-item" data-add-to-pl="${p.id}">${esc(p.name)}</button>`).join('')
                    : '<div style="padding:8px;font-size:11.5px;color:var(--text-muted);">Belum ada playlist</div>';
            }
            dom.contextMenu.style.left = `${Math.min(window.innerWidth - 210, e.clientX)}px`;
            dom.contextMenu.style.top = `${Math.min(window.innerHeight - 250, e.clientY)}px`;
            dom.contextMenu.classList.add('is-open');
        });
        dom.contextMenu?.addEventListener('click', async (e) => {
            const addPlBtn = e.target.closest('[data-add-to-pl]');
            if (addPlBtn && state.contextSongId) {
                const plId = Number(addPlBtn.dataset.addToPl);
                dom.contextMenu.classList.remove('is-open');
                try {
                    const res = await apiFetch(`/dysa/playlists/${plId}/songs`, {
                        method: 'POST',
                        body: JSON.stringify({ song_id: state.contextSongId }),
                    });
                    const pl = state.playlists.find((p) => Number(p.id) === plId);
                    if (pl && res.playlist) pl.song_ids = res.playlist.song_ids;
                    renderPlaylistTabs();
                    renderHomeView();
                    showToast(`Ditambahkan ke ${pl?.name || 'playlist'}`);
                } catch (err) {
                    showToast(err.message);
                }
                return;
            }
            const btn = e.target.closest('[data-action]');
            if (!btn || !state.contextSongId) return;
            const action = btn.dataset.action;
            const s = getSongById(state.contextSongId);
            dom.contextMenu.classList.remove('is-open');
            if (action === 'queue') {
                state.queue.push(state.contextSongId);
                renderQueueDrawer();
                showToast('Ditambahkan ke antrian');
            } else if (action === 'play-next') {
                state.queue.unshift(state.contextSongId);
                renderQueueDrawer();
                showToast('Akan diputar berikutnya');
            } else if (action === 'like') {
                toggleLike(state.contextSongId);
            } else if (action === 'edit') {
                openEditSongModal(state.contextSongId);
            } else if (action === 'artist' && s) {
                openArtistDetail(s.artist_name);
            } else if (action === 'album' && s) {
                openAlbumDetail(s.album_name, s.artist_name);
            }
        });

        // Queue Drawer
        document.getElementById('mobile-queue-btn')?.addEventListener('click', (e) => {
            e.stopPropagation();
            if (!state.queue.length) refreshAutoQueueMix(false);
            else renderQueueDrawer();
            dom.queueDrawer?.classList.toggle('is-open');
        });
        dom.queueOpenBtn?.addEventListener('click', () => {
            if (!state.queue.length) refreshAutoQueueMix(false);
            else renderQueueDrawer();
            dom.queueDrawer?.classList.toggle('is-open');
        });
        document.getElementById('queue-mix-shuffle-btn')?.addEventListener('click', () => {
            refreshAutoQueueMix(false);
        });
        dom.queueCloseBtn?.addEventListener('click', () => dom.queueDrawer?.classList.remove('is-open'));
        dom.queueClearBtn?.addEventListener('click', () => {
            state.queue = [];
            renderQueueDrawer();
        });
        dom.queueDrawerList?.addEventListener('click', (e) => {
            const rem = e.target.closest('[data-queue-remove]');
            if (rem) {
                state.queue.splice(Number(rem.dataset.queueRemove), 1);
                renderQueueDrawer();
            }
        });

        // Sound Lab Modal & Tabs
        dom.eqOpenBtn?.addEventListener('click', () => dom.eqModal?.classList.add('is-open'));
        document.querySelectorAll('.soundlab-tab').forEach((tab) => {
            tab.addEventListener('click', () => {
                const target = tab.dataset.soundlabTab;
                document.querySelectorAll('.soundlab-tab').forEach((t) => t.classList.toggle('is-active', t === tab));
                document.querySelectorAll('.soundlab-pane').forEach((p) => p.classList.toggle('is-active', p.dataset.soundlabPane === target));
            });
        });
        document.querySelectorAll('.vibe-card').forEach((card) => {
            card.addEventListener('click', () => applyVibePreset(card.dataset.vibe));
        });
        const applyEqPreset = (presetName) => {
            const vals = EQ_PRESETS[presetName] || EQ_PRESETS.Flat;
            state.eqPreset = presetName;
            ensureAudioGraph(true);
            if (dom.eqPresetSelect) dom.eqPresetSelect.value = presetName;
            document.querySelectorAll('#eq-preset-pills [data-eq-preset]').forEach((b) => {
                b.classList.toggle('is-active', b.dataset.eqPreset === presetName);
            });
            try { localStorage.setItem('dysa_eq_preset_v1', presetName); } catch {}
            vals.forEach((v, i) => {
                const slider = dom.eqBandsGrid?.querySelector(`[data-eq-band="${i}"]`);
                const lbl = document.getElementById(`eq-val-${i}`);
                if (slider) slider.value = String(v);
                if (lbl) lbl.textContent = `${v > 0 ? '+' : ''}${v}dB`;
                if (dsp.eqFilters[i] && dsp.ctx) {
                    dsp.eqFilters[i].gain.setTargetAtTime(v, dsp.ctx.currentTime, 0.03);
                }
            });
            if (hasNativeAudio && window.DysaMediaBridge?.setEqNative) {
                window.DysaMediaBridge.setEqNative(presetName, JSON.stringify(vals));
            }
            syncNativeMediaState();
        };
        window.__dysaApplyEqPreset = applyEqPreset;
        dom.eqPresetSelect?.addEventListener('change', (e) => applyEqPreset(e.target.value));
        document.getElementById('eq-preset-pills')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-eq-preset]');
            if (btn) applyEqPreset(btn.dataset.eqPreset);
        });
        dom.reverbWetRange?.addEventListener('input', (e) => {
            state.reverbWet = Number(e.target.value);
            if (dom.reverbWetVal) dom.reverbWetVal.textContent = `${Math.round(state.reverbWet * 100)}%`;
            ensureAudioGraph(true);
            applyDspState();
        });
        dom.reverbRoomRange?.addEventListener('input', (e) => {
            state.reverbRoom = Number(e.target.value);
            if (dom.reverbRoomVal) dom.reverbRoomVal.textContent = `${state.reverbRoom.toFixed(1)}s`;
            ensureAudioGraph();
            if (dsp.convolver) dsp.convolver.buffer = buildImpulseResponse(dsp.ctx, state.reverbRoom, 2.5);
        });
        dom.crossfadeRange?.addEventListener('input', (e) => {
            state.crossfadeSec = Number(e.target.value);
            if (dom.crossfadeVal) dom.crossfadeVal.textContent = `${state.crossfadeSec} dtk`;
        });
        dom.speedRange?.addEventListener('input', (e) => {
            state.speed = Number(e.target.value);
            if (dom.speedVal) dom.speedVal.textContent = `${state.speed.toFixed(2)}x`;
            applyDspState();
        });
        dom.sleepSelect?.addEventListener('change', (e) => {
            state.sleepTimerMode = e.target.value;
            clearTimeout(state.sleepTimerTimeout);
            if (hasNativeAudio && window.DysaMediaBridge?.setSleepTimerNative) {
                if (state.sleepTimerMode.startsWith('tracks:')) {
                    const trk = Number(state.sleepTimerMode.split(':')[1] || 0);
                    window.DysaMediaBridge.setSleepTimerNative(0, trk);
                    showToast(`Sleep timer: berhenti setelah ${trk} lagu`);
                } else if (state.sleepTimerMode === 'end') {
                    window.DysaMediaBridge.setSleepTimerNative(0, 1);
                    showToast('Sleep timer: akhir lagu ini');
                } else if (state.sleepTimerMode !== 'off') {
                    const mins = Number(state.sleepTimerMode);
                    window.DysaMediaBridge.setSleepTimerNative(mins, 0);
                    showToast(`Sleep timer aktif: ${mins} menit`);
                } else {
                    window.DysaMediaBridge.setSleepTimerNative(0, 0);
                }
                return;
            }
            if (state.sleepTimerMode !== 'off' && state.sleepTimerMode !== 'end' && !state.sleepTimerMode.startsWith('tracks:')) {
                const mins = Number(state.sleepTimerMode);
                state.sleepTimerTimeout = setTimeout(() => {
                    currentDeck()?.pause();
                    state.isPlaying = false;
                    updatePlayButtonUI();
                    showToast('Sleep timer selesai');
                }, mins * 60000);
                showToast(`Sleep timer aktif: ${mins} menit`);
            }
        });

        // Ambient Mixer Sliders
        dom.ambientRainRange?.addEventListener('input', (e) => {
            ensureAudioGraph();
            const v = Number(e.target.value);
            if (dom.ambientRainVal) dom.ambientRainVal.textContent = `${Math.round(v * 200)}%`;
            if (dsp.ambient.rainGain) dsp.ambient.rainGain.gain.setTargetAtTime(v, dsp.ctx.currentTime, 0.05);
        });
        dom.ambientVinylRange?.addEventListener('input', (e) => {
            ensureAudioGraph();
            const v = Number(e.target.value);
            if (dom.ambientVinylVal) dom.ambientVinylVal.textContent = `${Math.round(v * 250)}%`;
            if (dsp.ambient.vinylGain) dsp.ambient.vinylGain.gain.setTargetAtTime(v, dsp.ctx.currentTime, 0.05);
        });
        dom.ambientLofiRange?.addEventListener('input', (e) => {
            ensureAudioGraph();
            const v = Number(e.target.value);
            if (dom.ambientLofiVal) dom.ambientLofiVal.textContent = `${Math.round(v * 285)}%`;
            if (dsp.ambient.lofiGain) dsp.ambient.lofiGain.gain.setTargetAtTime(v, dsp.ctx.currentTime, 0.05);
        });

        // Modals close
        document.querySelectorAll('.modal-close-trigger').forEach((btn) => {
            btn.addEventListener('click', () => {
                btn.closest('.glass-modal-backdrop')?.classList.remove('is-open');
            });
        });
        document.querySelectorAll('.glass-modal-backdrop').forEach((backdrop) => {
            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop) backdrop.classList.remove('is-open');
            });
        });

        dom.openCreatePlaylistBtn?.addEventListener('click', openCreatePlaylistModal);
        dom.openUploadBtn?.addEventListener('click', () => dom.uploadModal?.classList.add('is-open'));
        dom.uploadForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                showToast('Mengunggah lagu...');
                const res = await apiFetch('/dysa/songs/upload', { method: 'POST', body: new FormData(e.target) });
                if (res.song) {
                    state.songs.unshift(res.song);
                    renderSidebarList();
                    renderHomeView();
                    dom.uploadModal?.classList.remove('is-open');
                    e.target.reset();
                    loadSong(res.song.id, true);
                    showToast(`"${res.song.title}" berhasil diunggah`);
                }
            } catch (err) {
                showToast(err.message);
            }
        });

        // Search
        let searchDebounce = null;
        dom.searchInput?.addEventListener('input', (e) => {
            const q = e.target.value.trim();
            clearTimeout(searchDebounce);
            if (!q) {
                setView('home');
                return;
            }
            searchDebounce = setTimeout(async () => {
                try {
                    const res = await apiFetch(`/dysa/search?q=${encodeURIComponent(q)}`);
                    setView('search');
                    if (dom.searchResultsSummary) {
                        const total = (res.songs?.length || 0) + (res.artists?.length || 0) + (res.playlists?.length || 0);
                        dom.searchResultsSummary.textContent = total > 0
                            ? `Menampilkan ${total} hasil untuk "${q}"`
                            : `Tidak ditemukan hasil untuk "${q}".`;
                    }
                    if (dom.searchSongsList) {
                        registerOnlineTracks(res.songs || []);
                        dom.searchSongsList.innerHTML = (res.songs || []).length
                            ? (res.songs || []).map((s) => {
                                const attr = s.id ? `data-song-id="${s.id}"` : `data-online-key="${esc(s._onlineKey)}"`;
                                const badge = s.source ? ` · ${s.source === 'itunes' ? 'Full Track' : s.source}` : '';
                                return `
                                    <div class="track-item" ${attr} style="justify-content:space-between;">
                                        <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1;">
                                            <img class="track-item-cover" src="${esc(safeCover(s.cover_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                                            <div class="library-meta">
                                                <div class="library-title">${esc(s.title)}</div>
                                                <div class="library-sub">${esc(s.artist_name)}${badge}</div>
                                            </div>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:6px;">
                                            ${s.id ? `<button type="button" class="icon-btn" data-search-like="${s.id}" title="Sukai">${SVG.heart}</button>` : ''}
                                            <button type="button" class="mini-btn" ${attr}>Putar</button>
                                        </div>
                                    </div>
                                `;
                            }).join('')
                            : '<div style="padding:12px;border-radius:12px;background:var(--glass-bg-subtle);border:var(--glass-border);font-size:12.5px;color:var(--text-muted);">Tidak ada lagu yang cocok.</div>';

                        dom.searchSongsList.querySelectorAll('[data-search-like]').forEach((btn) => {
                            btn.addEventListener('click', (ev) => {
                                ev.stopPropagation();
                                toggleLike(Number(btn.dataset.searchLike));
                            });
                        });
                    }
                    if (dom.searchArtistsList) {
                        dom.searchArtistsList.innerHTML = (res.artists || []).length
                            ? (res.artists || []).map((a) => `
                                <button type="button" class="track-item" data-open-artist="${esc(a.name)}">
                                    <img class="track-item-cover" src="${esc(safeCover(a.avatar_url))}" alt="" onerror="this.src='${FALLBACK_COVER}'">
                                    <div class="library-meta">
                                        <div class="library-title">${esc(a.name)}</div>
                                        <div class="library-sub">Artis</div>
                                    </div>
                                </button>
                            `).join('')
                            : '<div style="padding:10px;font-size:12px;color:var(--text-muted);">Tidak ada artis yang cocok.</div>';
                    }
                    if (dom.searchPlaylistsList) {
                        dom.searchPlaylistsList.innerHTML = (res.playlists || []).length
                            ? (res.playlists || []).map((p) => `
                                <button type="button" class="track-item" data-open-playlist="${p.id}">
                                    ${renderPlaylistMosaicHtml(p, 40)}
                                    <div class="library-meta">
                                        <div class="library-title">${esc(p.name)}</div>
                                        <div class="library-sub">Playlist</div>
                                    </div>
                                </button>
                            `).join('')
                            : '<div style="padding:10px;font-size:12px;color:var(--text-muted);">Tidak ada playlist yang cocok.</div>';
                    }
                } catch {}
            }, 220);
        });
        dom.searchClearBtn?.addEventListener('click', () => {
            if (dom.searchInput) dom.searchInput.value = '';
            setView('home');
        });

        // Profile
        dom.profileForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await apiFetch('/dysa/profile', {
                    method: 'PUT',
                    body: JSON.stringify({
                        name: dom.profileNameInput?.value || 'Pendengar DYSA',
                        bio: dom.profileBioInput?.value || '',
                    }),
                });
                const updated = res.user || res.profile;
                if (updated) {
                    state.profile = updated;
                    renderHomeView();
                    renderProfileStats();
                    if (dom.profileBtn) {
                        const dot = dom.profileBtn.querySelector('.avatar-dot');
                        const label = dom.profileBtn.querySelector('span:last-child');
                        if (dot) dot.textContent = String(updated.name || 'D').charAt(0).toUpperCase();
                        if (label) label.textContent = updated.name || 'Profil & Stats';
                    }
                    showToast('Profil diperbarui');
                }
            } catch (err) {
                showToast(err.message);
            }
        });

        // Right panel toggles
        dom.rightToggleBtn?.addEventListener('click', () => {
            const sr = document.querySelector('.sidebar-right');
            if (sr) sr.style.display = sr.style.display === 'none' ? '' : 'none';
        });
        dom.cinemaBtn?.addEventListener('click', () => setView('now-playing'));

        // Auth Modal & Multi-User Controls
        const openAuth = () => dom.authModal?.classList.add('is-open');
        dom.openAuthBtn?.addEventListener('click', openAuth);
        dom.profileAuthBtn?.addEventListener('click', openAuth);
        document.querySelectorAll('[data-auth-tab]').forEach((tab) => {
            tab.addEventListener('click', () => {
                const target = tab.dataset.authTab;
                document.querySelectorAll('[data-auth-tab]').forEach((t) => t.classList.toggle('is-active', t === tab));
                document.querySelectorAll('[data-auth-pane]').forEach((p) => p.classList.toggle('is-active', p.dataset.authPane === target));
            });
        });
        dom.authLoginForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                await apiFetch('/dysa/auth/login', {
                    method: 'POST',
                    body: JSON.stringify({ email: fd.get('email'), password: fd.get('password') }),
                });
                window.location.reload();
            } catch (err) {
                showToast(err.message);
            }
        });
        dom.authRegisterForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            try {
                await apiFetch('/dysa/auth/register', {
                    method: 'POST',
                    body: JSON.stringify({ name: fd.get('name'), email: fd.get('email'), password: fd.get('password') }),
                });
                window.location.reload();
            } catch (err) {
                showToast(err.message);
            }
        });
        dom.demoLoginBtn?.addEventListener('click', async () => {
            try {
                await apiFetch('/dysa/auth/demo', { method: 'POST' });
                window.location.reload();
            } catch (err) {
                showToast(err.message);
            }
        });
        dom.logoutBtn?.addEventListener('click', async () => {
            try {
                await apiFetch('/dysa/auth/logout', { method: 'POST' });
                window.location.reload();
            } catch (err) {
                showToast(err.message);
            }
        });

        // Mobile Slide-Over Drawers, Body Portal (Escape Stacking Context), & Anti-Ghost-Click
        const leftSidebarEl = document.getElementById('left-sidebar') || document.querySelector('.sidebar-left');
        const rightSidebarEl = document.getElementById('right-sidebar') || document.querySelector('.sidebar-right');
        const initMobileDrawers = () => {
            if (window.innerWidth <= 768) {
                if (dom.mobileDrawerBackdrop && dom.mobileDrawerBackdrop.parentElement !== document.body) {
                    document.body.appendChild(dom.mobileDrawerBackdrop);
                }
                if (leftSidebarEl && leftSidebarEl.parentElement !== document.body) {
                    document.body.appendChild(leftSidebarEl);
                }
                if (rightSidebarEl && rightSidebarEl.parentElement !== document.body) {
                    document.body.appendChild(rightSidebarEl);
                }
            }
        };
        initMobileDrawers();
        window.addEventListener('resize', initMobileDrawers);

        const closeMobileDrawers = () => {
            leftSidebarEl?.classList.remove('is-mobile-open', 'is-open');
            rightSidebarEl?.classList.remove('is-mobile-open', 'is-open');
            dom.mobileDrawerBackdrop?.classList.remove('is-open');
        };
        const openLeftDrawer = () => {
            initMobileDrawers();
            closeMobileDrawers();
            leftSidebarEl?.classList.add('is-mobile-open', 'is-open');
            dom.mobileDrawerBackdrop?.classList.add('is-open');
        };
        const openRightDrawer = () => {
            initMobileDrawers();
            closeMobileDrawers();
            rightSidebarEl?.classList.add('is-mobile-open', 'is-open');
            dom.mobileDrawerBackdrop?.classList.add('is-open');
        };

        dom.mobileToggleLeft?.addEventListener('click', openLeftDrawer);
        dom.mobileToggleRight?.addEventListener('click', openRightDrawer);
        dom.mobileCloseLeft?.addEventListener('click', closeMobileDrawers);
        dom.mobileCloseRight?.addEventListener('click', closeMobileDrawers);
        dom.mobileDrawerBackdrop?.addEventListener('click', (e) => {
            if (e.target === dom.mobileDrawerBackdrop) {
                closeMobileDrawers();
            }
        });

        leftSidebarEl?.addEventListener('click', (e) => {
            const menuBtn = e.target.closest('[data-song-menu]');
            if (menuBtn && dom.contextMenu) {
                e.preventDefault();
                e.stopPropagation();
                state.contextSongId = Number(menuBtn.dataset.songMenu);
                renderContextPlaylistSubmenu();
                const rect = menuBtn.getBoundingClientRect();
                dom.contextMenu.style.left = `${Math.max(12, Math.min(window.innerWidth - 220, rect.left - 170))}px`;
                dom.contextMenu.style.top = `${Math.max(60, Math.min(window.innerHeight - 260, rect.bottom + 4))}px`;
                dom.contextMenu.classList.add('is-open');
                return;
            }
            const songEl = e.target.closest('[data-song-id], .song-item');
            if (songEl) {
                e.preventDefault();
                e.stopPropagation();
                const songId = songEl.dataset.songId || songEl.getAttribute('data-id');
                const songIndex = songEl.dataset.songIndex;
                if (songId) {
                    loadSong(Number(songId), true);
                } else if (songIndex !== undefined && state.songs[Number(songIndex)]) {
                    loadSong(state.songs[Number(songIndex)].id, true);
                }
                if (window.innerWidth <= 768) {
                    setTimeout(() => closeMobileDrawers(), 80);
                }
                return;
            }
            if (window.innerWidth <= 768 && e.target.closest('.track-item, .playlist-item, [data-open-artist], [data-open-playlist], #liked-songs-btn')) {
                e.stopPropagation();
                setTimeout(() => closeMobileDrawers(), 80);
            }
        });

        dom.searchInput?.addEventListener('focus', () => {
            if (window.innerWidth <= 768) {
                document.body.classList.add('keyboard-open');
            }
        });
        dom.searchInput?.addEventListener('blur', () => {
            document.body.classList.remove('keyboard-open');
        });

        document.querySelector('.player-now')?.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && !e.target.closest('#like-btn') && !e.target.closest('#player-artist-btn')) {
                setView('now-playing');
            }
        });

        dom.mobileBottomNav?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-mobile-nav]');
            if (!btn) return;
            const target = btn.dataset.mobileNav;
            dom.mobileBottomNav.querySelectorAll('.mobile-nav-btn').forEach((b) => b.classList.toggle('is-active', b === btn));
            closeMobileDrawers();
            if (target === 'home') {
                setView('home');
            } else if (target === 'search') {
                setView('search');
                setTimeout(() => dom.searchInput?.focus(), 120);
            } else if (target === 'lyrics') {
                setView('now-playing');
            } else if (target === 'library') {
                openLeftDrawer();
            } else if (target === 'soundlab') {
                dom.eqModal?.classList.add('is-open');
            } else if (target === 'create') {
                openCreatePlaylistModal();
            }
        });

        const mobileAvatar = document.getElementById('mobile-home-avatar');
        if (mobileAvatar && state.profile?.name) {
            mobileAvatar.textContent = String(state.profile.name).charAt(0).toUpperCase();
        }
        document.getElementById('mobile-filter-pills')?.addEventListener('click', (e) => {
            const pill = e.target.closest('[data-home-filter]');
            if (!pill) return;
            const filter = pill.dataset.homeFilter;
            document.querySelectorAll('#mobile-filter-pills [data-home-filter]').forEach((p) => p.classList.toggle('is-active', p === pill));
            if (filter === 'liked') {
                state.activePlaylistTab = 'liked';
                renderSidebarList();
                openLeftDrawer();
            } else if (filter === 'playlists') {
                state.sidebarFilter = 'all';
                renderSidebarList();
                openLeftDrawer();
            } else if (filter === 'artists') {
                state.sidebarFilter = 'artists';
                renderSidebarList();
                openLeftDrawer();
            } else {
                state.activePlaylistTab = 'all';
                state.sidebarFilter = 'all';
                renderHomeView();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMobileDrawers();
                dom.contextMenu?.classList.remove('is-open');
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            const tag = document.activeElement?.tagName;
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                dom.searchInput?.focus();
                return;
            }
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
            if (e.code === 'Space') { e.preventDefault(); togglePlay(); }
            else if (e.key.toLowerCase() === 's') dom.shuffleBtn?.click();
            else if (e.key.toLowerCase() === 'r') dom.repeatBtn?.click();
            else if (e.key.toLowerCase() === 'l') toggleLike();
            else if (e.key.toLowerCase() === 'm') dom.muteBtn?.click();
            else if (e.key.toLowerCase() === 'e') dom.eqModal?.classList.toggle('is-open');
            else if (e.key.toLowerCase() === 'q') dom.queueDrawer?.classList.toggle('is-open');
        });
    }

    async function init() {
        if (isStandalone && state.songs.length === 0) {
            try {
                const res = await fetch('./data/catalog.json');
                if (res.ok) {
                    const catalog = await res.json();
                    if (Array.isArray(catalog.songs)) state.songs = catalog.songs;
                    if (Array.isArray(catalog.artists)) state.artists = catalog.artists;
                }
            } catch {}
        }

        hydrateOfflineState();

        document.getElementById('export-backup-btn')?.addEventListener('click', () => {
            const data = {
                offlineState: localStorage.getItem(OFFLINE_STORAGE_KEY),
                resume: localStorage.getItem(RESUME_STORAGE_KEY),
                eqPreset: localStorage.getItem('dysa_eq_preset_v1'),
            };
            const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'dysa-backup.json';
            a.click();
            showToast('Backup diekspor');
        });
        const importInput = document.getElementById('import-backup-input');
        document.getElementById('import-backup-btn')?.addEventListener('click', () => importInput?.click());
        importInput?.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;
            file.text().then((txt) => {
                const parsed = JSON.parse(txt);
                if (parsed.offlineState) localStorage.setItem(OFFLINE_STORAGE_KEY, parsed.offlineState);
                if (parsed.resume) localStorage.setItem(RESUME_STORAGE_KEY, parsed.resume);
                if (parsed.eqPreset) localStorage.setItem('dysa_eq_preset_v1', parsed.eqPreset);
                hydrateOfflineState();
                renderPlaylistTabs();
                renderSidebarList();
                renderHomeView();
                renderProfileStats();
                showToast('Backup dipulihkan');
            }).catch(() => showToast('File backup tidak valid'));
        });

        let barTouchX = 0;
        let barTouchY = 0;
        document.querySelector('.player-bar')?.addEventListener('touchstart', (e) => {
            barTouchX = e.changedTouches[0].clientX;
            barTouchY = e.changedTouches[0].clientY;
        }, { passive: true });
        document.querySelector('.player-bar')?.addEventListener('touchend', (e) => {
            if (window.innerWidth > 768) return;
            const dx = e.changedTouches[0].clientX - barTouchX;
            const dy = e.changedTouches[0].clientY - barTouchY;
            if (Math.abs(dx) > 55 && Math.abs(dy) < 40) {
                if (dx < 0) playNext(false);
                else playPrev();
            }
        }, { passive: true });

        let npTouchY = 0;
        let npTouchX = 0;
        const npViewEl = document.getElementById('view-now-playing');
        npViewEl?.addEventListener('touchstart', (e) => {
            npTouchY = e.changedTouches[0].clientY;
            npTouchX = e.changedTouches[0].clientX;
        }, { passive: true });
        npViewEl?.addEventListener('touchend', (e) => {
            if (window.innerWidth > 768) return;
            const dy = e.changedTouches[0].clientY - npTouchY;
            const dx = e.changedTouches[0].clientX - npTouchX;
            if (dy > 85 && Math.abs(dx) < 55 && (npViewEl.scrollTop || 0) <= 5) {
                setView('home');
            }
        }, { passive: true });

        if (window.innerWidth <= 768 && dom.searchInput) {
            dom.searchInput.placeholder = 'Cari lagu, artis, atau album...';
        }

        // Now Playing Mobile Controls
        document.getElementById('np-play-btn')?.addEventListener('click', togglePlay);
        document.getElementById('np-prev-btn')?.addEventListener('click', playPrev);
        document.getElementById('np-next-btn')?.addEventListener('click', () => playNext(false));
        document.getElementById('np-shuffle-btn')?.addEventListener('click', () => {
            dom.shuffleBtn?.click();
            document.getElementById('np-shuffle-btn')?.classList.toggle('is-active', state.shuffle);
        });
        document.getElementById('np-repeat-btn')?.addEventListener('click', () => {
            window.__dysaCycleRepeat?.();
            document.getElementById('np-repeat-btn')?.classList.toggle('is-active', state.repeatMode !== 'off');
        });
        document.getElementById('np-lyrics-toggle')?.addEventListener('click', (e) => {
            const on = document.body.classList.toggle('np-lyrics-focused');
            e.target.textContent = on ? 'Tutup Fokus' : 'Fokus Lirik';
        });
        document.getElementById('np-seek-range')?.addEventListener('input', (e) => {
            if (dom.progressRange) {
                dom.progressRange.value = e.target.value;
                dom.progressRange.dispatchEvent(new Event('input'));
            }
        });

        // Theme Mode & Bluetooth Auto-Play
        const applyThemeMode = (mode) => {
            document.body.dataset.dysaTheme = mode;
            document.querySelectorAll('#theme-mode-pills [data-theme-mode]').forEach((b) => {
                b.classList.toggle('is-active', b.dataset.themeMode === mode);
            });
            try { localStorage.setItem('dysa_theme_mode_v1', mode); } catch {}
        };
        applyThemeMode((() => { try { return localStorage.getItem('dysa_theme_mode_v1') || 'glass'; } catch { return 'glass'; } })());
        document.getElementById('theme-mode-pills')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-theme-mode]');
            if (btn) applyThemeMode(btn.dataset.themeMode);
        });
        const btToggle = document.getElementById('bt-autoplay-toggle');
        if (btToggle) {
            try { btToggle.checked = localStorage.getItem('dysa_bt_autoplay_v1') === '1'; } catch {}
            window.DysaMediaBridge?.setBtAutoPlayNative?.(btToggle.checked);
            btToggle.addEventListener('change', () => {
                try { localStorage.setItem('dysa_bt_autoplay_v1', btToggle.checked ? '1' : '0'); } catch {}
                window.DysaMediaBridge?.setBtAutoPlayNative?.(btToggle.checked);
            });
        }

        // Multiple Queues (3 Slots) & Audio Bookmarks
        let activeQueueSlot = 0;
        const readMultiQueues = () => { try { return JSON.parse(localStorage.getItem('dysa_multi_queues_v1') || '[[],[],[]]'); } catch { return [[], [], []]; } };
        const writeMultiQueues = (qs) => { try { localStorage.setItem('dysa_multi_queues_v1', JSON.stringify(qs)); } catch {} };
        document.getElementById('multi-queue-tabs')?.addEventListener('click', (e) => {
            const tab = e.target.closest('[data-queue-slot]');
            if (!tab) return;
            const qs = readMultiQueues();
            qs[activeQueueSlot] = [...state.queue];
            activeQueueSlot = Number(tab.dataset.queueSlot);
            state.queue = Array.isArray(qs[activeQueueSlot]) ? qs[activeQueueSlot] : [];
            writeMultiQueues(qs);
            document.querySelectorAll('#multi-queue-tabs [data-queue-slot]').forEach((b) => b.classList.toggle('is-active', b === tab));
            renderQueueDrawer();
        });
        const renderBookmarks = () => {
            const box = document.getElementById('queue-bookmarks-list');
            if (!box) return;
            let bms = [];
            try { bms = JSON.parse(localStorage.getItem('dysa_bookmarks_v1') || '[]'); } catch {}
            box.innerHTML = bms.map((b, i) => `<button type="button" class="mini-btn" data-bm-idx="${i}">${esc(b.label)}</button>`).join('');
        };
        renderBookmarks();
        document.getElementById('add-bookmark-btn')?.addEventListener('click', () => {
            const song = getSongById(state.currentSongId);
            if (!song) return;
            const sec = Math.floor(hasNativeAudio ? nativePosSec : (currentDeck()?.currentTime || 0));
            let bms = [];
            try { bms = JSON.parse(localStorage.getItem('dysa_bookmarks_v1') || '[]'); } catch {}
            bms.unshift({ songId: song.id, sec, label: `${song.title.slice(0, 12)} @ ${formatTime(sec)}` });
            try { localStorage.setItem('dysa_bookmarks_v1', JSON.stringify(bms.slice(0, 8))); } catch {}
            renderBookmarks();
            showToast(`Bookmark disimpan (${formatTime(sec)})`);
        });
        document.getElementById('queue-bookmarks-list')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-bm-idx]');
            if (!btn) return;
            let bms = [];
            try { bms = JSON.parse(localStorage.getItem('dysa_bookmarks_v1') || '[]'); } catch {}
            const bm = bms[Number(btn.dataset.bmIdx)];
            if (bm) {
                state.pendingResumeTime = bm.sec;
                loadSong(bm.songId, true);
                dom.queueDrawer?.classList.remove('is-open');
            }
        });

        // Local Device Audio Import (IndexedDB)
        const openLocalDb = () => new Promise((resolve, reject) => {
            const req = indexedDB.open('dysa_local_db', 1);
            req.onupgradeneeded = () => { req.result.createObjectStore('tracks', { keyPath: 'id' }); };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
        const loadImportedTracks = async () => {
            try {
                const db = await openLocalDb();
                const tx = db.transaction('tracks', 'readonly');
                const req = tx.objectStore('tracks').getAll();
                req.onsuccess = () => {
                    const list = Array.isArray(req.result) ? req.result : [];
                    list.forEach((item) => {
                        if (!getSongById(item.id) && item.blob) {
                            state.songs.push({
                                id: item.id,
                                title: item.title,
                                artist_name: item.artist_name || 'Lagu Lokal HP',
                                album_name: 'Memori Perangkat',
                                file_url: URL.createObjectURL(item.blob),
                                cover_url: null,
                                isLocalImport: true,
                            });
                        }
                    });
                    if (list.length) { renderSidebarList(); renderHomeView(); }
                };
            } catch {}
        };
        loadImportedTracks();
        const localInput = document.getElementById('local-audio-import-input');
        document.getElementById('mobile-import-songs-btn')?.addEventListener('click', () => localInput?.click());
        localInput?.addEventListener('change', async (e) => {
            const files = Array.from(e.target.files || []);
            if (!files.length) return;
            try {
                const db = await openLocalDb();
                const tx = db.transaction('tracks', 'readwrite');
                const store = tx.objectStore('tracks');
                files.forEach((f, idx) => {
                    const id = Date.now() + idx;
                    const title = f.name.replace(/\.[^.]+$/, '');
                    store.put({ id, title, artist_name: 'Lagu Lokal HP', blob: f });
                    state.songs.push({ id, title, artist_name: 'Lagu Lokal HP', album_name: 'Memori Perangkat', file_url: URL.createObjectURL(f), cover_url: null, isLocalImport: true });
                });
                renderSidebarList();
                renderHomeView();
                showToast(`${files.length} lagu HP ditambahkan`);
            } catch { showToast('Gagal membaca file audio'); }
        });

        if (dom.muteBtn) dom.muteBtn.innerHTML = SVG.volOn;
        updatePlayButtonUI();
        buildEqBands();
        renderPlaylistTabs();
        renderSidebarList();
        renderHomeView();
        renderProfileStats();
        bindEvents();
        startVisualizerLoop();
        setView('now-playing', false);

        if (boot.shareToken) {
            const shared = state.playlists.find((p) => p.share_token === boot.shareToken);
            if (shared) {
                openPlaylistDetail(shared.id);
            }
        }

        state.pendingResumeTime = null;
        let resumed = false;
        try {
            const rawResume = localStorage.getItem(RESUME_STORAGE_KEY);
            if (rawResume) {
                const saved = JSON.parse(rawResume);
                if (Array.isArray(saved.queue)) state.queue = saved.queue.map(Number);
                if (typeof saved.shuffle === 'boolean') {
                    state.shuffle = saved.shuffle;
                    dom.shuffleBtn?.classList.toggle('is-active', state.shuffle);
                }
                if (saved.repeatMode) {
                    state.repeatMode = saved.repeatMode;
                    dom.repeatBtn?.classList.toggle('is-active', state.repeatMode !== 'off');
                    if (dom.repeatBadge) dom.repeatBadge.style.display = state.repeatMode === 'one' ? 'block' : 'none';
                }
                if (saved.songId && getSongById(saved.songId)) {
                    state.pendingResumeTime = Number(saved.positionSec || 0);
                    loadSong(saved.songId, false);
                    resumed = true;
                }
            }
        } catch {}

        if (!resumed && state.songs.length > 0) {
            loadSong(state.songs[0].id, false);
        }
        if (!state.queue.length && state.songs.length > 1) {
            refreshAutoQueueMix(false);
        }

        window.addEventListener('pagehide', () => savePlaybackResume(true));
        window.addEventListener('beforeunload', () => savePlaybackResume(true));
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) savePlaybackResume(true);
        });

        if (!isStandalone) {
            apiFetch('/dysa/catalog/trending')
                .then((res) => {
                    const tracks = Array.isArray(res.tracks) ? res.tracks : [];
                    registerOnlineTracks(tracks);
                    state.trendingTracks = tracks;
                    renderHomeView();
                })
                .catch(() => {});
        }
    }

    window.dysaNativeSyncTime = (posSec, durSec, isPlaying) => {
        nativePosSec = Number(posSec || 0);
        if (Number(durSec) > 0) nativeDurSec = Number(durSec);
        if (dom.currentTime) dom.currentTime.textContent = formatTime(nativePosSec);
        if (dom.durationTime && nativeDurSec > 0) dom.durationTime.textContent = formatTime(nativeDurSec);
        if (dom.progressRange && nativeDurSec > 0) {
            dom.progressRange.value = String((nativePosSec / nativeDurSec) * 100);
        }
        const npCur = document.getElementById('np-cur-time');
        const npDur = document.getElementById('np-dur-time');
        const npSeek = document.getElementById('np-seek-range');
        if (npCur) npCur.textContent = formatTime(nativePosSec);
        if (npDur && nativeDurSec > 0) npDur.textContent = formatTime(nativeDurSec);
        if (npSeek && nativeDurSec > 0) npSeek.value = String((nativePosSec / nativeDurSec) * 100);
        updateLyricSync(nativePosSec);
        savePlaybackResume(false);
        if (typeof isPlaying === 'boolean' && state.isPlaying !== isPlaying) {
            state.isPlaying = isPlaying;
            updatePlayButtonUI();
        }
    };

    window.dysaNativeTrackEnded = () => {
        playNext(true);
    };

    window.dysaNativeMediaControl = (action, value = 0) => {
        const deck = currentDeck();
        if (action === 'play') {
            if (hasNativeAudio && !getSongById(state.currentSongId)?.isLocalImport) {
                if (!state.isPlaying) togglePlay();
            } else if (deck && deck.paused) togglePlay();
            else if (!deck?.src && state.songs.length > 0) loadSong(state.songs[0].id, true);
        } else if (action === 'pause') {
            if (hasNativeAudio && !getSongById(state.currentSongId)?.isLocalImport) {
                if (state.isPlaying) togglePlay();
            } else if (deck && !deck.paused) togglePlay();
        } else if (action === 'toggle' || action === 'togglePlay') {
            togglePlay();
        } else if (action === 'next' || action === 'playNext') {
            playNext(false);
        } else if (action === 'prev' || action === 'playPrev') {
            playPrev();
        } else if (action === 'seek') {
            if (hasNativeAudio && Number.isFinite(Number(value))) {
                const targetSec = Math.max(0, Math.min(nativeDurSec || 0, Number(value) / 1000));
                nativePosSec = targetSec;
                window.DysaMediaBridge.seekNative(Math.round(targetSec * 1000));
                updateLyricSync(targetSec);
            } else if (deck && Number.isFinite(Number(value))) {
                const targetSec = Math.max(0, Math.min(deck.duration || 0, Number(value) / 1000));
                deck.currentTime = targetSec;
                syncNativeMediaState();
            }
        } else if (action === 'like') {
            toggleLike(state.currentSongId);
        } else if (action === 'repeat') {
            window.__dysaCycleRepeat?.();
        } else if (action === 'cycle_eq') {
            const eqOrder = ['Flat', 'Bass Boost', 'Vocal Booster', 'Acoustic', 'Electronic', 'Late Night'];
            const cur = state.eqPreset || 'Flat';
            const nextEq = eqOrder[(eqOrder.indexOf(cur) + 1) % eqOrder.length];
            window.__dysaApplyEqPreset?.(nextEq);
            showToast(`EQ: ${nextEq}`);
        } else if (action === 'open_soundlab') {
            dom.eqModal?.classList.add('is-open');
            document.querySelectorAll('.soundlab-tab').forEach((t) => t.classList.toggle('is-active', t.dataset.soundlabTab === 'eq'));
            document.querySelectorAll('.soundlab-pane').forEach((p) => p.classList.toggle('is-active', p.dataset.soundlabPane === 'eq'));
        }
    };

    window.dysaHandleRemoteCommand = (cmd) => window.dysaNativeMediaControl(cmd, 0);

    setInterval(() => {
        if (state.isPlaying) {
            syncNativeMediaState();
        }
    }, 1500);

    window.__DYSA_MEDIA__ = {
        togglePlay,
        playNext: () => playNext(false),
        playPrev,
    };

    init();
})();
