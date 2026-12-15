<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
if(!empty($_SESSION['petugas_id'])) { header('Location: petugas.php'); exit; }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login Petugas – SetorIn</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-[#f5f7f5] flex items-center justify-center p-5">
<main class="w-full max-w-md rounded-3xl bg-white p-8 shadow-sm border border-gray-100">
<div class="flex items-center gap-3 mb-8"><div class="w-11 h-11 rounded-2xl bg-green-700 text-white grid place-items-center text-xl">♻</div><div><h1 class="font-bold text-xl">SetorIn</h1><p class="text-sm text-gray-500">Portal petugas penjemputan</p></div></div>
<h2 class="text-2xl font-bold">Masuk sebagai petugas</h2><p class="text-gray-500 text-sm mt-2 mb-6">Gunakan username atau email dan password yang diberikan admin.</p>
<form id="login" class="space-y-4"><label class="block text-sm font-medium">Username / email<input name="identifier" required class="mt-1 w-full rounded-xl border p-3" autocomplete="username"></label><label class="block text-sm font-medium">Password<input name="password" type="password" required class="mt-1 w-full rounded-xl border p-3" autocomplete="current-password"></label><p id="error" class="text-sm text-red-600"></p><button class="w-full rounded-xl bg-green-700 p-3 text-white font-semibold">Masuk</button></form>
<a href="landing.php" class="block text-center text-sm text-gray-500 mt-6">Kembali ke halaman utama</a>
</main><script>
document.getElementById('login').addEventListener('submit',async e=>{e.preventDefault();const f=new FormData(e.currentTarget);const r=await fetch('auth.php?action=petugas_login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({identifier:f.get('identifier'),password:f.get('password')})});const d=await r.json();if(d.success)location.href=d.redirect;else document.getElementById('error').textContent=d.message||'Login gagal.';});
</script></body></html>