<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config/koneksi.php';

$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim((string) filter_input(INPUT_POST, 'kode_barang'));
    $nama = trim((string) filter_input(INPUT_POST, 'nama_barang'));
    $idKategori = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);

    if (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $kode)
        || !preg_match('/^.{1,100}$/u', $nama)
        || !$idKategori || $idKategori < 1) {
        $pesanError = 'Isi kode, nama, dan kategori barang dengan benar.';
    } else {
        $namaFoto = null;
        $lokasiFoto = null;

 try {
    $foto = $_FILES['foto'] ?? null;

    if ($foto !== null && $foto['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($foto['error'] !== UPLOAD_ERR_OK || $foto['size'] > 2 * 1024 * 1024) {
            throw new RuntimeException('Upload gagal atau foto melebihi 2 MB.');
        }

        $info = @getimagesize($foto['tmp_name']);
        $ekstensi = match ($info[2] ?? null) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            default => null,
        };

        if ($ekstensi === null) {
            throw new RuntimeException('Foto harus berupa JPG atau PNG.');
        }

        $namaFoto = bin2hex(random_bytes(16)) . '.' . $ekstensi;
        $tujuanFoto = __DIR__ . '/uploads/' . $namaFoto;

        if (!move_uploaded_file($foto['tmp_name'], $tujuanFoto)) {
            throw new RuntimeException('Foto gagal disimpan. Cek folder uploads.');
        }

        $lokasiFoto = $tujuanFoto;
    }

    $simpan = $pdo->prepare(
        'INSERT INTO barang (kode_barang, nama_barang, id_kategori, foto)
         VALUES (?, ?, ?, ?)'
    );
    $simpan->execute([$kode, $nama, $idKategori, $namaFoto]);
    header('Location: indeks.php', true, 303);
    exit;
} catch (PDOException $e) {
    if ($lokasiFoto !== null) {
        unlink($lokasiFoto);
    }

    $kodeError = (int) ($e->errorInfo[1] ?? 0);
    if ($kodeError === 1062) {
        $pesanError = 'Kode barang sudah dipakai. Gunakan kode lain.';
    } elseif ($kodeError === 1452) {
        $pesanError = 'Kategori tidak ditemukan. Pilih kategori yang tersedia.';
    } else {
        $pesanError = 'Barang gagal disimpan.';
    }
} catch (RuntimeException $e) {
    $pesanError = $e->getMessage();
}
    }
}

$daftarKategori = $pdo->query(
    'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah Barang</title>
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
    form { display:grid; grid-template-columns:1fr 1fr; align-items:start; gap:14px;
      padding:16px; border:1px solid var(--garis); background:#fffefa; box-shadow:3px 3px 0 #c9d6ce; }
    form p { margin:0; }
    form p > br { display:none; }
    label { display:block; margin-bottom:5px; font:bold .8rem var(--mono); }
    input,select { width:100%; min-width:0; min-height:42px; padding:8px 10px; border:1px solid var(--garis); background:#fffefa; color:var(--tinta); font:inherit; }
    .bidang-foto { grid-column:1 / -1; padding:12px; border:1px dashed #619d90; background:#edf6f0; }
    .bidang-foto input { min-height:0; padding:6px; background:transparent; border:0; }
    .bantuan { display:block; margin-top:4px; color:#435763; font-size:.79rem; }
    .aksi-form { grid-column:1 / -1; display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
    .aksi-form button,.aksi-form a,::file-selector-button {
      display:inline-flex; justify-content:center; align-items:center; min-height:37px; padding:6px 11px;
      border:1px solid #619d90; background:#e6f4ed; color:var(--tinta); box-shadow:2px 3px 0 #7ca99c;
      font:650 .86rem system-ui,sans-serif; text-decoration:none; cursor:pointer; }
    ::file-selector-button { margin:0 9px 3px 0; }
    .aksi-form button { background:var(--teal); border-color:var(--gelap); color:#fff; box-shadow:2px 3px 0 var(--gelap); }
    .aksi-form button:hover,.aksi-form a:hover { transform:translateY(-2px); }
    .aksi-form button:active,.aksi-form a:active { transform:translate(2px,2px); box-shadow:none; }
    :focus-visible { outline:3px solid #966017; outline-offset:3px; }
    [role="alert"] { padding:8px 11px; border:1px solid #d2a39c; background:#fff0ed; color:#842a23; }
    .status { padding:8px 14px; border-top:1px solid #a6b7ac; background:#dce5dc; color:#244441; font:bold .74rem var(--mono); }
    @media(max-width:560px) { form { grid-template-columns:1fr; } }
    @media(prefers-reduced-motion:reduce) { .aksi-form button,.aksi-form a,::file-selector-button { transition:none; } }
    
    #foto::file-selector-button {
    cursor: pointer;
    transition: transform 160ms ease, box-shadow 160ms ease;
}

#foto::file-selector-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 0 #064e4a;
}

#foto::file-selector-button:active {
    transform: translateY(1px);
    box-shadow: none;
}

@media (prefers-reduced-motion: reduce) {
    #foto::file-selector-button {
        transition: none;
    }
    #foto::file-selector-button:hover,
    #foto::file-selector-button:active {
        transform: none;
    }
}
  </style>
</head>
<body>
  <div class="desktop">
  <p class="desktop-note">● Ruang kerja inventaris</p>
  <div class="jendela">
  <header class="bar-judul">INVENTARIS.EXE // TAMBAH BARANG</header>
  <main>
    <section aria-labelledby="judul-tambah">
      <h1 id="judul-tambah">Tambah Barang</h1>
      <p class="pengantar">Isi informasi dasar barang. Foto boleh dikosongkan.</p>

      <?php if ($pesanError !== ''): ?>
          <p role="alert"><?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
        <p>
              <label for="kode_barang">Kode Barang</label><br>
              <input id="kode_barang" name="kode_barang" maxlength="30"
                     pattern="[A-Za-z0-9_\-]{1,30}" placeholder="BRG002" required>
          </p>
          <p>
              <label for="nama_barang">Nama Barang</label><br>
              <input id="nama_barang" name="nama_barang" maxlength="100"
                     placeholder="Monitor" required>
          </p>
          <p>
              <label for="id_kategori">Kategori</label><br>
              <select id="id_kategori" name="id_kategori" required>
                  <option value="">Pilih kategori</option>
                  <?php foreach ($daftarKategori as $kategori): ?>
                      <option value="<?= (int) $kategori['id_kategori'] ?>">
                          <?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                  <?php endforeach; ?>
              </select>
          </p>

          <p class="bidang-foto">
            <label for="foto">Foto Barang (opsional)</label><br>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png" aria-describedby="info-foto">
            <small class="bantuan" id="info-foto">JPG atau PNG, maksimal 2 MB.</small>
        </p>
          <p class="aksi-form">
              <button type="submit">Simpan Barang</button>
              <a href="indeks.php">Batal</a>
          </p>
      </form>
    </section>
  </main>
  <footer class="status">● Sesi aktif</footer>
  </div>
  </div>
</body>
</html>