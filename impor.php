<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config/koneksi.php';

$_SESSION['token_impor'] ??= bin2hex(random_bytes(32));
$pratinjau = $_SESSION['pratinjau_impor'] ?? null;
$hasil = $_SESSION['hasil_impor'] ?? '';
unset($_SESSION['hasil_impor']);
$error = '';

function teksImpor(mixed $nilai): string {
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bacaCsvImpor(mixed $fp, bool $denganFoto): array {
    $headerWajib = ['kode_barang', 'nama_barang', 'kategori', 'stok_awal'];
    if ($denganFoto) $headerWajib[] = 'foto';
    try {
        $header = fgets($fp);
        if ($header === false) {
            throw new InvalidArgumentException('File CSV kosong.');
        }
        $header = preg_replace('/^\xEF\xBB\xBF/', '', trim($header));
        $delimiter = strpos($header, ';') !== false ? ';' : ',';
        if (array_map('trim', str_getcsv($header, $delimiter, '"', '')) !==
            $headerWajib) {
            throw new InvalidArgumentException('Kolom CSV tidak sesuai. Gunakan format dari paket contoh.');
        }

        $baris = [];
        $kodeTerlihat = [];
        $nomor = 1;
        while (($kolom = fgetcsv($fp, 0, $delimiter, '"', '')) !== false) {
            $nomor++;
            if ($kolom === [null]) continue;
            if (count($baris) >= 500) {
                throw new InvalidArgumentException('Maksimal 500 barang per file.');
            }
            if (count($kolom) !== count($headerWajib)) {
                throw new InvalidArgumentException("Baris $nomor jumlah kolomnya tidak sesuai.");
            }
            [$kode, $nama, $kategori, $stok] = array_map('trim', $kolom);
            if (!preg_match('/^[A-Za-z0-9_-]{1,30}$/D', $kode)
                || !preg_match('/^[^\p{C}]{1,100}$/uD', $nama)
                || !preg_match('/^[^\p{C}]{1,50}$/uD', $kategori)
                || !preg_match('/^(0|[1-9][0-9]{0,9})$/D', $stok)
                || (float) $stok > 2147483647) {
                throw new InvalidArgumentException("Baris $nomor tidak valid. Cek kode, nama, kategori, dan stok bulat ≥ 0.");
            }
            $kunci = strtoupper($kode);
            if (isset($kodeTerlihat[$kunci])) {
                throw new InvalidArgumentException("Kode $kode muncul dua kali dalam CSV (baris $nomor).");
            }
            $kodeTerlihat[$kunci] = true;
            $foto = isset($kolom[4]) ? trim($kolom[4]) : '';
            if ($foto !== '' && !preg_match('~^[A-Za-z0-9_-]{1,60}\.(?:jpg|jpeg|png)$~iD', $foto)) {
                throw new InvalidArgumentException("Nama foto pada baris $nomor tidak valid.");
            }
            $baris[] = ['foto_nama' => $foto, 'kode' => $kode, 'nama' => $nama, 'kategori' => $kategori, 'stok' => (int) $stok];
        }
        if ($baris === []) {
            throw new InvalidArgumentException('CSV belum berisi barang.');
        }
        return $baris;
    } finally {
        fclose($fp);
    }
}

function bacaPaketImpor(array $file): array {
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])
        || !in_array($ext, ['csv', 'zip'], true) || $file['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('Pilih ZIP atau CSV maksimal 2 MB.');
    }
    if ($ext === 'csv') {
        $fp = fopen($file['tmp_name'], 'rb');
        if (!$fp) throw new InvalidArgumentException('CSV tidak dapat dibaca.');
        return bacaCsvImpor($fp, false);
    }
    if (!class_exists('ZipArchive') || !function_exists('imagecreatefromstring')) {
        throw new InvalidArgumentException('Untuk impor ZIP, aktifkan ekstensi zip dan gd di PHP XAMPP, lalu restart Apache.');
    }
    $zip = new ZipArchive();
    if ($zip->open($file['tmp_name'], ZipArchive::CHECKCONS) !== true) {
        throw new InvalidArgumentException('ZIP tidak dapat dibaca.');
    }
    try {
        if ($zip->numFiles > 502) throw new InvalidArgumentException('Isi ZIP terlalu banyak.');
        $entri = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $nama = $stat['name'] ?? '';
            if ($nama === 'foto/' && ($stat['size'] ?? -1) === 0) continue;
            if ($nama !== 'katalog.csv' && !preg_match('~^foto/[A-Za-z0-9_-]{1,60}\.(?:jpg|jpeg|png)$~iD', $nama)) {
                throw new InvalidArgumentException('ZIP hanya boleh berisi katalog.csv dan gambar JPG/PNG di folder foto.');
            }
            $ukuran = $stat['size'] ?? -1;
            $total += $ukuran;
            if ($ukuran < 1 || $ukuran > 2 * 1024 * 1024 || $total > 6 * 1024 * 1024 || isset($entri[$nama])) {
                throw new InvalidArgumentException('Ada isi ZIP kosong, terlalu besar, atau namanya ganda.');
            }
            $entri[$nama] = $stat;
        }
        if (!isset($entri['katalog.csv']) || $entri['katalog.csv']['size'] > 1024 * 1024) {
            throw new InvalidArgumentException('katalog.csv tidak ditemukan atau melebihi 1 MB.');
        }
        $csv = $zip->getFromIndex($entri['katalog.csv']['index'], 1024 * 1024 + 1);
        if ($csv === false || strlen($csv) !== $entri['katalog.csv']['size']) {
            throw new InvalidArgumentException('Gagal membaca katalog.csv.');
        }
        $fp = fopen('php://temp', 'w+b');
        if (!$fp) throw new InvalidArgumentException('Gagal membaca katalog.');
        fwrite($fp, $csv);
        rewind($fp);
        $baris = bacaCsvImpor($fp, true);
        $namaTerpakai = [];
        foreach ($baris as &$b) {
            if ($b['foto_nama'] === '') continue;
            if (isset($namaTerpakai[$b['foto_nama']])) {
                throw new InvalidArgumentException('Gunakan nama foto yang berbeda untuk setiap barang.');
            }
            $namaTerpakai[$b['foto_nama']] = true;
            $stat = $entri['foto/' . $b['foto_nama']] ?? null;
            if (!$stat) throw new InvalidArgumentException('Foto untuk kode ' . $b['kode'] . ' tidak ditemukan.');
            $bytes = $zip->getFromIndex($stat['index'], 2 * 1024 * 1024 + 1);
            $info = $bytes === false ? false : @getimagesizefromstring($bytes);
            if ($bytes === false || strlen($bytes) !== $stat['size'] || !$info
                || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
                || $info[0] < 1 || $info[1] < 1 || $info[0] > 2000 || $info[1] > 2000) {
                throw new InvalidArgumentException('Foto untuk kode ' . $b['kode'] . ' bukan JPG/PNG valid atau melebihi 2000 × 2000 piksel.');
            }
            $b['foto_bytes'] = $bytes;
        }
        unset($b);
        return $baris;
    } finally {
        $zip->close();
    }
}

function simpanFotoImpor(string $bytes, array &$berkasBaru): string {
    $img = @imagecreatefromstring($bytes);
    if ($img === false) throw new InvalidArgumentException('Ada gambar yang tidak dapat dibuka.');
    $nama = bin2hex(random_bytes(16)) . '.png';
    $path = __DIR__ . '/uploads/' . $nama;
    $handle = @fopen($path, 'xb');
    if (!$handle) throw new InvalidArgumentException('Folder uploads belum ada atau tidak bisa ditulisi.');
    $berkasBaru[] = $path;
    try {
        imagealphablending($img, false);
        imagesavealpha($img, true);
        if (!@imagepng($img, $handle, 6)) {
            throw new InvalidArgumentException('Foto gagal disimpan.');
        }
    } finally {
        fclose($handle);
    }
    clearstatcache(true, $path);
    if (!filesize($path)) throw new InvalidArgumentException('Foto hasil impor kosong.');
    return $nama;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) filter_input(INPUT_POST, 'token');
    $aksi = (string) filter_input(INPUT_POST, 'aksi');
    $berkasBaru = [];
    try {
        if (!hash_equals($_SESSION['token_impor'], $token)) {
            throw new InvalidArgumentException('Form sudah tidak berlaku. Muat ulang halaman.');
        }
        if ($aksi === 'pratinjau') {
            unset($_SESSION['pratinjau_impor']);
            $pratinjau = null;
            $baris = bacaPaketImpor($_FILES['csv'] ?? []);
            $cekBarang = $pdo->prepare('SELECT 1 FROM barang WHERE kode_barang = ?');
            $cekKategori = $pdo->prepare('SELECT id_kategori FROM kategori WHERE nama_kategori = ? LIMIT 1');
            foreach ($baris as &$b) {
                $cekBarang->execute([$b['kode']]);
                $b['lewati'] = (bool) $cekBarang->fetchColumn();
                $cekKategori->execute([$b['kategori']]);
                $idKategori = $cekKategori->fetchColumn();
                $b['kategori_baru'] = !$b['lewati'] && $idKategori === false;
                if ($b['lewati']) unset($b['foto_bytes']);
            }
            unset($b);
            $pratinjau = ['id' => bin2hex(random_bytes(16)), 'baris' => $baris];
            $_SESSION['pratinjau_impor'] = $pratinjau;
            header('Location: impor.php', true, 303);
            exit;
        }
        if ($aksi !== 'simpan' || !$pratinjau
            || !hash_equals($pratinjau['id'], (string) filter_input(INPUT_POST, 'id_pratinjau'))) {
            throw new InvalidArgumentException('Unggah ulang file untuk membuat pratinjau yang baru.');
        }

        $pdo->beginTransaction();
        $cekBarang = $pdo->prepare('SELECT 1 FROM barang WHERE kode_barang = ?');
        $cekKategori = $pdo->prepare('SELECT id_kategori FROM kategori WHERE nama_kategori = ? LIMIT 1');
        $buatKategori = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
        $buatBarang = $pdo->prepare(
            'INSERT INTO barang (kode_barang, nama_barang, id_kategori, stok, foto) VALUES (?, ?, ?, ?, ?)'
        );
        $catat = $pdo->prepare(
            'INSERT INTO mutasi_stok (id_barang, jenis, jumlah) VALUES (?, ?, ?)'
        );
        $ditambah = 0;
        $dilewati = 0;
        foreach ($pratinjau['baris'] as $b) {
            $cekBarang->execute([$b['kode']]);
            $sudahAda = (bool) $cekBarang->fetchColumn();
            if ($b['lewati'] || $sudahAda) {
                $dilewati++;
                continue;
            }
            $cekKategori->execute([$b['kategori']]);
            $idKategori = $cekKategori->fetchColumn();
            if ($idKategori === false) {
                if (!$b['kategori_baru']) {
                    throw new InvalidArgumentException('Kategori berubah sejak pratinjau. Unggah ulang file.');
                }
                $buatKategori->execute([$b['kategori']]);
                $idKategori = $pdo->lastInsertId();
            }
            $namaFoto = isset($b['foto_bytes']) ? simpanFotoImpor($b['foto_bytes'], $berkasBaru) : null;
            $buatBarang->execute([$b['kode'], $b['nama'], $idKategori, $b['stok'], $namaFoto]);
            $idBarang = $pdo->lastInsertId();
            if ($b['stok'] > 0) {
                $catat->execute([$idBarang, 'masuk', $b['stok']]);
            }
            $ditambah++;
        }
        $pdo->commit();
        unset($_SESSION['pratinjau_impor']);
        $_SESSION['hasil_impor'] = "$ditambah barang ditambahkan, $dilewati kode lama dilewati.";
        header('Location: impor.php', true, 303);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($berkasBaru as $path) @unlink($path);
        $error = $e instanceof InvalidArgumentException ? $e->getMessage()
            : 'Impor gagal. Tidak ada perubahan dari proses impor ini. Unggah ulang paket dan periksa kodenya.';
    }
}
$baris = $pratinjau['baris'] ?? [];
$jumlahBaru = count(array_filter($baris, static fn($b) => !$b['lewati']));
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Impor Barang | Inventaris</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:clamp(12px,4vw,56px);background:#0d192b radial-gradient(#263953 1px,transparent 1px) 0 0/22px 22px;color:#152536;font:16px/1.55 system-ui,sans-serif}
main{max-width:960px;margin:auto;background:#f4f2e9;border:3px outset #dee6df;box-shadow:8px 8px #060d16}
.bar{padding:.6rem 1rem;background:linear-gradient(90deg,#0f3c46,#14645c);color:white;font:700 .88rem ui-monospace,monospace;letter-spacing:.07em}
.isi{padding:clamp(16px,4vw,32px)}h1,h2{letter-spacing:-.025em;margin:0 0 .65rem}p{margin:.4rem 0 1rem}a{color:#086457}
form{display:flex;align-items:center;flex-wrap:wrap;gap:.75rem;margin:1rem 0}
input[type=file]{max-width:100%;background:white;padding:.45rem;border:1px solid #55736e}
button{font:inherit;font-weight:700;background:#116b61;color:white;padding:.55rem .9rem;border:2px outset #218879;box-shadow:3px 3px #113d38;cursor:pointer}
button:active{transform:translate(2px,2px);box-shadow:1px 1px #113d38}
:focus-visible{outline:3px solid #235ca4;outline-offset:3px}
.tabel{overflow:auto}table{width:100%;border-collapse:collapse;background:white;text-align:left}th,td{padding:.6rem;border:1px solid #c8d6d3}th{background:#d7e9e4}
.pesan{padding:.65rem 1rem;background:#d7e9e4}.error{background:#f7d9d5}.kembali{display:inline-block;margin:0 0 1rem}

#csv::file-selector-button {
    padding: .45rem .7rem;
    margin-right: .6rem;
    border: 1px solid #0d554d;
    background: #116b61;
    color: white;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 2px 0 #0d443e;
    transition: transform 160ms ease, box-shadow 160ms ease;
}

#csv::file-selector-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 0 #0d443e;
}

#csv::file-selector-button:active {
    transform: translateY(1px);
    box-shadow: none;
}

@media (prefers-reduced-motion: reduce) {
    #csv::file-selector-button {
        transition: none;
    }
    #csv::file-selector-button:hover,
    #csv::file-selector-button:active {
        transform: none;
    }
}
</style>
</head>
<body>
<main>
<div class="bar">INVENTARIS.EXE // IMPOR BARANG</div>
<section class="isi">
<a class="kembali" href="indeks.php">← Kembali ke Daftar Barang</a>
<h1>Impor Barang</h1>
<p>Unggah ZIP untuk data dan foto sekaligus, atau CSV untuk data saja. Kode yang sudah ada tidak diubah.</p>
<?php if ($error !== ''): ?><p class="pesan error" role="alert"><?= teksImpor($error) ?></p><?php endif; ?>
<?php if ($hasil !== ''): ?><p class="pesan" role="status"><?= teksImpor($hasil) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="token" value="<?= teksImpor($_SESSION['token_impor']) ?>">
<input type="hidden" name="aksi" value="pratinjau">
<label for="csv">File ZIP atau CSV</label>
<input type="file" id="csv" name="csv" accept=".zip,.csv,application/zip,text/csv" required>
<button type="submit">Lihat Pratinjau</button>
</form>
<?php if ($pratinjau): ?>
<h2>Pratinjau</h2>
<p><?= $jumlahBaru ?> siap ditambahkan; <?= count($baris) - $jumlahBaru ?> dilewati. Kategori bertanda baru akan dibuat saat disimpan.</p>
<div class="tabel" tabindex="0" role="region" aria-label="Pratinjau barang">
<table>
<thead><tr><th scope="col">Kode</th><th scope="col">Nama</th><th scope="col">Kategori</th><th scope="col">Stok awal</th><th scope="col">Foto</th><th scope="col">Hasil</th></tr></thead>
<tbody>
<?php foreach ($baris as $b): ?>
<tr>
<td><?= teksImpor($b['kode']) ?></td><td><?= teksImpor($b['nama']) ?></td>
<td><?= teksImpor($b['kategori']) ?><?= $b['kategori_baru'] ? ' (baru)' : '' ?></td>
<td><?= teksImpor($b['stok']) ?></td><td><?= teksImpor($b['foto_nama'] ?? '') ?: '—' ?></td><td><?= $b['lewati'] ? 'Lewati: kode sudah ada' : 'Tambah' ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php if ($jumlahBaru > 0): ?>
<form method="post">
<input type="hidden" name="token" value="<?= teksImpor($_SESSION['token_impor']) ?>">
<input type="hidden" name="aksi" value="simpan">
<input type="hidden" name="id_pratinjau" value="<?= teksImpor($pratinjau['id']) ?>">
<button type="submit">Simpan Semua Barang Baru</button>
</form>
<?php endif; ?>
<?php endif; ?>
</section>
</main>
</body>
</html>
