<?php

declare(strict_types=1);

/**
 * Session, kelas, dan fungsi kecil yang dipakai login serta panel.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../classes/Pengguna.php';
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/../classes/Kasir.php';
require_once __DIR__ . '/../classes/Produk.php';
require_once __DIR__ . '/../classes/Transaksi.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function formatRupiah(float|int $angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), (string) $token)) {
        http_response_code(403);
        exit('Permintaan ditolak: Token CSRF tidak valid.');
    }
}

function currentUser(): ?Pengguna
{
    if (empty($_SESSION['user'])) {
        return null;
    }

    $u = $_SESSION['user'];
    if (($u['role'] ?? '') === 'admin') {
        return new Admin((int) $u['id'], (string) $u['nama'], (string) $u['username']);
    }

    return new Kasir((int) $u['id'], (string) $u['nama'], (string) $u['username']);
}

function requireLogin(): Pengguna
{
    $user = currentUser();
    if ($user === null) {
        $loginUrl = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/pages/') ? 'login.php' : 'pages/login.php';
        header('Location: ' . $loginUrl);
        exit;
    }

    return $user;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}
