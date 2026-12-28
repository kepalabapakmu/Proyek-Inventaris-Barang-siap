<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config/koneksi.php';

$idBarang = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idBarang || $idBarang < 1) {
    http_response_code(400);
    exit('ID barang tidak valid.');
}

$stmt = $pdo->prepare(
    'SELECT kode_barang, nama_barang, id_kategori FROM barang WHERE id_barang = ?'
);
$stmt->execute([$idBarang]);
$barang = $stmt->fetch();
if (!$barang) {
    http_response_code(404);
    exit('Barang tidak ditemukan.');
}

$daftarKategori = $pdo->query(
    'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
)->fetchAll();

$_SESSION['token_edit_barang'] ??= bin2hex(random_bytes(32));
$nama = $barang['nama_barang'];
$idKategori = (int) $barang['id_kategori'];
$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) filter_input(INPUT_POST, 'token');
    $nama = trim((string) filter_input(INPUT_POST, 'nama_barang'));
    $idKategori = (int) filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
    $idKategoriTersedia = array_map('intval', array_column($daftarKategori, 'id_kategori'));

    if (!hash_equals($_SESSION['token_edit_barang'], $token)) {
        $pesanError = 'Form sudah tidak berlaku. Buka ulang halaman Edit Barang.';
    } elseif (!preg_match('/^.{1,100}$/u', $nama) || !in_array($idKategori, $idKategoriTersedia, true)) {
        $pesanError = 'Isi nama barang dan pilih kategori yang tersedia.';
    } else {
        try {
            $ubah = $pdo->prepare(
                'UPDATE barang SET nama_barang = ?, id_kategori = ? WHERE id_barang = ?'
            );
            $ubah->execute([$nama, $idKategori, $idBarang]);
            header('Location: indeks.php', true, 303);
            exit;
        } catch (PDOException $e) {
            $pesanError = 'Perubahan gagal disimpan. Coba lagi.';
        }
    }
}

/** @param mixed $nilai */
function teks($nilai): string {
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Barang | Inventaris Barang</title>
    <style>
        :root { --layar:#0b1729; --kertas:#f3f2ea; --tinta:#122733; --teal:#087a6c; --gelap:#07584e; --garis:#96aaa6; --mono:Consolas,"Courier New",monospace; }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; color:var(--tinta); font:16px/1.5 system-ui,"Segoe UI",sans-serif;
            background-color:var(--layar); background-image:radial-gradient(circle at 1px 1px,#88acc029 1px,transparent 0); background-size:22px 22px; }
        .desktop { width:min(760px,calc(100% - 36px)); margin:30px auto 44px; }
        .desktop-note { margin:0 0 14px; color:#b5d8dc; font:bold .75rem var(--mono); letter-spacing:.13em; text-transform:uppercase; }
        .jendela { background:var(--kertas); border:3px solid #d4e2da; box-shadow:7px 7px 0 #040b15; }
        .bar-judul { padding:9px 13px; color:#fff; border-bottom:2px solid #103333; background:linear-gradient(100deg,#103443,#116b60); font:bold .85rem var(--mono); letter-spacing:.1em; }
        main { padding:clamp(18px,5vw,34px); }
        h1 { margin:0; font-size:clamp(1.8rem,4vw,2.65rem); line-height:1.15; letter-spacing:-.035em; }
        .pengantar { margin:8px 0 18px; color:#435763; }
        .identitas-barang { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;
            margin:0 0 16px; padding:12px 14px; border:1px solid var(--garis); background:#e6efea; font:bold .82rem var(--mono); }
        .identitas-barang strong { color:var(--gelap); }
        form { padding:16px; border:1px solid var(--garis); background:#fffefa; box-shadow:3px 3px 0 #c9d6ce; }
        .kolom-form { display:grid; grid-template-columns:1.25fr 1fr; gap:13px; }
        label { display:block; margin-bottom:5px; font:bold .8rem var(--mono); }
        input:not([type="hidden"]),select { width:100%; min-width:0; min-height:42px; padding:8px 10px; border:1px solid var(--garis); background:#fffefa; color:var(--tinta); font:inherit; }
        .aksi-form { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:10px; margin-top:17px; }
        .tombol,.tombol-batal { display:inline-flex; justify-content:center; align-items:center; min-height:38px; padding:6px 12px;
            border:1px solid #619d90; background:#e6f4ed; color:var(--tinta); box-shadow:2px 3px 0 #7ca99c;
            font:650 .86rem system-ui,sans-serif; text-decoration:none; cursor:pointer; transition:transform .12s ease; }
        .tombol { background:var(--teal); border-color:var(--gelap); color:#fff; box-shadow:2px 3px 0 var(--gelap); }
        .tombol:hover,.tombol-batal:hover { transform:translateY(-2px); }
        .tombol:active,.tombol-batal:active { transform:translate(2px,2px); box-shadow:none; }
        :focus-visible { outline:3px solid #966017; outline-offset:3px; }
        .pesan-error { padding:8px 11px; border:1px solid #d2a39c; background:#fff0ed; color:#842a23; }
        .status { padding:8px 14px; border-top:1px solid #a6b7ac; background:#dce5dc; color:#244441; font:bold .74rem var(--mono); }
        @media(max-width:550px) { .kolom-form { grid-template-columns:1fr; } }
        @media(prefers-reduced-motion:reduce) { .tombol,.tombol-batal { transition:none; } }
    </style>
</head>
<body>
    <div class="desktop">
    <p class="desktop-note">● Ruang kerja inventaris</p>
    <div class="jendela">
    <header class="bar-judul">INVENTARIS.EXE // EDIT BARANG</header>
    <main>
        <section class="kartu" aria-labelledby="judul-edit">
            <h1 id="judul-edit">Edit Barang</h1>
            <p class="pengantar">Perbarui nama barang atau pindahkan ke kategori lain.</p>
            <div class="identitas-barang">
                <span>Kode Barang</span>
                <strong><?= teks($barang['kode_barang']) ?></strong>
            </div>

            <?php if ($pesanError !== ''): ?>
                <p class="pesan-error" role="alert"><?= teks($pesanError) ?></p>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="token" value="<?= teks($_SESSION['token_edit_barang']) ?>">
                <div class="kolom-form">
                    <div>
                        <label for="nama_barang">Nama Barang</label>
                        <input id="nama_barang" name="nama_barang" maxlength="100"
                               value="<?= teks($nama) ?>" required>
                    </div>
                    <div>
                        <label for="id_kategori">Kategori</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <?php foreach ($daftarKategori as $kategori): ?>
                                <?php $idOpsi = (int) $kategori['id_kategori']; ?>
                                <option value="<?= $idOpsi ?>" <?= $idOpsi === $idKategori ? 'selected' : '' ?>>
                                    <?= teks($kategori['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="aksi-form">
                    <a class="tombol-batal" href="indeks.php">Batal</a>
                    <button class="tombol" type="submit">Simpan Perubahan</button>
                </div>
            </form>
        </section>
    </main>
    <footer class="status">● Sesi aktif</footer>
    </div>
    </div>
</body>
</html>