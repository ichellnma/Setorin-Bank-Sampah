<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
if (!empty($_SESSION['warga_id'])) { header('Location: index.php'); exit; }
?>
<!doctype html>
<html lang="id" class="motion-safe:scroll-smooth">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>SetorIn – Bank Sampah Digital</title>

    <meta
      name="description"
      content="SetorIn mengubah sampah rumah menjadi saldo e-wallet. Timbang, setor, dan tarik saldo ke rekening bank."
    />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
      rel="stylesheet"
    />

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: "#1E7B34",
              "brand-dark": "#176228",
              ios: {
                bg: "#F5F5F7",
                fill: "#F2F2F7",
                line: "#D8D8DD",
              },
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

      :focus-visible {
        outline: 2px solid #1e7b34;
        outline-offset: 2px;
      }

      .wallpaper :focus-visible {
        outline-color: #fff;
      }

      .nav-link[aria-current="page"] {
        background: rgba(0, 0, 0, 0.06);
        color: #111827;
      }

      .wallpaper {
        background-color: #166534;
        background-image:
          url("images/bg-bank-sampah.jpg"),
          radial-gradient(60% 50% at 20% 15%, #4ade80 0%, transparent 60%),
          radial-gradient(50% 50% at 75% 35%, #2dd4bf 0%, transparent 60%),
          radial-gradient(70% 60% at 50% 100%, #14532d 0%, transparent 70%);
        background-size: cover;
        background-position: center;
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

        .btn-light {
          @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-white px-5 py-3 text-base font-semibold text-brand-dark transition hover:bg-white/90 active:scale-[0.98];
        }

        .btn-glass {
          @apply inline-flex items-center justify-center gap-2 rounded-[14px] bg-white/15 px-5 py-3 text-base font-semibold text-white ring-1 ring-inset ring-white/40 backdrop-blur-md transition hover:bg-white/25 active:scale-[0.98];
        }

        .nav-link {
          @apply shrink-0 whitespace-nowrap rounded-full px-3.5 py-1.5 text-[15px] font-medium text-gray-600 transition-colors hover:bg-black/5 hover:text-gray-900;
        }

        .section-title {
          @apply text-3xl font-bold tracking-tight sm:text-4xl;
        }

        .icon-tile {
          @apply grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#E8F5EC] text-brand;
        }

        .ios-list {
          @apply divide-y divide-ios-line overflow-hidden rounded-xl bg-ios-fill;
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

      <symbol id="i-calc" viewBox="0 0 24 24">
        <rect x="5" y="2" width="14" height="20" rx="2" />
        <path
          d="M8 6h8M8 11h.01M12 11h.01M16 11h.01M8 15h.01M12 15h.01M16 15h.01M8 19h.01M12 19h.01M16 19h.01"
        />
      </symbol>

      <symbol id="i-wallet" viewBox="0 0 24 24">
        <path
          d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5"
        />
        <path d="M16 13h.01" />
      </symbol>

      <symbol id="i-clock" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="9" />
        <path d="M12 7v5l3 2" />
      </symbol>

      <symbol id="i-out" viewBox="0 0 24 24">
        <path d="M7 17 17 7" />
        <path d="M8 7h9v9" />
      </symbol>

      <symbol id="i-truck" viewBox="0 0 24 24">
        <path d="M2 6h12v11H2z" />
        <path d="M14 10h4l4 4v3h-8" />
        <circle cx="6.5" cy="18" r="2" />
        <circle cx="17.5" cy="18" r="2" />
      </symbol>

      <symbol id="i-shield" viewBox="0 0 24 24">
        <path d="M12 3 4 6v6c0 5.5 3 8 8 9 5-1 8-4 8-9V6l-8-3Z" />
        <path d="m9 12 2 2 4-4" />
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

      <symbol id="i-can" viewBox="0 0 24 24">
        <path d="M7 4h10v16a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V4Z" />
        <path d="M7 4a5 2 0 0 1 10 0" />
        <path d="M7 10h10M7 15h10" />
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
          href="landing.php"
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
          <a href="landing.php" class="nav-link" aria-current="page">
            Beranda
          </a>

          <a href="katalog-belum-login.php" class="nav-link"> Katalog harga </a>
        </nav>

        <a href="auth-page.php" class="btn-primary !px-4 !py-2 !text-[15px]">
          Masuk
        </a>
      </div>
    </header>

    <main>
      <!-- ============ HERO ============ -->
      <section class="wallpaper relative isolate overflow-hidden">
        <!-- Overlay -->
        <div
          class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/20 to-black/10"
        ></div>

        <div
          class="relative mx-auto grid max-w-6xl items-center gap-12 px-6 py-20 text-white sm:px-10 md:grid-cols-2 md:py-24 lg:px-14 lg:py-28"
        >
          <div>
            <h1
              class="text-5xl font-bold leading-[1.05] tracking-tight [text-shadow:0_2px_18px_rgba(0,0,0,0.5)] sm:text-6xl lg:text-7xl"
            >
              Pilah.<br />
              Setor.<br />
              Tabung.
            </h1>

            <p
              class="mt-6 max-w-md text-lg leading-relaxed text-white/90 [text-shadow:0_1px_10px_rgba(0,0,0,0.5)]"
            >
              SetorIn mengubah sampah rumah jadi saldo e-wallet. Timbang di bank
              sampah, saldo masuk otomatis, lalu tarik ke rekening bank kapan
              pun Anda mau.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
              <a href="auth-page.php" class="btn-light"> Daftar sekarang </a>

              <a href="katalog-belum-login.php" class="btn-glass"> Lihat katalog harga </a>
            </div>
          </div>

          <!-- Contoh tampilan saldo -->
          <div
            class="mx-auto w-full max-w-sm rounded-3xl bg-white/20 p-6 shadow-2xl ring-1 ring-white/30 backdrop-blur-2xl"
            aria-hidden="true"
          >
            <p class="text-sm text-white/85">Saldo e-wallet</p>

            <p class="mt-1 text-4xl font-bold tracking-tight">Rp 87.100</p>

            <p class="mt-1 text-sm text-white/85">25,6 kg sampah disetor</p>

            <ul class="mt-5 divide-y divide-white/20 text-sm">
              <li class="flex justify-between py-2.5">
                <span>
                  Logam &amp; Besi Bekas
                  <span class="text-white/75">1,5 kg</span>
                </span>

                <span class="font-semibold"> + Rp 12.000 </span>
              </li>

              <li class="flex justify-between py-2.5">
                <span>
                  Plastik Bersih
                  <span class="text-white/75">3,2 kg</span>
                </span>

                <span class="font-semibold"> + Rp 9.600 </span>
              </li>

              <li class="flex justify-between py-2.5">
                <span>
                  Kardus
                  <span class="text-white/75">6,0 kg</span>
                </span>

                <span class="font-semibold"> + Rp 15.000 </span>
              </li>
            </ul>
          </div>
        </div>
      </section>

      <!-- ============ CARA KERJA ============ -->
      <section
        id="cara-kerja"
        class="mx-auto max-w-6xl scroll-mt-24 px-4 py-20 sm:px-6"
      >
        <div class="max-w-2xl">
          <h2 class="section-title">
            Dari sampah ke saldo dalam empat langkah
          </h2>

          <p class="mt-3 text-lg text-gray-600">
            Tanpa buku catatan, tanpa hitung manual.
          </p>
        </div>

        <ol class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <li class="card">
            <span
              class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-bold text-white"
            >
              1
            </span>

            <h3 class="mt-5 text-lg font-semibold">Pilah di rumah</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Pisahkan plastik, kertas dan kardus, serta logam dan kaca.
            </p>
          </li>

          <li class="card">
            <span
              class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-bold text-white"
            >
              2
            </span>

            <h3 class="mt-5 text-lg font-semibold">Setor dan timbang</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Petugas mencari akun Anda lewat NIK atau pindai QR Code, lalu
              menimbang sampah.
            </p>
          </li>

          <li class="card !bg-[#E8F5EC] !ring-brand/20">
            <span
              class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-bold text-white"
            >
              3
            </span>

            <h3 class="mt-5 text-lg font-semibold text-brand-dark">
              Saldo masuk otomatis
            </h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-brand-dark/80">
              Bobot dikalikan tarif, lalu saldo e-wallet Anda bertambah saat itu
              juga.
            </p>
          </li>

          <li class="card">
            <span
              class="grid h-9 w-9 place-items-center rounded-full bg-brand text-sm font-bold text-white"
            >
              4
            </span>

            <h3 class="mt-5 text-lg font-semibold">Tarik ke rekening</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Ajukan pencairan ke rekening bank lokal kapan pun Anda siap.
            </p>
          </li>
        </ol>
      </section>

      <!-- ============ FITUR ============ -->
      <section
        id="fitur"
        class="mx-auto max-w-6xl scroll-mt-24 px-4 pb-20 sm:px-6"
      >
        <div class="max-w-2xl">
          <h2 class="section-title">
            Semua yang Anda perlukan, rapi di satu tempat
          </h2>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <article class="card">
            <span class="icon-tile">
              <svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-calc" />
              </svg>
            </span>

            <h3 class="mt-5 text-lg font-semibold">Kalkulasi otomatis</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Bobot timbangan dikalikan tarif per kategori, tanpa selisih
              hitung.
            </p>
          </article>

          <article class="card">
            <span class="icon-tile">
              <svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-wallet" />
              </svg>
            </span>

            <h3 class="mt-5 text-lg font-semibold">Saldo e-wallet realtime</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Konfirmasi saldo masuk muncul segera setelah penimbangan selesai.
            </p>
          </article>

          <article class="card">
            <span class="icon-tile">
              <svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-clock" />
              </svg>
            </span>

            <h3 class="mt-5 text-lg font-semibold">Riwayat setor transparan</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Tanggal, kategori, bobot, dan nominal kredit tercatat rapi dan
              tidak hilang.
            </p>
          </article>

          <article class="card">
            <span class="icon-tile">
              <svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-out" />
              </svg>
            </span>

            <h3 class="mt-5 text-lg font-semibold">Tarik saldo</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Ajukan pencairan ke rekening bank lokal langsung dari dashboard.
            </p>
          </article>

          <article class="card">
            <span class="icon-tile">
              <svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-truck" />
              </svg>
            </span>

            <h3 class="mt-5 text-lg font-semibold">Request penjemputan</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Sampah terlalu banyak untuk dibawa? Jadwalkan penjemputan ke
              rumah.
            </p>
          </article>

          <article class="card">
            <span class="icon-tile">
              <svg class="ic h-6 w-6" aria-hidden="true">
                <use href="#i-shield" />
              </svg>
            </span>

            <h3 class="mt-5 text-lg font-semibold">Aman dan terisolasi</h3>

            <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">
              Saldo dikelola dalam buku kas terenkripsi, tanpa ketergantungan
              API pihak ketiga.
            </p>
          </article>
        </div>
      </section>

      <!-- ============ HARGA ============ -->
      <section id="harga" class="scroll-mt-24 bg-white py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
          <div class="max-w-2xl">
            <h2 class="section-title">Tarif jelas, tanpa kejutan</h2>

            <p class="mt-3 text-lg text-gray-600">
              Saldo Anda dihitung dari bobot timbangan dikali tarif per
              kilogram.
            </p>
          </div>

          <div class="mt-10 grid gap-4 md:grid-cols-3">
            <article class="rounded-3xl bg-ios-bg p-6 sm:p-7">
              <span class="icon-tile">
                <svg class="ic h-6 w-6" aria-hidden="true">
                  <use href="#i-bottle" />
                </svg>
              </span>

              <h3 class="mt-5 text-lg font-semibold">Plastik Olahan</h3>

              <p class="mt-1 text-[15px] text-gray-600">
                Botol/PET tanpa label &amp; tutup
              </p>

              <p class="mt-6">
                <span class="text-4xl font-bold tracking-tight">
                  Rp 4.500
                </span>
                <span class="text-gray-500"> / kg </span>
              </p>
            </article>

            <article class="rounded-3xl bg-ios-bg p-6 sm:p-7">
              <span class="icon-tile">
                <svg class="ic h-6 w-6" aria-hidden="true">
                  <use href="#i-box" />
                </svg>
              </span>

              <h3 class="mt-5 text-lg font-semibold">Kardus</h3>

              <p class="mt-1 text-[15px] text-gray-600">
                Kardus cokelat terlipat rapi
              </p>

              <p class="mt-6">
                <span class="text-4xl font-bold tracking-tight">
                  Rp 2.500
                </span>
                <span class="text-gray-500"> / kg </span>
              </p>
            </article>

            <article class="rounded-3xl bg-brand p-6 text-white sm:p-7">
              <div class="flex items-start justify-between gap-3">
                <span
                  class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/20 text-white"
                >
                  <svg class="ic h-6 w-6" aria-hidden="true">
                    <use href="#i-can" />
                  </svg>
                </span>

                <span
                  class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-brand-dark"
                >
                  Tarif tertinggi
                </span>
              </div>

              <h3 class="mt-5 text-lg font-semibold">Logam &amp; Besi Bekas</h3>

              <p class="mt-1 text-[15px] text-white/85">
                Besi tua, baja, tembaga, dan seng
              </p>

              <p class="mt-6">
                <span class="text-4xl font-bold tracking-tight">
                  Rp 8.000
                </span>
                <span class="text-white/80"> / kg </span>
              </p>
            </article>
          </div>

          <div
            class="mt-4 flex flex-col gap-4 rounded-3xl bg-ios-bg p-6 sm:flex-row sm:items-center sm:justify-between sm:p-7"
          >
            <div>
              <p class="text-sm text-gray-500">Rumus saldo</p>

              <p class="mt-1 text-lg font-semibold">
                Total saldo tambahan = Σ (Bobot kg × Tarif satuan terpisah)
              </p>

              <p class="mt-1 text-[15px] text-gray-600">
                Contoh: 2,0 kg Plastik Olahan + 5,0 kg Kardus = Rp 21.500
              </p>
            </div>

            <a href="katalog-belum-login.php" class="btn-primary shrink-0">
              Lihat katalog lengkap
            </a>
          </div>
        </div>
      </section>

      <!-- ============ FAQ ============ -->
      <section
        id="faq"
        class="mx-auto max-w-3xl scroll-mt-24 px-4 pb-20 sm:px-6"
      >
        <h2 class="section-title text-center">Pertanyaan umum</h2>

        <div
          class="mt-10 divide-y divide-black/5 overflow-hidden rounded-3xl bg-white ring-1 ring-black/5"
        >
          <details class="group px-6 py-5">
            <summary
              class="flex cursor-pointer list-none items-center justify-between gap-4 text-[17px] font-semibold [&::-webkit-details-marker]:hidden"
            >
              Apakah saldo e-wallet bisa dicairkan?

              <svg
                class="ic h-5 w-5 shrink-0 text-gray-400 transition group-open:rotate-180"
                aria-hidden="true"
              >
                <use href="#i-chevron" />
              </svg>
            </summary>

            <p class="mt-3 leading-relaxed text-gray-600">
              Bisa. Ajukan penarikan dari dashboard, lalu dana dicairkan ke
              rekening bank lokal Anda.
            </p>
          </details>

          <details class="group px-6 py-5">
            <summary
              class="flex cursor-pointer list-none items-center justify-between gap-4 text-[17px] font-semibold [&::-webkit-details-marker]:hidden"
            >
              Sampah apa saja yang diterima?

              <svg
                class="ic h-5 w-5 shrink-0 text-gray-400 transition group-open:rotate-180"
                aria-hidden="true"
              >
                <use href="#i-chevron" />
              </svg>
            </summary>

            <p class="mt-3 leading-relaxed text-gray-600">
              Plastik, kertas dan kardus, kaleng, logam, kaca, serta beberapa
              kategori lain. Daftar lengkapnya ada di katalog harga.
            </p>
          </details>

          <details class="group px-6 py-5">
            <summary
              class="flex cursor-pointer list-none items-center justify-between gap-4 text-[17px] font-semibold [&::-webkit-details-marker]:hidden"
            >
              Bagaimana kalau sampah saya banyak?

              <svg
                class="ic h-5 w-5 shrink-0 text-gray-400 transition group-open:rotate-180"
                aria-hidden="true"
              >
                <use href="#i-chevron" />
              </svg>
            </summary>

            <p class="mt-3 leading-relaxed text-gray-600">
              Gunakan request penjemputan. Setoran di atas 50 kg memerlukan
              persetujuan supervisor sebelum saldo cair.
            </p>
          </details>

          <details class="group px-6 py-5">
            <summary
              class="flex cursor-pointer list-none items-center justify-between gap-4 text-[17px] font-semibold [&::-webkit-details-marker]:hidden"
            >
              Apakah data saya aman?

              <svg
                class="ic h-5 w-5 shrink-0 text-gray-400 transition group-open:rotate-180"
                aria-hidden="true"
              >
                <use href="#i-chevron" />
              </svg>
            </summary>

            <p class="mt-3 leading-relaxed text-gray-600">
              Login memakai sesi terautentikasi dan kata sandi di-hash. Setiap
              transaksi tercatat di audit log berisi ID petugas, ID warga, dan
              waktu.
            </p>
          </details>
        </div>
      </section>

      <!-- ============ CTA ============ -->
      <section class="mx-auto max-w-6xl px-4 pb-20 sm:px-6">
        <div class="wallpaper relative isolate overflow-hidden rounded-[32px]">
          <div
            class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/25 to-black/15"
          ></div>

          <div
            class="relative px-6 py-14 text-center text-white sm:px-10 sm:py-16"
          >
            <h2
              class="mx-auto max-w-xl text-3xl font-bold tracking-tight [text-shadow:0_2px_16px_rgba(0,0,0,0.5)] sm:text-4xl"
            >
              Mulai menabung dari sampah rumah
            </h2>

            <p
              class="mx-auto mt-3 max-w-md text-white/90 [text-shadow:0_1px_10px_rgba(0,0,0,0.5)]"
            >
              Daftar sekali, lalu pantau setoran dan saldo Anda dari mana saja.
            </p>

            <div class="mt-8 flex flex-wrap justify-center gap-3">
              <a href="auth-page.php" class="btn-light"> Daftar sekarang </a>

              <a href="katalog-belum-login.php" class="btn-glass"> Lihat katalog harga </a>
            </div>
          </div>
        </div>
      </section>
    </main>

    <!-- ============ FOOTER ============ -->
    <footer class="border-t border-black/5 bg-white">
      <div
        class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between"
      >
        <div>
          <p
            class="flex items-center gap-2 text-[17px] font-bold tracking-tight"
          >
            <span
              class="grid h-8 w-8 place-items-center rounded-[22%] bg-brand text-white"
            >
              <svg class="ic h-4 w-4" aria-hidden="true">
                <use href="#i-leaf" />
              </svg>
            </span>

            SetorIn
          </p>

          <p class="mt-2 text-sm text-gray-500">
            Sistem informasi manajemen bank sampah berbasis web.
          </p>
        </div>

        <nav
          aria-label="Footer"
          class="flex flex-wrap gap-x-6 gap-y-2 text-[15px] text-gray-600"
        >
          <a href="landing.php" class="hover:text-gray-900"> Beranda </a>

          <a href="katalog-belum-login.php" class="hover:text-gray-900"> Katalog harga </a>

          <a href="auth-page.php" class="hover:text-gray-900"> Masuk </a>
        </nav>
      </div>

      <p
        class="border-t border-black/5 px-4 py-5 text-center text-sm text-gray-500"
      >
        &copy; 2026 SetorIn
      </p>
    </footer>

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