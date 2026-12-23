<?php

declare(strict_types=1);

require_once __DIR__ . '/Pengguna.php';

/**
 * Kelas Transaksi (final class)
 * Mengelola transaksi POS toko ritel, pengurangan stok real-time dengan PDO transaction,
 * serta pencatatan siklus hidup objek via __destruct().
 */
final class Transaksi
{
    private PDO $pdo;
    private ?\Pengguna $operator;
    public static array $lifecycleLogs = [];

    public function __construct(PDO $pdo, ?\Pengguna $operator = null)
    {
        $this->pdo = $pdo;
        $this->operator = $operator;
        self::$lifecycleLogs[] = sprintf(
            '[%s] Objek Transaksi dibuat (Operator: %s)',
            date('Y-m-d H:i:s'),
            $operator ? $operator->getUsername() : 'system'
        );
    }

    public function prosesTransaksi(array $items, string $metodePembayaran = 'Tunai', float $uangDiterima = 0.0): array
    {
        if (empty($items)) {
            throw new InvalidArgumentException('Keranjang transaksi tidak boleh kosong.');
        }

        if ($this->operator === null) {
            throw new RuntimeException('Operator transaksi tidak valid.');
        }

        $metodeValid = in_array($metodePembayaran, ['Tunai', 'QRIS', 'Debit'], true) ? $metodePembayaran : 'Tunai';

        $this->pdo->beginTransaction();

        try {
            $totalHarga = 0.0;
            $preparedItems = [];

            $stmtProduk = $this->pdo->prepare('SELECT id, kode_produk, nama_produk, harga_jual, stok FROM produk WHERE id = :id FOR UPDATE');

            foreach ($items as $item) {
                $produkId = (int) ($item['produk_id'] ?? 0);
                $jumlah = (int) ($item['jumlah'] ?? 0);

                if ($produkId <= 0 || $jumlah <= 0) {
                    throw new InvalidArgumentException('Item atau jumlah beli tidak valid.');
                }

                $stmtProduk->execute([':id' => $produkId]);
                $produk = $stmtProduk->fetch();

                if (!$produk) {
                    throw new RuntimeException("Produk dengan ID {$produkId} tidak ditemukan.");
                }

                $stokTersedia = (int) $produk['stok'];
                if ($stokTersedia < $jumlah) {
                    throw new RuntimeException(
                        sprintf('Stok "%s" tidak mencukupi (tersedia: %d, diminta: %d).', $produk['nama_produk'], $stokTersedia, $jumlah)
                    );
                }

                $hargaSatuan = (float) $produk['harga_jual'];
                $subtotal = $hargaSatuan * $jumlah;
                $totalHarga += $subtotal;

                $preparedItems[] = [
                    'produk_id' => $produkId,
                    'kode_produk' => $produk['kode_produk'],
                    'nama_produk' => $produk['nama_produk'],
                    'jumlah' => $jumlah,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal' => $subtotal,
                    'stok_akhir' => $stokTersedia - $jumlah,
                ];
            }

            if ($metodeValid === 'Tunai' && $uangDiterima > 0 && $uangDiterima < $totalHarga) {
                throw new RuntimeException('Nominal uang tunai kurang dari total pembayaran.');
            }

            $bayar = ($metodeValid === 'Tunai' && $uangDiterima > 0) ? $uangDiterima : $totalHarga;
            $kembalian = ($metodeValid === 'Tunai' && $bayar >= $totalHarga) ? ($bayar - $totalHarga) : 0.0;

            $prefix = sprintf('INV-%s-', date('Y'));
            $stmtSeq = $this->pdo->prepare(
                "SELECT GREATEST(
                    COALESCE(MAX(CAST(SUBSTRING_INDEX(kode_transaksi, '-', -1) AS UNSIGNED)), 0),
                    COUNT(*)
                ) + 1 AS urut
                FROM transaksi
                WHERE kode_transaksi LIKE :prefix OR YEAR(tanggal) = YEAR(CURDATE())"
            );
            $stmtSeq->execute([':prefix' => $prefix . '%']);
            $urut = max(1, (int) ($stmtSeq->fetch()['urut'] ?? 1));
            $kodeTransaksi = sprintf('%s%03d', $prefix, $urut);

            $stmtTrx = $this->pdo->prepare(
                'INSERT INTO transaksi (kode_transaksi, user_id, tanggal, metode_pembayaran, uang_diterima, kembalian, total_harga)
                 VALUES (:kode, :user_id, NOW(), :metode, :uang_diterima, :kembalian, :total)'
            );
            $stmtTrx->execute([
                ':kode' => $kodeTransaksi,
                ':user_id' => $this->operator->getId(),
                ':metode' => $metodeValid,
                ':uang_diterima' => $bayar,
                ':kembalian' => $kembalian,
                ':total' => $totalHarga,
            ]);
            $transaksiId = (int) $this->pdo->lastInsertId();

            $stmtDetail = $this->pdo->prepare(
                'INSERT INTO detail_transaksi (transaksi_id, produk_id, jumlah, harga_satuan, subtotal)
                 VALUES (:trx_id, :produk_id, :jumlah, :harga_satuan, :subtotal)'
            );
            $stmtUpdateStok = $this->pdo->prepare(
                'UPDATE produk SET stok = stok - :jumlah WHERE id = :produk_id'
            );

            foreach ($preparedItems as $item) {
                $stmtDetail->execute([
                    ':trx_id' => $transaksiId,
                    ':produk_id' => $item['produk_id'],
                    ':jumlah' => $item['jumlah'],
                    ':harga_satuan' => $item['harga_satuan'],
                    ':subtotal' => $item['subtotal'],
                ]);

                $stmtUpdateStok->execute([
                    ':jumlah' => $item['jumlah'],
                    ':produk_id' => $item['produk_id'],
                ]);
            }

            $this->pdo->commit();

            return [
                'transaksi_id' => $transaksiId,
                'kode_transaksi' => $kodeTransaksi,
                'total_harga' => $totalHarga,
                'metode_pembayaran' => $metodeValid,
                'uang_diterima' => $bayar,
                'kembalian' => $kembalian,
                'items' => $preparedItems,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function ringkasanHariIni(): array
    {
        $stmt = $this->pdo->query(
            'SELECT
                COUNT(*) AS total_transaksi,
                COALESCE(SUM(total_harga), 0) AS pendapatan_hari_ini
             FROM transaksi
             WHERE DATE(tanggal) = CURDATE()'
        );
        $row = $stmt->fetch();

        return [
            'total_transaksi' => (int) ($row['total_transaksi'] ?? 0),
            'pendapatan_hari_ini' => (float) ($row['pendapatan_hari_ini'] ?? 0),
        ];
    }

    public function riwayat(): array
    {
        $stmt = $this->pdo->query(
            'SELECT t.id, t.kode_transaksi, t.tanggal, t.metode_pembayaran, t.uang_diterima, t.kembalian, t.total_harga, u.nama AS nama_kasir
             FROM transaksi t
             JOIN users u ON u.id = t.user_id
             ORDER BY t.tanggal DESC, t.id DESC'
        );

        return $stmt->fetchAll();
    }

    public function __destruct()
    {
        self::$lifecycleLogs[] = sprintf(
            '[%s] Objek Transaksi dihancurkan (__destruct)',
            date('Y-m-d H:i:s')
        );
    }
}