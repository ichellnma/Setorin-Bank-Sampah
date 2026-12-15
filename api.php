<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
require_once __DIR__.'/koneksi.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
function out(array $d,int $s=200):never{http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE);exit;}
function body():array{$d=json_decode(file_get_contents('php://input')?:'{}',true);return is_array($d)?$d:$_POST;}
$action=$_GET['action']??''; $d=body();
try {
 if($action==='catalog'){$q=$pdo->query("SELECT id_kategori,nama_kategori,harga_per_kg,deskripsi,satuan FROM kategori_sampah WHERE status='aktif' ORDER BY nama_kategori");out(['success'=>true,'categories'=>$q->fetchAll()]);}
 requireWarga(); $wid=(int)$_SESSION['warga_id'];
 if($action==='dashboard'){
  // Pastikan setiap warga mempunyai dompet, termasuk akun lama.
  $pdo->prepare('INSERT IGNORE INTO dompet(id_warga,saldo) VALUES(?,0)')->execute([$wid]);
  $q=$pdo->prepare('SELECT w.id_warga,w.nama_warga,w.email,w.no_hp,w.alamat,COALESCE(d.saldo,0) saldo FROM warga w LEFT JOIN dompet d ON d.id_warga=w.id_warga WHERE w.id_warga=?');
  $q->execute([$wid]); $profile=$q->fetch();
  if(!$profile) out(['success'=>false,'message'=>'Data akun tidak ditemukan. Silakan login ulang.'],404);

  $q=$pdo->prepare("SELECT s.id_setoran,s.kode_setoran,s.tanggal_setoran,s.total_berat_kg,s.total_nilai,s.status,ds.berat_kg,ds.harga_per_kg,ds.subtotal,k.nama_kategori FROM setoran s LEFT JOIN detail_setoran ds ON ds.id_setoran=s.id_setoran LEFT JOIN kategori_sampah k ON k.id_kategori=ds.id_kategori WHERE s.id_warga=? AND s.status<>'dibatalkan' ORDER BY s.tanggal_setoran DESC,s.id_setoran DESC LIMIT 60");
  $q->execute([$wid]); $deposits=$q->fetchAll();

  $q=$pdo->prepare("SELECT p.id_permintaan,p.kode_permintaan,p.alamat_penjemputan,p.tanggal_penjemputan,p.rentang_waktu,p.perkiraan_berat,p.status,p.created_at,GROUP_CONCAT(DISTINCT k.nama_kategori ORDER BY k.nama_kategori SEPARATOR ', ') jenis FROM permintaan_penjemputan p LEFT JOIN detail_penjemputan dp ON dp.id_permintaan=p.id_permintaan LEFT JOIN kategori_sampah k ON k.id_kategori=dp.id_kategori WHERE p.id_warga=? GROUP BY p.id_permintaan ORDER BY p.created_at DESC LIMIT 20");
  $q->execute([$wid]); $pickups=$q->fetchAll();

  $q=$pdo->prepare("SELECT COUNT(*) jumlah,COALESCE(SUM(total_berat_kg),0) berat,COALESCE(SUM(total_nilai),0) kredit FROM setoran WHERE id_warga=? AND status<>'dibatalkan' AND YEAR(tanggal_setoran)=YEAR(CURDATE()) AND MONTH(tanggal_setoran)=MONTH(CURDATE())");
  $q->execute([$wid]); $monthly=$q->fetch();

  $q=$pdo->prepare("SELECT COALESCE(SUM(total_berat_kg),0) berat,MIN(tanggal_setoran) sejak,COUNT(*) jumlah FROM setoran WHERE id_warga=? AND status<>'dibatalkan'");
  $q->execute([$wid]); $lifetime=$q->fetch();

  $q=$pdo->prepare("SELECT kode_penarikan,metode,nama_bank_ewallet,nominal,status,diminta_at FROM penarikan_saldo ps JOIN dompet d ON d.id_dompet=ps.id_dompet WHERE d.id_warga=? ORDER BY diminta_at DESC LIMIT 20");
  $q->execute([$wid]); $withdrawals=$q->fetchAll();
  $preferences=$pdo->prepare('SELECT notif_saldo,notif_penarikan,notif_penjemputan,notif_tarif FROM preferensi_warga WHERE id_warga=?');
  $preferences->execute([$wid]); $prefs=$preferences->fetch() ?: ['notif_saldo'=>1,'notif_penarikan'=>1,'notif_penjemputan'=>1,'notif_tarif'=>0];
  $account=$pdo->prepare('SELECT metode,nama_bank_ewallet,nama_pemilik,nomor_tujuan FROM rekening_warga WHERE id_warga=?');
  $account->execute([$wid]); $bankAccount=$account->fetch() ?: null;

  out(['success'=>true,'profile'=>$profile,'deposits'=>$deposits,'pickups'=>$pickups,'monthly'=>$monthly,'lifetime'=>$lifetime,'withdrawals'=>$withdrawals,'preferences'=>$prefs,'bankAccount'=>$bankAccount]);
 }
 if($action==='profile_update'){
  $name=trim((string)($d['nama']??''));$phone=trim((string)($d['hp']??''));$email=strtolower(trim((string)($d['email']??'')));$address=trim((string)($d['alamat']??''));
  if($name===''||$phone===''||$address===''||!filter_var($email,FILTER_VALIDATE_EMAIL))out(['success'=>false,'message'=>'Nama, nomor HP, alamat, dan email valid wajib diisi.'],422);
  $q=$pdo->prepare('UPDATE warga SET nama_warga=?,no_hp=?,email=?,alamat=? WHERE id_warga=?');$q->execute([$name,$phone,$email,$address,$wid]);$_SESSION['warga_name']=$name;$_SESSION['warga_email']=$email;out(['success'=>true,'message'=>'Profil berhasil diperbarui.']);
 }
 if($action==='password_change'){
  $old=(string)($d['sandi_lama']??'');$new=(string)($d['sandi_baru']??'');$confirm=(string)($d['sandi_konfirmasi']??'');
  $q=$pdo->prepare('SELECT password_hash FROM warga WHERE id_warga=?');$q->execute([$wid]);$hash=(string)$q->fetchColumn();
  if(!password_verify($old,$hash))out(['success'=>false,'message'=>'Kata sandi saat ini salah.'],422);
  if(strlen($new)<8||$new!==$confirm)out(['success'=>false,'message'=>'Password baru minimal 8 karakter dan konfirmasi harus sama.'],422);
  $q=$pdo->prepare('UPDATE warga SET password_hash=? WHERE id_warga=?');$q->execute([password_hash($new,PASSWORD_DEFAULT),$wid]);out(['success'=>true,'message'=>'Password berhasil diubah.']);
 }
 if($action==='preferences_update'){
  $keys=['notif_saldo','notif_penarikan','notif_penjemputan','notif_tarif'];$values=[];
  foreach($keys as $key)$values[]=!empty($d[$key])?1:0;
  $q=$pdo->prepare('INSERT INTO preferensi_warga(id_warga,notif_saldo,notif_penarikan,notif_penjemputan,notif_tarif) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE notif_saldo=VALUES(notif_saldo),notif_penarikan=VALUES(notif_penarikan),notif_penjemputan=VALUES(notif_penjemputan),notif_tarif=VALUES(notif_tarif)');
  $q->execute(array_merge([$wid],$values));out(['success'=>true,'message'=>'Preferensi notifikasi berhasil disimpan.']);
 }
 if($action==='bank_account_save'){
  $bank=trim((string)($d['bank']??''));$owner=trim((string)($d['pemilik']??''));$number=trim((string)($d['rekening']??''));
  if($owner===''){$q=$pdo->prepare('SELECT nama_warga FROM warga WHERE id_warga=?');$q->execute([$wid]);$owner=(string)$q->fetchColumn();}
  if($bank===''||$owner===''||$number===''||!preg_match('/^[0-9]{6,30}$/',$number))out(['success'=>false,'message'=>'Isi bank, nama pemilik, dan nomor rekening yang valid.'],422);
  $q=$pdo->prepare("INSERT INTO rekening_warga(id_warga,metode,nama_bank_ewallet,nama_pemilik,nomor_tujuan) VALUES(?,'transfer_bank',?,?,?) ON DUPLICATE KEY UPDATE metode='transfer_bank',nama_bank_ewallet=VALUES(nama_bank_ewallet),nama_pemilik=VALUES(nama_pemilik),nomor_tujuan=VALUES(nomor_tujuan)");
  $q->execute([$wid,$bank,$owner,$number]);out(['success'=>true,'message'=>'Rekening penarikan berhasil disimpan.']);
 }
 if($action==='pickup_create'){
  $address=trim((string)($d['alamat']??''));$date=(string)($d['tanggal']??'');$time=(string)($d['waktu']??'');$weight=(string)($d['berat']??'');$note=trim((string)($d['catatan']??''));$types=$d['jenis']??[];
  $allowed=['08:00-10:00','10:00-12:00','13:00-15:00','15:00-17:00'];$weights=['<5 kg','5-10 kg','10-25 kg','25-50 kg','>50 kg'];
  if($address===''||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||$date<date('Y-m-d')||!in_array($time,$allowed,true)||!in_array($weight,$weights,true)||!is_array($types)||!count($types))out(['success'=>false,'message'=>'Periksa alamat, tanggal, waktu, estimasi berat, dan jenis sampah.'],422);
  $map=['plastik-kotor'=>'Plastik','plastik-bersih'=>'Plastik','plastik-olahan'=>'Plastik','kertas'=>'Kertas & Kardus','kardus'=>'Kertas & Kardus','kaleng'=>'Kaleng & Logam','logam'=>'Kaleng & Logam','botol-kaca'=>'Botol Kaca','elektronik'=>'Elektronik'];
  $pdo->beginTransaction();$code='PJ-'.strtoupper(bin2hex(random_bytes(4)));
  $q=$pdo->prepare("INSERT INTO permintaan_penjemputan(kode_permintaan,id_warga,alamat_penjemputan,tanggal_penjemputan,rentang_waktu,perkiraan_berat,catatan_warga,status) VALUES(?,?,?,?,?,?,?,'menunggu')");$q->execute([$code,$wid,$address,$date,$time,$weight,$note]);$pid=(int)$pdo->lastInsertId();
  $cats=$pdo->query("SELECT id_kategori,nama_kategori FROM kategori_sampah WHERE status='aktif'")->fetchAll();
  $insert=$pdo->prepare('INSERT IGNORE INTO detail_penjemputan(id_permintaan,id_kategori,catatan) VALUES(?,?,?)');$used=[];
  foreach($types as $t){
   $raw=strtolower((string)$t);
   $target=match($raw){
    'plastik-kotor'=>'plastik kotor','plastik-bersih'=>'plastik bersih','plastik-olahan'=>'plastik olahan',
    'kertas'=>'kertas','kardus'=>'kardus','kaleng'=>'kaleng','logam'=>'logam','botol-kaca'=>'botol kaca','elektronik'=>'elektronik',
    default=>''
   };
   $chosen=null;
   // Utamakan kategori yang paling spesifik; jika database lama hanya punya kategori umum, gunakan fallback di bawah.
   foreach($cats as $c){$cn=strtolower($c['nama_kategori']);if($target!==''&&($cn===$target||str_starts_with($cn,$target))){$chosen=(int)$c['id_kategori'];break;}}
   if($chosen===null && $target!==''){
    $fallback=match($raw){'plastik-kotor','plastik-bersih','plastik-olahan'=>'plastik','botol-kaca'=>'kaca','elektronik'=>'elektronik',default=>$target};
    foreach($cats as $c){$cn=strtolower($c['nama_kategori']);if(str_contains($cn,$fallback)){$chosen=(int)$c['id_kategori'];break;}}
   }
   if($chosen===null && isset($map[(string)$t])) {
    $broad=strtolower($map[(string)$t]);
    foreach($cats as $c){$cn=strtolower($c['nama_kategori']);if(($broad==='plastik'&&str_contains($cn,'plastik'))||($broad==='kertas & kardus'&&(str_contains($cn,'kertas')||str_contains($cn,'kardus')))||($broad==='kaleng & logam'&&(str_contains($cn,'kaleng')||str_contains($cn,'logam')||str_contains($cn,'besi')))||($broad==='botol kaca'&&str_contains($cn,'kaca'))||($broad==='elektronik'&&str_contains($cn,'elektronik'))){$chosen=(int)$c['id_kategori'];break;}}
   }
   if($chosen!==null&&!isset($used[$chosen])){$insert->execute([$pid,$chosen,(string)$t]);$used[$chosen]=true;}
  }
  $pdo->commit();out(['success'=>true,'message'=>'Permintaan penjemputan berhasil dikirim.','code'=>$code]);
 }
 if($action==='pickup_cancel'){$code=(string)($d['code']??'');$q=$pdo->prepare("UPDATE permintaan_penjemputan SET status='dibatalkan' WHERE kode_permintaan=? AND id_warga=? AND status='menunggu'");$q->execute([$code,$wid]);if(!$q->rowCount())out(['success'=>false,'message'=>'Request tidak ditemukan atau sudah diproses.'],404);out(['success'=>true]);}
 if($action==='notifications'){$q=$pdo->prepare('SELECT id_notifikasi,judul,pesan,jenis,dibaca,created_at FROM notifikasi WHERE id_warga=? ORDER BY created_at DESC LIMIT 30');$q->execute([$wid]);out(['success'=>true,'items'=>$q->fetchAll()]);}
 if($action==='withdrawal_create'){
  $method=(string)($d['metode']??'');$bank=trim((string)($d['bank']??''));$owner=trim((string)($d['pemilik']??''));$number=trim((string)($d['rekening']??''));$amount=(float)($d['nominal']??0);
  if(!in_array($method,['transfer_bank','e_wallet'],true)||$bank===''||$owner===''||!preg_match('/^[0-9]{6,30}$/',$number)||$amount<=0)out(['success'=>false,'message'=>'Lengkapi data penarikan dengan benar.'],422);
  $pdo->beginTransaction();$q=$pdo->prepare('SELECT id_dompet,saldo FROM dompet WHERE id_warga=? FOR UPDATE');$q->execute([$wid]);$wallet=$q->fetch();if(!$wallet||(float)$wallet['saldo']<$amount)out(['success'=>false,'message'=>'Saldo tidak mencukupi.'],422);
  $pdo->prepare('UPDATE dompet SET saldo=saldo-? WHERE id_dompet=?')->execute([$amount,$wallet['id_dompet']]);$code='WD-'.strtoupper(bin2hex(random_bytes(4)));
  $pdo->prepare("INSERT INTO penarikan_saldo(kode_penarikan,id_dompet,metode,nama_bank_ewallet,nama_pemilik,nomor_tujuan,nominal,status) VALUES(?,?,?,?,?,?,?,'menunggu')")->execute([$code,$wallet['id_dompet'],$method,$bank,$owner,$number,$amount]);
  $pdo->prepare("INSERT INTO mutasi_saldo(id_dompet,tipe,sumber,id_referensi,nominal,keterangan) VALUES(?,'debit','penarikan',NULL,?,?)")->execute([$wallet['id_dompet'],$amount,'Pengajuan penarikan '.$code]);$pdo->commit();out(['success'=>true,'message'=>'Pengajuan penarikan dikirim. Saldo ditahan sampai diproses admin.','code'=>$code]);
 }
 out(['success'=>false,'message'=>'Aksi tidak dikenal.'],404);
} catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('SetorIn API: '.$e->getMessage());out(['success'=>false,'message'=>$e instanceof PDOException?'Data tidak dapat diproses. Periksa kembali isian atau database.':$e->getMessage()],500);}
