<?php

declare(strict_types=1);

/**
 * Logika panel KlikMart: sesi kasir, data realtime, dan aksi HTTP.
 * index.php hanya menampilkan tampilan setelah fungsi di sini selesai.
 */

function siapkanSesiKasir(): void
{
    if (!isset($_SESSION['pos_cart'])) {
        $_SESSION['pos_cart'] = [];
    }
}

function catatLogStok(
    PDO $pdo,
    ?int $produkId,
    string $kode,
    string $nama,
    ?int $userId,
    string $tipe,
    int $perubahan,
    int $stokAkhir,
    string $keterangan
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO log_stok (produk_id, kode_produk, nama_produk, user_id, tipe, perubahan, stok_akhir, keterangan)
         VALUES (:produk_id, :kode, :nama, :user_id, :tipe, :perubahan, :stok_akhir, :keterangan)'
    );
    $stmt->execute([
        ':produk_id' => $produkId,
        ':kode' => $kode,
        ':nama' => $nama,
        ':user_id' => $userId,
        ':tipe' => $tipe,
        ':perubahan' => $perubahan,
        ':stok_akhir' => $stokAkhir,
        ':keterangan' => $keterangan,
    ]);
}

function bangunDataPanel(Produk $produkModel, Transaksi $transaksiModel, ?PDO $pdo = null): array
{
    $all = $produkModel->semua();

    $totalUnits = 0;
    $totalAsset = 0.0;
    $aman = 0;
    $menipis = 0;
    $habis = 0;
    $items = [];

    foreach ($all as $row) {
        $stok = (int) $row['stok'];
        $min = (int) $row['stok_minimum'];
        $harga = (float) $row['harga_jual'];
        $totalUnits += $stok;
        $totalAsset += ($stok * $harga);

        $statusInfo = Produk::statusStok($stok, $min);
        $status = $statusInfo['status'];
        if ($status === 'habis') {
            $habis++;
        } elseif ($status === 'menipis') {
            $menipis++;
        } else {
            $aman++;
        }

        $items[] = [
            'id' => (int) $row['id'],
            'kode' => $row['kode_produk'],
            'nama' => $row['nama_produk'],
            'kategori' => $row['kategori'],
            'satuan' => $row['satuan'],
            'harga_beli' => (float) $row['harga_beli'],
            'harga' => $harga,
            'stok' => $stok,
            'min_threshold' => $min,
            'status' => $status,
            'nilai_stok' => $stok * $harga,
        ];
    }

    return [
        'timestamp' => date('H:i:s'),
        'items' => $items,
        'summary' => [
            'total_sku' => count($items),
            'total_units' => $totalUnits,
            'aman' => $aman,
            'menipis' => $menipis,
            'habis' => $habis,
            'alert_count' => $menipis + $habis,
            'total_asset_value' => $totalAsset,
        ],
    ];
}

function kirimJson(array $payload): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
}

function permintaanAjax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function tanganiPermintaanHttp(Pengguna $user, PDO $pdo, Produk $produkModel, Transaksi $transaksiModel): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $api = $_GET['api'] ?? '';

    if ($method === 'GET' && $api === 'realtime_state') {
        kirimJson(bangunDataPanel($produkModel, $transaksiModel, $pdo));
        exit;
    }

    if ($method !== 'POST') {
        return;
    }

    $isAjax = permintaanAjax();
    $action = $_POST['action'] ?? '';

    try {
        tanganiAksiPos($action, $user, $pdo, $produkModel, $transaksiModel, $isAjax);
    } catch (Throwable $e) {
        if ($isAjax) {
            kirimJson(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }
        setFlash('danger', $e->getMessage());
    }

    header('Location: index.php');
    exit;
}

function tanganiAksiPos(string $action, Pengguna $user, PDO $pdo, Produk $produkModel, Transaksi $transaksiModel, bool $isAjax): void
{
    if ($action === 'add_to_cart') {
        tambahKeKeranjang($produkModel);
        return;
    }
    if ($action === 'update_qty') {
        ubahJumlahKeranjang($produkModel);
        return;
    }
    if ($action === 'clear_cart') {
        $_SESSION['pos_cart'] = [];
        return;
    }
    if ($action === 'checkout') {
        prosesCheckout($user, $pdo, $transaksiModel);
        return;
    }
    if ($action === 'restock' && $user->bolehKelolaProduk()) {
        restockCepat($user, $pdo, $produkModel, $transaksiModel, $isAjax);
        return;
    }
    if ($action === 'create_product' && $user->bolehKelolaProduk()) {
        $newId = $produkModel->tambah($_POST);
        handleProductImageUpload((string) ($_POST['kode_produk'] ?? ''));
        $stokAwal = (int) ($_POST['stok'] ?? 0);
        catatLogStok(
            $pdo,
            $newId,
            trim((string) ($_POST['kode_produk'] ?? '')),
            trim((string) ($_POST['nama_produk'] ?? '')),
            $user->getId(),
            'STOK_AWAL',
            $stokAwal,
            $stokAwal,
            'Produk baru ditambahkan'
        );
        responProdukAjax($isAjax, 'Produk baru berhasil ditambahkan.', $produkModel, $transaksiModel, $pdo);
        return;
    }
    if ($action === 'update_product' && $user->bolehKelolaProduk()) {
        $id = (int) ($_POST['id'] ?? 0);
        $sebelum = $produkModel->temukan($id);
        $produkModel->ubah($id, $_POST);
        handleProductImageUpload((string) ($_POST['kode_produk'] ?? ''));
        if ($sebelum !== null) {
            $stokLama = (int) $sebelum['stok'];
            $stokBaru = (int) ($_POST['stok'] ?? $stokLama);
            $delta = $stokBaru - $stokLama;
            if ($delta !== 0) {
                catatLogStok(
                    $pdo,
                    $id,
                    trim((string) ($_POST['kode_produk'] ?? $sebelum['kode_produk'])),
                    trim((string) ($_POST['nama_produk'] ?? $sebelum['nama_produk'])),
                    $user->getId(),
                    'PENYESUAIAN',
                    $delta,
                    $stokBaru,
                    "Penyesuaian stok ({$stokLama} -> {$stokBaru})"
                );
            }
        }
        responProdukAjax($isAjax, 'Data produk berhasil diperbarui.', $produkModel, $transaksiModel, $pdo);
        return;
    }
    if ($action === 'delete_product' && $user->bolehKelolaProduk()) {
        $produkModel->hapus((int) ($_POST['id'] ?? 0));
        responProdukAjax($isAjax, 'Produk berhasil dihapus.', $produkModel, $transaksiModel, $pdo);
        return;
    }
    if ($action === 'update_profile') {
        perbaruiProfilAkun($user, $pdo);
        return;
    }
    if ($action === 'change_password') {
        perbaruiPasswordAkun($user, $pdo);
    }
}

function perbaruiProfilAkun(Pengguna $user, PDO $pdo): void
{
    $user->perbaruiNama($pdo, (string) ($_POST['nama'] ?? ''));
    $_SESSION['user']['nama'] = $user->getNama();
    setFlash('success', 'Nama tampilan berhasil diperbarui.');
}

function perbaruiPasswordAkun(Pengguna $user, PDO $pdo): void
{
    $baru = (string) ($_POST['password_baru'] ?? '');
    $konfirmasi = (string) ($_POST['password_konfirmasi'] ?? '');
    if ($baru !== $konfirmasi) {
        throw new InvalidArgumentException('Konfirmasi password baru tidak sama.');
    }

    $user->ubahPassword($pdo, (string) ($_POST['password_lama'] ?? ''), $baru);
    setFlash('success', 'Password akun berhasil diganti.');
}

function tambahKeKeranjang(Produk $produkModel): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $qty = max(1, (int) ($_POST['qty'] ?? 1));
    $produk = $produkModel->temukan($id);
    if (!$produk) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }

    $inCart = (int) ($_SESSION['pos_cart'][$id]['jumlah'] ?? 0);
    if ($inCart + $qty > (int) $produk['stok']) {
        throw new RuntimeException("Stok {$produk['nama_produk']} tidak mencukupi (tersedia: {$produk['stok']}).");
    }

    $_SESSION['pos_cart'][$id] = [
        'produk_id' => $id,
        'kode' => $produk['kode_produk'],
        'nama' => $produk['nama_produk'],
        'satuan' => $produk['satuan'],
        'harga_jual' => (float) $produk['harga_jual'],
        'jumlah' => $inCart + $qty,
    ];
    setFlash('success', "{$produk['nama_produk']} ditambahkan ke keranjang.");
}

function ubahJumlahKeranjang(Produk $produkModel): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $delta = (int) ($_POST['delta'] ?? 0);
    if (!isset($_SESSION['pos_cart'][$id])) {
        return;
    }

    $newQty = $_SESSION['pos_cart'][$id]['jumlah'] + $delta;
    if ($newQty <= 0) {
        unset($_SESSION['pos_cart'][$id]);
        return;
    }

    $produk = $produkModel->temukan($id);
    if ($produk && $newQty <= (int) $produk['stok']) {
        $_SESSION['pos_cart'][$id]['jumlah'] = $newQty;
        return;
    }

    setFlash('danger', 'Melebihi stok tersedia.');
}

function prosesCheckout(Pengguna $user, PDO $pdo, Transaksi $transaksiModel): void
{
    $items = array_values($_SESSION['pos_cart']);
    $paymentMethod = trim((string) ($_POST['payment_method'] ?? 'Tunai'));
    $cashReceived = (float) ($_POST['cash_received'] ?? 0);

    $hasil = $transaksiModel->prosesTransaksi($items, $paymentMethod, $cashReceived);
    $totalTagihan = (float) $hasil['total_harga'];
    $metode = (string) $hasil['metode_pembayaran'];
    $bayar = (float) $hasil['uang_diterima'];
    $kembalian = (float) $hasil['kembalian'];

    foreach ($hasil['items'] as $item) {
        catatLogStok(
            $pdo,
            (int) $item['produk_id'],
            (string) $item['kode_produk'],
            (string) $item['nama_produk'],
            $user->getId(),
            'PENJUALAN',
            -(int) $item['jumlah'],
            (int) $item['stok_akhir'],
            "Transaksi {$hasil['kode_transaksi']} ({$metode})"
        );
    }

    $_SESSION['last_receipt'] = [
        'kode_transaksi' => $hasil['kode_transaksi'],
        'waktu' => date('d/m/Y H:i') . ' WIB',
        'kasir' => $user->getNama(),
        'payment_method' => $metode,
        'cash_received' => $bayar,
        'change_amount' => $kembalian,
        'total' => $totalTagihan,
        'items' => $items,
    ];
    $_SESSION['pos_cart'] = [];
    setFlash('success', "Transaksi {$hasil['kode_transaksi']} berhasil! Total: " . formatRupiah($totalTagihan));
    header('Location: index.php?receipt=1');
    exit;
}

function restockCepat(Pengguna $user, PDO $pdo, Produk $produkModel, Transaksi $transaksiModel, bool $isAjax): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $delta = (int) ($_POST['delta'] ?? 0);
    $produk = $produkModel->temukan($id);
    if (!$produk || $delta === 0) {
        return;
    }

    $produk['stok'] = max(0, (int) $produk['stok'] + $delta);
    $produkModel->ubah($id, $produk);
    catatLogStok(
        $pdo,
        (int) $produk['id'],
        (string) $produk['kode_produk'],
        (string) $produk['nama_produk'],
        $user->getId(),
        'RESTOCK',
        $delta,
        (int) $produk['stok'],
        "Restock cepat (+{$delta})"
    );

    if ($isAjax) {
        kirimJson([
            'success' => true,
            'message' => "Stok {$produk['nama_produk']} diperbarui menjadi {$produk['stok']}",
            'realtime' => bangunDataPanel($produkModel, $transaksiModel, $pdo),
        ]);
        exit;
    }
}

function responProdukAjax(bool $isAjax, string $message, Produk $produkModel, Transaksi $transaksiModel, ?PDO $pdo = null): void
{
    if (!$isAjax) {
        return;
    }

    kirimJson([
        'success' => true,
        'message' => $message,
        'realtime' => bangunDataPanel($produkModel, $transaksiModel, $pdo),
    ]);
    exit;
}
