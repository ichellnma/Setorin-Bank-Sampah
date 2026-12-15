-- Jalankan satu kali pada db_setorin yang sudah ada.
-- Perubahan bersifat tambahan: tidak menghapus atau mengubah data transaksi lama.
CREATE TABLE IF NOT EXISTS preferensi_warga (
  id_warga INT UNSIGNED NOT NULL,
  notif_saldo TINYINT(1) NOT NULL DEFAULT 1,
  notif_penarikan TINYINT(1) NOT NULL DEFAULT 1,
  notif_penjemputan TINYINT(1) NOT NULL DEFAULT 1,
  notif_tarif TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_warga),
  CONSTRAINT fk_preferensi_warga FOREIGN KEY (id_warga) REFERENCES warga(id_warga) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rekening_warga (
  id_rekening INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_warga INT UNSIGNED NOT NULL,
  metode ENUM('transfer_bank','e_wallet') NOT NULL DEFAULT 'transfer_bank',
  nama_bank_ewallet VARCHAR(80) NOT NULL,
  nama_pemilik VARCHAR(120) NOT NULL,
  nomor_tujuan VARCHAR(50) NOT NULL,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_rekening),
  UNIQUE KEY uq_rekening_warga (id_warga),
  CONSTRAINT fk_rekening_warga FOREIGN KEY (id_warga) REFERENCES warga(id_warga) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed tarif bawaan hanya jika tabel kategori_sampah masih kosong.
-- Kategori yang sudah ada tidak diubah atau ditimpa.
INSERT INTO kategori_sampah (nama_kategori,harga_per_kg,deskripsi,satuan,status)
SELECT seed.nama_kategori,seed.harga_per_kg,seed.deskripsi,'kg','aktif'
FROM (
  SELECT 'Plastik Kotor / Utuh' nama_kategori,2000 harga_per_kg,'Botol atau gelas plastik yang masih memiliki label/tutup atau belum dibersihkan.' deskripsi
  UNION ALL SELECT 'Plastik Bersih',3000,'Botol atau kemasan plastik yang sudah dibilas dan dikeringkan.'
  UNION ALL SELECT 'Plastik Olahan (Tanpa Label & Tutup)',4500,'Botol plastik bening/PET yang sudah dilepas label dan tutupnya.'
  UNION ALL SELECT 'Kertas',2000,'Koran, majalah, HVS, buku, dan arsip bekas yang bersih dan kering.'
  UNION ALL SELECT 'Kardus',2500,'Kardus bekas kemasan yang dilipat rapi dan kering.'
  UNION ALL SELECT 'Kaleng Minuman & Makanan',6500,'Kaleng aluminium atau seng bekas minuman dan makanan.'
  UNION ALL SELECT 'Logam & Besi Bekas',8000,'Besi tua, baja, tembaga, seng tebal, dan perabotan logam.'
  UNION ALL SELECT 'Botol Kaca',700,'Botol dan toples kaca yang masih utuh dan tidak pecah.'
  UNION ALL SELECT 'Elektronik Kecil',4500,'Kabel, charger, ponsel rusak, dan komponen elektronik kecil.'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM kategori_sampah);
