-- Jalankan satu kali pada database db_setorin yang sudah ada.
-- Menambahkan kredensial login untuk akun petugas tanpa menghapus data petugas lama.
ALTER TABLE petugas
  ADD COLUMN username VARCHAR(50) NULL AFTER nama_petugas,
  ADD COLUMN password_hash VARCHAR(255) NULL AFTER username;

ALTER TABLE petugas
  ADD UNIQUE KEY uq_petugas_username (username);
