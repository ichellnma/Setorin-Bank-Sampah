<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
if (!empty($_SESSION['warga_id'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="id" class="h-full overflow-hidden">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk &amp; Daftar – SetorIn</title>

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
            ios: { fill: '#F2F2F7', line: '#D8D8DD' }
          },
          fontFamily: {
            sans: ['-apple-system', 'BlinkMacSystemFont', '"SF Pro Text"', 'Inter', 'system-ui', 'sans-serif']
          }
        }
      }
    }
  </script>

  <style>
    /* Gambar background panel kiri.
       Taruh foto di images/bg-bank-sampah.jpg. Kalau file belum ada, gradasi hijau di bawahnya yang tampil. */
    .wallpaper {
      background-color: #166534;
      background-image:
        url('images/bg-bank-sampah.jpg'),
        radial-gradient(60% 50% at 20% 15%, #4ADE80 0%, transparent 60%),
        radial-gradient(50% 50% at 65% 35%, #2DD4BF 0%, transparent 60%),
        radial-gradient(70% 60% at 50% 100%, #14532D 0%, transparent 70%);
      background-size: cover;
      background-position: center;
    }

    /* Di desktop, lapisan gambar melebar ke kolom form (di bawah form) lalu memudar ke putih.
       Fade berakhir sekitar 1.5rem sebelum tepi kiri form, jadi form tetap berada di area putih.
       - --reach: seberapa jauh gambar masuk ke kolom form (dihitung dari ruang kosong di kiri form,
         jadi otomatis menyesuaikan lebar layar). Ubah 1.5rem untuk mengatur jarak ke form.
       - --fade-start: titik mulai memudar. Makin kecil = blend makin lebar (mis. 45%),
         makin besar = blend makin sempit (mis. 75%). */
    .wallpaper-fade { right: 0; }
    @media (min-width: 1024px) {
      .wallpaper-fade {
        --reach: max(0px, (50vw - 24rem) / 2 - 1.5rem);
        right: calc(var(--reach) * -1);
        --fade-start: 60%;
        --fade-span: calc(100% - var(--fade-start));
        -webkit-mask-image: linear-gradient(to right,
          #000 0%,
          #000 var(--fade-start),
          rgba(0, 0, 0, .84) calc(var(--fade-start) + var(--fade-span) * .25),
          rgba(0, 0, 0, .5) calc(var(--fade-start) + var(--fade-span) * .5),
          rgba(0, 0, 0, .16) calc(var(--fade-start) + var(--fade-span) * .75),
          transparent 100%);
        mask-image: linear-gradient(to right,
          #000 0%,
          #000 var(--fade-start),
          rgba(0, 0, 0, .84) calc(var(--fade-start) + var(--fade-span) * .25),
          rgba(0, 0, 0, .5) calc(var(--fade-start) + var(--fade-span) * .5),
          rgba(0, 0, 0, .16) calc(var(--fade-start) + var(--fade-span) * .75),
          transparent 100%);
      }
    }
  </style>
  <style type="text/tailwindcss">
    @layer components {
      .ios-list {
        @apply divide-y divide-ios-line overflow-hidden rounded-xl bg-ios-fill;
      }
      .ios-input {
        @apply block w-full bg-transparent px-4 py-3.5 text-[17px] text-gray-900 placeholder:text-gray-500 focus:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand/60;
      }
      .ios-btn {
        @apply mt-5 w-full rounded-[14px] bg-brand py-3.5 text-[17px] font-semibold text-white transition active:scale-[0.98] active:opacity-80 focus-visible:outline focus-visible:outline-4 focus-visible:outline-offset-2 focus-visible:outline-brand/40;
      }
    }
  </style>
</head>

<body class="h-full overflow-hidden bg-white font-sans text-gray-900 antialiased">
  <main class="relative grid h-screen h-dvh lg:grid-cols-2">

    <aside class="absolute inset-0 lg:relative">
      <div class="wallpaper wallpaper-fade absolute inset-y-0 left-0">
        <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/15 to-black/10"></div>
      </div>

      <div class="relative hidden h-full flex-col justify-end p-12 text-white lg:flex xl:p-16">
        <p class="max-w-[15rem] text-4xl font-bold leading-[1.1] tracking-tight xl:max-w-md xl:text-5xl [text-shadow:0_2px_16px_rgba(0,0,0,0.5)]">
          Pilah. Setor. Tabung.
        </p>
        <p class="mt-4 max-w-[16rem] text-lg text-white/90 xl:max-w-sm [text-shadow:0_1px_10px_rgba(0,0,0,0.5)]">
          Setiap kilo sampah yang Anda setor menambah saldo tabungan.
        </p>
      </div>
    </aside>

    <section class="relative h-screen h-dvh overflow-y-auto overscroll-contain">
      <div class="flex min-h-full p-5 sm:p-8 lg:p-12">

        <div class="group/auth m-auto w-full max-w-sm rounded-[28px] bg-white/85 p-6 shadow-2xl ring-1 ring-black/5 backdrop-blur-2xl lg:rounded-none lg:bg-transparent lg:p-0 lg:shadow-none lg:ring-0 lg:backdrop-blur-none">

          <div class="mx-auto grid h-14 w-14 place-items-center rounded-[22%] bg-brand text-white shadow-sm" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7">
              <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" />
              <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" />
            </svg>
          </div>

          <div class="relative mt-6 grid grid-cols-2 rounded-[10px] bg-[#7676801F] p-0.5 text-[15px] font-semibold has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand/50">
            <input type="radio" name="mode" id="mode-masuk" class="peer/masuk sr-only" checked>
            <input type="radio" name="mode" id="mode-daftar" class="peer/daftar sr-only">

            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0.5 left-0.5 w-[calc(50%-2px)] rounded-lg bg-white shadow transition-transform duration-200 peer-checked/daftar:translate-x-full"></span>

            <label for="mode-masuk" class="relative z-10 cursor-pointer rounded-lg py-1.5 text-center text-gray-500 transition-colors peer-checked/masuk:text-gray-900">Masuk</label>
            <label for="mode-daftar" class="relative z-10 cursor-pointer rounded-lg py-1.5 text-center text-gray-500 transition-colors peer-checked/daftar:text-gray-900">Daftar</label>
          </div>

          <!-- ============ MASUK ============ -->
          <div class="group-has-[#mode-daftar:checked]/auth:hidden">
            <div class="mt-7 text-center">
              <h1 class="text-[28px] font-bold tracking-tight">Selamat datang kembali</h1>
              <p class="mt-1.5 text-[15px] text-gray-500">Masuk untuk melihat saldo dan setoran Anda.</p>
            </div>

            <form action="#" method="post" class="mt-7">
              <div class="ios-list">
                <input type="text" name="identifier" class="ios-input" placeholder="Email atau no. HP" aria-label="Email atau no. HP" autocomplete="username">
                <input type="password" name="password" class="ios-input" placeholder="Password" aria-label="Password" autocomplete="current-password">
              </div>

              <div class="mt-3 text-right">
                <a href="#" class="text-[15px] font-medium text-brand">Lupa password?</a>
              </div>

              <button type="submit" class="ios-btn">Masuk</button>
            </form>
          </div>

          <!-- ============ DAFTAR ============ -->
          <div class="hidden group-has-[#mode-daftar:checked]/auth:block">
            <div class="mt-7 text-center">
              <h1 class="text-[28px] font-bold tracking-tight">Buat akun baru</h1>
              <p class="mt-1.5 text-[15px] text-gray-500">Mulai menabung dari sampah rumah.</p>
            </div>

            <form action="#" method="post" class="mt-7 space-y-4">
              <div class="ios-list">
                <input type="text" name="nama" class="ios-input" placeholder="Nama lengkap" aria-label="Nama lengkap" autocomplete="name">
                <input type="tel" name="hp" class="ios-input" placeholder="No. HP" aria-label="No. HP" inputmode="tel" autocomplete="tel">
                <input type="email" name="email" class="ios-input" placeholder="Email" aria-label="Email" autocomplete="email">
              </div>

              <div class="ios-list">
                <textarea name="alamat" rows="2" class="ios-input resize-none" placeholder="Alamat (jalan, RT/RW, kelurahan)" aria-label="Alamat" autocomplete="street-address"></textarea>
              </div>

              <div class="ios-list">
                <input type="password" name="password" class="ios-input" placeholder="Password (min. 8 karakter)" aria-label="Password" autocomplete="new-password">
                <input type="password" name="konfirmasi" class="ios-input" placeholder="Konfirmasi password" aria-label="Konfirmasi password" autocomplete="new-password">
              </div>

              <div>
                <button type="submit" class="ios-btn !mt-5">Daftar</button>
                <p class="mt-4 text-center text-[13px] leading-snug text-gray-500">
                  Dengan mendaftar, Anda menyetujui <a href="#" class="font-medium text-brand">syarat dan ketentuan</a> kami.
                </p>
              </div>
            </form>
          </div>

        </div>
      </div>
    </section>
  </main>

  <style>
    #demo-toast { position: fixed; z-index: 100; left: 50%; bottom: 1.25rem; transform: translateX(-50%);
      max-width: calc(100vw - 2rem); padding: .85rem 1rem; border-radius: 14px; background: #173d25;
      color: white; box-shadow: 0 12px 32px #0002; font-size: 14px; text-align: center; }
  </style>
  <div id="demo-toast" role="status" aria-live="polite" hidden></div>
  <script>
    (() => {
      const forms = document.querySelectorAll('form');
      const toast = document.getElementById('demo-toast');
      const show = (m) => { toast.hidden=false; toast.textContent=m; };
      forms.forEach((form,index)=>form.addEventListener('submit',async e=>{
        e.preventDefault(); const fd=new FormData(form); let payload,action;
        if(index===0){action='login';payload={identifier:fd.get('identifier'),password:fd.get('password')};}
        else {action='register';payload={nama:fd.get('nama'),hp:fd.get('hp'),email:fd.get('email'),alamat:fd.get('alamat'),password:fd.get('password')};if(payload.password!==fd.get('konfirmasi')){show('Konfirmasi password tidak sama.');return;}}
        try{const r=await fetch('auth.php?action='+action,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});const d=await r.json();if(!r.ok||!d.success)throw new Error(d.message||'Permintaan gagal.');show(d.message||'Berhasil.');location.href=d.redirect||'index.php';}catch(err){show(err.message);}
      }));
    })();
  </script>

  <script src="integration.js" defer></script>
</body>
</html>