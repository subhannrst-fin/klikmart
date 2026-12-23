<?php

declare(strict_types=1);

/**
 * KlikMart — panel kasir dan inventori.
 * Permintaan diproses di includes/panel.php, lalu file ini menggambar tampilan.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/gambar.php';
require_once __DIR__ . '/includes/panel.php';

$user = requireLogin();
$pdo = (new \Database())->getConnection();
$produkModel = new \Produk($pdo);
$transaksiModel = new \Transaksi($pdo, $user);

siapkanSesiKasir();
tanganiPermintaanHttp($user, $pdo, $produkModel, $transaksiModel);

$realtimeData = bangunDataPanel($produkModel, $transaksiModel, $pdo);
$cart = $_SESSION['pos_cart'];
$totalCart = 0.0;
foreach ($cart as $item) {
    $totalCart += $item['harga_jual'] * $item['jumlah'];
}
$flash = getFlash();
$profil = $user->ambilProfil($pdo);
$peranLabel = $user->getRole() === 'admin' ? 'Admin / Pemilik Toko' : 'Kasir';
$lastReceipt = $_SESSION['last_receipt'] ?? null;
$showReceiptOnLoad = isset($_GET['receipt']) && $lastReceipt !== null;
?>
<!DOCTYPE html>
<html lang="id" class="fi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#f59e0b">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <title>KlikMart — POS &amp; Inventori</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script>
    var theme = localStorage.getItem('klikmart_theme') || localStorage.getItem('sundara_theme');
    if (theme === 'dark') {
      document.documentElement.classList.add('dark');
    }
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            gray: {
              50: '#fafafa',
              100: '#f4f4f5',
              200: '#e4e4e7',
              300: '#d4d4d8',
              400: '#a1a1aa',
              500: '#71717a',
              600: '#52525b',
              700: '#3f3f46',
              800: '#27272a',
              900: '#18181b',
              950: '#09090b'
            },
            primary: {
              50: '#fffbeb',
              100: '#fef3c7',
              200: '#fde68a',
              300: '#fcd34d',
              400: '#fbbf24',
              500: '#f59e0b',
              600: '#d97706',
              700: '#b45309',
              800: '#92400e',
              900: '#78350f',
              950: '#451a03'
            }
          },
          fontFamily: {
            sans: ['"Inter"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace']
          }
        }
      }
    }
  </script>
  <style>
    html {
      color-scheme: light;
    }

    html.dark {
      color-scheme: dark;
    }

    html,
    body {
      overscroll-behavior-y: contain;
      -webkit-tap-highlight-color: transparent;
    }

    /* Modern sleek scrollbar */
    ::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }

    ::-webkit-scrollbar-track {
      background: transparent;
    }

    ::-webkit-scrollbar-thumb {
      background: rgba(113, 113, 122, 0.3);
      border-radius: 9999px;
      transition: background 0.15s ease;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: rgba(245, 158, 11, 0.7);
    }

    html.dark ::-webkit-scrollbar-thumb {
      background: rgba(161, 161, 170, 0.22);
    }

    html.dark ::-webkit-scrollbar-thumb:hover {
      background: rgba(251, 191, 36, 0.6);
    }

    ::-webkit-scrollbar-corner {
      background: transparent;
    }

    ::-webkit-scrollbar-button {
      display: none;
      width: 0;
      height: 0;
    }

    @supports not selector(::-webkit-scrollbar) {
      * {
        scrollbar-width: thin;
        scrollbar-color: rgba(113, 113, 122, 0.35) transparent;
      }
      html.dark * {
        scrollbar-color: rgba(161, 161, 170, 0.25) transparent;
      }
    }

    button,
    a,
    input,
    select {
      touch-action: manipulation;
    }

    .pb-safe {
      padding-bottom: env(safe-area-inset-bottom, 0px);
    }

    .pt-safe {
      padding-top: env(safe-area-inset-top, 0px);
    }

    @media print {

      #fi-sidebar,
      #sidebar-backdrop,
      header,
      #mobile-bottom-nav,
      #mobile-pos-cart-bar,
      #cart-drawer-backdrop {
        display: none !important;
      }

      body {
        height: auto !important;
        overflow: visible !important;
      }
    }
  </style>
  <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gray-50 text-gray-950 dark:bg-gray-950 dark:text-white font-sans antialiased h-[100dvh] overflow-hidden flex transition-colors duration-150">

  <!-- MOBILE SIDEBAR BACKDROP -->
  <div id="sidebar-backdrop" onclick="toggleMobileSidebar(false)" class="fixed inset-0 z-40 bg-gray-950/50 backdrop-blur-xs hidden lg:hidden"></div>

  <!-- SIDEBAR -->
  <aside id="fi-sidebar" class="fixed inset-y-0 left-0 z-50 w-72 sm:w-64 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-white/10 flex flex-col transform -translate-x-full lg:translate-x-0 lg:static transition-transform duration-200 shrink-0 pb-safe">
    <div class="h-16 px-5 flex items-center justify-between border-b border-gray-200 dark:border-white/10 shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-primary-500 text-white flex items-center justify-center shadow-xs">
          <i data-lucide="store" class="w-5 h-5"></i>
        </div>
        <div>
          <div class="flex items-center gap-1.5">
            <span class="font-bold text-sm tracking-tight text-gray-950 dark:text-white">KlikMart</span>
            <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-md bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400">Ritel</span>
          </div>
          <p class="text-[11px] text-gray-500 dark:text-gray-400">POS Panel</p>
        </div>
      </div>
      <button type="button" onclick="toggleMobileSidebar(false)" aria-label="Tutup Menu" class="lg:hidden p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
      <div>
        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Operasional Kasir</p>
        <ul class="space-y-1">
          <li>
            <button onclick="switchView('pos')" data-nav="pos" class="fi-nav-item w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-semibold bg-gray-100 dark:bg-white/5 text-primary-600 dark:text-primary-400">
              <span class="flex items-center gap-3"><i data-lucide="shopping-bag" class="w-4 h-4"></i><span>Point of Sale (POS)</span></span>
              <span class="px-2 py-0.5 text-xs font-semibold rounded-md bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-400"><?= count($cart) ?></span>
            </button>
          </li>
        </ul>
      </div>

      <div>
        <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Inventori Real-Time</p>
        <ul class="space-y-1">
          <li>
            <button onclick="switchView('inventory')" data-nav="inventory" class="fi-nav-item w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5">
              <span class="flex items-center gap-3"><i data-lucide="boxes" class="w-4 h-4"></i><span>Monitoring Inventori</span></span>
              <span id="nav-alert-badge" class="<?= $realtimeData['summary']['alert_count'] > 0 ? '' : 'hidden' ?> px-2 py-0.5 text-xs font-semibold rounded-md bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-400/10 dark:text-rose-400"><?= $realtimeData['summary']['alert_count'] ?></span>
            </button>
          </li>
        </ul>
      </div>
    </nav>

    <div class="p-4 border-t border-gray-200 dark:border-white/10 space-y-3 shrink-0">
      <button type="button" id="account-card" onclick="switchView('akun')" class="w-full flex items-center gap-3 px-2 py-1.5 rounded-lg bg-gray-50 dark:bg-white/5 ring-1 ring-gray-950/5 dark:ring-white/10 hover:bg-gray-100 dark:hover:bg-white/10 text-left transition">
        <div class="w-8 h-8 rounded-full bg-primary-500 text-white flex items-center justify-center shrink-0">
          <i data-lucide="user" class="w-4 h-4"></i>
        </div>
        <div class="min-w-0 flex-1">
          <p class="text-xs font-semibold text-gray-950 dark:text-white truncate"><?= e($user->getNama()) ?></p>
          <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate"><?= e(strtoupper($user->getRole())) ?> • Aktif</p>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400 shrink-0"></i>
      </button>
      <form method="POST" action="pages/login.php" onsubmit="sessionStorage.removeItem('klikmart_active_view');sessionStorage.removeItem('klikmart_reopen_cart');">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 ring-1 ring-gray-950/10 dark:ring-white/15 shadow-xs transition">
          <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
          <span>Logout</span>
        </button>
      </form>
    </div>
  </aside>

  <!-- MAIN SHELL -->
  <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
    <header class="h-14 sm:h-16 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-white/10 px-3 sm:px-4 lg:px-6 flex items-center justify-between gap-2 shrink-0 z-30 pt-safe">
      <div class="flex items-center gap-2.5 min-w-0">
        <button type="button" onclick="toggleMobileSidebar(true)" aria-label="Buka Menu" class="lg:hidden p-2 -ml-1 rounded-lg bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-200 ring-1 ring-gray-950/10 dark:ring-white/15 active:scale-95 transition shrink-0">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <nav class="flex items-center gap-2 text-sm min-w-0">
          <span class="hidden sm:inline text-gray-500 dark:text-gray-400 font-medium shrink-0">KlikMart</span>
          <i data-lucide="chevron-right" class="hidden sm:inline w-4 h-4 text-gray-400 shrink-0"></i>
          <span id="topbar-title" class="font-semibold text-gray-950 dark:text-white truncate">Point of Sale (POS)</span>
        </nav>
      </div>
      <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
        <div class="flex items-center gap-1.5 sm:gap-2 px-2 sm:px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-400/10 text-emerald-700 dark:text-emerald-400 ring-1 ring-inset ring-emerald-600/20 text-xs font-semibold">
          <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
          <span class="hidden sm:inline">Live Sync</span>
          <span id="realtime-time" class="font-mono text-[11px] opacity-80"><?= $realtimeData['timestamp'] ?></span>
        </div>
        <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gray-50 dark:bg-white/5 ring-1 ring-gray-950/5 text-xs">
          <i data-lucide="clock" class="w-3.5 h-3.5 text-gray-400"></i>
          <span id="live-time" class="font-mono font-semibold">00:00:00</span>
        </div>
        <button type="button" onclick="toggleDarkMode()" aria-label="Ganti Tema" class="p-2 rounded-lg bg-white dark:bg-gray-800 text-gray-600 dark:text-amber-400 ring-1 ring-gray-950/10 dark:ring-white/15 shadow-xs active:scale-95 transition">
          <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
          <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
        </button>
      </div>
    </header>

    <?php if ($flash): ?>
      <div class="mx-3 sm:mx-6 mt-3 sm:mt-4 p-3 rounded-xl text-xs font-semibold <?= $flash['type'] === 'danger' ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20 dark:bg-rose-400/10 dark:text-rose-400' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400' ?>">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <div class="flex-1 overflow-hidden relative flex">
      <!-- VIEW 1: POS -->
      <?php $totalCartQty = array_sum(array_column($cart, 'jumlah')); ?>
      <div id="view-pos" class="view-panel flex-1 flex flex-col lg:flex-row overflow-hidden relative">
        <main class="flex-1 flex flex-col overflow-hidden min-h-0 min-w-0">
          <div class="p-3 sm:p-4 lg:p-6 pb-2 sm:pb-3 space-y-3 sm:space-y-4 shrink-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
              <div>
                <h1 class="text-lg sm:text-xl font-bold tracking-tight text-gray-950 dark:text-white">Katalog Produk Toko</h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pilih produk ritel untuk ditambahkan ke keranjang kasir.</p>
              </div>
              <div class="relative w-full sm:w-72">
                <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" id="search-input" oninput="filterProduk(this.value)" placeholder="Cari produk atau kode SKU..." class="w-full pl-9 pr-4 py-2 bg-white dark:bg-gray-900 text-base sm:text-sm rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 focus:ring-2 focus:ring-primary-500 outline-none">
              </div>
            </div>
          </div>

          <div class="flex-1 overflow-y-auto px-3 sm:px-4 lg:px-6 pb-4 lg:pb-8">
            <div id="product-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-2.5 sm:gap-4">
              <?php foreach ($realtimeData['items'] as $item): ?>
                <?php $imgUrl = getProductImage($item['kode'], $item['kategori']); ?>
                <div class="product-card group bg-white dark:bg-gray-900 rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10 shadow-xs hover:ring-primary-500/50 transition-all flex flex-col justify-between overflow-hidden min-w-0" data-nama="<?= e(strtolower($item['nama'])) ?>" data-kode="<?= e(strtolower($item['kode'])) ?>">
                  <div>
                    <div class="relative w-full aspect-[4/3] overflow-hidden bg-gray-100 dark:bg-gray-800">
                      <img src="<?= e($imgUrl) ?>" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover scale-110 blur-md opacity-40 dark:opacity-30 pointer-events-none select-none" loading="lazy">
                      <img src="<?= e($imgUrl) ?>" alt="<?= e($item['nama']) ?>" class="relative z-10 w-full h-full object-contain p-1.5 sm:p-2 group-hover:scale-105 transition-transform duration-300" loading="lazy">
                      <div class="absolute inset-0 z-10 bg-gradient-to-t from-gray-950/55 via-transparent to-transparent pointer-events-none"></div>
                      <span class="absolute top-2 right-2 z-20 px-1.5 sm:px-2 py-0.5 rounded-md text-[9px] sm:text-[10px] font-mono font-semibold bg-white/95 dark:bg-gray-900/95 text-gray-900 dark:text-gray-100 shadow-xs"><?= e($item['kode']) ?></span>
                      <span class="absolute bottom-2 left-2 z-20 px-1.5 sm:px-2 py-0.5 rounded-md text-[10px] sm:text-[11px] font-semibold backdrop-blur-xs shadow-xs <?= $item['status'] === 'aman' ? 'bg-emerald-50/95 text-emerald-700 dark:bg-emerald-950/90 dark:text-emerald-300' : ($item['status'] === 'menipis' ? 'bg-amber-50/95 text-amber-700 dark:bg-amber-950/90 dark:text-amber-300' : 'bg-rose-50/95 text-rose-700 dark:bg-rose-950/90 dark:text-rose-300') ?>">
                        Stok: <?= $item['stok'] ?> <?= e($item['satuan']) ?>
                      </span>
                    </div>
                    <div class="p-2.5 sm:p-4 pb-1.5 sm:pb-2">
                      <div class="text-[10px] sm:text-[11px] font-medium text-gray-500 dark:text-gray-400 mb-0.5 sm:mb-1 truncate"><?= e($item['kategori']) ?></div>
                      <h3 class="font-semibold text-xs sm:text-sm text-gray-950 dark:text-white line-clamp-2 sm:line-clamp-1"><?= e($item['nama']) ?></h3>
                    </div>
                  </div>
                  <div class="px-2.5 sm:px-4 py-2 sm:py-3 border-t border-gray-100 dark:border-white/5 flex items-center justify-between gap-1.5 bg-gray-50/50 dark:bg-white/[0.02]">
                    <span class="font-mono font-bold text-xs sm:text-sm text-gray-950 dark:text-primary-400 truncate"><?= e(formatRupiah($item['harga'])) ?></span>
                    <form method="POST" action="index.php" class="shrink-0">
                      <input type="hidden" name="action" value="add_to_cart">
                      <input type="hidden" name="id" value="<?= $item['id'] ?>">
                      <input type="hidden" name="qty" value="1">
                      <button type="submit" <?= $item['stok'] <= 0 ? 'disabled' : '' ?> class="px-2.5 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs font-semibold active:scale-95 transition <?= $item['stok'] > 0 ? 'bg-primary-600 hover:bg-primary-500 text-white' : 'bg-gray-200 dark:bg-gray-800 text-gray-400 cursor-not-allowed' ?>">
                        <?= $item['stok'] > 0 ? '+ Tambah' : 'Habis' ?>
                      </button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- MOBILE FLOATING CART BAR -->
          <div id="mobile-pos-cart-bar" class="lg:hidden shrink-0 px-3 py-2.5 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-white/10 shadow-lg">
            <button type="button" onclick="toggleCartDrawer(true)" class="w-full flex items-center justify-between px-4 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-500 active:scale-[0.99] text-white shadow-sm transition">
              <div class="flex items-center gap-2.5">
                <div class="relative">
                  <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                  <?php if ($totalCartQty > 0): ?>
                    <span class="absolute -top-1.5 -right-2 px-1.5 py-0.2 rounded-full bg-white text-primary-700 text-[10px] font-bold leading-tight"><?= $totalCartQty ?></span>
                  <?php endif; ?>
                </div>
                <div class="text-left">
                  <p class="text-[11px] opacity-90 leading-tight"><?= $totalCartQty > 0 ? $totalCartQty . ' item di keranjang' : 'Keranjang kosong' ?></p>
                  <p class="font-mono text-sm font-bold leading-tight"><?= e(formatRupiah($totalCart)) ?></p>
                </div>
              </div>
              <span class="inline-flex items-center gap-1 text-xs font-semibold bg-white/15 px-3 py-1.5 rounded-lg">
                <span>Bayar</span>
                <i data-lucide="chevron-up" class="w-4 h-4"></i>
              </span>
            </button>
          </div>
        </main>

        <!-- MOBILE CART DRAWER BACKDROP -->
        <div id="cart-drawer-backdrop" onclick="toggleCartDrawer(false)" class="fixed inset-0 z-40 bg-gray-950/60 backdrop-blur-xs hidden lg:hidden"></div>

        <!-- CART SIDEBAR / MOBILE BOTTOM SHEET -->
        <aside id="pos-cart-drawer" class="fixed inset-x-0 bottom-0 top-12 z-50 rounded-t-2xl shadow-2xl lg:shadow-none lg:rounded-none lg:static lg:inset-auto lg:z-auto w-full lg:w-80 xl:w-96 bg-white dark:bg-gray-900 border-t lg:border-t-0 lg:border-l border-gray-200 dark:border-white/10 flex flex-col shrink-0 transform translate-y-full lg:translate-y-0 transition-transform duration-200">
          <div class="lg:hidden flex justify-center pt-2.5 pb-1 shrink-0" onclick="toggleCartDrawer(false)">
            <span class="w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
          </div>
          <div class="px-4 py-3 lg:p-4 border-b border-gray-200 dark:border-white/10 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2">
              <h2 class="font-semibold text-sm">Keranjang Kasir</h2>
              <?php if ($totalCartQty > 0): ?>
                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-400"><?= $totalCartQty ?></span>
              <?php endif; ?>
            </div>
            <div class="flex items-center gap-3">
              <?php if (!empty($cart)): ?>
                <form method="POST" action="index.php" onsubmit="sessionStorage.setItem('klikmart_reopen_cart', '1')">
                  <input type="hidden" name="action" value="clear_cart">
                  <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Kosongkan</button>
                </form>
              <?php endif; ?>
              <button type="button" onclick="toggleCartDrawer(false)" aria-label="Tutup Keranjang" class="lg:hidden p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10">
                <i data-lucide="x" class="w-5 h-5"></i>
              </button>
            </div>
          </div>
          <div class="flex-1 overflow-y-auto p-4 space-y-2.5">
            <?php if (empty($cart)): ?>
              <p class="text-xs text-gray-500 text-center py-12">Keranjang masih kosong.</p>
            <?php else: ?>
              <?php foreach ($cart as $id => $c): ?>
                <div class="p-3 rounded-xl bg-gray-50 dark:bg-white/[0.03] ring-1 ring-gray-950/5 dark:ring-white/10 flex items-center justify-between gap-2">
                  <div class="min-w-0">
                    <h4 class="font-semibold text-xs truncate"><?= e($c['nama']) ?></h4>
                    <p class="font-mono text-xs text-primary-600 dark:text-primary-400"><?= e(formatRupiah($c['harga_jual'])) ?> x <?= $c['jumlah'] ?></p>
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <form method="POST" action="index.php" onsubmit="sessionStorage.setItem('klikmart_reopen_cart', '1')"><input type="hidden" name="action" value="update_qty"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="delta" value="-1"><button class="w-8 h-8 lg:w-7 lg:h-7 rounded-lg bg-white dark:bg-gray-800 ring-1 ring-gray-950/10 dark:ring-white/15 text-xs font-bold active:scale-95">-</button></form>
                    <span class="w-6 text-center font-mono text-xs font-semibold"><?= $c['jumlah'] ?></span>
                    <form method="POST" action="index.php" onsubmit="sessionStorage.setItem('klikmart_reopen_cart', '1')"><input type="hidden" name="action" value="update_qty"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="delta" value="1"><button class="w-8 h-8 lg:w-7 lg:h-7 rounded-lg bg-white dark:bg-gray-800 ring-1 ring-gray-950/10 dark:ring-white/15 text-xs font-bold active:scale-95">+</button></form>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <div class="p-4 border-t border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.02] space-y-3 pb-safe shrink-0">
            <form method="POST" action="index.php" class="space-y-3">
              <input type="hidden" name="action" value="checkout">
              <input type="hidden" name="payment_method" id="input-payment-method" value="Tunai">

              <div class="space-y-1.5">
                <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300">Metode Pembayaran</label>
                <div class="grid grid-cols-3 gap-1.5">
                  <button type="button" onclick="selectPaymentMethod('Tunai')" id="pay-Tunai" class="pay-method-btn py-2 lg:py-1.5 px-2 rounded-lg text-xs font-semibold bg-primary-600 text-white shadow-xs">Tunai</button>
                  <button type="button" onclick="selectPaymentMethod('QRIS')" id="pay-QRIS" class="pay-method-btn py-2 lg:py-1.5 px-2 rounded-lg text-xs font-medium bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 ring-1 ring-gray-950/10 dark:ring-white/15">QRIS</button>
                  <button type="button" onclick="selectPaymentMethod('Debit')" id="pay-Debit" class="pay-method-btn py-2 lg:py-1.5 px-2 rounded-lg text-xs font-medium bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 ring-1 ring-gray-950/10 dark:ring-white/15">Debit</button>
                </div>
              </div>

              <div id="cash-input-wrap" class="grid grid-cols-2 gap-2">
                <div>
                  <label class="block text-[10px] font-medium text-gray-500 dark:text-gray-400 mb-0.5">Uang Diterima</label>
                  <input type="number" name="cash_received" id="input-cash-received" oninput="updateChangeDisplay()" placeholder="Opsional" min="0" step="500" class="w-full px-2.5 py-2 lg:py-1.5 text-base sm:text-xs font-mono bg-white dark:bg-gray-950 text-gray-950 dark:text-white rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none focus:ring-2 focus:ring-primary-500">
                </div>
                <div>
                  <label class="block text-[10px] font-medium text-gray-500 dark:text-gray-400 mb-0.5">Kembalian</label>
                  <div id="cash-change-display" class="px-2.5 py-2 lg:py-1.5 text-xs font-mono font-semibold text-emerald-600 dark:text-emerald-400 bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/10">Rp 0</div>
                </div>
              </div>

              <div class="flex justify-between text-sm font-bold pt-2 border-t border-gray-200 dark:border-white/10">
                <span>Total</span>
                <span id="cart-total" data-raw="<?= $totalCart ?>" class="font-mono text-primary-600 dark:text-primary-400"><?= e(formatRupiah($totalCart)) ?></span>
              </div>

              <button type="submit" <?= empty($cart) ? 'disabled' : '' ?> class="w-full py-3 lg:py-2.5 px-4 rounded-xl lg:rounded-lg bg-primary-600 hover:bg-primary-500 active:scale-[0.99] text-white font-semibold text-sm disabled:opacity-40 transition">Bayar &amp; Proses Struk</button>
            </form>
          </div>
        </aside>
      </div>

      <!-- VIEW 2: INVENTORY -->
      <div id="view-inventory" class="view-panel hidden flex-1 overflow-y-auto p-4 lg:p-8 space-y-5 sm:space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h1 class="text-xl sm:text-2xl font-bold">Monitoring Inventori &amp; Data Produk</h1>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">Pantau sisa stok real-time dan kelola produk ritel.</p>
          </div>
          <?php if ($user->bolehKelolaProduk()): ?>
            <button type="button" onclick="openProductModal('create')" class="self-start sm:self-auto px-3.5 py-2.5 sm:py-2 rounded-lg text-xs font-semibold bg-primary-600 hover:bg-primary-500 text-white shadow-xs">+ Tambah Produk</button>
          <?php endif; ?>
        </div>
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
          <div class="bg-white dark:bg-gray-900 rounded-xl p-4 sm:p-5 ring-1 ring-gray-950/5 dark:ring-white/10"><span class="text-xs text-gray-500 dark:text-gray-400">Total Unit Stok</span>
            <p class="text-xl sm:text-2xl font-bold mt-1.5 sm:mt-2 font-mono"><?= $realtimeData['summary']['total_units'] ?></p>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-xl p-4 sm:p-5 ring-1 ring-gray-950/5 dark:ring-white/10"><span class="text-xs text-gray-500 dark:text-gray-400">Stok Aman</span>
            <p class="text-xl sm:text-2xl font-bold text-emerald-600 mt-1.5 sm:mt-2 font-mono"><?= $realtimeData['summary']['aman'] ?></p>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-xl p-4 sm:p-5 ring-1 ring-gray-950/5 dark:ring-white/10"><span class="text-xs text-gray-500 dark:text-gray-400">Menipis / Habis</span>
            <p class="text-xl sm:text-2xl font-bold text-rose-600 mt-1.5 sm:mt-2 font-mono"><?= $realtimeData['summary']['alert_count'] ?></p>
          </div>
          <div class="bg-white dark:bg-gray-900 rounded-xl p-4 sm:p-5 ring-1 ring-gray-950/5 dark:ring-white/10"><span class="text-xs text-gray-500 dark:text-gray-400">Nilai Aset</span>
            <p class="text-base sm:text-xl font-bold mt-1.5 sm:mt-2 font-mono truncate"><?= e(formatRupiah($realtimeData['summary']['total_asset_value'])) ?></p>
          </div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10 overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[680px]">
              <thead>
                <tr class="bg-gray-50 dark:bg-white/5 border-b border-gray-200 dark:border-white/10 text-[11px] font-semibold uppercase text-gray-500">
                  <th class="px-4 py-3">Kode &amp; Produk</th>
                  <th class="px-4 py-3">Kategori</th>
                  <th class="px-4 py-3">Stok</th>
                  <th class="px-4 py-3">Min. Batas</th>
                  <th class="px-4 py-3">Status</th>
                  <?php if ($user->bolehKelolaProduk()): ?>
                    <th class="px-4 py-3 text-right">Aksi</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 dark:divide-white/5 text-sm">
                <?php foreach ($realtimeData['items'] as $it): ?>
                  <?php
                  $pct = min(100, (int) round(($it['stok'] / max(1, $it['min_threshold'] * 3)) * 100));
                  $barColor = $it['status'] === 'aman' ? 'bg-emerald-500' : ($it['status'] === 'menipis' ? 'bg-amber-500' : 'bg-rose-500');
                  $statusBadge = $it['status'] === 'aman'
                    ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400 dark:ring-emerald-400/30'
                    : ($it['status'] === 'menipis'
                      ? 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-400/10 dark:text-amber-400 dark:ring-amber-400/30'
                      : 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-400/10 dark:text-rose-400 dark:ring-rose-400/30');
                  ?>
                  <tr class="hover:bg-gray-50/80 dark:hover:bg-white/[0.02] transition">
                    <td class="px-4 py-3">
                      <div class="flex items-center gap-3">
                        <img src="<?= e(getProductImage($it['kode'], $it['kategori'])) ?>" alt="<?= e($it['nama']) ?>" class="w-9 h-9 rounded-lg object-contain bg-white dark:bg-gray-800 p-0.5 ring-1 ring-gray-950/10 dark:ring-white/10 shrink-0" loading="lazy">
                        <div>
                          <p class="font-semibold text-xs text-gray-950 dark:text-white"><?= e($it['nama']) ?></p>
                          <p class="font-mono text-[11px] text-gray-500 dark:text-gray-400"><?= e($it['kode']) ?></p>
                        </div>
                      </div>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300"><?= e($it['kategori']) ?></td>
                    <td class="px-4 py-3 w-40">
                      <div class="font-mono text-xs font-semibold mb-1"><?= $it['stok'] ?> <?= e($it['satuan']) ?></div>
                      <div class="w-full h-1.5 bg-gray-200 dark:bg-gray-800 rounded-full overflow-hidden">
                        <div class="h-full <?= $barColor ?> rounded-full" style="width: <?= $pct ?>%"></div>
                      </div>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-500 dark:text-gray-400"><?= $it['min_threshold'] ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-md text-[11px] font-semibold ring-1 ring-inset <?= $statusBadge ?>"><?= e(strtoupper($it['status'])) ?></span></td>
                    <?php if ($user->bolehKelolaProduk()): ?>
                      <td class="px-4 py-3 text-right">
                        <div class="inline-flex items-center gap-1.5">
                          <button type="button" onclick="quickRestock(<?= $it['id'] ?>, 5)" class="px-2 py-1 rounded-md text-xs font-mono font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-400/10 dark:text-emerald-400 ring-1 ring-emerald-600/20 transition">+5</button>
                          <button type="button" onclick="quickRestock(<?= $it['id'] ?>, 10)" class="px-2 py-1 rounded-md text-xs font-mono font-semibold bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-400/10 dark:text-primary-400 ring-1 ring-primary-600/20 transition">+10</button>
                          <button type="button" onclick='openProductModal("edit", <?= json_encode($it, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-2.5 py-1 rounded-md text-xs font-semibold bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 ring-1 ring-gray-950/10 dark:ring-white/15 hover:bg-gray-50 dark:hover:bg-white/10 transition">Edit</button>
                          <button type="button" onclick="deleteProduct(<?= $it['id'] ?>, <?= json_encode($it['nama'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)" class="px-2.5 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-400/10 dark:text-rose-400 ring-1 ring-rose-600/20 transition">Hapus</button>
                        </div>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- VIEW 5: PROFIL & PENGATURAN -->
      <div id="view-akun" class="view-panel hidden flex-1 overflow-y-auto p-4 lg:p-8 space-y-5 sm:space-y-6">
        <div>
          <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-gray-950 dark:text-white">Profil Akun</h1>
          <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">Data akun yang sedang masuk dan pengaturan pribadi.</p>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl ring-1 ring-gray-950/5 dark:ring-white/10 shadow-xs p-5 sm:p-6">
          <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-full bg-primary-500 text-white flex items-center justify-center shrink-0">
              <i data-lucide="user" class="w-7 h-7"></i>
            </div>
            <div class="min-w-0">
              <h2 class="text-lg font-bold text-gray-950 dark:text-white truncate"><?= e($profil['nama']) ?></h2>
              <p class="text-sm text-gray-500 dark:text-gray-400">@<?= e($profil['username']) ?></p>
              <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400"><?= e($peranLabel) ?></span>
                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-400/10 dark:text-emerald-400">Aktif</span>
              </div>
            </div>
          </div>
          <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            <div class="rounded-xl bg-gray-50 dark:bg-white/[0.03] ring-1 ring-gray-950/5 dark:ring-white/10 px-3 py-2.5">
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Username</dt>
              <dd class="mt-0.5 font-mono font-semibold"><?= e($profil['username']) ?></dd>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-white/[0.03] ring-1 ring-gray-950/5 dark:ring-white/10 px-3 py-2.5">
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Peran</dt>
              <dd class="mt-0.5 font-semibold"><?= e(strtoupper($profil['role'])) ?></dd>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-white/[0.03] ring-1 ring-gray-950/5 dark:ring-white/10 px-3 py-2.5">
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Kelola Produk</dt>
              <dd class="mt-0.5 font-semibold"><?= $user->bolehKelolaProduk() ? 'Diizinkan' : 'Tidak diizinkan' ?></dd>
            </div>
            <?php if ($profil['created_at'] !== ''): ?>
              <div class="rounded-xl bg-gray-50 dark:bg-white/[0.03] ring-1 ring-gray-950/5 dark:ring-white/10 px-3 py-2.5">
                <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Bergabung</dt>
                <dd class="mt-0.5 font-mono font-semibold"><?= e($profil['created_at']) ?></dd>
              </div>
            <?php endif; ?>
          </dl>
        </div>

        <div>
          <h2 class="text-base font-bold text-gray-950 dark:text-white">Pengaturan</h2>
          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Ubah nama tampilan, password, atau tema panel.</p>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
          <form method="POST" action="index.php" onsubmit="sessionStorage.setItem('klikmart_active_view', 'akun')" class="bg-white dark:bg-gray-900 rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10 shadow-xs p-5 space-y-3">
            <input type="hidden" name="action" value="update_profile">
            <div class="flex items-center gap-2">
              <i data-lucide="settings" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
              <h3 class="font-semibold text-sm">Nama tampilan</h3>
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1" for="profil-nama">Nama</label>
              <input type="text" id="profil-nama" name="nama" value="<?= e($profil['nama']) ?>" required maxlength="100" class="w-full px-3 py-2 text-base sm:text-sm bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none focus:ring-2 focus:ring-primary-500">
            </div>
            <p class="text-[11px] text-gray-500 dark:text-gray-400">Username <span class="font-mono"><?= e($profil['username']) ?></span> dan peran tidak bisa diubah dari sini.</p>
            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-primary-600 hover:bg-primary-500 text-white">Simpan Nama</button>
          </form>

          <form method="POST" action="index.php" onsubmit="sessionStorage.setItem('klikmart_active_view', 'akun')" class="bg-white dark:bg-gray-900 rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10 shadow-xs p-5 space-y-3">
            <input type="hidden" name="action" value="change_password">
            <div class="flex items-center gap-2">
              <i data-lucide="key-round" class="w-4 h-4 text-primary-600 dark:text-primary-400"></i>
              <h3 class="font-semibold text-sm">Ganti password</h3>
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1" for="password-lama">Password saat ini</label>
              <input type="password" id="password-lama" name="password_lama" required autocomplete="current-password" class="w-full px-3 py-2 text-base sm:text-sm bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none focus:ring-2 focus:ring-primary-500">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1" for="password-baru">Password baru</label>
                <input type="password" id="password-baru" name="password_baru" required minlength="6" autocomplete="new-password" class="w-full px-3 py-2 text-base sm:text-sm bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none focus:ring-2 focus:ring-primary-500">
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1" for="password-konfirmasi">Ulangi password</label>
                <input type="password" id="password-konfirmasi" name="password_konfirmasi" required minlength="6" autocomplete="new-password" class="w-full px-3 py-2 text-base sm:text-sm bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none focus:ring-2 focus:ring-primary-500">
              </div>
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-primary-600 hover:bg-primary-500 text-white">Simpan Password</button>
          </form>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10 shadow-xs p-5 flex items-center justify-between gap-4">
          <div>
            <h3 class="font-semibold text-sm">Tema tampilan</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Mode terang atau gelap untuk panel KlikMart.</p>
          </div>
          <button type="button" onclick="toggleDarkMode()" class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white dark:bg-gray-800 ring-1 ring-gray-950/10 dark:ring-white/15">Ganti Tema</button>
        </div>
      </div>
    </div>

    <!-- MOBILE BOTTOM NAVIGATION BAR -->
    <nav id="mobile-bottom-nav" class="lg:hidden shrink-0 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-white/10 px-2 pt-1.5 pb-safe flex items-center justify-around z-30">
      <button type="button" onclick="switchView('pos')" data-mobile-nav="pos" class="mobile-nav-item relative flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 rounded-xl text-[11px] font-semibold text-primary-600 dark:text-primary-400">
        <div class="relative">
          <i data-lucide="shopping-bag" class="w-5 h-5"></i>
          <?php if ($totalCartQty > 0): ?>
            <span class="absolute -top-1 -right-2 px-1 min-w-[16px] text-center rounded-full bg-primary-600 text-white text-[9px] font-bold"><?= $totalCartQty ?></span>
          <?php endif; ?>
        </div>
        <span>Kasir</span>
      </button>
      <button type="button" onclick="switchView('inventory')" data-mobile-nav="inventory" class="mobile-nav-item relative flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 rounded-xl text-[11px] font-medium text-gray-500 dark:text-gray-400">
        <div class="relative">
          <i data-lucide="boxes" class="w-5 h-5"></i>
          <?php if ($realtimeData['summary']['alert_count'] > 0): ?>
            <span class="absolute -top-1 -right-2 px-1 min-w-[16px] text-center rounded-full bg-rose-600 text-white text-[9px] font-bold"><?= $realtimeData['summary']['alert_count'] ?></span>
          <?php endif; ?>
        </div>
        <span>Stok</span>
      </button>
      <button type="button" onclick="switchView('akun')" data-mobile-nav="akun" class="mobile-nav-item flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 rounded-xl text-[11px] font-medium text-gray-500 dark:text-gray-400">
        <i data-lucide="user" class="w-5 h-5"></i>
        <span>Akun</span>
      </button>
      <button type="button" onclick="toggleMobileSidebar(true)" class="flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 rounded-xl text-[11px] font-medium text-gray-500 dark:text-gray-400">
        <i data-lucide="menu" class="w-5 h-5"></i>
        <span>Menu</span>
      </button>
    </nav>
  </div>

  <!-- MODAL CRUD PRODUK -->
  <div id="product-crud-modal" class="fixed inset-0 z-50 bg-gray-950/60 backdrop-blur-xs hidden items-center justify-center p-3 sm:p-4">
    <div class="bg-white dark:bg-gray-900 w-full max-w-lg max-h-[90dvh] flex flex-col rounded-xl ring-1 ring-gray-950/10 dark:ring-white/10 shadow-xl overflow-hidden">
      <div class="p-4 border-b border-gray-200 dark:border-white/10 flex items-center justify-between shrink-0">
        <h3 id="crud-modal-title" class="font-semibold text-base">Tambah Produk Baru</h3>
        <button type="button" onclick="closeProductModal()" class="p-1 text-gray-400 hover:text-gray-700 dark:hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form onsubmit="submitProductCrud(event)" class="p-4 sm:p-5 space-y-3 text-xs overflow-y-auto">
        <input type="hidden" id="crud-mode" value="create">
        <input type="hidden" id="crud-id" value="">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold mb-1">Kode Produk</label>
            <input type="text" id="crud-kode" placeholder="RTL-009" required class="w-full px-3 py-2 text-base sm:text-xs font-mono bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
          <div>
            <label class="block font-semibold mb-1">Kategori</label>
            <input type="text" id="crud-kategori" value="Sembako" required class="w-full px-3 py-2 text-base sm:text-xs bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="sm:col-span-2">
            <label class="block font-semibold mb-1">Nama Produk</label>
            <input type="text" id="crud-nama" required class="w-full px-3 py-2 text-base sm:text-xs bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
          <div>
            <label class="block font-semibold mb-1">Satuan</label>
            <input type="text" id="crud-satuan" value="pcs" required class="w-full px-3 py-2 text-base sm:text-xs bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold mb-1">Harga Beli (Rp)</label>
            <input type="number" id="crud-harga-beli" min="0" step="100" value="0" required class="w-full px-3 py-2 text-base sm:text-xs font-mono bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
          <div>
            <label class="block font-semibold mb-1">Harga Jual (Rp)</label>
            <input type="number" id="crud-harga-jual" min="0" step="100" value="0" required class="w-full px-3 py-2 text-base sm:text-xs font-mono bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-semibold mb-1">Stok</label>
            <input type="number" id="crud-stok" min="0" value="10" required class="w-full px-3 py-2 text-base sm:text-xs font-mono bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
          <div>
            <label class="block font-semibold mb-1">Stok Minimum</label>
            <input type="number" id="crud-min" min="0" value="5" required class="w-full px-3 py-2 text-base sm:text-xs font-mono bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none">
          </div>
        </div>
        <div>
          <label class="block font-semibold mb-1">Upload Gambar Baru (Opsional)</label>
          <input type="file" id="crud-gambar" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 text-xs bg-white dark:bg-gray-950 rounded-lg ring-1 ring-gray-950/10 dark:ring-white/15 outline-none file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 dark:file:bg-primary-400/10 dark:file:text-primary-400">
          <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">JPG, PNG, atau WebP. File &gt; 2 MB didukung &amp; otomatis dioptimalkan saat simpan.</p>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-gray-200 dark:border-white/10">
          <button type="button" onclick="closeProductModal()" class="px-4 py-2 rounded-lg font-semibold bg-white dark:bg-gray-800 ring-1 ring-gray-950/10">Batal</button>
          <button type="submit" id="crud-submit-btn" class="px-4 py-2 rounded-lg font-semibold bg-primary-600 text-white disabled:opacity-50">Simpan Produk</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL STRUK THERMAL -->
  <div id="receipt-modal" class="fixed inset-0 z-50 bg-gray-950/70 backdrop-blur-xs <?= $showReceiptOnLoad ? 'flex' : 'hidden' ?> items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-900 w-full max-w-sm rounded-xl ring-1 ring-gray-950/10 dark:ring-white/10 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
      <div class="bg-gray-950 p-4 text-center text-white relative">
        <div class="w-9 h-9 bg-emerald-500/20 text-emerald-400 rounded-full flex items-center justify-center mx-auto mb-1.5">
          <i data-lucide="check" class="w-5 h-5"></i>
        </div>
        <h3 class="font-semibold text-base">Transaksi Berhasil</h3>
        <p class="text-[11px] text-gray-400">Struk Digital Thermal Ready</p>
        <button type="button" onclick="closeReceiptModal()" class="absolute top-3 right-3 text-gray-400 hover:text-white"><i data-lucide="x" class="w-4 h-4"></i></button>
      </div>
      <div class="flex-1 overflow-y-auto p-5 text-gray-900 font-mono text-[11px] bg-white" id="printable-receipt-area">
        <?php if ($lastReceipt): ?>
          <div class="text-center pb-3 border-b border-dashed border-gray-300">
            <h2 class="font-bold text-sm uppercase">KlikMart</h2>
            <p class="text-[10px] text-gray-500 mt-0.5">Toko Ritel Modern</p>
          </div>
          <div class="py-2.5 border-b border-dashed border-gray-300 space-y-0.5">
            <div class="flex justify-between"><span class="text-gray-500">No. Nota</span><span class="font-bold"><?= e($lastReceipt['kode_transaksi']) ?></span></div>
            <div class="flex justify-between"><span class="text-gray-500">Waktu</span><span><?= e($lastReceipt['waktu']) ?></span></div>
            <div class="flex justify-between"><span class="text-gray-500">Kasir</span><span class="font-bold"><?= e($lastReceipt['kasir']) ?></span></div>
          </div>
          <div class="py-2.5 border-b border-dashed border-gray-300 space-y-1.5">
            <?php foreach ($lastReceipt['items'] as $it): ?>
              <div class="flex justify-between font-bold">
                <span><?= $it['jumlah'] ?>x <?= e($it['nama']) ?></span>
                <span><?= e(formatRupiah($it['harga_jual'] * $it['jumlah'])) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="py-2.5 space-y-0.5">
            <div class="flex justify-between font-bold text-xs"><span>TOTAL</span><span><?= e(formatRupiah((float) $lastReceipt['total'])) ?></span></div>
            <div class="flex justify-between text-[10px] pt-1"><span class="text-gray-500">Bayar (<?= e($lastReceipt['payment_method']) ?>)</span><span><?= e(formatRupiah((float) $lastReceipt['cash_received'])) ?></span></div>
            <div class="flex justify-between text-[10px]"><span class="text-gray-500">Kembalian</span><span><?= e(formatRupiah((float) $lastReceipt['change_amount'])) ?></span></div>
          </div>
          <div class="text-center pt-3 text-[10px] text-gray-500 border-t border-dashed border-gray-300">Terima kasih telah berbelanja di KlikMart!</div>
        <?php endif; ?>
      </div>
      <div class="p-3 bg-gray-50 dark:bg-white/[0.02] border-t border-gray-200 dark:border-white/10 flex items-center gap-2">
        <button type="button" onclick="window.print()" class="flex-1 py-2 px-3 rounded-lg bg-white dark:bg-gray-800 ring-1 ring-gray-950/10 text-xs font-semibold flex items-center justify-center gap-1.5"><i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak</button>
        <button type="button" onclick="closeReceiptModal()" class="flex-1 py-2 px-3 rounded-lg bg-primary-600 text-white text-xs font-semibold">Selesai</button>
      </div>
    </div>
  </div>

  <script src="assets/app.js"></script>
</body>

</html>
