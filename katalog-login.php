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
<!doctype html>
<html lang="id" class="motion-safe:scroll-smooth">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Katalog harga sampah – SetorIn</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
      rel="stylesheet"
    />

    <!-- Tailwind Play CDN (v3.4+): cukup untuk tahap desain. -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: "#1E7B34",
              "brand-dark": "#176228",
              ios: { bg: "#F5F5F7", fill: "#F2F2F7", line: "#D8D8DD" },
            },
            fontFamily: {
              sans: [
                "-apple-system",
                "BlinkMacSystemFont",
                '"SF Pro Text"',
                "Inter",
                "system-ui",
                "sans-serif",
              ],
            },
          },
        },
      };
    </script>

    <style>
      .ic {
        fill: none;
        stroke: currentColor;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
      }

      /* Menu profil (dropdown) */
      .profile-menu > summary::-webkit-details-marker {
        display: none;
      }
      .menu-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        border-radius: 0.75rem;
        padding: 0.625rem 0.75rem;
        font-size: 15px;
        font-weight: 500;
        color: #1f2937;
      }
      .menu-item:hover {
        background: rgba(0, 0, 0, 0.05);
      }
      .menu-item.danger {
        color: #dc2626;
      }
      :focus-visible {
        outline: 2px solid #1e7b34;
        outline-offset: 2px;
      }
      .nav-link[aria-current="page"] {
        background: rgba(0, 0, 0, 0.06);
        color: #111827;
      }
    </style>
    <style type="text/tailwindcss">
      @layer components {
        .card {
          @apply rounded-3xl bg-white p-6 shadow-sm ring-1 ring-black/5 sm:p-7;
        }
        .btn-primary {
          @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-brand px-5 py-3 text-base font-semibold text-white transition hover:bg-brand-dark active:scale-[0.98] active:opacity-90;
        }
        .nav-link {
          @apply shrink-0 whitespace-nowrap rounded-full px-3.5 py-1.5 text-[15px] font-medium text-gray-600 transition-colors hover:bg-black/5 hover:text-gray-900;
        }
        .icon-tile {
          @apply grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#E8F5EC] text-brand;
        }
      }
    </style>
  </head>

  <body class="bg-ios-bg font-sans text-gray-900 antialiased">
    <!-- Ikon (sprite) -->
    <svg
      width="0"
      height="0"
      class="absolute"
      aria-hidden="true"
      focusable="false"
    >
      <symbol id="i-leaf" viewBox="0 0 24 24">
        <path
          d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"
        />
        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" />
      </symbol>
      <symbol id="i-user" viewBox="0 0 24 24">
        <circle cx="12" cy="8" r="4" />
        <path d="M4 21a8 8 0 0 1 16 0" />
      </symbol>
      <symbol id="i-settings" viewBox="0 0 24 24">
        <path d="M4 7h10M18 7h2M4 17h2M10 17h10" />
        <circle cx="16" cy="7" r="2" />
        <circle cx="8" cy="17" r="2" />
      </symbol>
      <symbol id="i-logout" viewBox="0 0 24 24">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
        <path d="m16 17 5-5-5-5M21 12H9" />
      </symbol>
      <symbol id="i-chevron" viewBox="0 0 24 24">
        <path d="m6 9 6 6 6-6" />
      </symbol>
      <symbol id="i-bottle" viewBox="0 0 24 24">
        <path
          d="M10 2h4v3l1.5 2.5V20a2 2 0 0 1-2 2h-3a2 2 0 0 1-2-2V7.5L10 5V2Z"
        />
        <path d="M8.5 12h7" />
      </symbol>
      <symbol id="i-box" viewBox="0 0 24 24">
        <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
        <path d="m3 8 9 5 9-5" />
        <path d="M12 13v8" />
      </symbol>
      <symbol id="i-paper" viewBox="0 0 24 24">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
        <polyline points="14 2 14 8 20 8" />
        <line x1="16" y1="13" x2="8" y2="13" />
        <line x1="16" y1="17" x2="8" y2="17" />
        <polyline points="10 9 9 9 8 9" />
      </symbol>
      <symbol id="i-can" viewBox="0 0 24 24">
        <path d="M7 4h10v16a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V4Z" />
        <path d="M7 4a5 2 0 0 1 10 0" />
        <path d="M7 10h10M7 15h10" />
      </symbol>
      <symbol id="i-metal" viewBox="0 0 24 24">
        <path d="M4 6h16M4 12h16M4 18h16" />
      </symbol>
      <symbol id="i-glass" viewBox="0 0 24 24">
        <path
          d="M8 22h8M12 15v7M7 3h10l-.7 6.2A4.3 4.3 0 0 1 12 13a4.3 4.3 0 0 1-4.3-3.8L7 3Z"
        />
      </symbol>
      <symbol id="i-chip" viewBox="0 0 24 24">
        <rect x="6" y="6" width="12" height="12" rx="2" />
        <path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3" />
      </symbol>
      <symbol id="i-truck" viewBox="0 0 24 24">
        <path d="M2 6h12v11H2z" />
        <path d="M14 10h4l4 4v3h-8" />
        <circle cx="6.5" cy="18" r="2" />
        <circle cx="17.5" cy="18" r="2" />
      </symbol>
    </svg>

    <!-- ============ NAVBAR ============ -->
    <header
      class="sticky top-0 z-30 border-b border-black/5 bg-white/80 backdrop-blur-xl"
    >
      <div
        class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3 sm:px-6"
      >
        <a
          href="index.php"
          class="flex items-center gap-2.5 text-[17px] font-bold tracking-tight"
          aria-label="SetorIn, ke beranda"
        >
          <span
            class="grid h-9 w-9 place-items-center rounded-[22%] bg-brand text-white"
          >
            <svg class="ic h-5 w-5" aria-hidden="true">
              <use href="#i-leaf" />
            </svg>
          </span>
          SetorIn
        </a>

        <nav
          aria-label="Menu utama"
          class="order-last flex w-full gap-1 overflow-x-auto md:order-none md:w-auto md:overflow-visible"
        >
          <a href="index.php" class="nav-link">Beranda</a>
          <a href="katalog-login.php" class="nav-link" aria-current="page">Katalog harga</a>
          <a href="penjemputan.php" class="nav-link">Request penjemputan</a>
        </nav>

        <!-- Menu profil (dropdown tanpa JS: <details>) -->
        <details class="profile-menu relative">
          <summary
            class="flex cursor-pointer list-none items-center gap-2.5 rounded-full py-0.5 pl-0.5 pr-2 hover:bg-black/5"
            aria-label="Menu akun <?= $userNameEsc ?>"
          >
            <span
              class="grid h-9 w-9 place-items-center rounded-full bg-ios-fill text-sm font-semibold text-brand"
              ><?= htmlspecialchars($userInitials, ENT_QUOTES, "UTF-8") ?></span
            >
            <span class="hidden text-sm leading-tight sm:block">
              <span class="block font-semibold"><?= $userNameEsc ?></span>
              <span class="text-gray-500">Warga</span>
            </span>
            <svg
              class="ic hidden h-4 w-4 text-gray-400 sm:block"
              aria-hidden="true"
            >
              <use href="#i-chevron" />
            </svg>
          </summary>

          <div
            class="absolute right-0 top-full z-40 mt-2 w-64 rounded-2xl bg-white/95 p-2 shadow-xl ring-1 ring-black/5 backdrop-blur-xl"
          >
            <div class="px-3 py-2.5">
              <p class="font-semibold"><?= $userNameEsc ?></p>
              <p class="text-sm text-gray-500"><?= $userEmailEsc ?></p>
            </div>
            <div class="my-1 h-px bg-black/5"></div>
            <a href="profil.php#edit-profil" class="menu-item"
              ><svg class="ic h-5 w-5 text-gray-500" aria-hidden="true">
                <use href="#i-user" /></svg
              >Edit profil</a
            >
            <a href="profil.php#setelan" class="menu-item"
              ><svg class="ic h-5 w-5 text-gray-500" aria-hidden="true">
                <use href="#i-settings" /></svg
              >Setelan</a
            >
            <div class="my-1 h-px bg-black/5"></div>
            <a href="auth-page.php" class="menu-item danger" data-logout
              ><svg class="ic h-5 w-5" aria-hidden="true">
                <use href="#i-logout" /></svg
              >Keluar</a
            >
          </div>
        </details>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 pb-20 pt-8 sm:px-6">
      <div class="max-w-2xl">
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
          Katalog harga sampah
        </h1>
        <p class="mt-2 text-lg text-gray-600">
          Tarif per kilogram untuk setiap kategori terpisah secara spesifik. Nominal akhir dihitung dari
          hasil timbangan petugas.
        </p>
      </div>

      <!-- ============ DAFTAR HARGA ============ -->
      <section class="mt-8" aria-label="Daftar harga">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-live-catalog>
          <!-- KATEGORI PLASTIK 1: KOTOR / UTUH -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-bottle" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Plastik Kotor / Utuh</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Botol/gelas plastik yang masih ada label, tutup, atau belum dibersihkan.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 2.000</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 10.000</span>
            </p>
          </article>

          <!-- KATEGORI PLASTIK 2: BERSIH -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-bottle" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Plastik Bersih</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Botol/kemasan plastik yang sudah dibilas bersih &amp; dikeringkan.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 3.000</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 15.000</span>
            </p>
          </article>

          <!-- KATEGORI PLASTIK 3: TANPA LABEL & TUTUP -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-bottle" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Plastik Olahan (Tanpa Label &amp; Tutup)</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Botol plastik bening/PET yang sudah dilepas label dan tutupnya.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 4.500</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 22.500</span>
            </p>
          </article>

          <!-- KATEGORI KERTAS -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-paper" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Kertas</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Koran, majalah, kertas HVS, buku, dan arsip bekas yang bersih &amp; kering.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 2.000</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 10.000</span>
            </p>
          </article>

          <!-- KATEGORI KARDUS -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-box" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Kardus</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Kardus cokelat bekas kemasan/box karton yang dilipat rapi &amp; kering.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 2.500</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 12.500</span>
            </p>
          </article>

          <!-- KATEGORI KALENG -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-can" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Kaleng Minuman &amp; Makanan</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Kaleng alumunium atau seng bekas minuman, susu, dan makanan kaleng.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 6.500</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 32.500</span>
            </p>
          </article>

          <!-- KATEGORI LOGAM / BESI -->
          <article class="card">
            <div class="flex items-start justify-between gap-3">
              <span class="icon-tile"
                ><svg class="ic h-6 w-6" aria-hidden="true">
                  <use href="#i-metal" /></svg
              ></span>
              <span
                class="rounded-full bg-[#E8F5EC] px-3 py-1 text-xs font-semibold text-brand-dark"
                >Tarif tertinggi</span
              >
            </div>
            <h2 class="mt-5 text-lg font-semibold">Logam &amp; Besi Bekas</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Besi tua, baja, tembaga, seng tebal, dan perabotan logam bekas.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 8.000</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 40.000</span>
            </p>
          </article>

          <!-- KATEGORI BOTOL KACA -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-glass" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Botol Kaca</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Botol dan toples kaca yang masih utuh &amp; tidak pecah.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 700</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 3.500</span>
            </p>
          </article>

          <!-- KATEGORI ELEKTRONIK KECIL -->
          <article class="card">
            <span class="icon-tile"
              ><svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-chip" /></svg
            ></span>
            <h2 class="mt-5 text-lg font-semibold">Elektronik Kecil</h2>
            <p class="mt-1 text-[15px] leading-relaxed text-gray-600">
              Kabel, charger, HP rusak, dan komponen elektronik kecil bekas.
            </p>
            <p class="mt-5">
              <span class="text-3xl font-bold tracking-tight">Rp 4.500</span>
              <span class="text-gray-500">/ kg</span>
            </p>
            <p class="mt-3 border-t border-black/5 pt-3 text-sm text-gray-500">
              Contoh: 5 kg =
              <span class="font-semibold text-brand">Rp 22.500</span>
            </p>
          </article>

          <!-- AJAKAN KE PENJEMPUTAN -->
          <article
            class="flex flex-col justify-between rounded-3xl bg-brand p-6 text-white sm:p-7 sm:col-span-2 lg:col-span-3"
          >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
              <div>
                <span
                  class="grid h-11 w-11 place-items-center rounded-xl bg-white/20"
                  ><svg class="ic h-6 w-6" aria-hidden="true">
                    <use href="#i-truck" /></svg
                ></span>
                <h2 class="mt-5 text-lg font-semibold">Sampah sudah menumpuk?</h2>
                <p class="mt-1 text-[15px] leading-relaxed text-white/85">
                  Tidak perlu repot membawa sendiri. Petugas kami siap menjemput langsung ke rumah Anda.
                </p>
              </div>
              <a
                href="penjemputan.php"
                class="shrink-0 inline-flex items-center justify-center rounded-[14px] bg-white px-5 py-3 text-base font-semibold text-brand-dark transition hover:bg-white/90 active:scale-[0.98]"
                >Request penjemputan</a
              >
            </div>
          </article>
        </div>
      </section>

      <!-- ============ CARA HITUNG & TIPS ============ -->
      <section class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card" aria-labelledby="hitung-title">
          <h2 id="hitung-title" class="text-xl font-bold tracking-tight">
            Cara hitung saldo
          </h2>
          <p class="mt-2 text-[15px] text-gray-600">
            Total saldo tambahan = Σ (Bobot kg × Tarif satuan terpisah)
          </p>

          <dl class="mt-5 divide-y divide-black/5 text-[15px]">
            <div class="flex items-center justify-between gap-4 py-3">
              <dt>
                2,0 kg Plastik Tanpa Label <span class="text-gray-500">× Rp 4.500</span>
              </dt>
              <dd class="font-semibold">Rp 9.000</dd>
            </div>
            <div class="flex items-center justify-between gap-4 py-3">
              <dt>
                5,0 kg Kardus <span class="text-gray-500">× Rp 2.500</span>
              </dt>
              <dd class="font-semibold">Rp 12.500</dd>
            </div>
            <div class="flex items-center justify-between gap-4 py-3">
              <dt>
                1,0 kg Logam &amp; Besi <span class="text-gray-500">× Rp 8.000</span>
              </dt>
              <dd class="font-semibold">Rp 8.000</dd>
            </div>
          </dl>

          <div
            class="mt-2 flex items-center justify-between rounded-xl bg-[#E8F5EC] px-4 py-3"
          >
            <span class="font-medium text-brand-dark">Saldo bertambah</span>
            <strong class="text-xl text-brand-dark">Rp 29.500</strong>
          </div>
        </div>

        <div class="card" aria-labelledby="tips-title">
          <h2 id="tips-title" class="text-xl font-bold tracking-tight">
            Tips memilah agar bernilai tinggi
          </h2>
          <ul class="mt-5 space-y-4">
            <li class="flex gap-3">
              <span
                class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand"
                aria-hidden="true"
              ></span>
              <p class="text-[15px] text-gray-600">
                <strong class="text-gray-900">Lepas Tutup &amp; Label Botol.</strong>
                Botol plastik yang sudah lepas tutup dan label harganya jauh lebih mahal (Rp 4.500/kg).
              </p>
            </li>
            <li class="flex gap-3">
              <span
                class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand"
                aria-hidden="true"
              ></span>
              <p class="text-[15px] text-gray-600">
                <strong class="text-gray-900">Pisahkan Kertas &amp; Kardus.</strong>
                Kardus dilipat rapi dan jangan dicampur dengan kertas bekas/arsip.
              </p>
            </li>
            <li class="flex gap-3">
              <span
                class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand"
                aria-hidden="true"
              ></span>
              <p class="text-[15px] text-gray-600">
                <strong class="text-gray-900">Pisahkan Kaleng &amp; Logam.</strong>
                Kaleng alumunium minuman ditimbang terpisah dari logam/besi berat.
              </p>
            </li>
          </ul>
        </div>
      </section>
    </main>

    <script>
      // Opsional: tutup menu profil saat klik di luar atau tekan Esc.
      (() => {
        const menu = document.querySelector(".profile-menu");
        if (!menu) return;
        document.addEventListener("click", (e) => {
          if (!menu.contains(e.target)) menu.removeAttribute("open");
        });
        document.addEventListener("keydown", (e) => {
          if (e.key === "Escape" && menu.hasAttribute("open")) {
            menu.removeAttribute("open");
            menu.querySelector("summary").focus();
          }
        });
      })();
    </script>

    

    <style>
      #demo-toast {
        position: fixed;
        z-index: 100;
        left: 50%;
        bottom: 1.25rem;
        transform: translateX(-50%);
        max-width: calc(100vw - 2rem);
        padding: 0.85rem 1rem;
        border-radius: 14px;
        background: #173d25;
        color: white;
        box-shadow: 0 12px 32px #0002;
        font-size: 14px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s ease;
        text-align: center;
      }
      #demo-toast.show {
        opacity: 1;
      }
    </style>
    <div id="demo-toast" role="status" aria-live="polite">
      Data sedang diproses.
    </div>
    
    <script src="integration.js" defer></script>
</body>
</html>