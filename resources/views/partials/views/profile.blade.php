<section class="view-section" id="view-profile" aria-label="Profil Pengguna dan Statistik">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 14px;flex-wrap:wrap;">
        <h1 style="margin:0;font-size:1.5rem;">Profil &amp; Statistik Mendengarkan</h1>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="mini-btn" id="export-backup-btn">Export Backup</button>
            <button type="button" class="mini-btn" id="import-backup-btn">Import Backup</button>
            <input type="file" id="import-backup-input" accept=".json,application/json" style="display:none;">
            @auth
                <button type="button" class="mini-btn" id="logout-btn">Keluar (Logout)</button>
            @else
                <button type="button" class="mini-btn is-active" id="profile-auth-btn">Masuk / Daftar Akun</button>
            @endauth
        </div>
    </div>
    <div class="home-quick-grid" style="margin-bottom:18px;">
        <div class="right-subcard"><div class="section-heading">Total Waktu Dengar</div><strong style="font-size:1.3rem;" id="stat-minutes">0 mnt</strong></div>
        <div class="right-subcard"><div class="section-heading">Total Putar</div><strong style="font-size:1.3rem;" id="stat-plays">0</strong></div>
        <div class="right-subcard"><div class="section-heading">Lagu Disukai</div><strong style="font-size:1.3rem;" id="stat-likes">0</strong></div>
    </div>

    <div class="right-subcard" style="display:grid;gap:10px;margin-bottom:18px;">
        <div class="section-heading">Tema Tampilan &amp; Bluetooth</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;" id="theme-mode-pills">
            <button type="button" class="mini-btn is-active" data-theme-mode="glass">Smoked Glass</button>
            <button type="button" class="mini-btn" data-theme-mode="dynamic">Dynamic Color</button>
            <button type="button" class="mini-btn" data-theme-mode="amoled">AMOLED Black</button>
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;cursor:pointer;">
            <input type="checkbox" id="bt-autoplay-toggle">
            <span>Auto-Play saat tersambung Bluetooth / Headset</span>
        </label>
    </div>

    <form id="profile-form" class="right-subcard" style="display:grid;gap:10px;margin-bottom:18px;">
        <div class="section-heading">Edit Profil</div>
        <input type="text" id="profile-name-input" class="glass-input" placeholder="Nama tampilan..." required>
        <input type="text" id="profile-bio-input" class="glass-input" placeholder="Bio singkat...">
        <button type="submit" class="mini-btn is-active" style="width:fit-content;">Simpan Profil</button>
    </form>

    <h2 class="section-heading" style="margin-bottom:8px;">Riwayat Pemutaran Terbaru</h2>
    <ul class="queue-list" id="profile-history-list" style="max-height:220px;"></ul>
</section>
