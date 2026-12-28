<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Keluar lewat tombol Keluar di halaman inventaris.');
}

$token = (string) filter_input(INPUT_POST, 'token');
if (!isset($_SESSION['token_logout']) || !hash_equals($_SESSION['token_logout'], $token)) {
    http_response_code(403);
    exit('Form tidak berlaku. Muat ulang halaman inventaris.');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600,
        $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']
    );
}

session_destroy();
header('Location: login.php', true, 303);
exit;