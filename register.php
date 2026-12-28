<?php
session_start();
require __DIR__ . '/config/koneksi.php';

$_SESSION['token_register'] ??= bin2hex(random_bytes(32));
$berhasil = $_SESSION['register_berhasil'] ?? false;
unset($_SESSION['register_berhasil']);
$pesan = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) filter_input(INPUT_POST, 'token');
    $username = trim((string) filter_input(INPUT_POST, 'username'));
    $password = (string) filter_input(INPUT_POST, 'password');
    $konfirmasi = (string) filter_input(INPUT_POST, 'konfirmasi');

    if (!hash_equals($_SESSION['token_register'], $token)) {
        $pesan = 'Form tidak berlaku. Muat ulang halaman.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $pesan = 'Username harus 3–50 karakter: huruf, angka, atau garis bawah.';
    } elseif (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $pesan = 'Gunakan kata sandi 8–72 byte tanpa karakter NUL.';
    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi kata sandi tidak sama.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $simpan = $pdo->prepare(
                'INSERT INTO users (username, password_hash) VALUES (?, ?)'
            );
            $simpan->execute([$username, $hash]);

            $_SESSION['register_berhasil'] = true;
            header('Location: register.php', true, 303);
            exit;
        } catch (PDOException $e) {
            $pesan = (int) ($e->errorInfo[1] ?? 0) === 1062
                ? 'Username sudah dipakai. Pilih nama lain.'
                : 'Akun belum bisa dibuat. Coba lagi.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun Inventaris</title>
    <style>
    :root {
        --layar: #0b1729;
        --kertas: #f3f2ea;
        --tinta: #122733;
        --teal: #087a6c;
        --gelap: #07584e;
        --garis: #96aaa6;
        --mono: Consolas, "Courier New", monospace;
    }

    * { box-sizing: border-box; }
    body {
        margin: 0; min-height: 100vh;
        padding: clamp(24px, 8vh, 82px) 18px 34px;
        color: var(--tinta); font: 16px/1.5 system-ui, "Segoe UI", sans-serif;
        background: var(--layar) radial-gradient(circle at 1px 1px, #88acc029 1px, transparent 0) 0 0 / 22px 22px;
    }
    body > h1, body > form, body > p {
        width: min(100%, 490px);
        margin: 0 auto;
    }
    body > h1 {
        padding: 0 0 16px;
        border: 3px solid #d4e2da;
        border-bottom: 0;
        background: var(--kertas);
        box-shadow: 7px 7px 0 #040b15;
        font-size: clamp(1.7rem, 4vw, 2.2rem);
        text-indent: clamp(18px, 4vw, 32px);
    }
    body > h1::before {
        content: "INVENTARIS.EXE // DAFTAR";
        display: block; margin-bottom: 18px; padding: 9px 13px;
        background: linear-gradient(100deg, #103443, #116b60);
        border-bottom: 2px solid #103333; color: #fff;
        font: bold .83rem var(--mono); letter-spacing: .09em; text-indent: 0;
    }
    body > form, body > p {
        background: var(--kertas); border-inline: 3px solid #d4e2da;
        box-shadow: 7px 7px 0 #040b15;
    }
    body > form {
        padding: 0 clamp(18px, 4vw, 32px) 28px;
        border-bottom: 3px solid #d4e2da;
    }
    body > p { padding: 0 clamp(18px, 4vw, 32px) 12px; }
    [role="alert"] { color: #842a23; }
    [role="status"] { color: var(--gelap); font-weight: 700; }
    form p { margin: 0 0 14px; }
    label { font-weight: 650; font-size: .9rem; }
    form input:not([type="checkbox"]):not([type="hidden"]) {
        display: block; width: 100%; margin-top: 5px; padding: 9px 11px;
        border: 1px solid var(--garis); background: #fffefa;
        color: var(--tinta); font: inherit;
    }
    input[type="checkbox"] { accent-color: var(--teal); }
    form button {
        width: 100%; padding: 10px; background: var(--teal); color: white;
        border: 1px solid var(--gelap); box-shadow: 3px 4px 0 var(--gelap);
        font: bold 1rem var(--mono); cursor: pointer;
    }
    form button:hover { background: #09695e; }
    form button:active { transform: translate(2px, 2px); box-shadow: none; }
    :focus-visible { outline: 3px solid #966017; outline-offset: 3px; }
</style>
</head>
<body>
    <h1>Daftar Akun</h1>

    <?php if ($berhasil): ?>
        <p role="status">Akun berhasil dibuat.<br><a href="login.php"style="display:inline-block;margin-top:8px;padding:7px 12px;background:#087a6c;color:#fff;text-decoration:none;font-weight:700;"> Kembali ke Login</a></p>
    <?php endif; ?>

    <?php if ($pesan !== ''): ?>
        <p role="alert"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="register.php">
        <input type="hidden" name="token"
               value="<?= htmlspecialchars($_SESSION['token_register'], ENT_QUOTES, 'UTF-8') ?>">
        <p>
            <label for="username">Username</label>
            <input id="username" name="username" autocomplete="username"
                   minlength="3" maxlength="50" required
                   value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
        </p>
        <p>
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password"
                   autocomplete="new-password" minlength="8" required>
        </p>
        <p>
            <label for="konfirmasi">Ulangi kata sandi</label>
            <input id="konfirmasi" name="konfirmasi" type="password"
                   autocomplete="new-password" required>
        </p>
        
        <p>
           <label>
              <input type="checkbox" id="lihatSandi"> Lihat kata sandi </label>
        </p>

        <script>
            const lihatSandi = document.getElementById('lihatSandi');

            lihatSandi.addEventListener('change', function () {
                const tipe = this.checked ? 'text' : 'password';
                document.getElementById('password').type = tipe;
                document.getElementById('konfirmasi').type = tipe;
            });
        </script>
        <button type="submit">Daftar</button>
    </form>
</body>
</html>