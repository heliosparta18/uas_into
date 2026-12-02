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
                @include('partials.views.profile')
            </main>

            @include('components.sidebar-right')
        </div>

        @include('components.player-bar')
    </div>

    @include('components.modals')
@endsection
