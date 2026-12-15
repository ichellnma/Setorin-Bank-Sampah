<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
requireWarga();
require_once __DIR__.'/koneksi.php';
$profileQuery = $pdo->prepare('SELECT nama_warga,email,no_hp,alamat FROM warga WHERE id_warga=? LIMIT 1');
$profileQuery->execute([(int)$_SESSION['warga_id']]);
$currentUser = $profileQuery->fetch();
if (!$currentUser) { logoutSession(); header('Location: auth-page.php'); exit; }
$userName = (string)$currentUser['nama_warga'];
$userEmail = (string)($currentUser['email'] ?? '');
$userInitials = strtoupper(implode('', array_map(static fn($part) => mb_substr($part, 0, 1), array_slice(preg_split('/\s+/', trim($userName)) ?: [], 0, 2))));
$userNameEsc = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
$userEmailEsc = htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id" class="motion-safe:scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profil &amp; setelan – SetorIn</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: '#1E7B34',
            'brand-dark': '#176228',
            ios: { bg: '#F5F5F7', fill: '#F2F2F7', line: '#D8D8DD' }
          },
          fontFamily: {
            sans: ['-apple-system', 'BlinkMacSystemFont', '"SF Pro Text"', 'Inter', 'system-ui', 'sans-serif']
          }
        }
      }
    }
  </script>

  <style>
    .ic { fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    :focus-visible { outline: 2px solid #1E7B34; outline-offset: 2px; }
    .nav-link[aria-current="page"] { background: rgba(0, 0, 0, .06); color: #111827; }
    .ios-row select { text-align-last: right; }

    /* Menu profil (dropdown) */
    .profile-menu > summary::-webkit-details-marker { display: none; }
    .menu-item { display: flex; align-items: center; gap: .75rem; border-radius: .75rem; padding: .625rem .75rem; font-size: 15px; font-weight: 500; color: #1f2937; }
    .menu-item:hover { background: rgba(0, 0, 0, .05); }
    .menu-item.danger { color: #dc2626; }
  </style>
  <style type="text/tailwindcss">
    @layer components {
      .card { @apply rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5 sm:p-7; }
      .btn-primary { @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-brand px-5 py-3 text-base font-semibold text-white transition hover:bg-brand-dark active:scale-[0.98] active:opacity-90; }
      .btn-danger { @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-red-50 px-5 py-3 text-base font-semibold text-red-700 transition hover:bg-red-100 active:scale-[0.98]; }
      .nav-link { @apply shrink-0 whitespace-nowrap rounded-full px-3.5 py-1.5 text-[15px] font-medium text-gray-600 transition-colors hover:bg-black/5 hover:text-gray-900; }
      .ios-list { @apply divide-y divide-ios-line overflow-hidden rounded-xl bg-ios-fill; }
      .ios-input { @apply block w-full bg-transparent px-4 py-3.5 text-[17px] text-gray-900 placeholder:text-gray-500 focus:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand/60; }
      .ios-row { @apply flex items-center justify-between gap-4 px-4 py-3 text-[17px] focus-within:bg-white focus-within:ring-2 focus-within:ring-inset focus-within:ring-brand/60; }
      .ios-row > select, .ios-row > input { @apply min-w-0 flex-1 bg-transparent text-right text-gray-900 placeholder:text-gray-500 focus:outline-none; }
    }
  </style>
</head>

<body class="bg-ios-bg font-sans text-gray-900 antialiased">

  <!-- Ikon (sprite) -->
  <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
    <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></symbol>
    <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
    <symbol id="i-settings" viewBox="0 0 24 24"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></symbol>
    <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
  </svg>

  <!-- ============ NAVBAR ============ -->
  <header class="sticky top-0 z-30 border-b border-black/5 bg-white/80 backdrop-blur-xl">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3 sm:px-6">
      <a href="index.php" class="flex items-center gap-2.5 text-[17px] font-bold tracking-tight" aria-label="SetorIn, ke beranda">
        <span class="grid h-9 w-9 place-items-center rounded-[22%] bg-brand text-white">
          <svg class="ic h-5 w-5" aria-hidden="true"><use href="#i-leaf"/></svg>
        </span>
        SetorIn
      </a>

      <nav aria-label="Menu utama" class="order-last flex w-full gap-1 overflow-x-auto md:order-none md:w-auto md:overflow-visible">
        <a href="index.php" class="nav-link">Beranda</a>
        <!-- LINK DIBAWAH TAHAN SUDAH DISESUAIKAN KE katalog-login.php -->
        <a href="katalog-login.php" class="nav-link">Katalog harga</a>
        <a href="penjemputan.php" class="nav-link">Request penjemputan</a>
      </nav>

      <!-- Menu profil (dropdown tanpa JS: <details>) -->
      <details class="profile-menu relative">
        <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-full py-0.5 pl-0.5 pr-2 hover:bg-black/5" aria-label="Menu akun <?= $userNameEsc ?>">
          <span class="grid h-9 w-9 place-items-center rounded-full bg-ios-fill text-sm font-semibold text-brand"><?= htmlspecialchars($userInitials, ENT_QUOTES, "UTF-8") ?></span>
          <span class="hidden text-sm leading-tight sm:block">
            <span class="block font-semibold"><?= $userNameEsc ?></span>
            <span class="text-gray-500">Warga</span>
          </span>
          <svg class="ic hidden h-4 w-4 text-gray-400 sm:block" aria-hidden="true"><use href="#i-chevron"/></svg>
        </summary>

        <div class="absolute right-0 top-full z-40 mt-2 w-64 rounded-2xl bg-white/95 p-2 shadow-xl ring-1 ring-black/5 backdrop-blur-xl">
          <div class="px-3 py-2.5">
            <p class="font-semibold"><?= $userNameEsc ?></p>
            <p class="text-sm text-gray-500"><?= $userEmailEsc ?></p>
          </div>
          <div class="my-1 h-px bg-black/5"></div>
          <a href="profil.php#edit-profil" class="menu-item"><svg class="ic h-5 w-5 text-gray-500" aria-hidden="true"><use href="#i-user"/></svg>Edit profil</a>
          <a href="profil.php#setelan" class="menu-item"><svg class="ic h-5 w-5 text-gray-500" aria-hidden="true"><use href="#i-settings"/></svg>Setelan</a>
          <div class="my-1 h-px bg-black/5"></div>
          <a href="auth-page.php" class="menu-item danger" data-logout><svg class="ic h-5 w-5" aria-hidden="true"><use href="#i-logout"/></svg>Keluar</a>
        </div>
      </details>
    </div>
  </header>

  <main class="mx-auto max-w-3xl px-4 pb-20 pt-8 sm:px-6">

    <div>
      <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Akun saya</h1>
      <p class="mt-2 text-lg text-gray-600">Kelola data diri dan pengaturan akun Anda.</p>
    </div>

    <!-- Lompat ke bagian -->
    <nav aria-label="Bagian halaman" class="mt-6 inline-flex rounded-[10px] bg-[#7676801F] p-0.5 text-[15px] font-semibold">
      <a href="#edit-profil" class="rounded-lg bg-white px-5 py-1.5 text-gray-900 shadow">Edit profil</a>
      <a href="#setelan" class="rounded-lg px-5 py-1.5 text-gray-600 hover:text-gray-900">Setelan</a>
    </nav>

    <!-- ============ EDIT PROFIL ============ -->
    <section id="edit-profil" class="card mt-6 scroll-mt-28" aria-labelledby="profil-title">
      <h2 id="profil-title" class="text-xl font-bold tracking-tight">Edit profil</h2>

      <div class="mt-5 flex items-center gap-4">
        <span class="grid h-20 w-20 shrink-0 place-items-center rounded-full bg-ios-fill text-2xl font-semibold text-brand" aria-hidden="true"><?= htmlspecialchars($userInitials, ENT_QUOTES, "UTF-8") ?></span>
        <div>
          <p class="font-semibold"><?= $userNameEsc ?></p>
          <button type="button" class="mt-1 text-[15px] font-semibold text-brand hover:underline">Ganti foto</button>
        </div>
      </div>

      <form action="#" method="post" class="mt-6 space-y-5">
        <div class="ios-list">
          <label class="ios-row">
            <span class="shrink-0">Nama</span>
            <input type="text" name="nama" value="<?= $userNameEsc ?>" autocomplete="name">
          </label>
          <div class="ios-row">
            <span class="shrink-0">NIK</span>
            <span class="text-gray-500">3201 •••• •••• 0042</span>
          </div>
          <label class="ios-row">
            <span class="shrink-0">No. HP</span>
            <input type="tel" name="hp" value="<?= htmlspecialchars((string)$currentUser['no_hp'], ENT_QUOTES, 'UTF-8') ?>" inputmode="tel" autocomplete="tel">
          </label>
          <label class="ios-row">
            <span class="shrink-0">Email</span>
            <input type="email" name="email" value="<?= $userEmailEsc ?>" autocomplete="email">
          </label>
        </div>
        <p class="-mt-2 text-sm text-gray-500">NIK tidak dapat diubah. Hubungi petugas jika ada kesalahan data.</p>

        <div>
          <label for="alamat" class="mb-2 block text-[15px] font-semibold">Alamat</label>
          <div class="ios-list">
            <textarea id="alamat" name="alamat" rows="3" class="ios-input resize-none" autocomplete="street-address"><?= htmlspecialchars((string)$currentUser['alamat'], ENT_QUOTES, 'UTF-8') ?></textarea>
          </div>
        </div>

        <button type="submit" class="btn-primary w-full sm:w-auto">Simpan perubahan</button>
      </form>
    </section>

    <!-- ============ SETELAN ============ -->
    <section id="setelan" class="mt-10 scroll-mt-28" aria-labelledby="setelan-title">
      <h2 id="setelan-title" class="text-2xl font-bold tracking-tight">Setelan</h2>

      <div class="mt-5 space-y-6">

        <!-- Keamanan -->
        <div class="card" aria-labelledby="keamanan-title">
          <h3 id="keamanan-title" class="text-lg font-semibold">Keamanan</h3>
          <p class="mt-1 text-[15px] text-gray-500">Ubah kata sandi akun Anda.</p>

          <form action="#" method="post" class="mt-5 space-y-5">
            <div class="ios-list">
              <input type="password" name="sandi_lama" class="ios-input" placeholder="Kata sandi saat ini" aria-label="Kata sandi saat ini" autocomplete="current-password">
              <input type="password" name="sandi_baru" class="ios-input" placeholder="Kata sandi baru (min. 8 karakter)" aria-label="Kata sandi baru" autocomplete="new-password">
              <input type="password" name="sandi_konfirmasi" class="ios-input" placeholder="Konfirmasi kata sandi baru" aria-label="Konfirmasi kata sandi baru" autocomplete="new-password">
            </div>
            <button type="submit" class="btn-primary w-full sm:w-auto">Perbarui kata sandi</button>
          </form>
        </div>

        <!-- Notifikasi -->
        <div class="card" aria-labelledby="notif-title">
          <h3 id="notif-title" class="text-lg font-semibold">Notifikasi</h3>
          <p class="mt-1 text-[15px] text-gray-500">Pilih kabar apa yang ingin Anda terima.</p>

          <div class="ios-list mt-5" data-preferences>
            <label class="ios-row cursor-pointer">
              <span>Saldo masuk</span>
              <span class="relative inline-block h-[31px] w-[51px] shrink-0">
                <input type="checkbox" name="notif_saldo" class="peer sr-only" checked>
                <span class="absolute inset-0 rounded-full bg-gray-300 transition-colors peer-checked:bg-brand peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand"></span>
                <span class="absolute left-0.5 top-0.5 h-[27px] w-[27px] rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
              </span>
            </label>
            <label class="ios-row cursor-pointer">
              <span>Status penarikan</span>
              <span class="relative inline-block h-[31px] w-[51px] shrink-0">
                <input type="checkbox" name="notif_penarikan" class="peer sr-only" checked>
                <span class="absolute inset-0 rounded-full bg-gray-300 transition-colors peer-checked:bg-brand peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand"></span>
                <span class="absolute left-0.5 top-0.5 h-[27px] w-[27px] rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
              </span>
            </label>
            <label class="ios-row cursor-pointer">
              <span>Status penjemputan</span>
              <span class="relative inline-block h-[31px] w-[51px] shrink-0">
                <input type="checkbox" name="notif_penjemputan" class="peer sr-only" checked>
                <span class="absolute inset-0 rounded-full bg-gray-300 transition-colors peer-checked:bg-brand peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand"></span>
                <span class="absolute left-0.5 top-0.5 h-[27px] w-[27px] rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
              </span>
            </label>
            <label class="ios-row cursor-pointer">
              <span>Info tarif baru</span>
              <span class="relative inline-block h-[31px] w-[51px] shrink-0">
                <input type="checkbox" name="notif_tarif" class="peer sr-only">
                <span class="absolute inset-0 rounded-full bg-gray-300 transition-colors peer-checked:bg-brand peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand"></span>
                <span class="absolute left-0.5 top-0.5 h-[27px] w-[27px] rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
              </span>
            </label>
          </div>
        </div>

        <!-- Rekening penarikan -->
        <div class="card" aria-labelledby="rekening-title">
          <h3 id="rekening-title" class="text-lg font-semibold">Rekening penarikan</h3>
          <p class="mt-1 text-[15px] text-gray-500">Rekening utama yang terisi otomatis saat Anda menarik saldo.</p>

          <form action="#" method="post" class="mt-5 space-y-5" data-bank-form>
            <div class="ios-list">
              <label class="ios-row">
                <span>Bank</span>
                <select name="bank">
                  <option value="" disabled selected>Pilih bank</option>
                  <option>BCA</option>
                  <option>BRI</option>
                  <option>BNI</option>
                  <option>Mandiri</option>
                  <option>BSI</option>
                </select>
              </label>
              <input type="text" name="rekening" class="ios-input" placeholder="Nomor rekening" aria-label="Nomor rekening" inputmode="numeric" autocomplete="off">
            </div>
            <button type="submit" class="btn-primary w-full sm:w-auto">Simpan rekening</button>
          </form>
        </div>

        <!-- Keluar -->
        <a href="auth-page.php" class="btn-danger w-full">
          <svg class="ic h-5 w-5" aria-hidden="true"><use href="#i-logout"/></svg>
          Keluar dari akun
        </a>
      </div>
    </section>
  </main>

  <script>
    (() => {
      const menu = document.querySelector('.profile-menu');
      if (!menu) return;
      document.addEventListener('click', (e) => { if (!menu.contains(e.target)) menu.removeAttribute('open'); });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu.hasAttribute('open')) {
          menu.removeAttribute('open');
          menu.querySelector('summary').focus();
        }
      });
    })();
  </script>

  <style>
    #demo-toast { position: fixed; z-index: 100; left: 50%; bottom: 1.25rem; transform: translateX(-50%);
      max-width: calc(100vw - 2rem); padding: .85rem 1rem; border-radius: 14px; background: #173d25;
      color: white; box-shadow: 0 12px 32px #0002; font-size: 14px; opacity: 0; pointer-events: none;
      transition: opacity .2s ease; text-align: center; }
    #demo-toast.show { opacity: 1; }
  </style>
  <div id="demo-toast" role="status" aria-live="polite">Data sedang diproses.</div>

  <script src="integration.js" defer></script>
</body>
</html>