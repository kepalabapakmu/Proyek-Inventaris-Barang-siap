<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
$_SESSION['token_logout'] ??= bin2hex(random_bytes(32));
require __DIR__ . '/config/koneksi.php';

$_SESSION['token_hapus_barang'] ??= bin2hex(random_bytes(32));

$pesanHapus = $_SESSION['pesan_hapus_barang'] ?? '';
unset($_SESSION['pesan_hapus_barang']);

$cari = trim((string) filter_input(INPUT_GET, 'cari'));
$idKategori = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]);

$daftarKategori = $pdo->query(
    'SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori'
)->fetchAll();

$sql = 'SELECT b.id_barang, b.kode_barang, b.nama_barang, k.nama_kategori, b.stok, b.foto
        FROM barang AS b
        INNER JOIN kategori AS k ON b.id_kategori = k.id_kategori
        WHERE 1 = 1';
$parameter = [];

if ($cari !== '') {
    $sql .= ' AND (LOCATE(?, b.nama_barang) > 0 OR LOCATE(?, b.kode_barang) > 0)';
    $parameter[] = $cari;
    $parameter[] = $cari;
}

if ($idKategori) {
    $sql .= ' AND b.id_kategori = ?';
    $parameter[] = $idKategori;
}

$sql .= ' ORDER BY b.id_barang ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($parameter);
$daftarBarang = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventaris Barang</title>
  <style>
    :root {
      --layar:#0b1729; --tinta:#122733; --kertas:#f3f2ea;
      --teal:#087a6c; --gelap:#07584e; --garis:#96aaa6;
      --mono:Consolas,"Courier New",monospace;
    }
    * { box-sizing:border-box; }
    body {
      margin:0; min-height:100vh; color:var(--tinta);
      font:16px/1.5 system-ui,"Segoe UI",sans-serif;
      background-color:var(--layar);
      background-image:radial-gradient(circle at 1px 1px,#88acc029 1px,transparent 0);
      background-size:22px 22px;
    }
    .desktop { width:min(1220px,calc(100% - 36px)); margin:30px auto 44px; }
    .desktop-note {
      margin:0 0 14px; color:#b5d8dc; text-transform:uppercase;
      font:bold .75rem var(--mono); letter-spacing:.13em;
    }
    .jendela {
      background:var(--kertas); border:3px solid #d4e2da;
      box-shadow:7px 7px 0 #040b15;
    }
    .bar-judul {
      padding:9px 13px; border-bottom:2px solid #103333; color:#fff;
      background:linear-gradient(100deg,#103443,#116b60);
      font:bold .85rem var(--mono); letter-spacing:.1em;
    }
    main { padding:clamp(15px,3vw,32px); }
    h1 { margin:0; font-size:clamp(1.8rem,4vw,2.65rem); line-height:1.15; letter-spacing:-.035em; }
    .pengantar { margin:8px 0 17px; color:#435763; }
    .toolbar,.aksi-barang { display:flex; flex-wrap:wrap; align-items:center; gap:9px; }
    .toolbar { margin:0 0 21px; }
    .toolbar form,.aksi-barang form { margin:0; }
    a,button { -webkit-tap-highlight-color:transparent; }
    .tombol,.aksi-edit,.tombol-hapus,.filter button,.filter a {
      display:inline-flex; min-height:37px; align-items:center; justify-content:center;
      padding:6px 11px; border:1px solid #619d90; background:#e6f4ed; color:var(--tinta);
      box-shadow:2px 3px 0 #7ca99c; font:650 .86rem system-ui,sans-serif;
      text-decoration:none; cursor:pointer;
      transition:transform .12s ease,background .12s ease;
    }
    .tombol.utama,.filter button {
      background:var(--teal); border-color:var(--gelap); color:white;
      box-shadow:2px 3px 0 var(--gelap);
    }
    .tombol-hapus { background:#fff0ed; border-color:#c59289; color:#842a23; box-shadow:2px 3px 0 #cba49c; }
    .toolbar form .tombol { background:#fffefa; }
    .tombol:hover,.aksi-edit:hover,.tombol-hapus:hover,.filter button:hover,.filter a:hover { transform:translateY(-2px); }
    .tombol:active,.aksi-edit:active,.tombol-hapus:active,.filter button:active,.filter a:active { transform:translate(2px,2px); box-shadow:none; }
    :focus-visible { outline:3px solid #966017; outline-offset:3px; }
    .filter {
      display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr) auto auto;
      grid-template-areas:"lc lk . ." "cari kategori terapkan reset";
      align-items:end; gap:6px 10px; margin:0 0 18px;
      padding:14px; border:1px solid var(--garis); background:#e6efea;
    }
    .filter label { font:700 .78rem var(--mono); }
    .filter label[for="cari"] { grid-area:lc; }
    .filter label[for="kategori"] { grid-area:lk; }
    .filter #cari { grid-area:cari; }
    .filter #kategori { grid-area:kategori; }
    .filter button { grid-area:terapkan; }
    .filter a { grid-area:reset; background:#fffefa; }
    .filter input,.filter select {
      width:100%; min-width:0; min-height:40px; padding:7px 10px;
      border:1px solid var(--garis); background:#fffefa; color:var(--tinta); font:inherit;
    }
    .filter button,.filter a { min-height:40px; }
    .pesan-hapus { padding:9px 12px; border:1px solid var(--garis); background:#e6f4ed; }
    .tabel-scroll { overflow-x:auto; border:1px solid var(--garis); background:#fffefa; }
    table { min-width:670px; width:100%; border-collapse:collapse; }
    th,td { text-align:left; padding:10px 12px; border-bottom:1px solid #d1dfd8; vertical-align:middle; }
    th { background:#dce9e0; font:bold .77rem var(--mono); text-transform:uppercase; }
    tr:last-child td { border-bottom:0; }
    tbody tr:nth-child(even) { background:#f3f6f0; }
    tbody tr:hover { background:#edf8f1; }
    td:nth-child(2),td:nth-child(5) { font-family:var(--mono); }
    td img { display:block; width:52px; height:52px; object-fit:cover; border:1px solid var(--garis); }
    .foto-kosong { color:#4a6165; font-size:.77rem; }
    .stok-badge {
      display:inline-block; margin:3px 0; padding:3px 6px; border:1px solid #80b0a1;
      background:#e3f5e9; color:#12564c; font:bold .68rem var(--mono);
    }
    .stok-badge.habis { border-color:#d2a39c; background:#fff0ed; color:#842a23; }
    .status {
      display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;
      padding:8px 14px; border-top:1px solid #a6b7ac; background:#dce5dc;
      color:#244441; font:bold .74rem var(--mono);
    }
    @media(max-width:640px) {
      .desktop { width:calc(100% - 24px); margin-top:16px; }
      .filter { grid-template-columns:minmax(0,1fr) minmax(0,1fr);
        grid-template-areas:"lc lc" "cari cari" "lk lk" "kategori kategori" "terapkan reset"; }
    }
    @media(prefers-reduced-motion:reduce) {
      .tombol,.aksi-edit,.tombol-hapus,.filter button,.filter a { transition:none; }
    }
  </style>
</head>
<body>
  <div class="desktop">
  <p class="desktop-note">● Ruang kerja inventaris</p>
  <div class="jendela">
  <header class="bar-judul">INVENTARIS.EXE // DAFTAR BARANG</header>
  <main>
    <h1>Daftar Barang</h1>
    <p class="pengantar">Cari barang, cek stok, dan kelola data inventaris.</p>
    <nav class="toolbar" aria-label="Menu inventaris">
      <a class="tombol" href="dashboard.php">← Dashboard</a>
      <a class="tombol utama" href="tambah.php">Tambah Barang</a>
      <a class="tombol utama" href="impor.php">Impor Barang</a>
      <a class="tombol" href="kategori.php">Kelola Kategori</a>
      <a class="tombol" href="stok.php">Kelola Stok</a>
    <form action="logout.php" method="post" style="margin: 0;">
      <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token_logout'], ENT_QUOTES, 'UTF-8') ?>">
      <button class="tombol" type="submit">Keluar</button>
    </form>
    </nav>

    <form class="filter" action="indeks.php" method="get">
    <label for="cari">Cari barang</label>
    <input id="cari" name="cari" type="search" placeholder="Nama atau kode barang"
           value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>">

    <label for="kategori">Kategori</label>
    <select id="kategori" name="kategori">
        <option value="">Semua kategori</option>
        <?php foreach ($daftarKategori as $kategori): ?>
            <?php $idOpsi = (int) $kategori['id_kategori']; ?>
            <option value="<?= $idOpsi ?>" <?= $idOpsi === $idKategori ? 'selected' : '' ?>>
                <?= htmlspecialchars($kategori['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Terapkan</button>
    <a href="indeks.php">Reset</a>
    </form>

    <?php if ($pesanHapus !== ''): ?>
      <p class="pesan-hapus" role="status"><?= htmlspecialchars($pesanHapus, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <div class="tabel-scroll">
      <table>
        <thead>
          <tr>
            <th>Foto</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Stok</th>
            <th>Aksi</th>
          </tr>
        </thead>

        <tbody>
          <?php if ($daftarBarang === []): ?>
            <tr><td colspan="6">Belum ada barang.</td></tr>
          <?php else: ?>
            <?php foreach ($daftarBarang as $barang): ?>
              <tr>
                <td>
                    <?php if (!empty($barang['foto'])): ?>
                    <img src="uploads/<?= rawurlencode($barang['foto']) ?>" alt="Foto barang" loading="lazy" width="52" height="52">
                    <?php else: ?><span class="foto-kosong">Tidak ada foto</span><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($barang['kode_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($barang['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($barang['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <?php $stokSekarang = (int) $barang['stok']; ?>
                  <strong><?= $stokSekarang ?></strong>
                  <span class="stok-badge<?= $stokSekarang > 0 ? '' : ' habis' ?>"><?= $stokSekarang > 0 ? 'Tersedia' : 'Habis' ?></span>
                </td>

                <td>
                  <div class="aksi-barang">
                    <a class="aksi-edit" href="edit.php?id=<?= (int) $barang['id_barang'] ?>">Edit</a>
                    <form action="hapus.php" method="post"
                          onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                      <input type="hidden" name="id_barang" value="<?= (int) $barang['id_barang'] ?>">
                      <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token_hapus_barang'], ENT_QUOTES, 'UTF-8') ?>">
                      <button class="tombol-hapus" type="submit">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
  <footer class="status"><span>● Sesi aktif</span><span><?= count($daftarBarang) ?> barang ditampilkan</span></footer>
  </div>
  </div>
  <style>
.buka-foto-barang {
    display: inline-flex;
    padding: 0;
    border: 0;
    border-radius: 6px;
    background: transparent;
    box-shadow: none;
    cursor: zoom-in;
}
.buka-foto-barang:focus-visible {
    outline: 3px solid #0e766e;
    outline-offset: 3px;
}
#dialog-foto-barang {
    box-sizing: border-box;
    width: min(92vw, 800px);
    max-width: 92vw;
    max-height: 90vh;
    padding: 14px;
    border: 2px solid #15675e;
    background: #f4f2e9;
    color: #102536;
}
#dialog-foto-barang::backdrop { background: rgb(7 17 30 / 78%); }
#dialog-foto-barang form {
    display: flex;
    justify-content: flex-end;
    margin: 0 0 8px;
}
#dialog-foto-barang img {
    display: block;
    width: auto;
    height: auto;
    max-width: 100%;
    max-height: 72vh;
    object-fit: contain;
    margin: auto;
}
</style>

<dialog id="dialog-foto-barang" aria-label="Foto barang diperbesar">
    <form method="dialog">
        <button type="submit" class="tombol utama">Tutup</button>
    </form>
    <img id="foto-barang-besar" alt="Foto barang">
</dialog>

<script>
(() => {
    const dialog = document.getElementById('dialog-foto-barang');
    const fotoBesar = document.getElementById('foto-barang-besar');

    document.querySelectorAll('td img[src^="uploads/"]').forEach((foto) => {
        if (foto.closest('button, a')) return;

        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.className = 'buka-foto-barang';
        tombol.setAttribute('aria-label', 'Perbesar foto barang');

        foto.before(tombol);
        tombol.appendChild(foto);
        tombol.addEventListener('click', () => {
            fotoBesar.src = foto.currentSrc || foto.src;
            fotoBesar.alt = foto.alt || 'Foto barang';
            dialog.showModal();
        });
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => fotoBesar.removeAttribute('src'));
})();
</script>
</body>
</html>