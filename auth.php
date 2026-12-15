<?php
declare(strict_types=1);
require_once __DIR__.'/session.php';
require_once __DIR__.'/koneksi.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function authOut(array $d, int $s=200): never { http_response_code($s); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
$action=$_GET['action']??''; $method=$_SERVER['REQUEST_METHOD']??'GET';
try {
 if ($action==='register' && $method==='POST') {
  $d=json_decode(file_get_contents('php://input')?:'{}',true) ?: [];
  $name=trim((string)($d['nama']??'')); $phone=trim((string)($d['hp']??'')); $email=strtolower(trim((string)($d['email']??''))); $address=trim((string)($d['alamat']??'')); $pass=(string)($d['password']??'');
  if($name===''||$phone===''||$address===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<8) authOut(['success'=>false,'message'=>'Lengkapi data. Email harus valid dan password minimal 8 karakter.'],422);
  $pdo->beginTransaction();
  $q=$pdo->prepare("INSERT INTO warga(nama_warga,no_hp,email,password_hash,alamat,status) VALUES(?,?,?,?,?,'aktif')");
  $q->execute([$name,$phone,$email,password_hash($pass,PASSWORD_DEFAULT),$address]); $id=(int)$pdo->lastInsertId();
  $pdo->prepare('INSERT INTO dompet(id_warga,saldo) VALUES(?,0)')->execute([$id]); $pdo->commit();
  session_regenerate_id(true); $_SESSION['warga_id']=$id; $_SESSION['warga_name']=$name; $_SESSION['warga_email']=$email;
  authOut(['success'=>true,'message'=>'Pendaftaran berhasil.','redirect'=>'index.php']);
 }
 if ($action==='login' && $method==='POST') {
  $d=json_decode(file_get_contents('php://input')?:'{}',true) ?: [];
  $identifier=trim((string)($d['identifier']??'')); $pass=(string)($d['password']??'');
  $q=$pdo->prepare("SELECT id_warga,nama_warga,email,password_hash,status FROM warga WHERE email=? OR no_hp=? LIMIT 1"); $q->execute([$identifier,$identifier]); $u=$q->fetch();
  if(!$u || $u['status']!=='aktif' || !password_verify($pass,(string)$u['password_hash'])) authOut(['success'=>false,'message'=>'Email/nomor HP atau password salah, atau akun tidak aktif.'],401);
  session_regenerate_id(true); $_SESSION['warga_id']=(int)$u['id_warga']; $_SESSION['warga_name']=$u['nama_warga']; $_SESSION['warga_email']=$u['email']??'';
  authOut(['success'=>true,'message'=>'Login berhasil.','redirect'=>'index.php']);
 }
 if ($action==='admin_login' && $method==='POST') {
  $d=json_decode(file_get_contents('php://input')?:'{}',true) ?: []; $id=trim((string)($d['identifier']??'')); $pass=(string)($d['password']??'');
  $q=$pdo->prepare('SELECT id_admin,nama_admin,username,email,password_hash,status FROM admin WHERE username=? OR email=? LIMIT 1'); $q->execute([$id,$id]); $a=$q->fetch();
  if(!$a || $a['status']!=='aktif' || !password_verify($pass,(string)$a['password_hash'])) authOut(['success'=>false,'message'=>'Username/email atau password salah.'],401);
  session_regenerate_id(true); $_SESSION['admin_id']=(int)$a['id_admin']; $_SESSION['admin_name']=$a['nama_admin']; $_SESSION['admin_username']=$a['username']; $_SESSION['admin_email']=$a['email']??'';
  authOut(['success'=>true,'redirect'=>'admin.php']);
 }
 if ($action==='petugas_login' && $method==='POST') {
  $d=json_decode(file_get_contents('php://input')?:'{}',true) ?: [];
  $id=trim((string)($d['identifier']??'')); $pass=(string)($d['password']??'');
  $q=$pdo->prepare("SELECT id_petugas,nama_petugas,email,username,password_hash,status FROM petugas WHERE username=? OR email=? LIMIT 1");
  $q->execute([$id,$id]); $u=$q->fetch();
  if(!$u || $u['status']!=='aktif' || empty($u['password_hash']) || !password_verify($pass,(string)$u['password_hash'])) authOut(['success'=>false,'message'=>'Username/email atau password salah, atau akun belum diaktifkan.'],401);
  session_regenerate_id(true); unset($_SESSION['warga_id'],$_SESSION['admin_id']);
  $_SESSION['petugas_id']=(int)$u['id_petugas']; $_SESSION['petugas_name']=$u['nama_petugas']; $_SESSION['petugas_username']=$u['username'];
  authOut(['success'=>true,'redirect'=>'petugas.php']);
 }
 if ($action==='logout' && $method==='POST') { logoutSession(); authOut(['success'=>true,'redirect'=>'landing.php']); }
 if ($action==='me' && $method==='GET') {
  if(!empty($_SESSION['warga_id'])) authOut(['success'=>true,'role'=>'warga','id'=>$_SESSION['warga_id'],'name'=>$_SESSION['warga_name']??'','email'=>$_SESSION['warga_email']??'']);
  if(!empty($_SESSION['admin_id'])) authOut(['success'=>true,'role'=>'admin','id'=>$_SESSION['admin_id'],'name'=>$_SESSION['admin_name']??'']);
  if(!empty($_SESSION['petugas_id'])) authOut(['success'=>true,'role'=>'petugas','id'=>$_SESSION['petugas_id'],'name'=>$_SESSION['petugas_name']??'']);
  authOut(['success'=>false],401);
 }
 authOut(['success'=>false,'message'=>'Aksi tidak dikenal.'],404);
} catch(PDOException $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('Auth: '.$e->getMessage()); authOut(['success'=>false,'message'=>$e->getCode()==='23000'?'Email atau nomor HP sudah terdaftar.':'Terjadi kesalahan database.'],500); }
catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('Auth: '.$e->getMessage()); authOut(['success'=>false,'message'=>'Terjadi kesalahan server.'],500); }
