// Interaksi panel KlikMart: ganti tampilan, keranjang, produk, dan tema.
function openProductModal(mode, item = null) {
  document.getElementById('crud-mode').value = mode;
  if (mode === 'edit' && item) {
    document.getElementById('crud-modal-title').innerText = 'Edit Produk — ' + item.kode;
    document.getElementById('crud-id').value = item.id;
    document.getElementById('crud-kode').value = item.kode;
    document.getElementById('crud-nama').value = item.nama;
    document.getElementById('crud-kategori').value = item.kategori;
    document.getElementById('crud-satuan').value = item.satuan;
    document.getElementById('crud-harga-beli').value = item.harga_beli;
    document.getElementById('crud-harga-jual').value = item.harga;
    document.getElementById('crud-stok').value = item.stok;
    document.getElementById('crud-min').value = item.min_threshold;
  } else {
    document.getElementById('crud-modal-title').innerText = 'Tambah Produk Baru';
    document.getElementById('crud-id').value = '';
    document.getElementById('crud-kode').value = '';
    document.getElementById('crud-nama').value = '';
    document.getElementById('crud-kategori').value = 'Sembako';
    document.getElementById('crud-satuan').value = 'pcs';
    document.getElementById('crud-harga-beli').value = '0';
    document.getElementById('crud-harga-jual').value = '0';
    document.getElementById('crud-stok').value = '10';
    document.getElementById('crud-min').value = '5';
  }
  document.getElementById('crud-gambar').value = '';
  const m = document.getElementById('product-crud-modal');
  m.classList.remove('hidden');
  m.classList.add('flex');
}

function closeProductModal() {
  document.getElementById('crud-gambar').value = '';
  const m = document.getElementById('product-crud-modal');
  m.classList.add('hidden');
  m.classList.remove('flex');
}
async function optimizeImageForUpload(file) {
  if (!file || file.size <= 1.5 * 1024 * 1024) {
    return { blob: file, filename: file.name };
  }
  const img = await new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const image = new Image();
    image.onload = () => {
      URL.revokeObjectURL(url);
      resolve(image);
    };
    image.onerror = () => {
      URL.revokeObjectURL(url);
      reject(new Error('Gagal membaca gambar'));
    };
    image.src = url;
  });
  const maxDim = 1400;
  let width = img.naturalWidth || img.width;
  let height = img.naturalHeight || img.height;
  if (width > maxDim || height > maxDim) {
    if (width >= height) {
      height = Math.round((height * maxDim) / width);
      width = maxDim;
    } else {
      width = Math.round((width * maxDim) / height);
      height = maxDim;
    }
  }
  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext('2d');
  ctx.drawImage(img, 0, 0, width, height);

  const toBlob = (type, quality) => new Promise(res => canvas.toBlob(res, type, quality));
  let blob = await toBlob('image/webp', 0.85);
  let ext = 'webp';
  if (!blob || blob.type !== 'image/webp') {
    blob = await toBlob('image/jpeg', 0.85);
    ext = 'jpg';
  }
  if (blob && blob.size > 1.8 * 1024 * 1024) {
    blob = await toBlob('image/' + (ext === 'webp' ? 'webp' : 'jpeg'), 0.7);
  }
  if (!blob) {
    return { blob: file, filename: file.name };
  }
  const baseName = file.name.replace(/\.[^.]+$/, '');
  return { blob, filename: baseName + '.' + ext };
}

async function submitProductCrud(e) {
  e.preventDefault();
  const submitBtn = document.getElementById('crud-submit-btn');
  const originalBtnText = submitBtn ? submitBtn.innerText : 'Simpan Produk';
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.innerText = 'Menyimpan...';
  }
  try {
    const mode = document.getElementById('crud-mode').value;
    const fd = new FormData();
    fd.append('action', mode === 'edit' ? 'update_product' : 'create_product');
    if (mode === 'edit') fd.append('id', document.getElementById('crud-id').value);
    fd.append('kode_produk', document.getElementById('crud-kode').value);
    fd.append('nama_produk', document.getElementById('crud-nama').value);
    fd.append('kategori', document.getElementById('crud-kategori').value);
    fd.append('satuan', document.getElementById('crud-satuan').value);
    fd.append('harga_beli', document.getElementById('crud-harga-beli').value);
    fd.append('harga_jual', document.getElementById('crud-harga-jual').value);
    fd.append('stok', document.getElementById('crud-stok').value);
    fd.append('stok_minimum', document.getElementById('crud-min').value);
    const fileInput = document.getElementById('crud-gambar');
    if (fileInput && fileInput.files[0]) {
      try {
        const optimized = await optimizeImageForUpload(fileInput.files[0]);
        fd.append('gambar_file', optimized.blob, optimized.filename);
      } catch (_) {
        fd.append('gambar_file', fileInput.files[0]);
      }
    }
    const res = await fetch('index.php', {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: fd
    });
    const text = await res.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch (_) {
      throw new Error('Server menolak file (kemungkinan ukuran file melebihi batas server).');
    }
    if (data.success) {
      location.reload();
    } else {
      alert(data.message || 'Gagal menyimpan produk');
    }
  } catch (err) {
    alert(err.message || 'Terjadi kesalahan saat menyimpan produk');
  } finally {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerText = originalBtnText;
    }
  }
}
async function quickRestock(id, delta) {
  const fd = new FormData();
  fd.append('action', 'restock');
  fd.append('id', id);
  fd.append('delta', delta);
  const res = await fetch('index.php', {
    method: 'POST',
    headers: {
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: fd
  });
  const data = await res.json();
  if (data.success) {
    location.reload();
  } else {
    alert(data.message || 'Gagal restock');
  }
}
async function deleteProduct(id, nama) {
  if (!confirm('Hapus produk "' + nama + '"?')) return;
  const fd = new FormData();
  fd.append('action', 'delete_product');
  fd.append('id', id);
  const res = await fetch('index.php', {
    method: 'POST',
    headers: {
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: fd
  });
  const data = await res.json();
  if (data.success) {
    location.reload();
  } else {
    alert(data.message || 'Gagal menghapus produk');
  }
}

function selectPaymentMethod(method) {
  document.getElementById('input-payment-method').value = method;
  document.querySelectorAll('.pay-method-btn').forEach(btn => {
    const active = btn.id === 'pay-' + method;
    btn.className = active ?
      'pay-method-btn py-1.5 px-2 rounded-lg text-xs font-semibold bg-primary-600 text-white shadow-xs' :
      'pay-method-btn py-1.5 px-2 rounded-lg text-xs font-medium bg-white dark:bg-gray-900 text-gray-700 dark:text-gray-300 ring-1 ring-gray-950/10 dark:ring-white/15';
  });
  document.getElementById('cash-input-wrap').style.display = method === 'Tunai' ? '' : 'none';
  updateChangeDisplay();
}

function updateChangeDisplay() {
  const total = parseFloat(document.getElementById('cart-total')?.dataset.raw || 0);
  const cash = parseFloat(document.getElementById('input-cash-received')?.value || 0);
  const change = cash >= total ? (cash - total) : 0;
  const el = document.getElementById('cash-change-display');
  if (el) el.innerText = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0
  }).format(change);
}

function closeReceiptModal() {
  const m = document.getElementById('receipt-modal');
  if (m) {
    m.classList.add('hidden');
    m.classList.remove('flex');
  }
  window.location.href = 'index.php';
}

function toggleMobileSidebar(open) {
  const sidebar = document.getElementById('fi-sidebar');
  const backdrop = document.getElementById('sidebar-backdrop');
  if (!sidebar || !backdrop) return;
  if (open) {
    sidebar.classList.remove('-translate-x-full');
    backdrop.classList.remove('hidden');
  } else {
    sidebar.classList.add('-translate-x-full');
    backdrop.classList.add('hidden');
  }
}

function toggleCartDrawer(open) {
  const drawer = document.getElementById('pos-cart-drawer');
  const backdrop = document.getElementById('cart-drawer-backdrop');
  if (!drawer || !backdrop) return;
  if (open) {
    drawer.classList.remove('translate-y-full');
    backdrop.classList.remove('hidden');
  } else {
    drawer.classList.add('translate-y-full');
    backdrop.classList.add('hidden');
  }
}

function switchView(viewName) {
  const validViews = ['pos', 'inventory', 'akun'];
  const nextView = validViews.includes(viewName) ? viewName : 'pos';
  document.querySelectorAll('.view-panel').forEach(p => p.classList.add('hidden'));
  const target = document.getElementById('view-' + nextView);
  if (target) target.classList.remove('hidden');
  const titles = {
    pos: 'Point of Sale (POS)',
    inventory: 'Monitoring Inventori',
    akun: 'Profil & Pengaturan'
  };
  document.getElementById('topbar-title').innerText = titles[nextView] || 'Point of Sale (POS)';
  document.querySelectorAll('.fi-nav-item').forEach(btn => {
    const active = btn.getAttribute('data-nav') === nextView;
    btn.className = active ?
      'fi-nav-item w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-semibold bg-gray-100 dark:bg-white/5 text-primary-600 dark:text-primary-400' :
      'fi-nav-item w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5';
  });
  document.querySelectorAll('.mobile-nav-item').forEach(btn => {
    const active = btn.getAttribute('data-mobile-nav') === nextView;
    btn.className = active ?
      'mobile-nav-item relative flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 rounded-xl text-[11px] font-semibold text-primary-600 dark:text-primary-400' :
      'mobile-nav-item relative flex flex-col items-center justify-center gap-0.5 py-1.5 px-3 rounded-xl text-[11px] font-medium text-gray-500 dark:text-gray-400';
  });
  const accountBtn = document.getElementById('account-card');
  if (accountBtn) {
    accountBtn.classList.toggle('ring-2', nextView === 'akun');
    accountBtn.classList.toggle('ring-primary-500', nextView === 'akun');
  }
  sessionStorage.setItem('klikmart_active_view', nextView);
  toggleMobileSidebar(false);
  toggleCartDrawer(false);
}

(function restoreView() {
  const params = new URLSearchParams(window.location.search);
  if (params.has('receipt')) {
    sessionStorage.removeItem('klikmart_reopen_cart');
    switchView('pos');
    return;
  }
  const saved = sessionStorage.getItem('klikmart_active_view');
  if (saved && ['pos', 'inventory', 'akun'].includes(saved) && document.getElementById('view-' + saved)) {
    switchView(saved);
  } else {
    switchView('pos');
  }
  if (sessionStorage.getItem('klikmart_reopen_cart') === '1') {
    sessionStorage.removeItem('klikmart_reopen_cart');
    if (window.innerWidth < 1024) {
      toggleCartDrawer(true);
    }
  }
})();

function toggleDarkMode() {
  const isDark = document.documentElement.classList.toggle('dark');
  localStorage.setItem('klikmart_theme', isDark ? 'dark' : 'light');
  localStorage.removeItem('sundara_theme');
}

function filterProduk(q) {
  q = q.toLowerCase().trim();
  document.querySelectorAll('.product-card').forEach(card => {
    const match = card.dataset.nama.includes(q) || card.dataset.kode.includes(q);
    card.classList.toggle('hidden', !match);
  });
}
setInterval(() => {
  const el = document.getElementById('live-time');
  if (el) el.innerText = new Date().toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false
  }) + ' WIB';
}, 1000);
lucide.createIcons();
