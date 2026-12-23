<?php

declare(strict_types=1);

/**
 * Kelas Produk
 * Mengelola CRUD produk ritel UMKM, monitoring stok minimum, dan overloading dinamis via __call().
 *
 * @method array cariByKategori(string $kategori)
 * @method array cariByKode(string $kode)
 * @method array cariByNama(string $nama)
 */
class Produk
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function semua(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM produk ORDER BY nama_produk ASC');
        return $stmt->fetchAll();
    }

    public function temukan(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM produk WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function tambah(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO produk (kode_produk, nama_produk, kategori, satuan, harga_beli, harga_jual, stok, stok_minimum)
             VALUES (:kode, :nama, :kategori, :satuan, :harga_beli, :harga_jual, :stok, :stok_minimum)'
        );
        $stmt->execute([
            ':kode' => trim((string) $data['kode_produk']),
            ':nama' => trim((string) $data['nama_produk']),
            ':kategori' => trim((string) ($data['kategori'] ?? 'Sembako')),
            ':satuan' => trim((string) ($data['satuan'] ?? 'pcs')),
            ':harga_beli' => (float) ($data['harga_beli'] ?? 0),
            ':harga_jual' => (float) $data['harga_jual'],
            ':stok' => (int) $data['stok'],
            ':stok_minimum' => (int) ($data['stok_minimum'] ?? 5),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function ubah(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produk
             SET kode_produk = :kode,
                 nama_produk = :nama,
                 kategori = :kategori,
                 satuan = :satuan,
                 harga_beli = :harga_beli,
                 harga_jual = :harga_jual,
                 stok = :stok,
                 stok_minimum = :stok_minimum
             WHERE id = :id'
        );

        return $stmt->execute([
            ':id' => $id,
            ':kode' => trim((string) $data['kode_produk']),
            ':nama' => trim((string) $data['nama_produk']),
            ':kategori' => trim((string) ($data['kategori'] ?? 'Sembako')),
            ':satuan' => trim((string) ($data['satuan'] ?? 'pcs')),
            ':harga_beli' => (float) ($data['harga_beli'] ?? 0),
            ':harga_jual' => (float) $data['harga_jual'],
            ':stok' => (int) $data['stok'],
            ':stok_minimum' => (int) ($data['stok_minimum'] ?? 5),
        ]);
    }

    public function hapus(int $id): bool
    {
        try {
            $stmt = $this->pdo->prepare('DELETE FROM produk WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Produk tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.', 0, $e);
            }
            throw $e;
        }
    }

    public static function statusStok(int $stok, int $stokMinimum): array
    {
        if ($stok <= 0) {
            return ['status' => 'habis', 'label' => 'Stok Habis'];
        }
        if ($stok <= $stokMinimum) {
            return ['status' => 'menipis', 'label' => 'Stok Menipis'];
        }

        return ['status' => 'aman', 'label' => 'Stok Aman'];
    }

    public function __call(string $name, array $arguments): array
    {
        $mapping = [
            'cariByKategori' => 'kategori',
            'cariByKode' => 'kode_produk',
            'cariByNama' => 'nama_produk',
        ];

        if (!isset($mapping[$name])) {
            throw new BadMethodCallException("Method {$name} tidak tersedia pada kelas Produk.");
        }

        $column = $mapping[$name];
        $value = '%' . trim((string) ($arguments[0] ?? '')) . '%';

        $stmt = $this->pdo->prepare("SELECT * FROM produk WHERE {$column} LIKE :val ORDER BY nama_produk ASC");
        $stmt->execute([':val' => $value]);

        return $stmt->fetchAll();
    }
}
