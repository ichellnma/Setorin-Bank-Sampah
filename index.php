<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
if (empty($_SESSION['warga_id'])) { header('Location: landing.php'); exit; }
require_once __DIR__.'/koneksi.php';
$profileQuery = $pdo->prepare('SELECT nama_warga,email FROM warga WHERE id_warga=? LIMIT 1');
$profileQuery->execute([(int)$_SESSION['warga_id']]);
$currentUser = $profileQuery->fetch();
if (!$currentUser) { logoutSession(); header('Location: auth-page.php'); exit; }
$userNameEsc = htmlspecialchars((string)$currentUser['nama_warga'], ENT_QUOTES, 'UTF-8');
$userEmailEsc = htmlspecialchars((string)($currentUser['email'] ?? ''), ENT_QUOTES, 'UTF-8');
$userInitials = strtoupper(implode('', array_map(static fn($part) => mb_substr($part, 0, 1), array_slice(preg_split('/\\s+/', trim((string)$currentUser['nama_warga'])) ?: [], 0, 2))));
?>
<!DOCTYPE html>
<html lang="id" class="motion-safe:scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Beranda – SetorIn</title>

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
    .wallpaper :focus-visible { outline-color: #fff; }
    .nav-link[aria-current="page"] { background: rgba(0, 0, 0, .06); color: #111827; }
    .ios-row select { text-align-last: right; }

    .wallpaper {
      background-color: #166534;
      background-image:
        url('images/bg-bank-sampah.jpg'),
        radial-gradient(60% 50% at 20% 15%, #4ADE80 0%, transparent 60%),
        radial-gradient(50% 50% at 75% 35%, #2DD4BF 0%, transparent 60%),
        radial-gradient(70% 60% at 50% 100%, #14532D 0%, transparent 70%);
      background-size: cover;
      background-position: center;
    }
  </style>
  <style type="text/tailwindcss">
    @layer components {
      .card { @apply rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5 sm:p-7; }
      .btn-primary { @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-brand px-5 py-3 text-base font-semibold text-white transition hover:bg-brand-dark active:scale-[0.98] active:opacity-90; }
      .btn-light { @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-white px-5 py-3 text-base font-semibold text-brand-dark transition hover:bg-white/90 active:scale-[0.98]; }
      .nav-link { @apply shrink-0 whitespace-nowrap rounded-full px-3.5 py-1.5 text-[15px] font-medium text-gray-600 transition-colors hover:bg-black/5 hover:text-gray-900; }
      .icon-tile { @apply grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#E8F5EC] text-brand; }
      .ios-list { @apply divide-y divide-ios-line overflow-hidden rounded-xl bg-ios-fill; }
      .ios-input { @apply block w-full bg-transparent px-4 py-3.5 text-[17px] text-gray-900 placeholder:text-gray-500 focus:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand/60; }
      .ios-row { @apply flex items-center justify-between gap-4 px-4 py-3 text-[17px] focus-within:bg-white focus-within:ring-2 focus-within:ring-inset focus-within:ring-brand/60; }
      .ios-row > select, .ios-row > input { @apply min-w-0 bg-transparent text-right text-gray-900 focus:outline-none; }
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
    <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5"/><path d="M16 13h.01"/></symbol>
    <symbol id="i-truck" viewBox="0 0 24 24"><path d="M2 6h12v11H2z"/><path d="M14 10h4l4 4v3h-8"/><circle cx="6.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/></symbol>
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
        <a href="index.php" class="nav-link" aria-current="page">Beranda</a>
        <a href="katalog-login.php" class="nav-link">Katalog harga</a>
        <a href="penjemputan.php" class="nav-link">Request penjemputan</a>
      </nav>

      <details class="profile-menu relative">
        <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-full py-0.5 pl-0.5 pr-2 hover:bg-black/5" aria-label="Menu akun">
          <span class="grid h-9 w-9 place-items-center rounded-full bg-ios-fill text-sm font-semibold text-brand" data-u="ini"></span>
          <span class="hidden text-sm leading-tight sm:block">
            <span class="block font-semibold" data-u="name"></span>
            <span class="text-gray-500" data-u="roleLabel"></span>
          </span>
          <svg class="ic hidden h-4 w-4 text-gray-400 sm:block" aria-hidden="true"><use href="#i-chevron"/></svg>
        </summary>

        <div class="absolute right-0 top-full z-40 mt-2 w-64 rounded-2xl bg-white/95 p-2 shadow-xl ring-1 ring-black/5 backdrop-blur-xl">
          <div class="px-3 py-2.5">
            <p class="font-semibold" data-u="name"></p>
            <p class="text-sm text-gray-500" data-u="email"></p>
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

  <main id="app" class="mx-auto max-w-6xl px-4 pb-20 pt-8 sm:px-6">
    <div id="v-warga" hidden>
      <div>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Halo, <span data-u="first"></span></h1>
        <p class="mt-1 text-gray-500" data-today></p>
      </div>

      <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">

        <!-- ============ KOLOM KIRI ============ -->
        <div class="space-y-6">

          <!-- Kartu saldo e-wallet -->
          <section aria-labelledby="saldo-title" class="wallpaper relative isolate overflow-hidden rounded-[28px] text-white">
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/15 to-black/10"></div>
            <div class="relative p-6 sm:p-8">
              <div class="flex items-start justify-between gap-4">
                <div>
                  <h2 id="saldo-title" class="text-[15px] font-medium text-white/85">Saldo e-wallet</h2>
                  <p class="mt-1 text-5xl font-bold tracking-tight [text-shadow:0_2px_16px_rgba(0,0,0,0.45)]"><span id="saldo-balance">Rp 0</span></p>
                </div>
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/20 ring-1 ring-white/30 backdrop-blur-md" aria-hidden="true">
                  <svg class="ic h-6 w-6"><use href="#i-wallet"/></svg>
                </span>
              </div>

              <div class="mt-10 flex flex-wrap items-end justify-between gap-4">
                <dl class="flex gap-8 text-sm">
                  <div>
                    <dt class="text-white/80">Total disetor</dt>
                    <dd id="total-berat" class="mt-0.5 text-lg font-semibold">0 kg</dd>
                  </div>
                  <div>
                    <dt class="text-white/80">Sejak</dt>
                    <dd id="since-date" class="mt-0.5 text-lg font-semibold">—</dd>
                  </div>
                </dl>
                <a href="#tarik-saldo" class="btn-light">Tarik saldo</a>
              </div>
            </div>
          </section>

          <!-- Ringkasan bulan ini -->
          <section aria-label="Ringkasan bulan ini">
            <dl class="grid gap-3 sm:grid-cols-3">
              <div class="card !p-5">
                <dt class="text-sm text-gray-500">Setoran bulan ini</dt>
                <dd id="monthly-count" class="mt-1 text-2xl font-bold tracking-tight">0 kali</dd>
              </div>
              <div class="card !p-5">
                <dt class="text-sm text-gray-500">Berat bulan ini</dt>
                <dd id="monthly-weight" class="mt-1 text-2xl font-bold tracking-tight">0 kg</dd>
              </div>
              <div class="card !p-5">
                <dt class="text-sm text-gray-500">Kredit bulan ini</dt>
                <dd id="monthly-credit" class="mt-1 text-2xl font-bold tracking-tight text-brand">Rp 0</dd>
              </div>
            </dl>
          </section>

          <div id="warga-extra" class="space-y-6"></div>

          <!-- Riwayat setor -->
          <section class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-black/5" aria-labelledby="riwayat-title">
            <div class="flex items-center justify-between gap-4 px-5 pt-6 sm:px-7">
              <h2 id="riwayat-title" class="text-xl font-bold tracking-tight">Riwayat setor</h2>
              <span class="text-sm text-gray-500"><span id="deposit-count">0 setoran</span></span>
            </div>

            <div class="mt-4 overflow-x-auto">
              <table class="w-full text-left text-[15px]">
                <caption class="sr-only">Riwayat setoran sampah</caption>
                <thead class="bg-ios-bg/70 text-sm text-gray-500">
                  <tr class="border-y border-black/5">
                    <th scope="col" class="px-5 py-3 font-medium sm:px-7">Tanggal</th>
                    <th scope="col" class="px-2 py-3 font-medium">Kategori</th>
                    <th scope="col" class="px-2 py-3 text-right font-medium">Bobot</th>
                    <th scope="col" class="hidden px-2 py-3 text-right font-medium sm:table-cell">Tarif</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium sm:px-7">Kredit</th>
                  </tr>
                </thead>
                <tbody id="deposit-rows" class="divide-y divide-black/5"><tr><td colspan="5" class="px-5 py-6 text-center text-gray-400">Memuat riwayat setoran...</td></tr>
                </tbody>
              </table>
            </div>
          </section>
        </div>

        <!-- ============ KOLOM KANAN ============ -->
        <aside class="space-y-6 lg:sticky lg:top-24">

          <!-- Formulir tarik saldo -->
          <section id="tarik-saldo" class="card scroll-mt-28" aria-labelledby="tarik-title">
            <h2 id="tarik-title" class="text-xl font-bold tracking-tight">Tarik saldo</h2>
            <p class="mt-1 text-[15px] text-gray-500">Saldo tersedia <span id="withdraw-balance">Rp 0</span></p>

            <form action="#" method="post" class="mt-5 space-y-4">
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
                <input type="text" name="rekening_konfirmasi" class="ios-input" placeholder="Konfirmasi nomor rekening" aria-label="Konfirmasi nomor rekening" inputmode="numeric" autocomplete="off">
              </div>

              <div class="ios-list">
                <label class="ios-row">
                  <span>Nominal (Rp)</span>
                  <input type="number" name="nominal" min="1" placeholder="0">
                </label>
              </div>

              <button type="submit" class="btn-primary w-full">Ajukan penarikan</button>
            </form>
          </section>

          <!-- Ajakan ke penjemputan -->
          <section class="card flex items-start gap-4">
            <span class="icon-tile"><svg class="ic h-6 w-6" aria-hidden="true"><use href="#i-truck"/></svg></span>
            <div>
              <h2 class="font-semibold">Sampah menumpuk?</h2>
              <p class="mt-1 text-[15px] text-gray-600">Jadwalkan penjemputan ke rumah Anda.</p>
              <a href="penjemputan.php" class="mt-3 inline-block text-[15px] font-semibold text-brand hover:underline">Request penjemputan</a>
            </div>
          </section>
        </aside>
      </div>
    </div>
    <div id="v-petugas" hidden></div>
    <div id="v-admin" hidden></div>
  </main>

  <!-- ============ FOOTER ============ -->
  <footer class="border-t border-black/5 bg-white">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between">
      <div>
        <p class="flex items-center gap-2 text-[17px] font-bold tracking-tight">
          <span class="grid h-8 w-8 place-items-center rounded-[22%] bg-brand text-white">
            <svg class="ic h-4 w-4" aria-hidden="true"><use href="#i-leaf"/></svg>
          </span>
          SetorIn
        </p>
        <p class="mt-2 text-sm text-gray-500">Sistem informasi manajemen bank sampah berbasis web.</p>
      </div>

      <nav aria-label="Footer" class="flex flex-wrap gap-x-6 gap-y-2 text-[15px] text-gray-600">
        <a href="index.php" class="hover:text-gray-900">Beranda</a>
        <a href="katalog-login.php" class="hover:text-gray-900">Katalog harga</a>
        <a href="penjemputan.php" class="hover:text-gray-900">Request penjemputan</a>
      </nav>
    </div>

    <p class="border-t border-black/5 px-4 py-5 text-center text-sm text-gray-500">&copy; 2026 SetorIn</p>
  </footer>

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

  <script>
  (() => {
    const $ = (selector, root=document) => root.querySelector(selector);
    const money = n => new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(n)||0);
    const num = n => new Intl.NumberFormat('id-ID',{maximumFractionDigits:2}).format(Number(n)||0);
    const esc = v => String(v ?? '').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const date = v => v ? new Date(String(v).replace(' ','T')).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '—';
    const status = v => ({menunggu:'Menunggu',dikonfirmasi:'Dikonfirmasi',dijadwalkan:'Dijadwalkan',dijemput:'Dijemput',selesai:'Selesai',dibatalkan:'Dibatalkan'}[v] || v || '—');
    const toast = msg => { const el=$('#demo-toast'); if(el){el.textContent=msg;el.classList.add('show');setTimeout(()=>el.classList.remove('show'),3000);} };
    const fmtDateTime = v => v ? new Date(String(v).replace(' ','T')).toLocaleString('id-ID',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}) : '—';

    fetch('api.php?action=dashboard',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}'})
      .then(async r=>{const d=await r.json();if(!r.ok||!d.success)throw new Error(d.message||'Gagal memuat dashboard');return d;})
      .then(d=>{
        // Tampilkan dashboard warga setelah data berhasil diterima dari API.
        const wargaView = $('#v-warga');
        if (wargaView) wargaView.hidden = false;

        const p=d.profile||{}, m=d.monthly||{}, life=d.lifetime||{}, deposits=d.deposits||[], pickups=d.pickups||[], withdrawals=d.withdrawals||[];
        const name=p.nama_warga||'Warga';
        document.title='Beranda – SetorIn';
        document.querySelectorAll('[data-u="name"]').forEach(x=>x.textContent=name);
        document.querySelectorAll('[data-u="email"]').forEach(x=>x.textContent=p.email||'');
        document.querySelectorAll('[data-u="ini"]').forEach(x=>x.textContent=name.split(/\s+/).slice(0,2).map(x=>x[0]||'').join('').toUpperCase());
        document.querySelectorAll('[data-u="first"]').forEach(x=>x.textContent=name.split(/\s+/)[0]);
        document.querySelectorAll('[data-today]').forEach(x=>x.textContent=new Intl.DateTimeFormat('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'}).format(new Date()));
        const summary = [
          ['#saldo-balance',money(p.saldo)],['#withdraw-balance',money(p.saldo)],
          ['#total-berat',num(life.berat)+' kg'],['#since-date',life.sejak?date(life.sejak):'—'],
          ['#monthly-count',num(m.jumlah)+' kali'],['#monthly-weight',num(m.berat)+' kg'],['#monthly-credit',money(m.kredit)]
        ];
        summary.forEach(([sel,val])=>{const el=$(sel);if(el)el.textContent=val;});
        const rows=$('#deposit-rows');
        if(rows) rows.innerHTML=deposits.length?deposits.map(x=>`<tr>
          <td class="whitespace-nowrap px-5 py-3.5 sm:px-7">${esc(date(x.tanggal_setoran))}</td>
          <td class="px-2 py-3.5">${esc(x.nama_kategori||'—')}</td>
          <td class="whitespace-nowrap px-2 py-3.5 text-right">${num(x.berat_kg)} kg</td>
          <td class="hidden whitespace-nowrap px-2 py-3.5 text-right text-gray-500 sm:table-cell">${money(x.harga_per_kg)}</td>
          <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold text-brand sm:px-7">+ ${money(x.subtotal)}</td></tr>`).join(''):'<tr><td colspan="5" class="px-5 py-6 text-center text-gray-400">Belum ada setoran.</td></tr>';
        const count=$('#deposit-count');if(count)count.textContent=`${deposits.length} setoran terakhir`;
        const categories={}; deposits.forEach(x=>{const k=x.nama_kategori||'Lainnya';categories[k]=(categories[k]||0)+Number(x.berat_kg||0);});
        const pickupCounts={Menunggu:0,Dijadwalkan:0,Selesai:0};
        pickups.forEach(x=>{const st=status(x.status);if(st==='Menunggu')pickupCounts.Menunggu++;else if(st==='Dijadwalkan'||st==='Dikonfirmasi')pickupCounts.Dijadwalkan++;else if(st==='Selesai')pickupCounts.Selesai++;});
        const extra=$('#warga-extra');
        if(extra){
          const catRows=Object.entries(categories).map(([k,v])=>`<li class="flex items-center justify-between gap-3 py-2.5"><span class="text-sm font-medium">${esc(k)}</span><span class="text-sm text-gray-600">${num(v)} kg</span></li>`).join('') || '<li class="py-3 text-sm text-gray-400">Belum ada kategori setoran.</li>';
          const pickupRows=pickups.map(x=>`<li class="flex flex-wrap items-center justify-between gap-3 py-3"><div><p class="font-medium">${esc(date(x.tanggal_penjemputan))} · ${esc(x.rentang_waktu||'')}</p><p class="text-sm text-gray-500">${esc(x.jenis||'Jenis belum dirinci')} · ${esc(x.perkiraan_berat||'')}</p><p class="text-xs text-gray-400">${esc(x.kode_permintaan)}</p></div><span class="rounded-full bg-ios-fill px-3 py-1 text-xs font-semibold">${esc(status(x.status))}</span></li>`).join('') || '<li class="py-4 text-sm text-gray-400">Belum ada permintaan penjemputan.</li>';
          extra.innerHTML=`<section class="grid gap-3 sm:grid-cols-2">
            <div class="card"><h2 class="font-semibold">Berat setoran</h2><p class="text-sm text-gray-500">Berdasarkan rincian transaksi</p><div class="relative mt-4 h-48"><canvas id="c-w1" aria-label="Grafik berat setoran"></canvas></div></div>
            <div class="card"><h2 class="font-semibold">Komposisi sampah</h2><p class="text-sm text-gray-500">Total berat berdasarkan kategori</p><div class="relative mt-4 h-48"><canvas id="c-w2" aria-label="Grafik kategori sampah"></canvas></div></div>
          </section>
          <section class="grid gap-3 sm:grid-cols-3">
            <div class="card !p-5"><p class="text-sm text-gray-500">Menunggu</p><p class="mt-1 text-2xl font-bold">${pickupCounts.Menunggu}</p></div>
            <div class="card !p-5"><p class="text-sm text-gray-500">Dijadwalkan</p><p class="mt-1 text-2xl font-bold">${pickupCounts.Dijadwalkan}</p></div>
            <div class="card !p-5"><p class="text-sm text-gray-500">Selesai</p><p class="mt-1 text-2xl font-bold">${pickupCounts.Selesai}</p></div>
          </section>
          <section class="card"><h2 class="text-xl font-bold tracking-tight">Ringkasan jenis sampah</h2><ul class="mt-3 divide-y divide-black/5">${catRows}</ul></section>
          <section class="card"><div class="flex items-center justify-between gap-3"><h2 class="text-xl font-bold tracking-tight">Penjemputan saya</h2><a href="penjemputan.php" class="text-sm font-semibold text-brand">Request baru</a></div><ul class="mt-3 divide-y divide-black/5">${pickupRows}</ul></section>
          <section class="card"><h2 class="text-xl font-bold tracking-tight">Riwayat penarikan</h2>${withdrawals.length?`<ul class="mt-3 divide-y divide-black/5">${withdrawals.map(x=>`<li class="flex items-center justify-between gap-3 py-3"><div><p class="font-medium">${esc(x.nama_bank_ewallet)} · ${esc(x.kode_penarikan)}</p><p class="text-sm text-gray-500">${esc(fmtDateTime(x.diminta_at))} · ${esc(x.status)}</p></div><strong>${money(x.nominal)}</strong></li>`).join('')}</ul>`:'<p class="mt-2 text-sm text-gray-500">Belum ada pengajuan penarikan.</p>'}</section>`;
        }
        const drawCharts=()=>{
          if(!window.Chart)return;
          const ordered=[...deposits].reverse(), dates=ordered.map(x=>date(x.tanggal_setoran));
          const weights=ordered.map(x=>Number(x.berat_kg||0)), cats=Object.keys(categories), vals=Object.values(categories);
          const addChart=(id,type,labels,data,label)=>{const el=$('#'+id);if(!el)return;new Chart(el,{type,data:{labels,datasets:[{label,data,backgroundColor:type==='doughnut'?['#1E7B34','#34D399','#86EFAC','#F2B84B','#F59E0B']: '#1E7B34',borderColor:'#1E7B34',fill:false,tension:.3}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:type==='doughnut',position:'bottom'}}}});};
          addChart('c-w1','bar',dates,weights,'Berat (kg)');
          addChart('c-w2','doughnut',cats,vals,'Berat (kg)');
        };
        if(window.Chart) drawCharts();
        else {const script=document.createElement('script');script.src='https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';script.onload=drawCharts;script.onerror=()=>{};document.head.append(script);}
      })
      .catch(err=>toast(err.message));
  })();
  </script>

  <style>
    #demo-toast { position: fixed; z-index: 100; left: 50%; bottom: 1.25rem; transform: translateX(-50%);
      max-width: calc(100vw - 2rem); padding: .85rem 1rem; border-radius: 14px; background: #173d25;
      color: white; box-shadow: 0 12px 32px #0002; font-size: 14px; opacity: 0; pointer-events: none;
      transition: opacity .2s ease; text-align: center; }
    #demo-toast.show { opacity: 1; }
  </style>
  <div id="demo-toast" role="status" aria-live="polite">Memproses data...</div>

  <script src="integration.js" defer></script>
</body>
</html>