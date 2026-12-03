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
            <button type="button" class="mobile-nav-btn is-active" data-mobile-nav="home">Home</button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="search">Cari</button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="library">Koleksi</button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="soundlab">Sound Lab</button>
            <button type="button" class="mobile-nav-btn" data-mobile-nav="create">+ Buat</button>
        </nav>
    </div>

    <div class="mobile-drawer-backdrop" id="mobile-drawer-backdrop"></div>
    @include('components.modals')
@endsection
