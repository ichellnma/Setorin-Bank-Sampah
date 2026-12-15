<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

// Admin yang sudah login langsung diarahkan ke dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id" class="h-full overflow-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk – SetorIn</title>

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
        };
    </script>

    <style>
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

        .wallpaper-fade { right: 0; }

        @media (min-width: 1024px) {
            .wallpaper-fade {
                --reach: max(0px, (50vw - 24rem) / 2 - 1.5rem);
                right: calc(var(--reach) * -1);
                --fade-start: 60%;
                --fade-span: calc(100% - var(--fade-start));
                -webkit-mask-image: linear-gradient(to right,
                    #000 0%, #000 var(--fade-start),
                    rgba(0,0,0,.84) calc(var(--fade-start) + var(--fade-span) * .25),
                    rgba(0,0,0,.5) calc(var(--fade-start) + var(--fade-span) * .5),
                    rgba(0,0,0,.16) calc(var(--fade-start) + var(--fade-span) * .75),
                    transparent 100%);
                mask-image: linear-gradient(to right,
                    #000 0%, #000 var(--fade-start),
                    rgba(0,0,0,.84) calc(var(--fade-start) + var(--fade-span) * .25),
                    rgba(0,0,0,.5) calc(var(--fade-start) + var(--fade-span) * .5),
                    rgba(0,0,0,.16) calc(var(--fade-start) + var(--fade-span) * .75),
                    transparent 100%);
            }
        }

        .ios-list {
            @apply divide-y divide-ios-line overflow-hidden rounded-xl bg-ios-fill;
        }

        .ios-input {
            @apply block w-full bg-transparent px-4 py-3.5 text-[17px] text-gray-900 placeholder:text-gray-500 focus:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand/60;
        }

        .ios-btn {
            @apply mt-5 w-full rounded-[14px] bg-brand py-3.5 text-[17px] font-semibold text-white transition active:scale-[0.98] active:opacity-80 focus-visible:outline focus-visible:outline-4 focus-visible:outline-offset-2 focus-visible:outline-brand/40 disabled:cursor-not-allowed disabled:opacity-60;
        }

        #demo-toast {
            position: fixed;
            z-index: 100;
            left: 50%;
            bottom: 1.25rem;
            transform: translateX(-50%);
            max-width: calc(100vw - 2rem);
            padding: .85rem 1rem;
            border-radius: 14px;
            background: #173d25;
            color: white;
            box-shadow: 0 12px 32px #0002;
            font-size: 14px;
            text-align: center;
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
                @apply mt-5 w-full rounded-[14px] bg-brand py-3.5 text-[17px] font-semibold text-white transition active:scale-[0.98] active:opacity-80 focus-visible:outline focus-visible:outline-4 focus-visible:outline-offset-2 focus-visible:outline-brand/40 disabled:cursor-not-allowed disabled:opacity-60;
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
                <div class="m-auto w-full max-w-sm rounded-[28px] bg-white/90 p-6 shadow-2xl ring-1 ring-black/5 backdrop-blur-2xl lg:rounded-none lg:bg-transparent lg:p-0 lg:shadow-none lg:ring-0 lg:backdrop-blur-none">

                    <div class="mx-auto grid h-14 w-14 place-items-center rounded-[22%] bg-brand text-white shadow-sm" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7">
                            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                        </svg>
                    </div>

                    <div class="mt-7 text-center">
                        <h1 class="text-[28px] font-bold tracking-tight">Selamat datang kembali</h1>
                        <p class="mt-1.5 text-[15px] text-gray-500">Masuk ke akun administrator SetorIn.</p>
                    </div>

                    <form id="login-form" class="mt-7" autocomplete="on">
                        <div class="ios-list">
                            <input
                                type="text"
                                name="identifier"
                                class="ios-input"
                                placeholder="Username atau email"
                                aria-label="Username atau email"
                                autocomplete="username"
                                required
                            >
                            <input
                                type="password"
                                name="password"
                                class="ios-input"
                                placeholder="Password"
                                aria-label="Password"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <button type="submit" class="ios-btn">Masuk</button>
                        <p class="mt-4 text-center text-xs leading-relaxed text-gray-500">
                            Halaman ini khusus administrator. Pendaftaran warga belum tersedia.
                        </p>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <div id="demo-toast" role="status" aria-live="polite" hidden></div>

    <script>
        const form = document.getElementById('login-form');
        const toast = document.getElementById('demo-toast');
        const button = form.querySelector('button[type="submit"]');

        function showMessage(message) {
            toast.hidden = false;
            toast.textContent = message;
        }

        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const identifier = form.elements.identifier.value.trim();
            const password = form.elements.password.value;

            if (!identifier || !password) {
                showMessage('Username/email dan password wajib diisi.');
                return;
            }

            button.disabled = true;
            button.textContent = 'Memeriksa...';

            try {
                const response = await fetch('auth.php?action=admin_login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ identifier, password })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Login gagal.');
                }

                window.location.href = result.redirect || 'admin.php';

            } catch (error) {
                showMessage(error.message || 'Tidak dapat terhubung ke server.');
                button.disabled = false;
                button.textContent = 'Masuk';
            }
        });
    </script>

</body>
</html>
