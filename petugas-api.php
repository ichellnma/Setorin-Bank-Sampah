<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
requirePetugas();
require_once __DIR__.'/koneksi.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function pOut(array $d,int $s=200): never { http_response_code($s); echo json_encode($d,JSON_UNESCAPED_UNICODE); exit; }
try {
 $pid=(int)$_SESSION['petugas_id'];
 if(($_SERVER['REQUEST_METHOD']??'GET')==='GET') {
  $q=$pdo->prepare("SELECT p.id_permintaan,p.kode_permintaan,p.alamat_penjemputan,p.tanggal_penjemputan,p.rentang_waktu,p.perkiraan_berat,p.catatan_warga,p.status,w.nama_warga,w.no_hp,GROUP_CONCAT(DISTINCT k.nama_kategori ORDER BY k.nama_kategori SEPARATOR ', ') jenis FROM permintaan_penjemputan p JOIN warga w ON w.id_warga=p.id_warga LEFT JOIN detail_penjemputan dp ON dp.id_permintaan=p.id_permintaan LEFT JOIN kategori_sampah k ON k.id_kategori=dp.id_kategori WHERE p.id_petugas=? AND p.status IN ('dijadwalkan','dijemput','selesai') GROUP BY p.id_permintaan ORDER BY p.tanggal_penjemputan DESC,p.rentang_waktu");
  $q->execute([$pid]); pOut(['success'=>true,'items'=>$q->fetchAll(),'name'=>$_SESSION['petugas_name']??'Petugas']);
 }
 $d=json_decode(file_get_contents('php://input')?:'{}',true) ?: [];
 $code=trim((string)($d['code']??'')); $status=(string)($d['status']??'');
 $allowed=['dijemput','selesai'];
 if($code===''||!in_array($status,$allowed,true)) pOut(['success'=>false,'message'=>'Data status tidak valid.'],422);
 $q=$pdo->prepare("SELECT status FROM permintaan_penjemputan WHERE kode_permintaan=? AND id_petugas=? LIMIT 1");
 $q->execute([$code,$pid]); $current=$q->fetchColumn();
 if($current===false) pOut(['success'=>false,'message'=>'Penjemputan tidak ditemukan pada akun petugas ini.'],404);
 if(($status==='dijemput' && $current!=='dijadwalkan') || ($status==='selesai' && $current!=='dijemput')) pOut(['success'=>false,'message'=>'Urutan status tidak sesuai.'],409);
 $q=$pdo->prepare('UPDATE permintaan_penjemputan SET status=? WHERE kode_permintaan=? AND id_petugas=?');
 $q->execute([$status,$code,$pid]);
 pOut(['success'=>true,'message'=>$status==='dijemput'?'Status diperbarui: sedang dijemput.':'Penjemputan ditandai selesai.']);
} catch(Throwable $e) { error_log('Petugas API: '.$e->getMessage()); pOut(['success'=>false,'message'=>'Terjadi kesalahan saat memproses data.'],500); }
