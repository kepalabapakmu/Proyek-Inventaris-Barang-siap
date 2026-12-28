<?php
session_start();
require __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['id_user'])) {
    header('Location: dashboard.php');
    exit;
}

$_SESSION['token_login'] ??= bin2hex(random_bytes(32));
$pesan = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) filter_input(INPUT_POST, 'token');
    $username = trim((string) filter_input(INPUT_POST, 'username'));
    $password = (string) filter_input(INPUT_POST, 'password');

    if (!hash_equals($_SESSION['token_login'], $token)) {
        $pesan = 'Form tidak berlaku. Muat ulang halaman.';
    } else {
        try {
            $cari = $pdo->prepare(
                'SELECT id_user, username, password_hash FROM users WHERE username = ?'
            );
            $cari->execute([$username]);
            $user = $cari->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['id_user'] = (int) $user['id_user'];
                $_SESSION['username'] = $user['username'];
                unset($_SESSION['token_login']);

                header('Location: dashboard.php', true, 303);
                exit;
            }

            $pesan = 'Username atau kata sandi salah.';
        } catch (PDOException $e) {
            $pesan = 'Login belum bisa diproses. Coba lagi.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Inventaris Barang</title>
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
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 22px;
            color: var(--tinta); font: 16px/1.5 system-ui, "Segoe UI", sans-serif;
            background-color: var(--layar);
            background-image: radial-gradient(circle at 1px 1px, #88acc029 1px, transparent 0);
            background-size: 22px 22px;
        }
        .desktop { width: min(100%, 965px); }
        .desktop-note {
            margin: 0 0 15px; color: #b5d8dc; text-transform: uppercase;
            font: bold .75rem var(--mono); letter-spacing: .13em;
        }
        .jendela {
            border: 3px solid #d4e2da; background: var(--kertas);
            box-shadow: 7px 7px 0 #040b15;
        }
        .bar-judul {
            padding: 8px 13px; border-bottom: 2px solid #103333; color: #fff;
            background: linear-gradient(100deg, #103443, #116b60);
            font: bold .86rem var(--mono); letter-spacing: .1em;
        }
        .layout { display: grid; grid-template-columns: minmax(0, .92fr) minmax(0, 1.08fr); }
        .panel-gudang {
            position: relative; isolation: isolate; overflow: hidden;
            display: flex; align-items: flex-end; min-height: 415px;
            padding: clamp(20px, 4vw, 36px); background: #102b3b; color: #fff;
        }
        .panel-gudang svg { position: absolute; inset: 0; width: 100%; height: 100%; z-index: -2; }
        .panel-gudang::after {
            content: ""; position: absolute; inset: 0; z-index: -1;
            background: linear-gradient(transparent 20%, #0b1729 96%);
        }
        .panel-gudang strong {
            display: block; font-size: clamp(1.45rem, 3vw, 2.35rem); line-height: 1.1;
            letter-spacing: -.035em;
        }
        .panel-gudang p { margin: 7px 0 0; color: #d9f3ef; }
        .panel-login {
            align-content: center; min-width: 0; border-left: 1px solid var(--garis);
            padding: clamp(22px, 5vw, 48px); background: var(--kertas);
        }
        .prompt { margin: 0 0 9px; color: var(--gelap); font: bold .82rem var(--mono); }
        h1 { margin: 0; font-size: clamp(1.65rem, 4vw, 2.55rem); line-height: 1.14; letter-spacing: -.04em; }
        .pengantar { margin: 8px 0 21px; color: #435763; }
        form p { margin: 0 0 14px; }
        form label { font-size: .9rem; font-weight: 650; }
        form input:not([type="checkbox"]):not([type="hidden"]) {
            display: block; width: 100%; margin-top: 5px; padding: 9px 11px;
            border: 1px solid var(--garis); background: #fffefa; color: var(--tinta); font: inherit;
        }
        form input[type="checkbox"] { accent-color: var(--teal); }
        form button {
            width: 100%; padding: 9px 14px; font: bold 1rem var(--mono);
            border: 1px solid var(--gelap); background: var(--teal); color: #fff;
            box-shadow: 3px 4px 0 #07584e; cursor: pointer;
            transition: transform .12s ease, box-shadow .12s ease, background .12s ease;
        }
        form button:hover { background: #09695e; transform: translateY(-2px); }
        form button:active { transform: translate(2px, 2px); box-shadow: none; }
        .panel-login a { color: var(--gelap); font-weight: 700; text-underline-offset: 3px; }
        .panel-login [role="alert"] { padding: 8px 10px; border: 1px solid #ba8982; color: #842a23; background: #fff0ed; }
        :focus-visible { outline: 3px solid #966017; outline-offset: 3px; }
        .status {
            display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px;
            padding: 8px 14px; border-top: 1px solid #a6b7ac; background: #dce5dc;
            color: #244441; font: bold .74rem var(--mono);
        }
        @media (max-width: 680px) {
            body { padding: 12px; }
            .layout { grid-template-columns: 1fr; }
            .panel-gudang { min-height: 168px; }
            .panel-login { border-left: 0; border-top: 1px solid var(--garis); }
        }
        @media (prefers-reduced-motion: reduce) { form button { transition: none; } }
    </style>
</head>
<body>
    <div class="desktop">
        <p class="desktop-note">● Ruang kerja inventaris</p>
        <main class="jendela" aria-labelledby="judul-login">
            <div class="bar-judul">INVENTARIS.EXE // LOGIN</div>
            <div class="layout">
                <div class="panel-gudang">
                    <svg viewBox="0 0 600 760" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <linearGradient id="latarGudang" x2="1" y2="1">
                    <stop stop-color="#122d42"/>
                    <stop offset="1" stop-color="#19776f"/>
                </linearGradient>
                <g id="rakGudang">
                    <path d="M48 90 230 220V570L48 690Z" fill="#1c4756" stroke="#74d1c1" stroke-width="4"/>
                    <path d="M48 240 230 315M48 405 230 417M48 555 230 510M110 134V649M174 179V606"
                          fill="none" stroke="#74d1c1" stroke-width="4"/>
                    <g fill="#dda96a">
                        <path d="M57 165 101 185V260L57 242Z"/>
                        <path d="M118 204 164 224V286L118 268Z"/>
                        <path d="M180 252 219 268V309L180 296Z"/>
                        <path d="M57 315 101 325V407L57 404Z"/>
                        <path d="M119 333 162 342V412L119 410Z"/>
                        <path d="M177 455 221 445V512L177 524Z"/>
                    </g>
                </g>
            </defs>
            <rect width="600" height="760" fill="url(#latarGudang)"/>
            <path d="M0 735 270 466h60l270 269Z" fill="#193749"/>
            <path d="M300 465 190 760M300 465l110 295M272 50l28 165 28-165" stroke="#5bb6a9" stroke-width="3" fill="none"/>
            <use href="#rakGudang"/>
            <use href="#rakGudang" transform="translate(600 0) scale(-1 1)"/>
            <rect x="269" y="240" width="62" height="9" rx="4.5" fill="#c7fff2"/>
        </svg>
                    <div>
                        <strong>Inventaris Barang</strong>
                        <p>Kelola barang, kategori, dan pergerakan stok.</p>
                    </div>
                </div>
                <section class="panel-login">
                    <p class="prompt">&gt; Masuk ke ruang kerja</p>
                    <h1 id="judul-login">Selamat datang</h1>
                    <p class="pengantar">Masukkan akunmu untuk membuka dashboard.</p>
                    <?php if ($pesan !== ''): ?>
        <p role="alert"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <input type="hidden" name="token"
               value="<?= htmlspecialchars($_SESSION['token_login'], ENT_QUOTES, 'UTF-8') ?>">

        <p>
            <label for="username">Username</label>
            <input id="username" name="username" autocomplete="username" maxlength="50"
                   value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required>
        </p>

        <p>
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password"
                   autocomplete="current-password" required>
        </p>

        <p>
            <label><input type="checkbox" id="lihatSandi"> Lihat kata sandi</label>
        </p>

        <button type="submit">Masuk</button>
    </form>

    <p>Belum punya akun? <a href="register.php">Daftar</a></p>
                </section>
            </div>
            <footer class="status"><span>● Menunggu login</span><span>Sistem Inventaris</span></footer>
        </main>
    </div>
    <script>
        document.getElementById('lihatSandi').addEventListener('change', function () {
            document.getElementById('password').type = this.checked ? 'text' : 'password';
        });
        
    </script>
</body>
</html>