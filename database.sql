/*
SQLyog Professional v13.1.1 (64 bit)
MySQL - 8.0.30 : Database - db_setorin
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`db_setorin` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `db_setorin`;

/*Table structure for table `admin` */

CREATE TABLE `admin` (
  `id_admin` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_admin` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `detail_penjemputan` */

CREATE TABLE `detail_penjemputan` (
  `id_detail_penjemputan` int unsigned NOT NULL AUTO_INCREMENT,
  `id_permintaan` int unsigned NOT NULL,
  `id_kategori` int unsigned NOT NULL,
  `perkiraan_berat_kg` decimal(10,2) DEFAULT NULL,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_detail_penjemputan`),
  UNIQUE KEY `uq_perm_kategori` (`id_permintaan`,`id_kategori`),
  KEY `id_kategori` (`id_kategori`),
  CONSTRAINT `detail_penjemputan_ibfk_1` FOREIGN KEY (`id_permintaan`) REFERENCES `permintaan_penjemputan` (`id_permintaan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `detail_penjemputan_ibfk_2` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_sampah` (`id_kategori`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `detail_penjemputan_chk_1` CHECK (((`perkiraan_berat_kg` is null) or (`perkiraan_berat_kg` >= 0)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `detail_setoran` */

CREATE TABLE `detail_setoran` (
  `id_detail_setoran` int unsigned NOT NULL AUTO_INCREMENT,
  `id_setoran` int unsigned NOT NULL,
  `id_kategori` int unsigned NOT NULL,
  `berat_kg` decimal(10,2) NOT NULL,
  `harga_per_kg` decimal(12,2) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id_detail_setoran`),
  KEY `id_setoran` (`id_setoran`),
  KEY `id_kategori` (`id_kategori`),
  CONSTRAINT `detail_setoran_ibfk_1` FOREIGN KEY (`id_setoran`) REFERENCES `setoran` (`id_setoran`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `detail_setoran_ibfk_2` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_sampah` (`id_kategori`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `detail_setoran_chk_1` CHECK (((`berat_kg` >= 0) and (`harga_per_kg` >= 0) and (`subtotal` >= 0)))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `dompet` */

CREATE TABLE `dompet` (
  `id_dompet` int unsigned NOT NULL AUTO_INCREMENT,
  `id_warga` int unsigned NOT NULL,
  `saldo` decimal(14,2) NOT NULL DEFAULT '0.00',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_dompet`),
  UNIQUE KEY `id_warga` (`id_warga`),
  CONSTRAINT `dompet_ibfk_1` FOREIGN KEY (`id_warga`) REFERENCES `warga` (`id_warga`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `dompet_chk_1` CHECK ((`saldo` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `jadwal_operasional` */

CREATE TABLE `jadwal_operasional` (
  `id_jadwal` int unsigned NOT NULL AUTO_INCREMENT,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jam_buka` time NOT NULL,
  `jam_tutup` time NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('buka','tutup') COLLATE utf8mb4_unicode_ci DEFAULT 'buka',
  PRIMARY KEY (`id_jadwal`),
  CONSTRAINT `jadwal_operasional_chk_1` CHECK ((`jam_tutup` > `jam_buka`))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `kategori_sampah` */

CREATE TABLE `kategori_sampah` (
  `id_kategori` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga_per_kg` decimal(12,2) NOT NULL DEFAULT '0.00',
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kg',
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci DEFAULT 'aktif',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `nama_kategori` (`nama_kategori`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `kategori_sampah_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `kategori_sampah_chk_1` CHECK ((`harga_per_kg` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `mutasi_saldo` */

CREATE TABLE `mutasi_saldo` (
  `id_mutasi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_dompet` int unsigned NOT NULL,
  `tipe` enum('kredit','debit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `sumber` enum('setoran','penarikan','penyesuaian_admin','lainnya') COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_referensi` bigint unsigned DEFAULT NULL,
  `nominal` decimal(14,2) NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mutasi`),
  KEY `idx_mutasi_dompet_tanggal` (`id_dompet`,`created_at`),
  CONSTRAINT `mutasi_saldo_ibfk_1` FOREIGN KEY (`id_dompet`) REFERENCES `dompet` (`id_dompet`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `mutasi_saldo_chk_1` CHECK ((`nominal` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `notifikasi` */

CREATE TABLE `notifikasi` (
  `id_notifikasi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_warga` int unsigned NOT NULL,
  `judul` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pesan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('penjemputan','setoran','saldo','sistem') COLLATE utf8mb4_unicode_ci DEFAULT 'sistem',
  `dibaca` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  KEY `idx_notifikasi_warga` (`id_warga`,`dibaca`,`created_at`),
  CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`id_warga`) REFERENCES `warga` (`id_warga`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `penarikan_saldo` */

CREATE TABLE `penarikan_saldo` (
  `id_penarikan` int unsigned NOT NULL AUTO_INCREMENT,
  `kode_penarikan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_dompet` int unsigned NOT NULL,
  `metode` enum('transfer_bank','e_wallet') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_bank_ewallet` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_pemilik` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_tujuan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal` decimal(14,2) NOT NULL,
  `status` enum('menunggu','diproses','berhasil','ditolak') COLLATE utf8mb4_unicode_ci DEFAULT 'menunggu',
  `catatan_admin` text COLLATE utf8mb4_unicode_ci,
  `diminta_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `diproses_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_penarikan`),
  UNIQUE KEY `kode_penarikan` (`kode_penarikan`),
  KEY `id_dompet` (`id_dompet`),
  KEY `idx_penarikan_status` (`status`),
  CONSTRAINT `penarikan_saldo_ibfk_1` FOREIGN KEY (`id_dompet`) REFERENCES `dompet` (`id_dompet`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `penarikan_saldo_chk_1` CHECK ((`nominal` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `permintaan_penjemputan` */

CREATE TABLE `permintaan_penjemputan` (
  `id_permintaan` int unsigned NOT NULL AUTO_INCREMENT,
  `kode_permintaan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_warga` int unsigned NOT NULL,
  `id_petugas` int unsigned DEFAULT NULL,
  `alamat_penjemputan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_penjemputan` date NOT NULL,
  `rentang_waktu` enum('08:00-10:00','10:00-12:00','13:00-15:00','15:00-17:00') COLLATE utf8mb4_unicode_ci NOT NULL,
  `perkiraan_berat` enum('<5 kg','5-10 kg','10-25 kg','25-50 kg','>50 kg') COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_warga` text COLLATE utf8mb4_unicode_ci,
  `status` enum('menunggu','dikonfirmasi','dijadwalkan','dijemput','selesai','dibatalkan') COLLATE utf8mb4_unicode_ci DEFAULT 'menunggu',
  `catatan_admin` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_permintaan`),
  UNIQUE KEY `kode_permintaan` (`kode_permintaan`),
  KEY `id_warga` (`id_warga`),
  KEY `id_petugas` (`id_petugas`),
  KEY `idx_perm_tanggal` (`tanggal_penjemputan`),
  KEY `idx_perm_status` (`status`),
  CONSTRAINT `permintaan_penjemputan_ibfk_1` FOREIGN KEY (`id_warga`) REFERENCES `warga` (`id_warga`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `permintaan_penjemputan_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `petugas` */

CREATE TABLE `petugas` (
  `id_petugas` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_petugas` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_petugas`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `setoran` */

CREATE TABLE `setoran` (
  `id_setoran` int unsigned NOT NULL AUTO_INCREMENT,
  `kode_setoran` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_warga` int unsigned NOT NULL,
  `id_permintaan` int unsigned DEFAULT NULL,
  `id_petugas` int unsigned DEFAULT NULL,
  `tanggal_setoran` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_berat_kg` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_nilai` decimal(14,2) NOT NULL DEFAULT '0.00',
  `status` enum('ditimbang','diverifikasi','dibatalkan') COLLATE utf8mb4_unicode_ci DEFAULT 'ditimbang',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_setoran`),
  UNIQUE KEY `kode_setoran` (`kode_setoran`),
  KEY `id_warga` (`id_warga`),
  KEY `id_permintaan` (`id_permintaan`),
  KEY `id_petugas` (`id_petugas`),
  KEY `idx_setoran_tanggal` (`tanggal_setoran`),
  CONSTRAINT `setoran_ibfk_1` FOREIGN KEY (`id_warga`) REFERENCES `warga` (`id_warga`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `setoran_ibfk_2` FOREIGN KEY (`id_permintaan`) REFERENCES `permintaan_penjemputan` (`id_permintaan`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `setoran_ibfk_3` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `setoran_chk_1` CHECK (((`total_berat_kg` >= 0) and (`total_nilai` >= 0)))
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Table structure for table `warga` */

CREATE TABLE `warga` (
  `id_warga` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_warga` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelurahan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kecamatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kode_pos` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_warga`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_warga_nama` (`nama_warga`),
  KEY `idx_warga_hp` (`no_hp`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
