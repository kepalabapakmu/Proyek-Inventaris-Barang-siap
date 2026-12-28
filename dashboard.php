<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

require __DIR__ . '/config/koneksi.php';

$_SESSION['token_logout'] ??= bin2hex(random_bytes(32));

$ringkasan = $pdo->query(
    'SELECT COUNT(*) AS total_barang, COALESCE(SUM(stok), 0) AS total_stok FROM barang'
)->fetch(PDO::FETCH_ASSOC);
$totalKategori = $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();

function teksDashboard(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Inventaris Barang</title>
    <style>
        :root {
            --layar: #0b1729;
            --tinta: #122733;
            --kertas: #f3f2ea;
            --teal: #087a6c;
            --gelap: #07584e;
            --garis: #96aaa6;
            --mono: Consolas, "Courier New", monospace;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; color: var(--tinta);
            font: 16px/1.5 system-ui, "Segoe UI", sans-serif;
            background-color: var(--layar);
            background-image: radial-gradient(circle at 1px 1px, #88acc029 1px, transparent 0);
            background-size: 22px 22px;
        }
        .desktop { width: min(1160px, calc(100% - 36px)); margin: 0 auto; padding: 30px 0 44px; }
        .desktop-note {
            margin: 0 0 15px; color: #b5d8dc; font: bold .75rem var(--mono);
            letter-spacing: .13em; text-transform: uppercase;
        }
        .jendela {
            background: var(--kertas); border: 3px solid #d4e2da;
            box-shadow: inset 0 0 0 1px #829792, 7px 7px 0 #040b15;
        }
        .bar-judul {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 7px 10px 7px 13px; border-bottom: 2px solid #103333;
            background: linear-gradient(100deg, #103443, #116b60);
            color: #fff; font: bold .86rem var(--mono); letter-spacing: .1em;
        }
        .bar-judul form { margin: 0; }
        .isi { padding: clamp(18px, 4vw, 40px); }
        .prompt { margin: 0 0 8px; color: #086356; font: bold .83rem var(--mono); }
        h1 {
            margin: 0; font-size: clamp(2rem, 4vw, 3.15rem);
            letter-spacing: -.045em; line-height: 1.12;
        }
        .pengantar { margin: 10px 0 26px; color: #435763; overflow-wrap: anywhere; }
        .judul-bagian { margin: 0 0 12px; font: bold .88rem var(--mono); letter-spacing: .09em; }
        .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .stat {
            min-width: 0; padding: 15px 18px; background: #fffefa; border: 1px solid var(--garis);
            box-shadow: 3px 3px 0 #c9d6ce; font: bold .78rem var(--mono);
        }
        .stat:nth-child(2) { background: #e0f5ee; border-color: #619d90; }
        .angka {
            display: block; margin: 6px 0 2px; color: #0b514b;
            font-size: clamp(1.7rem, 4vw, 2.5rem); line-height: 1.08; overflow-wrap: anywhere;
        }
        .stat small { color: #435763; font: .78rem system-ui, sans-serif; }
        .bagian-menu { margin-top: 30px; }
        .menu {
            display: grid; grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: center; gap: 12px; min-height: 90px; padding: 13px 14px;
            border: 1px solid #619d90; background: #e6f4ed; color: var(--tinta);
            box-shadow: 3px 4px 0 #7ca99c; text-decoration: none;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }
        .menu span { display: block; color: #38565a; font-size: .82rem; margin-top: 3px; }
        .menu strong { line-height: 1.2; }
        .nomor {
            display: grid; place-items: center; width: 34px; height: 34px;
            border: 1px solid #5b968b; background: #f3fcf7; font: bold .78rem var(--mono);
        }
        .panah { font: bold 1.05rem var(--mono); color: var(--gelap); }
        .keluar {
            padding: 5px 10px; color: #102b3b; background: #edf5ee; border: 1px solid #103433;
            box-shadow: 2px 2px 0 #092629; font: bold .75rem var(--mono); cursor: pointer;
        }
        .menu:hover { background: #d5f2e5; transform: translateY(-2px); box-shadow: 3px 6px 0 #7ca99c; }
        .menu:active, .keluar:active { transform: translate(2px, 2px); box-shadow: none; }
        :focus-visible { outline: 3px solid #966017; outline-offset: 3px; }
        .status {
            display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px;
            padding: 8px 14px; border-top: 1px solid #a6b7ac; background: #dce5dc;
            color: #244441; font: bold .74rem var(--mono);
        }
        @media (max-width: 760px) { .menu-grid { grid-template-columns: 1fr; } }
        @media (max-width: 470px) { .grid { grid-template-columns: 1fr; } .desktop { width: calc(100% - 24px); } }
        @media (prefers-reduced-motion: reduce) { .menu { transition: none; } }
    </style>
</head>
<body>
    <div class="desktop">
        <p class="desktop-note">● Ruang kerja inventaris</p>

        <main class="jendela" aria-labelledby="judul">
            <div class="bar-judul">
                <span>INVENTARIS.EXE</span>
                <form action="logout.php" method="post">
                    <input type="hidden" name="token" value="<?= teksDashboard($_SESSION['token_logout']) ?>">
                    <button class="keluar" type="submit">Keluar</button>
                </form>
            </div>

            <div class="isi">
                <p class="prompt">&gt; Buka ringkasan inventaris</p>
                <h1 id="judul">Dashboard Inventaris</h1>
                <p class="pengantar">Selamat datang, <?= teksDashboard($_SESSION['username'] ?? 'pengguna') ?>. Pilih menu untuk mulai mengelola inventaris.</p>

                <section aria-labelledby="judul-ringkasan">
                    <h2 class="judul-bagian" id="judul-ringkasan">RINGKASAN</h2>
                    <div class="grid">
                        <div class="stat">JENIS BARANG <strong class="angka"><?= number_format((int) $ringkasan['total_barang'], 0, ',', '.') ?></strong><small>Barang terdaftar</small></div>
                        <div class="stat">TOTAL UNIT STOK <strong class="angka"><?= number_format((int) $ringkasan['total_stok'], 0, ',', '.') ?></strong><small>Unit tersedia</small></div>
                        <div class="stat">KATEGORI <strong class="angka"><?= number_format((int) $totalKategori, 0, ',', '.') ?></strong><small>Kelompok barang</small></div>
                    </div>
                </section>

                <section class="bagian-menu" aria-labelledby="judul-menu">
                    <h2 class="judul-bagian" id="judul-menu">MENU INVENTARIS</h2>
                    <nav class="grid menu-grid" aria-label="Menu inventaris">
                        <a class="menu" href="indeks.php"><b class="nomor" aria-hidden="true">01</b><div><strong>Daftar Barang</strong><span>Lihat dan cari barang.</span></div><b class="panah" aria-hidden="true">→</b></a>
                        <a class="menu" href="kategori.php"><b class="nomor" aria-hidden="true">02</b><div><strong>Kelola Kategori</strong><span>Atur kelompok barang.</span></div><b class="panah" aria-hidden="true">→</b></a>
                        <a class="menu" href="stok.php"><b class="nomor" aria-hidden="true">03</b><div><strong>Kelola Stok</strong><span>Catat stok masuk dan keluar.</span></div><b class="panah" aria-hidden="true">→</b></a>
                    </nav>
                </section>
            </div>

            <footer class="status"><span>● Sesi aktif</span><span>Ringkasan dari database</span></footer>
        </main>
    </div>
</body>
</html>