# SetorIn – versi perbaikan penjemputan & portal petugas

## Isi perbaikan
- Form penjemputan warga kini mengirim nilai jadwal dan estimasi berat yang sesuai dengan ENUM database.
- Request penjemputan tersimpan ke `permintaan_penjemputan` dan kategori terpilih ke `detail_penjemputan`.
- Profil admin di pojok kanan mengambil nama, username/email, dan inisial dari akun admin yang sedang login (bukan data demo).
- Tombol keluar admin benar-benar mengakhiri session.
- Portal petugas khusus: login, dashboard tugas, daftar alamat/kontak/jadwal/jenis sampah, dan pembaruan status `dijadwalkan` → `dijemput` → `selesai`.
- Admin dapat membuat akun petugas dan mengelola kredensial melalui `petugas-akun.php`.

## Instalasi pada database lama
1. Backup folder project dan database `db_setorin`.
2. Extract seluruh isi ZIP ke folder project `Setorin_Final` (replace file lama).
3. Di SQLyog pilih database `db_setorin`.
4. Jalankan **petugas_migration.sql satu kali** untuk menambahkan kolom username dan password petugas.
5. Jangan import `database.sql` dan jangan jalankan ulang migrasi yang sudah pernah berhasil (`database_migration.sql`, `database_addons_migration.sql`).

## Cara pakai
- Warga: `http://localhost:8080/Setorin_Final/`
- Admin: login melalui `masuk.php`, lalu pilih menu profil kanan atas → **Kelola akun petugas**.
- Petugas: `http://localhost:8080/Setorin_Final/petugas-masuk.php`

Admin membuat akun petugas dari halaman **Kelola akun petugas**. Untuk petugas lama, pilih namanya pada dropdown, isi username/email, dan set password bila belum punya akun. Setelah itu petugas dapat login dengan username/email dan password tersebut.

## Alur penjemputan
1. Warga membuka menu Penjemputan, mengisi alamat, tanggal, slot waktu, jenis sampah, dan estimasi berat.
2. Request muncul di admin pada menu Penjemputan.
3. Admin mengatur tanggal/slot dan memilih nama petugas aktif. Status menjadi `dijadwalkan`.
4. Petugas login dan hanya melihat penjemputan yang ditugaskan ke akun tersebut.
5. Petugas klik **Mulai penjemputan**, lalu **Tandai selesai** setelah pekerjaan selesai.

Catatan: status selesai hanya menandai proses penjemputan. Penimbangan dan penambahan saldo tetap dilakukan melalui proses input setoran admin yang sudah ada. Pengujian sintaks PHP telah dilakukan, tetapi transaksi langsung tetap perlu diuji pada Laragon/SQLyog milik pengguna karena database lokal tidak tersedia di lingkungan pembuatan paket.
