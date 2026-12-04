@extends('layouts.app')

@section('content')
    <div class="app-shell">
        @include('components.navbar')

        <div class="workspace-grid" id="workspace-grid">
            @include('components.sidebar-left')

            <main class="glass-panel main-panel">
                @include('partials.views.lyrics')
                @include('partials.views.home')
                @include('partials.views.search-results')
                @include('partials.views.playlist-detail')
                @include('partials.views.artist-detail')
                @include('partials.views.album-detail')
                @include('partials.views.profile')
            </main>

            @include('components.sidebar-right')
        </div>

        @include('components.player-bar')

        <nav class="glass-panel mobile-bottom-nav" id="mobile-bottom-nav" aria-label="Navigasi Mobile">
            <button type="button" class="mobile-nav-btn is-active" data-mobile-nav="home" aria-label="Home" title="Home">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z"/></svg>
            </button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="search" aria-label="Cari" title="Cari">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="library" aria-label="Koleksi" title="Koleksi">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M9 10h6"/><path d="M9 6h6"/></svg>
            </button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="soundlab" aria-label="Sound Lab" title="Sound Lab">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><circle cx="4" cy="12" r="2"/><circle cx="12" cy="10" r="2"/><circle cx="20" cy="14" r="2"/></svg>
            </button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="create" aria-label="Buat Playlist" title="Buat Playlist">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </button>
        </nav>
    </div>

    <div class="mobile-drawer-backdrop" id="mobile-drawer-backdrop"></div>
    @include('components.modals')
@endsection
