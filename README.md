# ♻️ SetorIn — Sistem Informasi Bank Sampah Digital Berbasis Web

**SetorIn** adalah aplikasi web sistem informasi manajemen bank sampah yang mendigitalisasi alur pencatatan setoran sampah, perhitungan saldo tabungan nasabah (*e-wallet*), pencairan saldo, serta koordinasi penjemputan sampah dari rumah warga menuju pos penimbangan.

Proyek ini dikembangkan untuk memenuhi **Tugas Akhir Pemrograman Internet 2026** — Program Studi Teknologi Informasi, Fakultas Teknik, Universitas Udayana.

---

## ✨ Fitur Utama Berdasarkan Peran

### 1. Warga (Nasabah)
* **Katalog Tarif Transparan:** Melihat daftar harga 9 kategori sampah secara *real-time* baik sebelum maupun sesudah login.
* **Dashboard & Analitik Tabungan:** Memantau saldo *e-wallet* aktif, total berat sampah yang telah disetor, grafik batang aktivitas bulanan, serta diagram komposisi kategori sampah.
* **Request Penjemputan Sampah:** Memesan layanan penjemputan sampah ke rumah dengan memilih tanggal, rentang waktu (*slot*), kategori sampah, dan estimasi berat.
* **Tarik Saldo & Riwayat Mutasi:** Mengajukan pencairan saldo tabungan ke rekening bank dan memantau riwayat mutasi kredit/debit secara transparan.

### 2. Admin (Pengelola Bank Sampah)
* **Dashboard Ringkasan Operasional:** Memantau total nasabah aktif, akumulasi berat sampah masuk, perputaran saldo, serta antrean permintaan penjemputan.
* **Manajemen Nasabah & Katalog Tarif:** Mengelola data akun warga serta memperbarui tarif beli per kilogram/liter pada setiap kategori sampah.
* **Penjadwalan Kurir Penjemputan:** Memverifikasi permintaan penjemputan masuk dan menugaskan petugas lapangan aktif.
* **Input Penimbangan Setoran:** Mencatat hasil penimbangan aktual di pos bank sampah yang secara otomatis mengkreditkan saldo dompet warga dan mencatat buku besar mutasi.
* **Manajemen Akun Petugas & Ekspor Laporan:** Membuat kredensial login petugas lapangan (`petugas-akun.php`) serta mengunduh rekap laporan ke format **CSV** dan **PDF**.

### 3. Petugas Penjemputan (Kurir Lapangan)
* **Portal Tugas Khusus:** Halaman login dan dashboard terpisah (`petugas-masuk.php` & `petugas.php`) yang hanya menampilkan daftar penjemputan yang ditugaskan kepada kurir bersangkutan.
* **Pembaruan Status Logistik:** Memperbarui progres penjemputan secara berurutan dari **Dijadwalkan** → **Dijemput** → **Selesai**.

---

## 🛠️ Teknologi & Keamanan Sistem

* **Backend:** PHP 8 (Native dengan ekstensi PDO / PHP Data Objects)
* **Database:** MySQL / MariaDB (InnoDB Engine, 13 Tabel Relasional)
* **Frontend:** HTML5, Tailwind CSS, JavaScript (ES6+ & Fetch API)
* **Keamanan:**
  * *Role-Based Access Control (RBAC)* menggunakan *Session Middleware* (`requireWarga`, `requireAdmin`, `requirePetugas`).
  * Enkripsi kata sandi satu arah menggunakan algoritma *bcrypt* (`password_hash` & `password_verify`).
  * Pencegahan *SQL Injection* menggunakan *Prepared Statements* PDO.
  * *ACID Database Transactions* dengan penguncian baris (`FOR UPDATE`) pada transaksi setoran dan penarikan saldo.

---

## 🚀 Cara Instalasi & Menjalankan Proyek (Lokal)

1. **Persiapan Lingkungan Server:**
   * Pastikan **Laragon** (atau XAMPP) dengan PHP 8.x dan MySQL/MariaDB sudah terinstal dan berjalan.
   * Clone atau ekstrak seluruh file proyek ke direktori web server (misalnya: `C:\laragon\www\Setorin_Final`).

2. **Konfigurasi Basis Data (`db_setorin`):**
   * Buka **SQLyog** atau **phpMyAdmin**, lalu buat database baru bernama `db_setorin`.
   * Jalankan file SQL berikut secara berurutan:
     1. `database.sql` *(membuat struktur 13 tabel utama & data awal kategori sampah)*
     2. `database_migration.sql` *(penyesuaian kolom nasabah)*
     3. `petugas_migration.sql` *(menambahkan kredensial login portal petugas)*
   * Sesuaikan konfigurasi koneksi pada file `koneksi.php` jika username/password MySQL lokal berbeda.

3. **Inisialisasi Akun Admin Pertama:**
   * Buka `http://localhost/Setorin_Final/setup-admin.php` di browser untuk membuat akun admin utama *(halaman ini otomatis terkunci setelah 1 admin terdaftar)*.

---

## 🔗 Akses Portal Pengguna

| Peran Pengguna | URL Akses Lokal | Keterangan |
| :--- | :--- | :--- |
| **Halaman Utama & Warga** | `http://localhost/Setorin_Final/` | Halaman publik, katalog harga, login/daftar warga |
| **Portal Admin (Pengelola)** | `http://localhost/Setorin_Final/masuk.php` | Dashboard pengelola, input setoran, & laporan |
| **Portal Petugas Lapangan** | `http://localhost/Setorin_Final/petugas-masuk.php` | Dashboard jadwal tugas kurir penjemputan |

---

## 👥 Tim Pengembang

* **[Nathasya Michell Agustina]** — `[2505551020]`
* **[I Putu Abi Surya Pratama]** — `[2505551105]`
* **[Nanda Aulia Rahman]** — `[2505551110]`
