-- Jalankan sekali pada database db_setorin yang sudah ada.
-- password_hash boleh NULL untuk warga yang dibuat admin sebagai data nasabah saja;
-- akun warga yang mendaftar sendiri akan selalu memiliki hash password.
ALTER TABLE warga MODIFY COLUMN password_hash VARCHAR(255) NULL;
