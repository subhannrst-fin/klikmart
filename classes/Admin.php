<?php

declare(strict_types=1);

require_once __DIR__ . '/Pengguna.php';

/**
 * Kelas Admin (Child Class dari Pengguna)
 * Menerapkan inheritance dan method overriding.
 */
class Admin extends Pengguna
{
    public function __construct(int $id, string $nama, string $username)
    {
        parent::__construct($id, $nama, $username, 'admin');
    }

    public function tampilkanInfo(): string
    {
        return sprintf('[ADMIN / PEMILIK] %s (@%s) — Akses Penuh Toko Ritel', $this->nama, $this->username);
    }

    public function bolehKelolaProduk(): bool
    {
        return true;
    }

    public function bolehLihatLaporan(): bool
    {
        return true;
    }
}
