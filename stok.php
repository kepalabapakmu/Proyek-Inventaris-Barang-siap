<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
require __DIR__ . '/config/koneksi.php';

$_SESSION['token_stok'] ??= bin2hex(random_bytes(32));
$pesan = $_SESSION['pesan_stok'] ?? '';
unset($_SESSION['pesan_stok']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) filter_input(INPUT_POST, 'token');
    $id = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]);
    $jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    $jenis = (string) filter_input(INPUT_POST, 'jenis');

    if (!hash_equals($_SESSION['token_stok'], $token)) {
        $error = 'Form sudah tidak berlaku. Muat ulang halaman.';
    } elseif (!$id || !$jumlah || !in_array($jenis, ['masuk', 'keluar'], true)) {
        $error = 'Pilih barang dan jenis transaksi, lalu isi jumlah dengan bilangan bulat positif.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($jenis === 'masuk') {
                $sql = 'UPDATE barang SET stok = stok + ?
                        WHERE id_barang = ? AND stok <= 4294967295 - ?';
            } else {
                $sql = 'UPDATE barang SET stok = stok - ?
                        WHERE id_barang = ? AND stok >= ?';
            }

            $ubah = $pdo->prepare($sql);
            $ubah->execute([$jumlah, $id, $jumlah]);

            if ($ubah->rowCount() !== 1) {
                $pdo->rollBack();
                $error = $jenis === 'keluar'
                    ? 'Barang tidak ditemukan atau stok tidak cukup.'
                    : 'Barang tidak ditemukan atau jumlah melebihi batas stok.';
            } else {
                $catat = $pdo->prepare(
                    'INSERT INTO mutasi_stok (id_barang, jenis, jumlah) VALUES (?, ?, ?)'
                );
                $catat->execute([$id, $jenis, $jumlah]);
                $pdo->commit();

                $_SESSION['pesan_stok'] = 'Stok ' . $jenis . ' berhasil dicatat.';
                header('Location: stok.php', true, 303);
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Perubahan stok gagal disimpan.';
        }
    }
}

$barang = $pdo->query(
    'SELECT id_barang, kode_barang, nama_barang, stok FROM barang ORDER BY nama_barang'
)->fetchAll();

$riwayat = $pdo->query(
    'SELECT m.waktu, b.nama_barang, m.jenis, m.jumlah
     FROM mutasi_stok AS m JOIN barang AS b ON b.id_barang = m.id_barang
     ORDER BY m.id_mutasi DESC LIMIT 15'
)->fetchAll();

function teksStok(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stok Barang</title>
    <style>
        :root { --layar:#0b1729; --kertas:#f3f2ea; --tinta:#122733; --teal:#087a6c; --gelap:#07584e; --garis:#96aaa6; --mono:Consolas,"Courier New",monospace; }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; color:var(--tinta); font:16px/1.5 system-ui,"Segoe UI",sans-serif;
            background-color:var(--layar); background-image:radial-gradient(circle at 1px 1px,#88acc029 1px,transparent 0); background-size:22px 22px; }
        .desktop { width:min(1160px,calc(100% - 36px)); margin:30px auto 44px; }
        .desktop-note { margin:0 0 14px; color:#b5d8dc; font:bold .75rem var(--mono); letter-spacing:.13em; text-transform:uppercase; }
        .jendela { background:var(--kertas); border:3px solid #d4e2da; box-shadow:7px 7px 0 #040b15; }
        .bar-judul { padding:9px 13px; color:#fff; border-bottom:2px solid #103333; background:linear-gradient(100deg,#103443,#116b60); font:bold .85rem var(--mono); letter-spacing:.1em; }
        main { padding:clamp(15px,3vw,32px); }
        .kepala { display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:19px; }
        h1 { margin:0; font-size:clamp(1.8rem,4vw,2.65rem); line-height:1.15; letter-spacing:-.035em; }
        .pengantar { margin:8px 0 0; color:#435763; }
        h2 { margin:23px 0 10px; font:bold .88rem var(--mono); letter-spacing:.06em; text-transform:uppercase; }
        main > form { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) minmax(0,.65fr);
            gap:12px 14px; align-items:end; padding:16px; border:1px solid var(--garis); background:#e6efea; box-shadow:3px 3px 0 #c9d6ce; }
        form p { margin:0; } form button { grid-column:1 / -1; justify-self:start; }
        label { display:block; margin-bottom:5px; font:bold .8rem var(--mono); }
        select,input[type="number"] { width:100%; min-width:0; min-height:42px; padding:8px 10px; border:1px solid var(--garis); background:#fffefa; color:var(--tinta); font:inherit; }
        .kembali,button { display:inline-flex; align-items:center; min-height:38px; padding:6px 12px;
            border:1px solid #619d90; background:#e6f4ed; color:var(--tinta); box-shadow:2px 3px 0 #7ca99c;
            font:650 .86rem system-ui,sans-serif; text-decoration:none; cursor:pointer; transition:transform .12s ease,background .12s ease; }
        button { background:var(--teal); border-color:var(--gelap); color:#fff; box-shadow:2px 3px 0 var(--gelap); }
        .kembali:hover,button:hover { transform:translateY(-2px); }
        .kembali:active,button:active { transform:translate(2px,2px); box-shadow:none; }
        :focus-visible { outline:3px solid #966017; outline-offset:3px; }
        [role="status"],[role="alert"] { padding:8px 11px; color:#12564c; background:#e3f5e9; border:1px solid #80b0a1; }
        [role="alert"] { color:#842a23; background:#fff0ed; border-color:#d2a39c; }
        .tabel-scroll { overflow-x:auto; border:1px solid var(--garis); background:#fffefa; }
        table { min-width:470px; width:100%; border-collapse:collapse; }
        th,td { padding:10px 12px; border-bottom:1px solid #d1dfd8; text-align:left; }
        th { background:#dce9e0; font:bold .76rem var(--mono); text-transform:uppercase; }
        tbody tr:nth-child(even) { background:#f3f6f0; }
        tbody tr:hover { background:#edf8f1; } tbody tr:last-child td { border-bottom:0; }
        td:first-child,td:last-child { font-family:var(--mono); }
        .badge { display:inline-block; padding:3px 8px; border:1px solid #80b0a1; background:#e3f5e9; color:#12564c; font:bold .76rem var(--mono); }
        .badge.keluar { border-color:#d2a39c; background:#fff0ed; color:#842a23; }
        .status { display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; padding:8px 14px; border-top:1px solid #a6b7ac; background:#dce5dc; color:#244441; font:bold .74rem var(--mono); }
        @media(max-width:650px) { main > form { grid-template-columns:1fr; } .desktop { width:calc(100% - 24px); } }
        @media(prefers-reduced-motion:reduce) { .kembali,button { transition:none; } }
    </style>
</head>
<body>
    <div class="desktop">
    <p class="desktop-note">● Ruang kerja inventaris</p>
    <div class="jendela">
    <header class="bar-judul">INVENTARIS.EXE // MUTASI STOK</header>
    <main>
        <div class="kepala">
            <div><h1>Stok Masuk dan Keluar</h1><p class="pengantar">Catat perubahan jumlah stok dan lihat riwayatnya.</p></div>
            <a class="kembali" href="indeks.php">← Daftar Barang</a>
        </div>

        <?php if ($pesan !== ''): ?>
            <p role="status"><?= teksStok($pesan) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p role="alert"><?= teksStok($error) ?></p>
        <?php endif; ?>

        <?php if (!$barang): ?>
            <p>Belum ada barang. Tambahkan barang dulu.</p>
        <?php else: ?>
            <form action="stok.php" method="post">
                <input type="hidden" name="token" value="<?= teksStok($_SESSION['token_stok']) ?>">
                <p>
                    <label for="id_barang">Barang</label>
                    <select id="id_barang" name="id_barang" required>
                        <option value="">Pilih barang</option>
                        <?php foreach ($barang as $b): ?>
                            <option value="<?= (int) $b['id_barang'] ?>">
                                <?= teksStok($b['kode_barang'] . ' - ' . $b['nama_barang']) ?>
                                (stok: <?= (int) $b['stok'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="jenis">Jenis transaksi</label>
                    <select id="jenis" name="jenis" required>
                        <option value="masuk">Stok masuk</option>
                        <option value="keluar">Stok keluar</option>
                    </select>
                </p>
                <p>
                    <label for="jumlah">Jumlah</label>
                    <input id="jumlah" name="jumlah" type="number" min="1" step="1" required>
                </p>
                <button type="submit">Simpan Transaksi</button>
            </form>
        <?php endif; ?>

        <h2>Riwayat Stok (15 terakhir)</h2>
        <?php if (!$riwayat): ?>
            <p>Belum ada transaksi stok.</p>
        <?php else: ?>
            <div class="tabel-scroll"><table>
                <thead><tr><th>Waktu</th><th>Barang</th><th>Jenis</th><th>Jumlah</th></tr></thead>
                <tbody>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= teksStok($r['waktu']) ?></td>
                            <td><?= teksStok($r['nama_barang']) ?></td>
                            <td><span class="badge<?= $r['jenis'] === 'keluar' ? ' keluar' : '' ?>"><?= teksStok(ucfirst($r['jenis'])) ?></span></td>
                            <td><?= (int) $r['jumlah'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </main>
    <footer class="status"><span>● Sesi aktif</span><span>Riwayat mutasi stok</span></footer>
    </div>
    </div>
</body>
</html>