<section class="view-section" id="view-profile" aria-label="Profil Pengguna dan Statistik">
    <h1 style="margin:0 0 14px;font-size:1.5rem;">Profil &amp; Statistik Mendengarkan</h1>
    <div class="home-quick-grid" style="margin-bottom:18px;">
        <div class="right-subcard"><div class="section-heading">Total Waktu Dengar</div><strong style="font-size:1.3rem;" id="stat-minutes">0 mnt</strong></div>
        <div class="right-subcard"><div class="section-heading">Total Putar</div><strong style="font-size:1.3rem;" id="stat-plays">0</strong></div>
        <div class="right-subcard"><div class="section-heading">Lagu Disukai</div><strong style="font-size:1.3rem;" id="stat-likes">0</strong></div>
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
