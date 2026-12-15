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
  <title>Request penjemputan – SetorIn</title>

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
    .profile-menu > summary::-webkit-details-marker { display: none; }
    .menu-item { display: flex; align-items: center; gap: .75rem; border-radius: .75rem; padding: .625rem .75rem; font-size: 15px; font-weight: 500; color: #1f2937; }
    .menu-item:hover { background: rgba(0, 0, 0, .05); }
    .menu-item.danger { color: #dc2626; }
    :focus-visible { outline: 2px solid #1E7B34; outline-offset: 2px; }
    .nav-link[aria-current="page"] { background: rgba(0, 0, 0, .06); color: #111827; }
    .ios-row select { text-align-last: right; }
  </style>
  <style type="text/tailwindcss">
    @layer components {
      .card { @apply rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5 sm:p-7; }
      .btn-primary { @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-brand px-5 py-3 text-base font-semibold text-white transition hover:bg-brand-dark active:scale-[0.98] active:opacity-90; }
      .nav-link { @apply shrink-0 whitespace-nowrap rounded-full px-3.5 py-1.5 text-[15px] font-medium text-gray-600 transition-colors hover:bg-black/5 hover:text-gray-900; }
      .ios-list { @apply divide-y divide-ios-line overflow-hidden rounded-xl bg-ios-fill; }
      .ios-input { @apply block w-full bg-transparent px-4 py-3.5 text-[17px] text-gray-900 placeholder:text-gray-500 focus:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand/60; }
      .ios-row { @apply flex items-center justify-between gap-4 px-4 py-3 text-[17px] focus-within:bg-white focus-within:ring-2 focus-within:ring-inset focus-within:ring-brand/60; }
      .ios-row > select, .ios-row > input { @apply min-w-0 bg-transparent text-right text-gray-900 focus:outline-none; }
      .chip { @apply inline-flex items-center rounded-full bg-ios-fill px-4 py-2 text-[15px] font-medium text-gray-700 ring-1 ring-inset ring-black/5 transition peer-checked:bg-brand peer-checked:text-white peer-checked:ring-brand peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand; }
    }
  </style>
</head>

<body class="bg-ios-bg font-sans text-gray-900 antialiased">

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
        <a href="katalog-login.php" class="nav-link">Katalog harga</a>
        <a href="penjemputan.php" class="nav-link" aria-current="page">Request penjemputan</a>
      </nav>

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

  <main class="mx-auto max-w-6xl px-4 pb-20 pt-8 sm:px-6">

    <div class="max-w-2xl">
      <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Request penjemputan</h1>
      <p class="mt-2 text-lg text-gray-600">Petugas datang ke rumah Anda. Isi jadwal dan jenis sampahnya.</p>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">

      <!-- ============ FORM ============ -->
      <form action="#" method="post" class="card space-y-7">

        <div>
          <label for="alamat" class="mb-2 block text-[15px] font-semibold">Alamat penjemputan</label>
          <div class="ios-list">
            <textarea id="alamat" name="alamat" rows="2" required class="ios-input resize-none" placeholder="Jalan, RT/RW, kelurahan, patokan rumah" autocomplete="street-address"></textarea>
          </div>
        </div>

        <div>
          <p class="text-[15px] font-semibold" id="jadwal-label">Jadwal</p>
          <div class="ios-list mt-2" role="group" aria-labelledby="jadwal-label">
            <label class="ios-row">
              <span>Tanggal</span>
              <input type="date" name="tanggal" min="<?= date('Y-m-d') ?>" required>
            </label>
            <label class="ios-row">
              <span>Waktu</span>
              <select name="waktu">
                <option value="" disabled selected>Pilih waktu</option>
                <option value="08:00-10:00">Pagi (08.00–10.00)</option>
                <option value="10:00-12:00">Siang (10.00–12.00)</option>
                <option value="13:00-15:00">Siang (13.00–15.00)</option>
                <option value="15:00-17:00">Sore (15.00–17.00)</option>
              </select>
            </label>
          </div>
        </div>

        <fieldset>
          <legend class="text-[15px] font-semibold">Jenis sampah spesifik</legend>
          <p class="mt-1 text-sm text-gray-500">Pilih satu atau beberapa kategori spesifik.</p>
          <div class="mt-3 flex flex-wrap gap-2">
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="plastik-kotor" class="peer sr-only">
              <span class="chip">Plastik Kotor</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="plastik-bersih" class="peer sr-only">
              <span class="chip">Plastik Bersih</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="plastik-olahan" class="peer sr-only">
              <span class="chip">Plastik Olahan</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="kertas" class="peer sr-only">
              <span class="chip">Kertas Bekas</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="kardus" class="peer sr-only">
              <span class="chip">Kardus Cokelat</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="kaleng" class="peer sr-only">
              <span class="chip">Kaleng Minuman</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="logam" class="peer sr-only">
              <span class="chip">Logam &amp; Besi</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="botol-kaca" class="peer sr-only">
              <span class="chip">Botol Kaca</span>
            </label>
            <label class="cursor-pointer">
              <input type="checkbox" name="jenis" value="elektronik" class="peer sr-only">
              <span class="chip">Elektronik Kecil</span>
            </label>
          </div>
        </fieldset>

        <div>
          <p class="text-[15px] font-semibold" id="berat-label">Perkiraan berat</p>
          <div class="ios-list mt-2" role="group" aria-labelledby="berat-label">
            <label class="ios-row">
              <span>Berat</span>
              <select name="berat">
                <option value="" disabled selected>Pilih perkiraan</option>
                <option value="&lt;5 kg">Kurang dari 5 kg</option>
                <option value="5-10 kg">5–10 kg</option>
                <option value="10-25 kg">10–25 kg</option>
                <option value="25-50 kg">25–50 kg</option>
                <option value="&gt;50 kg">Lebih dari 50 kg</option>
              </select>
            </label>
          </div>
          <p class="mt-2 text-sm text-gray-500">Setoran di atas 50 kg memerlukan persetujuan supervisor sebelum saldo cair.</p>
        </div>

        <div>
          <label for="catatan" class="mb-2 block text-[15px] font-semibold">Catatan <span class="font-normal text-gray-500">(opsional)</span></label>
          <div class="ios-list">
            <textarea id="catatan" name="catatan" rows="2" class="ios-input resize-none" placeholder="Misalnya: sampah ada di depan garasi"></textarea>
          </div>
        </div>

        <button type="submit" class="btn-primary w-full">Kirim request</button>
      </form>

      <!-- ============ KOLOM KANAN ============ -->
      <aside class="space-y-6 lg:sticky lg:top-24">

        <section class="card" aria-labelledby="alur-title">
          <h2 id="alur-title" class="text-xl font-bold tracking-tight">Cara kerja</h2>
          <ol class="mt-5 space-y-4">
            <li class="flex gap-3">
              <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand text-sm font-bold text-white">1</span>
              <p class="text-[15px] text-gray-600"><strong class="text-gray-900">Kirim request.</strong> Pilih jadwal dan jenis sampah.</p>
            </li>
            <li class="flex gap-3">
              <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand text-sm font-bold text-white">2</span>
              <p class="text-[15px] text-gray-600"><strong class="text-gray-900">Petugas konfirmasi.</strong> Jadwal final muncul di daftar request.</p>
            </li>
            <li class="flex gap-3">
              <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand text-sm font-bold text-white">3</span>
              <p class="text-[15px] text-gray-600"><strong class="text-gray-900">Timbang dan terima saldo.</strong> Saldo e-wallet bertambah otomatis setelah penimbangan.</p>
            </li>
          </ol>
        </section>

        <section class="card" aria-labelledby="status-title">
          <h2 id="status-title" class="text-xl font-bold tracking-tight">Request saya</h2>
          <ul class="mt-4 divide-y divide-black/5" data-pickup-history><li class="py-4 text-sm text-gray-500">Memuat riwayat penjemputan...</li></ul>
        </section>
      </aside>
    </div>
  </main>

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