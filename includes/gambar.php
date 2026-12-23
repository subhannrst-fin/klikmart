<?php

declare(strict_types=1);

/**
 * Gambar produk disimpan di assets/products/{kode}.{ekstensi}.
 * Jika file lokal belum ada, dipakai foto cadangan sesuai kode atau kategori.
 */

function getProductImage(string $kode, string $kategori): string
{
    $uploadDir = dirname(__DIR__) . '/assets/products';
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $localPath = $uploadDir . '/' . $kode . '.' . $ext;
        if (is_file($localPath)) {
            return 'assets/products/' . rawurlencode($kode) . '.' . $ext . '?v=' . filemtime($localPath);
        }
    }

    $byKode = [
        'RTL-001' => 'https://images.unsplash.com/photo-1586201375761-83865001e31c?auto=format&fit=crop&w=600&q=80',
        'RTL-002' => 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?auto=format&fit=crop&w=600&q=80',
        'RTL-003' => 'https://images.unsplash.com/photo-1584473457406-6240486418e9?auto=format&fit=crop&w=600&q=80',
        'RTL-004' => 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=600&q=80',
        'RTL-005' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80',
        'RTL-006' => 'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?auto=format&fit=crop&w=600&q=80',
        'RTL-007' => 'https://images.unsplash.com/photo-1600857544200-b2f666a9a2ec?auto=format&fit=crop&w=600&q=80',
        'RTL-008' => 'https://images.unsplash.com/photo-1583947215259-38e31be8751f?auto=format&fit=crop&w=600&q=80',
    ];
    if (isset($byKode[$kode])) {
        return $byKode[$kode];
    }

    return match ($kategori) {
        'Minuman Kemasan' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80',
        'Makanan Instan' => 'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?auto=format&fit=crop&w=600&q=80',
        'Kebutuhan Rumah' => 'https://images.unsplash.com/photo-1583947215259-38e31be8751f?auto=format&fit=crop&w=600&q=80',
        default => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=600&q=80',
    };
}

function handleProductImageUpload(string $kodeProduk): void
{
    if (empty($_FILES['gambar_file']) || ($_FILES['gambar_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return;
    }

    $file = $_FILES['gambar_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new RuntimeException('Ukuran file melebihi batas upload server (' . ini_get('upload_max_filesize') . ').');
        }
        throw new RuntimeException('Gagal mengunggah gambar produk.');
    }
    if ($file['size'] > 20 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 20 MB.');
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WebP.');
    }

    $dir = dirname(__DIR__) . '/assets/products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder gambar produk tidak bisa dibuat.');
    }

    $safeKode = preg_replace('/[^A-Za-z0-9_-]/', '', $kodeProduk);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $oldExt) {
        $oldFile = $dir . '/' . $safeKode . '.' . $oldExt;
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $safeKode . '.' . $ext)) {
        throw new RuntimeException('Gagal menyimpan file gambar.');
    }
}
