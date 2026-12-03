<header class="glass-panel topbar">
    <button type="button" class="brand brand-logo-btn" id="brand-home" aria-label="DYSA - Dynamic Yield Streaming Audio">
        <img src="{{ asset('images/brand/dysa-logo-inline.png') }}" alt="DYSA - Dynamic Yield Streaming Audio" class="brand-logo-img">
    </button>

    <div class="topbar-center">
        <button type="button" class="icon-btn" id="nav-back-btn" aria-label="Kembali" title="Kembali" disabled>&lt;</button>
        <button type="button" class="icon-btn" id="nav-fwd-btn" aria-label="Maju" title="Maju" disabled>&gt;</button>
        <button type="button" class="icon-btn" id="home-nav-btn" aria-label="Beranda" title="Beranda (Explore)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </button>
        <div class="search-wrap">
            <input type="search" class="glass-input" id="search-input" placeholder="Cari lagu, artis, atau album... (Ctrl+K)" aria-label="Cari lagu atau artis">
            <button type="button" class="search-clear" id="search-clear-btn" aria-label="Hapus pencarian">x</button>
        </div>
    </div>

    <div class="topbar-right">
        <button type="button" class="mini-btn" id="open-upload-btn">+ Upload Lagu</button>
        @auth
            <button type="button" class="avatar-btn" id="profile-btn">
                <span class="avatar-dot">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <span>{{ auth()->user()->name }}</span>
            </button>
        @else
            <button type="button" class="mini-btn" id="open-auth-btn">Masuk / Daftar</button>
            <button type="button" class="mini-btn" id="profile-btn">Profil &amp; Stats</button>
        @endauth
        <div class="status-pill" style="color: {{ $databaseConnected ? '#86EFAC' : '#FCA5A5' }};">
            <span class="status-dot" aria-hidden="true"></span>
            <span>{{ $databaseConnected ? 'API & DB Aktif' : 'DB Bermasalah' }}</span>
        </div>
    </div>
</header>
