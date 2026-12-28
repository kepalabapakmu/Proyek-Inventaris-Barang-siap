<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config/koneksi.php';

$_SESSION['token_kategori'] ??= bin2hex(random_bytes(32));
$opsiId = ['options' => ['min_range' => 1]];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) filter_input(INPUT_POST, 'token');
    if (!hash_equals($_SESSION['token_kategori'], $token)) {
        http_response_code(403);
        exit('Form sudah tidak berlaku. Buka kembali halaman Kelola Kategori.');
    }

    $aksi = (string) filter_input(INPUT_POST, 'aksi');
    $idKategori = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT, $opsiId);
    $namaKategori = trim((string) filter_input(INPUT_POST, 'nama_kategori'));

    if (!in_array($aksi, ['tambah', 'ubah', 'hapus'], true)
        || ($aksi !== 'tambah' && !$idKategori)) {
        http_response_code(400);
        exit('Permintaan kategori tidak valid.');
    }

    $berhasil = false;
    $pesan = 'Kategori gagal diproses. Coba lagi.';

    if ($aksi !== 'hapus' && $namaKategori === '') {
        $pesan = 'Nama kategori wajib diisi.';
    } else {
        try {
            switch ($aksi) {
                case 'tambah':
                    $simpan = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
                    $simpan->execute([$namaKategori]);
                    $berhasil = true;
                    $pesan = 'Kategori berhasil ditambahkan.';
                    break;

                case 'ubah':
                    $ubah = $pdo->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?');
                    $ubah->execute([$namaKategori, $idKategori]);

                    // Baris yang nilainya sama juga bisa menghasilkan rowCount() = 0.
                    $berhasil = $ubah->rowCount() > 0;
                    if (!$berhasil) {
                        $cek = $pdo->prepare('SELECT 1 FROM kategori WHERE id_kategori = ?');
                        $cek->execute([$idKategori]);
                        $berhasil = (bool) $cek->fetchColumn();
                    }
                    $pesan = $berhasil ? 'Perubahan kategori tersimpan.' : 'Kategori tidak ditemukan.';
                    break;

                case 'hapus':
                    // Periksa relasi barang sebagai bagian dari perintah DELETE.
                    $hapus = $pdo->prepare(
                        'DELETE FROM kategori
                         WHERE id_kategori = ?
                           AND NOT EXISTS (
                               SELECT 1 FROM barang
                               WHERE barang.id_kategori = kategori.id_kategori
                           )'
                    );
                    $hapus->execute([$idKategori]);
                    $berhasil = $hapus->rowCount() === 1;
                    $pesan = $berhasil
                        ? 'Kategori berhasil dihapus.'
                        : 'Kategori masih dipakai oleh barang atau sudah dihapus.';
                    break;
            }
        } catch (PDOException $e) {
            $kodeError = (int) ($e->errorInfo[1] ?? 0);
            switch ($kodeError) {
                case 1062:
                    $pesan = 'Nama kategori tersebut sudah digunakan.';
                    break;
                case 1406:
                    $pesan = 'Nama kategori terlalu panjang.';
                    break;
                case 1451:
                    $pesan = 'Kategori masih dipakai oleh data lain.';
                    break;
                default:
                    $pesan = 'Kategori gagal diproses. Coba lagi.';
            }
        }
    }

    $tujuan = 'kategori.php';
    if (!$berhasil && $aksi === 'ubah') {
        $tujuan .= '?edit=' . $idKategori;
    }

    $_SESSION['pesan_kategori'] = [
        'teks' => $pesan,
        'berhasil' => $berhasil,
        'input' => (!$berhasil && $aksi !== 'hapus') ? $namaKategori : null,
    ];

    header('Location: ' . $tujuan, true, 303);
    exit;
}

$pesanKategori = $_SESSION['pesan_kategori'] ?? null;
unset($_SESSION['pesan_kategori']);

$idEdit = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, $opsiId);
$kategoriEdit = null;
if ($idEdit) {
    $cari = $pdo->prepare('SELECT id_kategori, nama_kategori FROM kategori WHERE id_kategori = ?');
    $cari->execute([$idEdit]);
    $kategoriEdit = $cari->fetch() ?: null;
    if ($kategoriEdit === null) {
        $pesanKategori ??= ['teks' => 'Kategori tidak ditemukan.', 'berhasil' => false];
    }
}

$sql = 'SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_barang) AS jumlah_barang
        FROM kategori AS k
        LEFT JOIN barang AS b ON b.id_kategori = k.id_kategori
        GROUP BY k.id_kategori, k.nama_kategori
        ORDER BY k.nama_kategori, k.id_kategori';
$daftarKategori = $pdo->query($sql)->fetchAll();
$namaForm = $pesanKategori['input'] ?? $kategoriEdit['nama_kategori'] ?? '';

function teksKategori(string $nilai): string
{
    return htmlspecialchars($nilai, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Kategori | Inventaris Barang</title>
    <style>
        :root { --layar:#0b1729; --kertas:#f3f2ea; --tinta:#122733; --teal:#087a6c; --gelap:#07584e; --garis:#96aaa6; --mono:Consolas,"Courier New",monospace; }
        * { box-sizing:border-box; }
        body {
            margin:0; min-height:100vh; color:var(--tinta); font:16px/1.5 system-ui,"Segoe UI",sans-serif;
            background-color:var(--layar); background-image:radial-gradient(circle at 1px 1px,#88acc029 1px,transparent 0); background-size:22px 22px;
        }
        .desktop { width:min(1160px,calc(100% - 36px)); margin:30px auto 44px; }
        .desktop-note { margin:0 0 14px; color:#b5d8dc; font:bold .75rem var(--mono); letter-spacing:.13em; text-transform:uppercase; }
        .jendela { background:var(--kertas); border:3px solid #d4e2da; box-shadow:7px 7px 0 #040b15; }
        .bar-judul { padding:9px 13px; color:#fff; border-bottom:2px solid #103333; background:linear-gradient(100deg,#103443,#116b60); font:bold .85rem var(--mono); letter-spacing:.1em; }
        main { padding:clamp(15px,3vw,32px); }
        .kepala-halaman { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:11px; margin-bottom:21px; }
        h1 { margin:0; font-size:clamp(1.8rem,4vw,2.65rem); line-height:1.15; letter-spacing:-.035em; }
        .pengantar { margin:8px 0 0; color:#435763; }
        .isi { display:grid; grid-template-columns:minmax(220px,1fr) minmax(0,1.65fr); gap:16px; align-items:start; }
        .kartu { padding:clamp(13px,2.5vw,21px); background:#fffefa; border:1px solid var(--garis); box-shadow:3px 3px 0 #c9d6ce; }
        .kartu h2 { margin:0 0 13px; padding-bottom:9px; border-bottom:1px solid #cadad3; font-size:1.15rem; }
        label { display:block; margin-bottom:4px; font:700 .81rem var(--mono); }
        input[type="text"] { width:100%; min-height:43px; padding:8px 10px; border:1px solid var(--garis); background:#fffefa; color:var(--tinta); font:inherit; }
        .aksi-form,.aksi-baris { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .aksi-form { margin-top:15px; } .aksi-baris form { margin:0; }
        .tombol,.kembali {
            display:inline-flex; align-items:center; justify-content:center; min-height:37px; padding:6px 11px;
            border:1px solid #619d90; background:#e6f4ed; color:var(--tinta); box-shadow:2px 3px 0 #7ca99c;
            font:650 .86rem system-ui,sans-serif; text-decoration:none; cursor:pointer;
            transition:transform .12s ease,background .12s ease;
        }
        .simpan { background:var(--teal); border-color:var(--gelap); color:#fff; box-shadow:2px 3px 0 var(--gelap); }
        .hapus { background:#fff0ed; border-color:#c59289; color:#842a23; box-shadow:2px 3px 0 #cba49c; }
        .tombol:hover,.kembali:hover { transform:translateY(-2px); }
        .tombol:active,.kembali:active { transform:translate(2px,2px); box-shadow:none; }
        :focus-visible { outline:3px solid #966017; outline-offset:3px; }
        .keterangan { color:#435763; font-size:.78rem; }
        .pesan { margin:0 0 15px; padding:8px 11px; color:#12564c; background:#e3f5e9; border:1px solid #80b0a1; }
        .pesan-gagal { color:#842a23; background:#fff0ed; border-color:#d2a39c; }
        .bungkus-tabel { overflow-x:auto; border:1px solid var(--garis); }
        table { width:100%; min-width:350px; border-collapse:collapse; }
        th,td { padding:9px 11px; border-bottom:1px solid #d1dfd8; text-align:left; overflow-wrap:anywhere; }
        th { background:#dce9e0; font:bold .75rem var(--mono); text-transform:uppercase; }
        td.jumlah,th.jumlah { text-align:center; }
        tbody tr:nth-child(even) { background:#f3f6f0; }
        tbody tr:hover { background:#edf8f1; }
        tbody tr:last-child td { border-bottom:0; }
        .status { display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; padding:8px 14px; border-top:1px solid #a6b7ac; background:#dce5dc; color:#244441; font:bold .74rem var(--mono); }
        @media(max-width:760px) { .isi { grid-template-columns:1fr; } }
        @media(prefers-reduced-motion:reduce) { .tombol,.kembali { transition:none; } }
    </style>
</head>
<body>
    <div class="desktop">
    <p class="desktop-note">● Ruang kerja inventaris</p>
    <div class="jendela">
    <header class="bar-judul">INVENTARIS.EXE // KATEGORI</header>
    <main>
        <div class="kepala-halaman">
            <div>
                <h1>Kelola Kategori</h1>
                <p class="pengantar">Kelompokkan barang agar lebih mudah ditemukan.</p>
            </div>
            <a class="kembali" href="indeks.php">← Daftar Barang</a>
        </div>

        <?php if ($pesanKategori): ?>
            <?php if ($pesanKategori['berhasil']): ?>
                <p class="pesan" role="status"><?= teksKategori($pesanKategori['teks']) ?></p>
            <?php else: ?>
                <p class="pesan pesan-gagal" role="alert"><?= teksKategori($pesanKategori['teks']) ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <div class="isi">
            <section class="kartu" aria-labelledby="judul-form">
                <h2 id="judul-form"><?= $kategoriEdit ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
                <form action="kategori.php" method="post">
                    <input type="hidden" name="token" value="<?= teksKategori($_SESSION['token_kategori']) ?>">
                    <input type="hidden" name="aksi" value="<?= $kategoriEdit ? 'ubah' : 'tambah' ?>">
                    <?php if ($kategoriEdit): ?>
                        <input type="hidden" name="id_kategori" value="<?= (int) $kategoriEdit['id_kategori'] ?>">
                    <?php endif; ?>
                    <label for="nama_kategori">Nama Kategori</label>
                    <input type="text" id="nama_kategori" name="nama_kategori"
                           value="<?= teksKategori($namaForm) ?>" required>
                    <div class="aksi-form">
                        <button class="tombol simpan" type="submit">
                            <?= $kategoriEdit ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
                        </button>
                        <?php if ($kategoriEdit): ?>
                            <a class="tombol sekunder" href="kategori.php">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="kartu" aria-labelledby="judul-daftar">
                <h2 id="judul-daftar">Daftar Kategori</h2>
                <div class="bungkus-tabel">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Nama Kategori</th>
                                <th scope="col" class="jumlah">Jumlah Barang</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($daftarKategori === []): ?>
                                <tr><td colspan="3">Belum ada kategori.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($daftarKategori as $kategori): ?>
                                <?php
                                $idBaris = (int) $kategori['id_kategori'];
                                $jumlahBarang = (int) $kategori['jumlah_barang'];
                                ?>
                                <tr>
                                    <td><?= teksKategori($kategori['nama_kategori']) ?></td>
                                    <td class="jumlah"><?= $jumlahBarang ?></td>
                                    <td>
                                        <div class="aksi-baris">
                                            <a class="tombol sekunder" href="kategori.php?edit=<?= $idBaris ?>#judul-form">Edit</a>
                                            <?php if ($jumlahBarang === 0): ?>
                                                <form action="kategori.php" method="post"
                                                      onsubmit="return confirm('Hapus kategori ini?')">
                                                    <input type="hidden" name="token" value="<?= teksKategori($_SESSION['token_kategori']) ?>">
                                                    <input type="hidden" name="aksi" value="hapus">
                                                    <input type="hidden" name="id_kategori" value="<?= $idBaris ?>">
                                                    <button class="tombol hapus" type="submit">Hapus</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="keterangan">Sedang dipakai</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
    <footer class="status"><span>● Sesi aktif</span><span><?= count($daftarKategori) ?> kategori</span></footer>
    </div>
    </div>
</body>
</html>
