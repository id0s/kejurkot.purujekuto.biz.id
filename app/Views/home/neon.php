<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1c2e">
    <title><?= esc($activeKejuaraan['nama'] ?? 'Kejurkot Pekalongan') ?> — Jadwal, Hasil, dan Klasemen</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/bootstrap-icons.min.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/kejurkot-neon/kejurkot-neon.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/kejurkot-neon/kejurkot-responsive.css'), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/kejurkot-neon/kejurkot-lineup.css'), 'attr') ?>">
    <script defer src="<?= esc(base_url('assets/kejurkot-neon/kejurkot-neon.js'), 'attr') ?>"></script>
</head>
<body class="kejurkot-page">
<?php
$championship = $activeKejuaraan ?? [];
$formatDate = static function (?string $date): string {
    if (!$date || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)) {
        return '';
    }
    $months = explode(' ', 'Januari Februari Maret April Mei Juni Juli Agustus September Oktober November Desember');
    $month = $months[(int) $parts[2] - 1] ?? '';
    return $month ? (int) $parts[3] . ' ' . $month . ' ' . $parts[1] : '';
};
$start = $formatDate($championship['tanggal_mulai'] ?? null);
$end = $formatDate($championship['tanggal_selesai'] ?? null);
$dates = $start && $end && $start !== $end ? $start . ' – ' . $end : ($start ?: $end);
$signedIn = session()->get('isLoggedIn');
?>
<div id="multi26" aria-label="Kejurkot Pekalongan">
    <header>
        <a class="brand" href="<?= esc(base_url(), 'attr') ?>"><span class="mark"></span>KEJURKOT</a>
        <nav aria-label="Menu kejuaraan">
            <button type="button" data-page="home">Beranda</button>
            <button type="button" data-page="schedule">Jadwal</button>
            <button type="button" data-page="results">Hasil</button>
            <button type="button" data-page="standings">Klasemen</button>
        </nav>
        <a class="access" href="<?= esc(base_url($signedIn ? 'dashboard' : 'login'), 'attr') ?>"><?= $signedIn ? 'Dashboard' : 'Masuk' ?></a>
    </header>
    <section class="hero">
        <div class="track" aria-hidden="true"></div>
        <div class="hero-copy">
        <div class="hero-heading">
            <div class="tag">Portal kejuaraan olahraga</div>
            <h1 aria-label="Kejurkot Pekalongan"><span data-outline="KEJURKOT">KEJURKOT</span><span data-outline="PEKALONGAN">PEKALONGAN</span></h1>
        </div>
        <?php if (!empty($championship['nama'])): ?>
            <p class="championship"><?= esc($championship['nama']) ?></p>
        <?php endif ?>
        <div class="meta">
            <?php if ($dates): ?><span class="flex"><i class="bi bi-calendar3" aria-hidden="true"></i><?= esc($dates) ?></span><?php endif ?>
            <?php if (!empty($championship['tempat'])): ?><span class="flex"><i class="bi bi-geo-alt" aria-hidden="true"></i><?= esc($championship['tempat']) ?></span><?php endif ?>
        </div>
        <label class="lookup"><i class="bi bi-search" aria-hidden="true"></i><input type="search" aria-label="Cari atlet, nomor dada, atau sekolah" placeholder="Cari atlet, nomor dada, atau sekolah"></label>
        </div>
        <div class="hero-visual">
            <div class="energy" aria-hidden="true"><div class="orb"></div><div class="orbit"></div><div class="orbit second"></div><div class="motes"></div></div>
            <picture>
                <source media="(max-width: 540px)" srcset="<?= esc(base_url('assets/kejurkot-neon/kejurkot-atlet-mobile.png'), 'attr') ?>">
                <img class="athlete-art" src="<?= esc(base_url('assets/kejurkot-neon/kejurkot-atlet.png'), 'attr') ?>" alt="" decoding="async">
            </picture>
            <button class="motion-switch" type="button" aria-pressed="true">Ⅱ Aura aktif</button>
        </div>
    </section>
    <div class="sports" role="group" aria-label="Cabang olahraga"></div>
    <div class="alert"><i class="bi bi-megaphone" aria-hidden="true"></i><span id="panggil26"></span><button type="button" data-page="schedule">Jadwal →</button></div>
    <main id="landing-content">
        <noscript><p>Buka <a href="<?= esc(base_url() . '?tampilan=klasik', 'attr') ?>">daftar atlet dan jadwal</a>.</p></noscript>
    </main>
    <footer class="line">
        <span>KEJURKOT PEKALONGAN</span>
        <div class="flex">
            <a href="<?= esc(base_url('buku-acara/export-excel'), 'attr') ?>">Unduh buku acara</a>
            <a href="<?= esc(base_url() . '?tampilan=klasik', 'attr') ?>">Daftar atlet lengkap</a>
        </div>
    </footer>
</div>
<script type="application/json" id="kejurkot-data"><?= json_encode($landingData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?></script>
</body>
</html>
