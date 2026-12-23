<?php

declare(strict_types=1);

require_once __DIR__ . '/Pengguna.php';

/**
 * Kelas Kasir (Child Class dari Pengguna)
 * Menerapkan inheritance dan method overriding.
 */
class Kasir extends Pengguna
{
    public function __construct(int $id, string $nama, string $username)
    {
        parent::__construct($id, $nama, $username, 'kasir');
    }

    public function tampilkanInfo(): string
    {
        return sprintf('[KASIR] %s (@%s) — Akses Kasir POS & Monitoring Stok', $this->nama, $this->username);
    }
}
