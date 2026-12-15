<?php

declare(strict_types=1);
require_once __DIR__ . '/session.php';
if (isset($_GET['action']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  requireAdmin();
  require_once __DIR__ . '/koneksi.php';

  function respond(array $data, int $status = 200): never
  {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
  }
  function input(): array
  {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
  }
  function requiredString(array $d, string $key, string $label): string
  {
    $v = trim((string)($d[$key] ?? ''));
    if ($v === '') throw new InvalidArgumentException("{$label} wajib diisi.");
    return $v;
  }
  function numericId(string $value): int
  {
    if (!preg_match('/(\d+)$/', $value, $m)) throw new InvalidArgumentException('ID tidak valid.');
    return (int)$m[1];
  }
  function activeStatus(string $s): string
  {
    return strtolower($s) === 'aktif' ? 'aktif' : 'nonaktif';
  }
  function uiStatus(string $s): string
  {
    return strtolower($s) === 'aktif' ? 'Aktif' : 'Nonaktif';
  }
  function pickupUiStatus(string $s): string
  {
    return match ($s) {
      'menunggu' => 'Menunggu',
      'dikonfirmasi', 'dijadwalkan' => 'Dijadwalkan',
      'dijemput' => 'Diproses',
      'selesai' => 'Selesai',
      'dibatalkan' => 'Dibatalkan',
      default => 'Menunggu'
    };
  }
  function pickupDbStatus(string $s): string
  {
    return match ($s) {
      'Menunggu' => 'menunggu',
      'Dijadwalkan' => 'dijadwalkan',
      'Diproses' => 'dijemput',
      'Selesai' => 'selesai',
      'Dibatalkan' => 'dibatalkan',
      default => 'menunggu'
    };
  }
  function pickupEstimate(string $s): float
  {
    return match ($s) {
      '<5 kg' => 3.0,
      '5-10 kg' => 7.5,
      '10-25 kg' => 17.5,
      '25-50 kg' => 37.5,
      '>50 kg' => 55.0,
      default => 0.0
    };
  }
  function estimateLabel(float $v): string
  {
    return match (true) {
      $v < 5 => '<5 kg',
      $v <= 10 => '5-10 kg',
      $v <= 25 => '10-25 kg',
      $v <= 50 => '25-50 kg',
      default => '>50 kg'
    };
  }
  function timeRange(string $time): string
  {
    $hour = (int)substr($time, 0, 2);
    return match (true) {
      $hour < 10 => '08:00-10:00',
      $hour < 12 => '10:00-12:00',
      $hour < 15 => '13:00-15:00',
      default => '15:00-17:00'
    };
  }
  function makeCode(string $prefix, int $id): string
  {
    return $prefix . '-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
  }

  try {
    $action = $_GET['action'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'load') {
      $members = $GLOBALS['pdo']->query("SELECT w.id_warga,w.nama_warga,w.email,w.no_hp,w.alamat,w.status,COALESCE(d.saldo,0) saldo FROM warga w LEFT JOIN dompet d ON d.id_warga=w.id_warga ORDER BY w.id_warga DESC")->fetchAll();
      $members = array_map(fn($r) => ['id' => 'W-' . str_pad((string)$r['id_warga'], 4, '0', STR_PAD_LEFT), 'name' => $r['nama_warga'], 'email' => $r['email'] ?? '', 'phone' => $r['no_hp'], 'address' => $r['alamat'], 'balance' => (float)$r['saldo'], 'status' => uiStatus($r['status'])], $members);

      $categories = $pdo->query("SELECT id_kategori,nama_kategori,harga_per_kg,status,DATE(updated_at) updated FROM kategori_sampah ORDER BY id_kategori DESC")->fetchAll();
      $categories = array_map(fn($r) => ['id' => 'S-' . str_pad((string)$r['id_kategori'], 3, '0', STR_PAD_LEFT), 'name' => $r['nama_kategori'], 'price' => (float)$r['harga_per_kg'], 'status' => uiStatus($r['status']), 'updated' => $r['updated']], $categories);

      $deposits = $pdo->query("SELECT s.id_setoran,s.kode_setoran,DATE(s.tanggal_setoran) tanggal_setoran,s.total_berat_kg,s.total_nilai,s.catatan,w.id_warga,k.id_kategori,ds.harga_per_kg FROM setoran s JOIN warga w ON w.id_warga=s.id_warga LEFT JOIN detail_setoran ds ON ds.id_setoran=s.id_setoran LEFT JOIN kategori_sampah k ON k.id_kategori=ds.id_kategori WHERE s.status <> 'dibatalkan' ORDER BY s.tanggal_setoran DESC,s.id_setoran DESC")->fetchAll();
      $deposits = array_map(fn($r) => ['id' => $r['kode_setoran'], 'date' => $r['tanggal_setoran'], 'memberId' => 'W-' . str_pad((string)$r['id_warga'], 4, '0', STR_PAD_LEFT), 'categoryId' => 'S-' . str_pad((string)($r['id_kategori'] ?? 0), 3, '0', STR_PAD_LEFT), 'weight' => (float)$r['total_berat_kg'], 'price' => (float)($r['harga_per_kg'] ?? 0), 'total' => (float)$r['total_nilai'], 'notes' => $r['catatan'] ?? ''], $deposits);

      $pickups = $pdo->query("SELECT p.id_permintaan,p.kode_permintaan,p.id_warga,p.id_petugas,p.alamat_penjemputan,p.tanggal_penjemputan,p.rentang_waktu,p.perkiraan_berat,p.status,pt.nama_petugas FROM permintaan_penjemputan p JOIN warga w ON w.id_warga=p.id_warga LEFT JOIN petugas pt ON pt.id_petugas=p.id_petugas ORDER BY p.created_at DESC")->fetchAll();
      $pickups = array_map(function ($r) {
        $time = explode('-', (string)$r['rentang_waktu'])[0] ?? '';
        return ['id' => (string)$r['id_permintaan'], 'code' => (string)$r['kode_permintaan'], 'memberId' => 'W-' . str_pad((string)$r['id_warga'], 4, '0', STR_PAD_LEFT), 'address' => $r['alamat_penjemputan'], 'estimate' => pickupEstimate($r['perkiraan_berat']), 'date' => $r['tanggal_penjemputan'], 'time' => $time, 'officer' => $r['nama_petugas'] ?? '', 'status' => pickupUiStatus($r['status'])];
      }, $pickups);

      $staff = [];
      foreach ($pdo->query("SELECT id_admin,nama_admin,email,status FROM admin ORDER BY id_admin") as $r) {
        $staff[] = ['id' => 'A-' . str_pad((string)$r['id_admin'], 3, '0', STR_PAD_LEFT), 'name' => $r['nama_admin'], 'email' => $r['email'] ?? '', 'role' => 'Admin utama', 'status' => uiStatus($r['status'])];
      }
      foreach ($pdo->query("SELECT id_petugas,nama_petugas,email,status FROM petugas ORDER BY id_petugas") as $r) {
        $staff[] = ['id' => 'P-' . str_pad((string)$r['id_petugas'], 3, '0', STR_PAD_LEFT), 'name' => $r['nama_petugas'], 'email' => $r['email'] ?? '', 'role' => 'Petugas timbang', 'status' => uiStatus($r['status'])];
      }
      $priceHistory = [];
      if ($pdo->query("SHOW TABLES LIKE 'riwayat_harga_kategori'")->fetchColumn()) {
        $hist = $pdo->query("SELECT h.tanggal,k.nama_kategori,h.harga_lama,h.harga_baru,COALESCE(a.nama_admin,'Pengelola') pengubah FROM riwayat_harga_kategori h JOIN kategori_sampah k ON k.id_kategori=h.id_kategori LEFT JOIN admin a ON a.id_admin=h.id_admin ORDER BY h.id_riwayat DESC LIMIT 50")->fetchAll();
        $priceHistory = array_map(fn($r) => ['date' => $r['tanggal'], 'name' => $r['nama_kategori'], 'old' => (float)$r['harga_lama'], 'price' => (float)$r['harga_baru'], 'by' => $r['pengubah']], $hist);
      }
      respond(['success' => true, 'members' => $members, 'categories' => $categories, 'deposits' => $deposits, 'pickups' => $pickups, 'staff' => $staff, 'priceHistory' => $priceHistory]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(['success' => false, 'message' => 'Metode request tidak didukung.'], 405);
    $d = input();
    switch ($action) {
      case 'member_save':
        $name = requiredString($d, 'name', 'Nama');
        $phone = requiredString($d, 'phone', 'Nomor telepon');
        $address = requiredString($d, 'address', 'Alamat');
        $email = trim((string)($d['email'] ?? ''));
        $email = $email === '' ? null : $email;
        if (!empty($d['id'])) {
          $id = numericId((string)$d['id']);
          $q = $pdo->prepare('UPDATE warga SET nama_warga=?,email=?,no_hp=?,alamat=? WHERE id_warga=?');
          $q->execute([$name, $email, $phone, $address, $id]);
          if (!$q->rowCount() && !$pdo->query("SELECT id_warga FROM warga WHERE id_warga=" . (int)$id)->fetchColumn()) throw new RuntimeException('Nasabah tidak ditemukan.');
        } else {
          $pdo->beginTransaction();
          $q = $pdo->prepare("INSERT INTO warga(nama_warga,no_hp,email,alamat,status) VALUES(?,?,?,?, 'aktif')");
          $q->execute([$name, $phone, $email, $address]);
          $id = (int)$pdo->lastInsertId();
          $q = $pdo->prepare('INSERT INTO dompet(id_warga,saldo) VALUES(?,0)');
          $q->execute([$id]);
          $pdo->commit();
        }
        respond(['success' => true]);
      case 'member_status':
        $id = numericId((string)($d['id'] ?? ''));
        $q = $pdo->prepare('UPDATE warga SET status=? WHERE id_warga=?');
        $q->execute([activeStatus((string)($d['status'] ?? '')), $id]);
        respond(['success' => true]);
      case 'category_save':
        $name = requiredString($d, 'name', 'Nama kategori');
        $price = (float)($d['price'] ?? -1);
        if ($price < 0) throw new InvalidArgumentException('Harga tidak boleh negatif.');
        $status = activeStatus((string)($d['status'] ?? 'Aktif'));
        if (!empty($d['id'])) {
          $id = numericId((string)$d['id']);
          $q = $pdo->prepare('SELECT harga_per_kg FROM kategori_sampah WHERE id_kategori=?');
          $q->execute([$id]);
          $old = $q->fetchColumn();
          if ($old === false) throw new RuntimeException('Kategori tidak ditemukan.');
          $pdo->beginTransaction();
          $q = $pdo->prepare('UPDATE kategori_sampah SET nama_kategori=?,harga_per_kg=?,status=? WHERE id_kategori=?');
          $q->execute([$name, $price, $status, $id]);
          if ((float)$old !== $price && $pdo->query("SHOW TABLES LIKE 'riwayat_harga_kategori'")->fetchColumn()) {
            $q = $pdo->prepare('INSERT INTO riwayat_harga_kategori(id_kategori,harga_lama,harga_baru) VALUES(?,?,?)');
            $q->execute([$id, $old, $price]);
          }
          $pdo->commit();
        } else {
          $q = $pdo->prepare('INSERT INTO kategori_sampah(nama_kategori,harga_per_kg,status) VALUES(?,?,?)');
          $q->execute([$name, $price, $status]);
        }
        respond(['success' => true]);
      case 'category_status':
        $id = numericId((string)($d['id'] ?? ''));
        $q = $pdo->prepare('UPDATE kategori_sampah SET status=? WHERE id_kategori=?');
        $q->execute([activeStatus((string)($d['status'] ?? '')), $id]);
        respond(['success' => true]);
      case 'deposit_create':
        $memberId = numericId((string)($d['memberId'] ?? ''));
        $categoryId = numericId((string)($d['categoryId'] ?? ''));
        $weight = (float)($d['weight'] ?? 0);
        $date = (string)($d['date'] ?? '');
        $notes = trim((string)($d['notes'] ?? ''));
        if ($weight <= 0) throw new InvalidArgumentException('Berat harus lebih besar dari nol.');
        $q = $pdo->prepare("SELECT nama_warga FROM warga WHERE id_warga=? AND status='aktif'");
        $q->execute([$memberId]);
        if (!$q->fetchColumn()) throw new InvalidArgumentException('Nasabah aktif tidak ditemukan.');
        $q = $pdo->prepare("SELECT nama_kategori,harga_per_kg FROM kategori_sampah WHERE id_kategori=? AND status='aktif'");
        $q->execute([$categoryId]);
        $cat = $q->fetch();
        if (!$cat) throw new InvalidArgumentException('Kategori aktif tidak ditemukan.');
        $price = (float)$cat['harga_per_kg'];
        $total = round($weight * $price, 2);
        $dateTime = $date . ' ' . date('H:i:s');
        $pdo->beginTransaction();
        $code = 'ST-' . strtoupper(bin2hex(random_bytes(4)));
        $q = $pdo->prepare("INSERT INTO setoran(kode_setoran,id_warga,tanggal_setoran,total_berat_kg,total_nilai,status,catatan) VALUES(?,?,?,?,?,'diverifikasi',?)");
        $q->execute([$code, $memberId, $dateTime, $weight, $total, $notes]);
        $depositId = (int)$pdo->lastInsertId();
        $q = $pdo->prepare('INSERT INTO detail_setoran(id_setoran,id_kategori,berat_kg,harga_per_kg,subtotal) VALUES(?,?,?,?,?)');
        $q->execute([$depositId, $categoryId, $weight, $price, $total]);
        $q = $pdo->prepare('INSERT INTO dompet(id_warga,saldo) VALUES(?,?) ON DUPLICATE KEY UPDATE saldo=saldo+VALUES(saldo)');
        $q->execute([$memberId, $total]);
        $q = $pdo->prepare('SELECT id_dompet FROM dompet WHERE id_warga=?');
        $q->execute([$memberId]);
        $walletId = (int)$q->fetchColumn();
        if ($total > 0) {
          $q = $pdo->prepare("INSERT INTO mutasi_saldo(id_dompet,tipe,sumber,id_referensi,nominal,keterangan) VALUES(?,'kredit','setoran',?,?,?)");
          $q->execute([$walletId, $depositId, $total, 'Kredit dari setoran ' . $code]);
        }
        $pdo->commit();
        respond(['success' => true, 'code' => $code, 'total' => $total]);
      case 'pickup_update':
        $id = numericId((string)($d['id'] ?? ''));
        $date = requiredString($d, 'date', 'Tanggal');
        $time = requiredString($d, 'time', 'Waktu');
        $officer = requiredString($d, 'officer', 'Petugas');
        $q = $pdo->prepare('SELECT id_petugas FROM petugas WHERE nama_petugas=? AND status=\'aktif\' LIMIT 1');
        $q->execute([$officer]);
        $officerId = $q->fetchColumn();
        if (!$officerId) throw new InvalidArgumentException('Petugas aktif tidak ditemukan.');
        $q = $pdo->prepare("UPDATE permintaan_penjemputan SET tanggal_penjemputan=?,rentang_waktu=?,id_petugas=?,status='dijadwalkan' WHERE id_permintaan=?");
        $q->execute([$date, timeRange($time), $officerId, $id]);
        if (!$q->rowCount()) {
          $q = $pdo->prepare('SELECT id_permintaan FROM permintaan_penjemputan WHERE id_permintaan=?');
          $q->execute([$id]);
          if (!$q->fetchColumn()) throw new RuntimeException('Permintaan penjemputan tidak ditemukan.');
        }
        respond(['success' => true]);
      case 'pickup_status':
        $id = (string)($d['id'] ?? '');
        $status = pickupDbStatus((string)($d['status'] ?? ''));
        $q = $pdo->prepare('UPDATE permintaan_penjemputan SET status=? WHERE id_permintaan=?');
        $q->execute([$status, $id]);
        if (!$q->rowCount()) {
          $q = $pdo->prepare('SELECT id_permintaan FROM permintaan_penjemputan WHERE id_permintaan=?');
          $q->execute([$id]);
          if (!$q->fetchColumn()) throw new RuntimeException('Permintaan penjemputan tidak ditemukan.');
        }
        respond(['success' => true]);
      case 'staff_save':
        $name = requiredString($d, 'name', 'Nama');
        $email = requiredString($d, 'email', 'Email');
        $role = (string)($d['role'] ?? 'Petugas timbang');
        $id = (string)($d['id'] ?? '');
        if ($role === 'Admin utama') {
          if ($id !== '') {
            $n = numericId($id);
            $q = $pdo->prepare('UPDATE admin SET nama_admin=?,email=? WHERE id_admin=?');
            $q->execute([$name, $email, $n]);
          } else {
            $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', strstr($email, '@', true) ?: 'admin')) . substr(bin2hex(random_bytes(2)), 0, 4);
            $hash = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
            $q = $pdo->prepare("INSERT INTO admin(nama_admin,username,password_hash,email,status) VALUES(?,?,?,?,'aktif')");
            $q->execute([$name, $username, $hash, $email]);
          }
        } else {
          if ($id !== '') {
            $n = numericId($id);
            $q = $pdo->prepare('UPDATE petugas SET nama_petugas=?,email=? WHERE id_petugas=?');
            $q->execute([$name, $email, $n]);
          } else {
            $q = $pdo->prepare("INSERT INTO petugas(nama_petugas,email,no_hp,alamat,status) VALUES(?,?,?,?,'aktif')");
            $q->execute([$name, $email, '-', '']);
          }
        }
        respond(['success' => true]);
      case 'staff_status':
        $id = (string)($d['id'] ?? '');
        $status = activeStatus((string)($d['status'] ?? ''));
        $n = numericId($id);
        if (str_starts_with($id, 'A-')) {
          $q = $pdo->prepare('UPDATE admin SET status=? WHERE id_admin=?');
          $q->execute([$status, $n]);
        } else {
          $q = $pdo->prepare('UPDATE petugas SET status=? WHERE id_petugas=?');
          $q->execute([$status, $n]);
        }
        respond(['success' => true]);
      default:
        respond(['success' => false, 'message' => 'Aksi tidak dikenal.'], 400);
    }
  } catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    respond(['success' => false, 'message' => $e->getMessage()], 422);
  } catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $message = $e->getCode() === '23000' ? 'Data duplikat. Periksa email atau nama kategori yang sudah terdaftar.' : 'Terjadi kesalahan database. Periksa struktur tabel dan data yang dimasukkan.';
    respond(['success' => false, 'message' => $message], 500);
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    respond(['success' => false, 'message' => $e->getMessage()], 500);
  }
}
requireAdmin();
require_once __DIR__ . '/koneksi.php';
$adminProfileQuery = $pdo->prepare('SELECT nama_admin,username,email FROM admin WHERE id_admin=? LIMIT 1');
$adminProfileQuery->execute([(int)$_SESSION['admin_id']]);
$adminProfile = $adminProfileQuery->fetch() ?: ['nama_admin'=>'Administrator','username'=>'admin','email'=>''];
$adminDisplayName = (string)$adminProfile['nama_admin'];
$adminDisplayEmail = (string)($adminProfile['email'] ?: $adminProfile['username']);
$adminInitials = strtoupper(implode('', array_map(static fn($part) => mb_substr($part, 0, 1), array_slice(preg_split('/\\s+/', trim($adminDisplayName)) ?: [], 0, 2))));
?>

<!DOCTYPE html>
<html lang="id" class="motion-safe:scroll-smooth">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Admin – SetorIn</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: '#1E7B34',
            'brand-dark': '#176228',
            ios: {
              bg: '#F5F5F7',
              fill: '#F2F2F7',
              line: '#D8D8DD'
            }
          },
          fontFamily: {
            sans: ['-apple-system', 'BlinkMacSystemFont', '"SF Pro Text"', 'Inter', 'system-ui', 'sans-serif']
          }
        }
      }
    }
  </script>

  <style>
    .ic {
      fill: none;
      stroke: currentColor;
      stroke-width: 1.8;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .card {
      border-radius: 24px;
      background: white;
      padding: 22px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, .025);
      border: 1px solid rgba(0, 0, 0, .055);
    }

    .btn-primary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      border-radius: 14px;
      padding: 11px 16px;
      background: #1E7B34;
      color: white;
      font-size: 14px;
      font-weight: 600;
      transition: .2s;
    }

    .btn-primary:hover {
      background: #176228;
    }

    .btn-primary:active {
      transform: scale(.98);
    }

    .btn-secondary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      border-radius: 12px;
      padding: 9px 13px;
      background: #F2F2F7;
      color: #374151;
      font-size: 13px;
      font-weight: 600;
      transition: .2s;
    }

    .btn-secondary:hover {
      background: #E5E7EB;
    }

    .field {
      width: 100%;
      border: 1px solid #E5E7EB;
      border-radius: 12px;
      padding: 11px 13px;
      font-size: 14px;
      background: white;
      outline: none;
      transition: .2s;
    }

    .field:focus {
      border-color: #1E7B34;
      box-shadow: 0 0 0 3px rgba(30, 123, 52, .1);
    }

    .nav-link {
      display: flex;
      align-items: center;
      gap: 11px;
      width: 100%;
      padding: 11px 13px;
      border-radius: 12px;
      color: #6B7280;
      font-size: 14px;
      font-weight: 500;
      text-align: left;
      transition: .2s;
    }

    .nav-link:hover {
      background: #F5F5F7;
      color: #111827;
    }

    .nav-link.active {
      background: #E8F5EC;
      color: #176228;
      font-weight: 600;
    }

    .nav-link svg {
      width: 19px;
      height: 19px;
      flex-shrink: 0;
    }

    .section-page {
      display: none;
    }

    .section-page.active {
      display: block;
    }

    .status {
      display: inline-flex;
      align-items: center;
      border-radius: 999px;
      padding: 5px 10px;
      font-size: 11px;
      font-weight: 600;
      white-space: nowrap;
    }

    .status-active {
      background: #E8F5EC;
      color: #176228;
    }

    .status-wait {
      background: #FEF3C7;
      color: #92400E;
    }

    .status-process {
      background: #CCFBF1;
      color: #115E59;
    }

    .status-inactive {
      background: #F3F4F6;
      color: #6B7280;
    }

    .status-danger {
      background: #FEE2E2;
      color: #B91C1C;
    }

    .table-wrap {
      overflow-x: auto;
    }

    .data-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: 13px;
    }

    .data-table th {
      background: #F8F8FA;
      color: #6B7280;
      font-weight: 500;
      padding: 13px 15px;
      white-space: nowrap;
      border-top: 1px solid #F0F0F2;
      border-bottom: 1px solid #F0F0F2;
    }

    .data-table td {
      padding: 14px 15px;
      border-bottom: 1px solid #F0F0F2;
      vertical-align: middle;
    }

    .data-table tbody tr:last-child td {
      border-bottom: 0;
    }

    .data-table tbody tr:hover {
      background: #FAFAFB;
    }

    .modal {
      position: fixed;
      inset: 0;
      z-index: 70;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      background: rgba(17, 24, 39, .4);
      backdrop-filter: blur(5px);
    }

    .modal.open {
      display: flex;
    }

    .modal-panel {
      width: 100%;
      max-width: 540px;
      max-height: 90vh;
      overflow-y: auto;
      background: white;
      border-radius: 24px;
      padding: 24px;
      box-shadow: 0 24px 80px rgba(0, 0, 0, .15);
    }

    .stat-icon {
      display: grid;
      width: 43px;
      height: 43px;
      place-items: center;
      border-radius: 14px;
      background: #E8F5EC;
      color: #1E7B34;
    }

    .stat-icon svg {
      width: 22px;
      height: 22px;
    }

    :focus-visible {
      outline: 2px solid #1E7B34;
      outline-offset: 3px;
    }

    @media (max-width: 767px) {
      .card {
        padding: 17px;
      }

      .sidebar {
        display: none;
      }

      .sidebar.mobile-open {
        display: block;
        position: fixed;
        top: 65px;
        bottom: 0;
        left: 0;
        z-index: 50;
        width: 270px;
        overflow-y: auto;
        background: white;
        padding: 20px;
        box-shadow: 10px 0 30px #0001;
      }
    }

    @media print {

      header,
      .sidebar,
      .no-print,
      footer,
      button,
      .filter-area {
        display: none !important;
      }

      body,
      main {
        background: white !important;
      }

      .section-page {
        display: none !important;
      }

      .section-page.active {
        display: block !important;
      }

      .card {
        box-shadow: none;
        border: 1px solid #ddd;
        break-inside: avoid;
      }

      .table-wrap {
        overflow: visible;
      }

      .data-table {
        font-size: 10px;
      }
    }
  </style>
</head>

<body class="bg-ios-bg font-sans text-gray-900 antialiased">

  <!-- SVG ICONS -->
  <svg width="0" height="0" class="absolute" aria-hidden="true">
    <symbol id="i-leaf" viewBox="0 0 24 24">
      <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" />
      <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12" />
    </symbol>
    <symbol id="i-grid" viewBox="0 0 24 24">
      <rect x="3" y="3" width="7" height="7" rx="1.5" />
      <rect x="14" y="3" width="7" height="7" rx="1.5" />
      <rect x="3" y="14" width="7" height="7" rx="1.5" />
      <rect x="14" y="14" width="7" height="7" rx="1.5" />
    </symbol>
    <symbol id="i-users" viewBox="0 0 24 24">
      <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
      <circle cx="10" cy="7" r="4" />
      <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
    </symbol>
    <symbol id="i-scale" viewBox="0 0 24 24">
      <path d="M12 3v18M5 7h14M7 7l-4 7h8L7 7Zm10 0-4 7h8l-4-7Z" />
      <path d="M5 21h14" />
    </symbol>
    <symbol id="i-recycle" viewBox="0 0 24 24">
      <path d="m7 7 3-4 3 4M10 3h4l3 5" />
      <path d="m17 8 4 1-2 4M21 9l-3 6" />
      <path d="m7 17-4-1 2-4M3 16l3-6" />
      <path d="m7 17 3 4h5l2-4M10 21l-2-4" />
    </symbol>
    <symbol id="i-truck" viewBox="0 0 24 24">
      <path d="M2 6h12v11H2z" />
      <path d="M14 10h4l4 4v3h-8" />
      <circle cx="6.5" cy="18" r="2" />
      <circle cx="17.5" cy="18" r="2" />
    </symbol>
    <symbol id="i-chart" viewBox="0 0 24 24">
      <path d="M3 3v18h18" />
      <path d="m7 14 4-4 4 3 6-7" />
    </symbol>
    <symbol id="i-shield" viewBox="0 0 24 24">
      <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" />
      <path d="m9 12 2 2 4-4" />
    </symbol>
    <symbol id="i-wallet" viewBox="0 0 24 24">
      <rect x="2" y="5" width="20" height="16" rx="2" />
      <path d="M16 14h.01M2 9h20M6 5V3h12v2" />
    </symbol>
    <symbol id="i-search" viewBox="0 0 24 24">
      <circle cx="11" cy="11" r="7" />
      <path d="m20 20-4-4" />
    </symbol>
    <symbol id="i-plus" viewBox="0 0 24 24">
      <path d="M12 5v14M5 12h14" />
    </symbol>
    <symbol id="i-menu" viewBox="0 0 24 24">
      <path d="M4 6h16M4 12h16M4 18h16" />
    </symbol>
    <symbol id="i-bell" viewBox="0 0 24 24">
      <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
      <path d="M10 21h4" />
    </symbol>
    <symbol id="i-download" viewBox="0 0 24 24">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
      <path d="m7 10 5 5 5-5M12 15V3" />
    </symbol>
    <symbol id="i-edit" viewBox="0 0 24 24">
      <path d="M12 20h9" />
      <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z" />
    </symbol>
    <symbol id="i-trash" viewBox="0 0 24 24">
      <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6" />
      <path d="M10 11v5m4-5v5" />
    </symbol>
    <symbol id="i-eye" viewBox="0 0 24 24">
      <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
      <circle cx="12" cy="12" r="3" />
    </symbol>
    <symbol id="i-close" viewBox="0 0 24 24">
      <path d="m18 6-12 12M6 6l12 12" />
    </symbol>
  </svg>

  <!-- HEADER -->
  <header class="sticky top-0 z-40 border-b border-black/5 bg-white/90 backdrop-blur-xl">
    <div class="mx-auto flex max-w-[1600px] items-center justify-between gap-4 px-4 py-3 sm:px-6">

      <div class="flex items-center gap-3">
        <button id="mobile-menu" class="rounded-xl p-2 hover:bg-ios-fill md:hidden" aria-label="Buka menu">
          <svg class="ic h-5 w-5">
            <use href="#i-menu" />
          </svg>
        </button>

        <a href="#dashboard" class="flex items-center gap-2.5">
          <span class="grid h-9 w-9 place-items-center rounded-[22%] bg-brand text-white">
            <svg class="ic h-5 w-5">
              <use href="#i-leaf" />
            </svg>
          </span>
          <span class="text-[17px] font-bold tracking-tight">SetorIn</span>
          <span class="hidden rounded-full bg-ios-fill px-2.5 py-1 text-[10px] font-semibold text-gray-500 sm:inline-block">PENGELOLA</span>
        </a>
      </div>

      <div class="hidden items-center gap-3 sm:flex">
        <div class="relative">
          <svg class="ic absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400">
            <use href="#i-search" />
          </svg>
          <input id="global-search" class="w-48 rounded-full bg-ios-fill py-2 pl-9 pr-4 text-sm outline-none focus:ring-2 focus:ring-brand/30 lg:w-64" placeholder="Cari nasabah...">
        </div>

        <button id="notification-btn" class="relative grid h-10 w-10 place-items-center rounded-full hover:bg-ios-fill" aria-label="Notifikasi">
          <svg class="ic h-5 w-5 text-gray-600">
            <use href="#i-bell" />
          </svg>
          <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-amber-500"></span>
        </button>
      </div>

      <details class="relative">
        <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-full p-1 pr-2 hover:bg-ios-fill">
          <span class="grid h-9 w-9 place-items-center rounded-full bg-[#E8F5EC] text-sm font-bold text-brand"><?= htmlspecialchars($adminInitials ?: 'AD', ENT_QUOTES, 'UTF-8') ?></span>
          <span class="hidden text-left sm:block">
            <span class="block text-sm font-semibold"><?= htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="block text-xs text-gray-500">Admin utama</span>
          </span>
          <svg class="ic h-4 w-4 text-gray-400">
            <use href="#i-chevron" />
          </svg>
        </summary>
        <div class="absolute right-0 top-full z-50 mt-2 w-56 rounded-2xl border border-black/5 bg-white p-2 shadow-xl">
          <div class="px-3 py-2">
            <p class="text-sm font-semibold"><?= htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="text-xs text-gray-500"><?= htmlspecialchars($adminDisplayEmail, ENT_QUOTES, 'UTF-8') ?></p>
          </div>
          <hr class="my-1 border-black/5">
          <a href="petugas-akun.php" class="block w-full rounded-xl px-3 py-2 text-left text-sm hover:bg-ios-fill">Kelola akun petugas</a>
          <button id="admin-logout" class="w-full rounded-xl px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">Keluar</button>
        </div>
      </details>
    </div>
  </header>

  <div class="mx-auto flex max-w-[1600px] items-start">

    <!-- SIDEBAR -->
    <aside id="sidebar" class="sidebar sticky top-[65px] h-[calc(100vh-65px)] w-[250px] shrink-0 overflow-y-auto border-r border-black/5 bg-white px-4 py-6">
      <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[.15em] text-gray-400">Menu utama</p>

      <nav class="space-y-1">
        <button class="nav-link active" data-page="dashboard">
          <svg class="ic">
            <use href="#i-grid" />
          </svg> Dashboard
        </button>
        <button class="nav-link" data-page="nasabah">
          <svg class="ic">
            <use href="#i-users" />
          </svg> Manajemen nasabah
        </button>
        <button class="nav-link" data-page="setoran">
          <svg class="ic">
            <use href="#i-scale" />
          </svg> Input setoran
        </button>
        <button class="nav-link" data-page="harga">
          <svg class="ic">
            <use href="#i-recycle" />
          </svg> Jenis & harga sampah
        </button>
        <button class="nav-link" data-page="penjemputan">
          <svg class="ic">
            <use href="#i-truck" />
          </svg> Penjemputan
          <span id="pickup-count" class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">2</span>
        </button>
      </nav>

      <p class="mb-3 mt-8 px-3 text-[10px] font-bold uppercase tracking-[.15em] text-gray-400">Administrasi</p>

      <nav class="space-y-1">
        <button class="nav-link" data-page="laporan">
          <svg class="ic">
            <use href="#i-chart" />
          </svg> Laporan
        </button>
        <button class="nav-link" data-page="petugas">
          <svg class="ic">
            <use href="#i-shield" />
          </svg> Admin & petugas
        </button>
      </nav>

      <div class="mt-10 rounded-2xl bg-[#E8F5EC] p-4">
        <span class="grid h-9 w-9 place-items-center rounded-xl bg-white text-brand">
          <svg class="ic h-5 w-5">
            <use href="#i-leaf" />
          </svg>
        </span>
        <p class="mt-3 text-sm font-semibold text-brand-dark">Kelola lebih bijak</p>
        <p class="mt-1 text-xs leading-5 text-gray-600">Pantau aktivitas bank sampah dalam satu dashboard.</p>
      </div>

      <div class="mt-6 border-t border-black/5 pt-4">
        <p class="px-3 text-xs text-gray-400">SetorIn Admin v1.0</p>
      </div>
    </aside>

    <!-- MAIN -->
    <main class="min-w-0 flex-1 px-4 pb-12 pt-7 sm:px-6 lg:px-8">

      <!-- DASHBOARD -->
      <section id="page-dashboard" class="section-page active">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <p class="text-sm font-medium text-brand">Ringkasan pengelola</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">Dashboard</h1>
            <p id="today" class="mt-2 text-sm text-gray-500"></p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button class="btn-secondary" onclick="navigate('laporan')">
              <svg class="ic h-4 w-4">
                <use href="#i-chart" />
              </svg> Lihat laporan
            </button>
            <button class="btn-primary" onclick="navigate('setoran')">
              <svg class="ic h-4 w-4">
                <use href="#i-plus" />
              </svg> Input setoran
            </button>
          </div>
        </div>

        <div class="mt-7 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <div class="card">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-sm text-gray-500">Total nasabah aktif</p>
                <p id="stat-nasabah" class="mt-2 text-3xl font-bold tracking-tight">248</p>
                <p class="mt-2 text-xs text-gray-500">Akun nasabah aktif</p>
              </div>
              <span class="stat-icon"><svg class="ic">
                  <use href="#i-users" />
                </svg></span>
            </div>
          </div>

          <div class="card">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-sm text-gray-500">Sampah masuk</p>
                <p id="stat-berat" class="mt-2 text-3xl font-bold tracking-tight">1.020 kg</p>
                <p class="mt-2 text-xs text-gray-500">Akumulasi data setoran</p>
              </div>
              <span class="stat-icon"><svg class="ic">
                  <use href="#i-recycle" />
                </svg></span>
            </div>
          </div>

          <div class="card">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-sm text-gray-500">Perputaran saldo</p>
                <p id="stat-saldo" class="mt-2 text-2xl font-bold tracking-tight">Rp 3.366.000</p>
                <p class="mt-2 text-xs text-gray-500">Nilai kredit setoran</p>
              </div>
              <span class="stat-icon"><svg class="ic">
                  <use href="#i-wallet" />
                </svg></span>
            </div>
          </div>

          <div class="card">
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-sm text-gray-500">Request menunggu</p>
                <p id="stat-request" class="mt-2 text-3xl font-bold tracking-tight">2</p>
                <p class="mt-2 text-xs text-gray-500">Perlu penjadwalan</p>
              </div>
              <span class="stat-icon"><svg class="ic">
                  <use href="#i-truck" />
                </svg></span>
            </div>
          </div>
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[1.5fr_1fr]">
          <section class="card">
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h2 class="text-lg font-bold tracking-tight">Aktivitas setoran</h2>
                <p class="mt-1 text-sm text-gray-500">Berat sampah masuk per bulan</p>
              </div>
              <select id="dashboard-period" class="field w-auto py-2 text-xs">
                <option value="6">6 bulan terakhir</option>
                <option value="3">3 bulan terakhir</option>
              </select>
            </div>
            <div class="mt-5 h-64">
              <canvas id="chart-setoran" aria-label="Grafik berat sampah masuk"></canvas>
            </div>
          </section>

          <section class="card">
            <div>
              <h2 class="text-lg font-bold tracking-tight">Komposisi sampah</h2>
              <p class="mt-1 text-sm text-gray-500">Berdasarkan kategori</p>
            </div>
            <div class="mx-auto mt-4 h-52 max-w-[280px]">
              <canvas id="chart-kategori" aria-label="Grafik komposisi kategori sampah"></canvas>
            </div>
            <div id="category-legend" class="mt-3 space-y-3"></div>
          </section>
        </div>

        <div class="mt-5 grid gap-5 xl:grid-cols-2">
          <section class="overflow-hidden rounded-3xl border border-black/5 bg-white">
            <div class="flex items-center justify-between gap-3 px-5 py-5 sm:px-6">
              <div>
                <h2 class="font-bold">Setoran terbaru</h2>
                <p class="mt-1 text-xs text-gray-500">Aktivitas pencatatan sampah</p>
              </div>
              <button onclick="navigate('setoran')" class="text-sm font-semibold text-brand hover:underline">Lihat semua</button>
            </div>
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Nasabah</th>
                    <th>Kategori</th>
                    <th>Berat</th>
                    <th>Nilai</th>
                  </tr>
                </thead>
                <tbody id="recent-deposits"></tbody>
              </table>
            </div>
          </section>

          <section class="overflow-hidden rounded-3xl border border-black/5 bg-white">
            <div class="flex items-center justify-between gap-3 px-5 py-5 sm:px-6">
              <div>
                <h2 class="font-bold">Request penjemputan</h2>
                <p class="mt-1 text-xs text-gray-500">Perlu tindakan pengelola</p>
              </div>
              <button onclick="navigate('penjemputan')" class="text-sm font-semibold text-brand hover:underline">Kelola</button>
            </div>
            <div id="dashboard-pickups" class="divide-y divide-black/5"></div>
          </section>
        </div>
      </section>

      <!-- NASABAH -->
      <section id="page-nasabah" class="section-page">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 class="text-3xl font-bold tracking-tight">Manajemen nasabah</h1>
            <p class="mt-2 text-sm text-gray-500">Kelola data dan status keanggotaan nasabah.</p>
          </div>
          <button class="btn-primary" onclick="openMemberModal()">
            <svg class="ic h-4 w-4">
              <use href="#i-plus" />
            </svg> Tambah nasabah
          </button>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Total nasabah</p>
            <p id="member-total" class="mt-2 text-2xl font-bold">248</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Aktif</p>
            <p id="member-active" class="mt-2 text-2xl font-bold text-brand">246</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Nonaktif</p>
            <p id="member-inactive" class="mt-2 text-2xl font-bold">2</p>
          </div>
        </div>

        <section class="card mt-5 !p-0">
          <div class="filter-area flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
              <h2 class="font-bold">Daftar nasabah</h2>
              <p class="mt-1 text-xs text-gray-500">Cari berdasarkan nama, ID, atau email.</p>
            </div>
            <div class="flex flex-wrap gap-2">
              <input id="member-search" class="field min-w-0 sm:w-56" placeholder="Cari nasabah...">
              <select id="member-filter" class="field w-auto">
                <option value="all">Semua status</option>
                <option value="Aktif">Aktif</option>
                <option value="Nonaktif">Nonaktif</option>
              </select>
            </div>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>ID Nasabah</th>
                  <th>Nama</th>
                  <th>Email / Telepon</th>
                  <th>Saldo</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="member-table"></tbody>
            </table>
          </div>
          <div class="flex items-center justify-between gap-3 border-t border-black/5 px-5 py-4 text-xs text-gray-500">
            <span id="member-count">0 nasabah</span>
            <span>Data pratinjau</span>
          </div>
        </section>
      </section>

      <!-- INPUT SETORAN -->
      <section id="page-setoran" class="section-page">
        <div>
          <h1 class="text-3xl font-bold tracking-tight">Input setoran</h1>
          <p class="mt-2 text-sm text-gray-500">Catat hasil penimbangan dan hitung kredit nasabah otomatis.</p>
        </div>

        <div class="mt-6 grid items-start gap-5 xl:grid-cols-[1fr_340px]">
          <section class="card">
            <h2 class="text-lg font-bold">Formulir setoran baru</h2>
            <p class="mt-1 text-sm text-gray-500">Isi detail sampah yang disetorkan nasabah.</p>

            <form id="deposit-form" class="mt-6 space-y-5">
              <div>
                <label class="mb-2 block text-sm font-semibold" for="deposit-member">Pilih nasabah <span class="text-red-500">*</span></label>
                <select id="deposit-member" class="field" required>
                  <option value="">Pilih nasabah aktif</option>
                </select>
              </div>

              <div>
                <label class="mb-2 block text-sm font-semibold" for="deposit-category">Jenis sampah <span class="text-red-500">*</span></label>
                <select id="deposit-category" class="field" required>
                  <option value="">Pilih kategori sampah</option>
                </select>
                <p id="deposit-price-hint" class="mt-2 text-xs text-gray-500">Harga akan tampil setelah kategori dipilih.</p>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="mb-2 block text-sm font-semibold" for="deposit-weight">Berat sampah (kg) <span class="text-red-500">*</span></label>
                  <input id="deposit-weight" class="field" type="number" min="0.01" step="0.01" placeholder="Contoh: 3.5" required>
                </div>
                <div>
                  <label class="mb-2 block text-sm font-semibold" for="deposit-date">Tanggal setoran</label>
                  <input id="deposit-date" class="field" type="date" required>
                </div>
              </div>

              <div>
                <label class="mb-2 block text-sm font-semibold" for="deposit-notes">Catatan (opsional)</label>
                <textarea id="deposit-notes" class="field resize-y" rows="3" placeholder="Catatan kondisi sampah atau penimbangan..."></textarea>
              </div>

              <div class="rounded-2xl bg-[#F5F9F6] p-5">
                <p class="text-sm font-semibold text-gray-700">Ringkasan nilai setoran</p>
                <div class="mt-4 flex items-center justify-between gap-3">
                  <span class="text-sm text-gray-500">Berat</span>
                  <span id="calc-weight" class="font-semibold">0 kg</span>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                  <span class="text-sm text-gray-500">Harga per kg</span>
                  <span id="calc-price" class="font-semibold">Rp 0</span>
                </div>
                <div class="mt-4 border-t border-green-200 pt-4">
                  <div class="flex items-center justify-between gap-3">
                    <span class="text-sm font-semibold">Total kredit nasabah</span>
                    <span id="calc-total" class="text-2xl font-bold text-brand">Rp 0</span>
                  </div>
                </div>
              </div>

              <div class="flex flex-wrap justify-end gap-2">
                <button type="reset" class="btn-secondary">Reset</button>
                <button type="submit" class="btn-primary">
                  <svg class="ic h-4 w-4">
                    <use href="#i-plus" />
                  </svg> Simpan setoran
                </button>
              </div>
            </form>
          </section>

          <div class="space-y-5">
            <section class="card">
              <span class="stat-icon"><svg class="ic">
                  <use href="#i-scale" />
                </svg></span>
              <h2 class="mt-4 font-bold">Panduan penimbangan</h2>
              <ul class="mt-3 space-y-3 text-sm leading-6 text-gray-600">
                <li>01. Pastikan identitas nasabah benar.</li>
                <li>02. Pilih jenis sampah sesuai kategori.</li>
                <li>03. Masukkan berat bersih setelah dikurangi wadah.</li>
                <li>04. Periksa total kredit sebelum menyimpan.</li>
              </ul>
            </section>

            <section class="card">
              <h2 class="font-bold">Informasi harga</h2>
              <p class="mt-2 text-sm leading-6 text-gray-500">Nilai setoran menggunakan harga aktif pada kategori sampah yang dipilih.</p>
              <button onclick="navigate('harga')" class="mt-4 text-sm font-semibold text-brand hover:underline">Kelola harga sampah →</button>
            </section>
          </div>
        </div>

        <section class="card mt-5 !p-0">
          <div class="px-5 py-5 sm:px-6">
            <h2 class="font-bold">Riwayat setoran</h2>
            <p class="mt-1 text-xs text-gray-500">Data setoran terbaru.</p>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Tanggal</th>
                  <th>Nasabah</th>
                  <th>Kategori</th>
                  <th>Berat</th>
                  <th>Harga/kg</th>
                  <th>Nilai</th>
                </tr>
              </thead>
              <tbody id="deposit-table"></tbody>
            </table>
          </div>
        </section>
      </section>

      <!-- JENIS DAN HARGA -->
      <section id="page-harga" class="section-page">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 class="text-3xl font-bold tracking-tight">Jenis & harga sampah</h1>
            <p class="mt-2 text-sm text-gray-500">Atur kategori sampah dan nilai pembelian per kilogram.</p>
          </div>
          <button class="btn-primary" onclick="openPriceModal()">
            <svg class="ic h-4 w-4">
              <use href="#i-plus" />
            </svg> Tambah jenis sampah
          </button>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Total kategori</p>
            <p id="price-total" class="mt-2 text-2xl font-bold">9</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Kategori aktif</p>
            <p id="price-active" class="mt-2 text-2xl font-bold text-brand">9</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Harga tertinggi</p>
            <p id="price-high" class="mt-2 text-2xl font-bold">Rp 8.000</p>
          </div>
        </div>

        <section class="card mt-5 !p-0">
          <div class="px-5 py-5 sm:px-6">
            <h2 class="font-bold">Daftar kategori dan harga aktif</h2>
            <p class="mt-1 text-xs text-gray-500">Perubahan harga dicatat pada riwayat.</p>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Jenis sampah</th>
                  <th>Harga per kg</th>
                  <th>Status</th>
                  <th>Terakhir diubah</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="price-table"></tbody>
            </table>
          </div>
        </section>

        <section class="card mt-5 !p-0">
          <div class="px-5 py-5 sm:px-6">
            <h2 class="font-bold">Riwayat perubahan harga</h2>
            <p class="mt-1 text-xs text-gray-500">Log perubahan harga kategori sampah.</p>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Jenis sampah</th>
                  <th>Harga sebelumnya</th>
                  <th>Harga baru</th>
                  <th>Diubah oleh</th>
                </tr>
              </thead>
              <tbody id="price-history-table"></tbody>
            </table>
          </div>
        </section>
      </section>

      <!-- PENJEMPUTAN -->
      <section id="page-penjemputan" class="section-page">
        <div>
          <h1 class="text-3xl font-bold tracking-tight">Manajemen penjemputan</h1>
          <p class="mt-2 text-sm text-gray-500">Atur permintaan, jadwal kunjungan, dan status penjemputan.</p>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Total request</p>
            <p id="pickup-total" class="mt-2 text-2xl font-bold">4</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Menunggu</p>
            <p id="pickup-wait" class="mt-2 text-2xl font-bold text-amber-700">2</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Dijadwalkan</p>
            <p id="pickup-scheduled" class="mt-2 text-2xl font-bold text-teal-700">1</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Selesai</p>
            <p id="pickup-done" class="mt-2 text-2xl font-bold text-brand">1</p>
          </div>
        </div>

        <section class="card mt-5 !p-0">
          <div class="filter-area flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
              <h2 class="font-bold">Daftar permintaan</h2>
              <p class="mt-1 text-xs text-gray-500">Jadwalkan dan perbarui status penjemputan.</p>
            </div>
            <select id="pickup-filter" class="field sm:w-48">
              <option value="all">Semua status</option>
              <option value="Menunggu">Menunggu</option>
              <option value="Dijadwalkan">Dijadwalkan</option>
              <option value="Selesai">Selesai</option>
              <option value="Dibatalkan">Dibatalkan</option>
            </select>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>ID Request</th>
                  <th>Nasabah</th>
                  <th>Alamat</th>
                  <th>Perkiraan</th>
                  <th>Jadwal</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="pickup-table"></tbody>
            </table>
          </div>
        </section>
      </section>

      <!-- LAPORAN -->
      <section id="page-laporan" class="section-page">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 class="text-3xl font-bold tracking-tight">Laporan</h1>
            <p class="mt-2 text-sm text-gray-500">Ringkasan transaksi, saldo, stok, dan aktivitas operasional.</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <button onclick="exportReport()" class="btn-secondary">
              <svg class="ic h-4 w-4">
                <use href="#i-download" />
              </svg> Ekspor Excel / CSV
            </button>
            <button onclick="window.print()" class="btn-primary">
              <svg class="ic h-4 w-4">
                <use href="#i-download" />
              </svg> Cetak / PDF
            </button>
          </div>
        </div>

        <section class="card filter-area mt-6">
          <h2 class="font-bold">Filter laporan</h2>
          <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div>
              <label class="mb-2 block text-sm font-medium" for="report-type">Jenis laporan</label>
              <select id="report-type" class="field">
                <option value="setoran">Laporan setoran</option>
                <option value="saldo">Saldo nasabah</option>
                <option value="stok">Stok sampah</option>
                <option value="penjualan">Penjualan sampah</option>
              </select>
            </div>
            <div>
              <label class="mb-2 block text-sm font-medium" for="report-start">Tanggal mulai</label>
              <input id="report-start" class="field" type="date">
            </div>
            <div>
              <label class="mb-2 block text-sm font-medium" for="report-end">Tanggal akhir</label>
              <input id="report-end" class="field" type="date">
            </div>
            <div class="flex items-end">
              <button onclick="renderReport()" class="btn-primary w-full">Terapkan filter</button>
            </div>
          </div>
        </section>

        <div class="mt-5 grid gap-4 sm:grid-cols-3">
          <div class="card !p-5">
            <p id="report-label-1" class="text-sm text-gray-500">Total transaksi</p>
            <p id="report-stat-1" class="mt-2 text-2xl font-bold">0</p>
          </div>
          <div class="card !p-5">
            <p id="report-label-2" class="text-sm text-gray-500">Total berat</p>
            <p id="report-stat-2" class="mt-2 text-2xl font-bold">0 kg</p>
          </div>
          <div class="card !p-5">
            <p id="report-label-3" class="text-sm text-gray-500">Total nilai</p>
            <p id="report-stat-3" class="mt-2 text-2xl font-bold text-brand">Rp 0</p>
          </div>
        </div>

        <section class="card mt-5 !p-0">
          <div class="px-5 py-5 sm:px-6">
            <h2 id="report-table-title" class="font-bold">Rincian laporan setoran</h2>
            <p id="report-description" class="mt-1 text-xs text-gray-500">Data sesuai periode yang dipilih.</p>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead id="report-head"></thead>
              <tbody id="report-body"></tbody>
            </table>
          </div>
        </section>
      </section>

      <!-- ADMIN DAN PETUGAS -->
      <section id="page-petugas" class="section-page">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div>
            <h1 class="text-3xl font-bold tracking-tight">Admin & petugas</h1>
            <p class="mt-2 text-sm text-gray-500">Kelola akun operasional dan pembagian hak akses.</p>
          </div>
          <button class="btn-primary" onclick="openStaffModal()">
            <svg class="ic h-4 w-4">
              <use href="#i-plus" />
            </svg> Tambah akun
          </button>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Total akun</p>
            <p id="staff-total" class="mt-2 text-2xl font-bold">3</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Admin utama</p>
            <p id="staff-admin" class="mt-2 text-2xl font-bold">1</p>
          </div>
          <div class="card !p-5">
            <p class="text-sm text-gray-500">Petugas timbang</p>
            <p id="staff-operator" class="mt-2 text-2xl font-bold">2</p>
          </div>
        </div>

        <section class="card mt-5 !p-0">
          <div class="px-5 py-5 sm:px-6">
            <h2 class="font-bold">Daftar akun</h2>
            <p class="mt-1 text-xs text-gray-500">Akun admin dan petugas dari database.</p>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Nama</th>
                  <th>Email</th>
                  <th>Peran</th>
                  <th>Hak akses</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody id="staff-table"></tbody>
            </table>
          </div>
        </section>

        <section class="card mt-5">
          <h2 class="font-bold">Pembagian hak akses</h2>
          <p class="mt-1 text-sm text-gray-500">Gambaran akses setiap peran dalam aplikasi.</p>
          <div class="mt-5 overflow-x-auto">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Modul</th>
                  <th>Admin utama</th>
                  <th>Petugas timbang</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Dashboard</td>
                  <td class="text-brand">Penuh</td>
                  <td class="text-brand">Lihat</td>
                </tr>
                <tr>
                  <td>Manajemen nasabah</td>
                  <td class="text-brand">Penuh</td>
                  <td>Lihat data</td>
                </tr>
                <tr>
                  <td>Input setoran</td>
                  <td class="text-brand">Penuh</td>
                  <td class="text-brand">Input</td>
                </tr>
                <tr>
                  <td>Jenis & harga sampah</td>
                  <td class="text-brand">Penuh</td>
                  <td>Lihat</td>
                </tr>
                <tr>
                  <td>Penjemputan</td>
                  <td class="text-brand">Penuh</td>
                  <td>Perbarui status</td>
                </tr>
                <tr>
                  <td>Laporan</td>
                  <td class="text-brand">Penuh</td>
                  <td>Terbatas</td>
                </tr>
                <tr>
                  <td>Manajemen akun</td>
                  <td class="text-brand">Penuh</td>
                  <td class="text-gray-400">Tidak ada</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </section>

      <footer class="mt-10 border-t border-black/5 py-6 text-center text-xs text-gray-400">
        © 2026 SetorIn · Sistem Informasi Manajemen Bank Sampah
        <p class="mt-1">Terhubung ke database SetorIn.</p>
      </footer>
    </main>
  </div>

  <!-- MODAL NASABAH -->
  <div id="member-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="member-modal-title">
    <div class="modal-panel">
      <div class="flex items-center justify-between gap-3">
        <h2 id="member-modal-title" class="text-xl font-bold">Tambah nasabah</h2>
        <button onclick="closeModal('member-modal')" class="rounded-full p-2 hover:bg-ios-fill" aria-label="Tutup">
          <svg class="ic h-5 w-5">
            <use href="#i-close" />
          </svg>
        </button>
      </div>
      <form id="member-form" class="mt-5 space-y-4">
        <input id="member-edit-id" type="hidden">
        <div><label class="mb-2 block text-sm font-medium">Nama lengkap</label><input id="member-name" class="field" required placeholder="Nama nasabah"></div>
        <div><label class="mb-2 block text-sm font-medium">Email</label><input id="member-email" type="email" class="field" required placeholder="nama@email.com"></div>
        <div><label class="mb-2 block text-sm font-medium">Nomor telepon</label><input id="member-phone" type="tel" class="field" required placeholder="08xxxxxxxxxx"></div>
        <div><label class="mb-2 block text-sm font-medium">Alamat</label><textarea id="member-address" class="field" rows="2" required placeholder="Alamat lengkap"></textarea></div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-secondary" onclick="closeModal('member-modal')">Batal</button>
          <button type="submit" class="btn-primary">Simpan nasabah</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL DETAIL NASABAH -->
  <div id="detail-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="detail-title">
    <div class="modal-panel">
      <div class="flex items-center justify-between">
        <h2 id="detail-title" class="text-xl font-bold">Detail nasabah</h2>
        <button onclick="closeModal('detail-modal')" class="rounded-full p-2 hover:bg-ios-fill" aria-label="Tutup">
          <svg class="ic h-5 w-5">
            <use href="#i-close" />
          </svg>
        </button>
      </div>
      <div id="member-detail" class="mt-5"></div>
    </div>
  </div>

  <!-- MODAL HARGA -->
  <div id="price-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="price-modal-title">
    <div class="modal-panel">
      <div class="flex items-center justify-between">
        <h2 id="price-modal-title" class="text-xl font-bold">Tambah jenis sampah</h2>
        <button onclick="closeModal('price-modal')" class="rounded-full p-2 hover:bg-ios-fill" aria-label="Tutup">
          <svg class="ic h-5 w-5">
            <use href="#i-close" />
          </svg>
        </button>
      </div>
      <form id="price-form" class="mt-5 space-y-4">
        <input id="price-edit-id" type="hidden">
        <div><label class="mb-2 block text-sm font-medium">Nama kategori</label><input id="price-name" class="field" required placeholder="Contoh: Plastik PET"></div>
        <div><label class="mb-2 block text-sm font-medium">Harga per kg (Rp)</label><input id="price-value" class="field" type="number" min="0" step="1" required placeholder="3000"></div>
        <div><label class="mb-2 block text-sm font-medium">Status kategori</label><select id="price-status" class="field">
            <option>Aktif</option>
            <option>Nonaktif</option>
          </select></div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-secondary" onclick="closeModal('price-modal')">Batal</button>
          <button type="submit" class="btn-primary">Simpan harga</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL JADWAL -->
  <div id="pickup-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="pickup-modal-title">
    <div class="modal-panel">
      <div class="flex items-center justify-between">
        <h2 id="pickup-modal-title" class="text-xl font-bold">Jadwalkan penjemputan</h2>
        <button onclick="closeModal('pickup-modal')" class="rounded-full p-2 hover:bg-ios-fill" aria-label="Tutup">
          <svg class="ic h-5 w-5">
            <use href="#i-close" />
          </svg>
        </button>
      </div>
      <form id="pickup-form" class="mt-5 space-y-4">
        <input id="pickup-edit-id" type="hidden">
        <div><label class="mb-2 block text-sm font-medium">Tanggal</label><input id="pickup-date" class="field" type="date" required></div>
        <div><label class="mb-2 block text-sm font-medium">Waktu</label><input id="pickup-time" class="field" type="time" required></div>
        <div><label class="mb-2 block text-sm font-medium">Petugas</label><select id="pickup-officer" class="field" required></select></div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-secondary" onclick="closeModal('pickup-modal')">Batal</button>
          <button type="submit" class="btn-primary">Simpan jadwal</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL AKUN -->
  <div id="staff-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="staff-modal-title">
    <div class="modal-panel">
      <div class="flex items-center justify-between">
        <h2 id="staff-modal-title" class="text-xl font-bold">Tambah akun</h2>
        <button onclick="closeModal('staff-modal')" class="rounded-full p-2 hover:bg-ios-fill" aria-label="Tutup">
          <svg class="ic h-5 w-5">
            <use href="#i-close" />
          </svg>
        </button>
      </div>
      <form id="staff-form" class="mt-5 space-y-4">
        <input id="staff-edit-id" type="hidden">
        <div><label class="mb-2 block text-sm font-medium">Nama lengkap</label><input id="staff-name" class="field" required placeholder="Nama petugas"></div>
        <div><label class="mb-2 block text-sm font-medium">Email</label><input id="staff-email" type="email" class="field" required placeholder="petugas@setorin.id"></div>
        <div><label class="mb-2 block text-sm font-medium">Peran</label><select id="staff-role" class="field">
            <option>Petugas timbang</option>
            <option>Admin utama</option>
          </select></div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-secondary" onclick="closeModal('staff-modal')">Batal</button>
          <button type="submit" class="btn-primary">Simpan akun</button>
        </div>
      </form>
    </div>
  </div>

  <!-- TOAST -->
  <div id="toast" class="fixed bottom-5 left-1/2 z-[100] hidden max-w-[calc(100%-32px)] -translate-x-1/2 rounded-2xl bg-[#173D25] px-5 py-3.5 text-sm font-medium text-white shadow-xl" role="status"></div>

  <script>
    const rupiah = n => new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      maximumFractionDigits: 0
    }).format(n);

    const number = n => new Intl.NumberFormat('id-ID', {
      maximumFractionDigits: 2
    }).format(n);

    const todayISO = () => {
      const d = new Date();
      return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
    };

    const escapeHTML = value => String(value ?? '').replace(/[&<>"']/g, c => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[c]);

    let members = [];
    let categories = [];
    let deposits = [];
    let pickups = [];
    let staff = [];
    let priceHistory = [];

    async function api(action, data = {}) {
      const response = await fetch('admin.php?action=' + encodeURIComponent(action), {
        method: action === 'load' ? 'GET' : 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: action === 'load' ? undefined : JSON.stringify(data)
      });
      const raw = await response.text();
      let result;
      try {
        result = JSON.parse(raw);
      } catch (parseError) {
        const preview = raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 220);
        const endpoint = new URL('admin.php?action=' + encodeURIComponent(action), window.location.href).href;
        throw new Error(
          'Endpoint PHP tidak mengembalikan JSON. URL: ' + endpoint +
          '. Periksa apakah folder project berada langsung di C:\\laragon\\www\\SetorIn, Apache aktif, dan endpoint bisa dibuka. Respons server: ' +
          (preview || '(kosong)')
        );
      }
      if (!response.ok || result.success === false) throw new Error(result.message || 'Permintaan gagal.');
      return result;
    }

    async function loadData() {
      const data = await api('load');
      members = data.members || [];
      categories = data.categories || [];
      deposits = data.deposits || [];
      pickups = data.pickups || [];
      staff = data.staff || [];
      priceHistory = data.priceHistory || [];
    }

    async function saveAndRefresh(successMessage) {
      await loadData();
      renderAll();
      if (successMessage) showToast(successMessage);
    }

    const memberById = id => members.find(m => m.id === id);
    const categoryById = id => categories.find(c => c.id === id);
    const memberName = id => memberById(id)?.name || 'Nasabah tidak ditemukan';
    const categoryName = id => categoryById(id)?.name || 'Kategori tidak ditemukan';

    const dateText = value => {
      if (!value) return '—';
      const d = new Date(value + 'T00:00:00');
      return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
      });
    };

    const statusClass = status => ({
      'Aktif': 'status-active',
      'Selesai': 'status-active',
      'Menunggu': 'status-wait',
      'Dijadwalkan': 'status-process',
      'Diproses': 'status-process',
      'Nonaktif': 'status-inactive',
      'Dibatalkan': 'status-danger'
    } [status] || 'status-inactive');

    const badge = status => `<span class="status ${statusClass(status)}">${escapeHTML(status)}</span>`;

    function showToast(message) {
      const toast = document.getElementById('toast');
      toast.textContent = message;
      toast.classList.remove('hidden');
      clearTimeout(showToast.timer);
      showToast.timer = setTimeout(() => toast.classList.add('hidden'), 2800);
    }

    function openModal(id) {
      document.getElementById(id).classList.add('open');
    }

    function closeModal(id) {
      document.getElementById(id).classList.remove('open');
    }

    document.querySelectorAll('.modal').forEach(modal => {
      modal.addEventListener('click', e => {
        if (e.target === modal) modal.classList.remove('open');
      });
    });

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open'));
      }
    });

    const pageTitles = {
      dashboard: 'Dashboard',
      nasabah: 'Manajemen nasabah',
      setoran: 'Input setoran',
      harga: 'Jenis & harga sampah',
      penjemputan: 'Manajemen penjemputan',
      laporan: 'Laporan',
      petugas: 'Admin & petugas'
    };

    function navigate(page) {
      if (!pageTitles[page]) return;

      document.querySelectorAll('.section-page').forEach(s => s.classList.remove('active'));
      document.getElementById('page-' + page).classList.add('active');

      document.querySelectorAll('.nav-link[data-page]').forEach(b => {
        b.classList.toggle('active', b.dataset.page === page);
      });

      document.title = pageTitles[page] + ' – SetorIn';
      history.replaceState(null, '', '#' + page);

      document.getElementById('sidebar').classList.remove('mobile-open');
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });

      if (page === 'laporan') renderReport();
      if (page === 'dashboard') setTimeout(updateCharts, 50);
    }

    document.querySelectorAll('.nav-link[data-page]').forEach(btn => {
      btn.addEventListener('click', () => navigate(btn.dataset.page));
    });

    document.getElementById('mobile-menu').addEventListener('click', () => {
      document.getElementById('sidebar').classList.toggle('mobile-open');
    });

    document.getElementById('global-search').addEventListener('input', e => {
      navigate('nasabah');
      document.getElementById('member-search').value = e.target.value;
      renderMembers();
    });

    document.getElementById('notification-btn').addEventListener('click', () => {
      navigate('penjemputan');
      showToast('Menampilkan daftar permintaan penjemputan.');
    });

    let chartSetoran = null;
    let chartKategori = null;

    function getCategoryTotals() {
      return categories.map(c => ({
        name: c.name,
        weight: deposits.filter(d => d.categoryId === c.id).reduce((sum, d) => sum + d.weight, 0)
      })).filter(c => c.weight > 0);
    }

    function renderDashboard() {
      const activeMembers = members.filter(m => m.status === 'Aktif').length;
      const totalWeight = deposits.reduce((sum, d) => sum + d.weight, 0);
      const totalValue = deposits.reduce((sum, d) => sum + d.total, 0);
      const pending = pickups.filter(p => p.status === 'Menunggu').length;

      document.getElementById('stat-nasabah').textContent = number(activeMembers);
      document.getElementById('stat-berat').textContent = number(totalWeight) + ' kg';
      document.getElementById('stat-saldo').textContent = rupiah(totalValue);
      document.getElementById('stat-request').textContent = pending;
      document.getElementById('pickup-count').textContent = pending;

      document.getElementById('recent-deposits').innerHTML = deposits.slice(0, 5).map(d => `
        <tr>
          <td><span class="font-semibold">${escapeHTML(memberName(d.memberId))}</span><span class="mt-1 block text-[11px] text-gray-400">${escapeHTML(d.id)}</span></td>
          <td>${escapeHTML(categoryName(d.categoryId))}</td>
          <td class="whitespace-nowrap">${number(d.weight)} kg</td>
          <td class="whitespace-nowrap font-semibold text-brand">${rupiah(d.total)}</td>
        </tr>
      `).join('') || '<tr><td colspan="4" class="py-8 text-center text-gray-400">Belum ada setoran.</td></tr>';

      const pendingPickups = pickups.filter(p => p.status === 'Menunggu' || p.status === 'Dijadwalkan');

      document.getElementById('dashboard-pickups').innerHTML = pendingPickups.slice(0, 4).map(p => `
        <div class="flex items-center justify-between gap-3 px-5 py-4 sm:px-6">
          <div class="min-w-0">
            <p class="truncate text-sm font-semibold">${escapeHTML(memberName(p.memberId))}</p>
            <p class="mt-1 truncate text-xs text-gray-500">${escapeHTML(p.address)}</p>
            <p class="mt-1 text-xs text-gray-500">${p.estimate} kg · ${p.date ? dateText(p.date) : 'Belum dijadwalkan'}</p>
          </div>
          <div class="shrink-0">${badge(p.status)}</div>
        </div>
      `).join('') || '<p class="p-6 text-sm text-gray-400">Tidak ada request aktif.</p>';

      renderCategoryLegend();
      updateCharts();
    }

    function renderCategoryLegend() {
      const totals = getCategoryTotals();
      const total = totals.reduce((s, c) => s + c.weight, 0) || 1;
      const colors = ['#1E7B34', '#34D399', '#5FCB7D', '#86EFAC', '#F2B84B', '#F59E0B', '#60A5FA', '#A78BFA', '#EC4899'];

      document.getElementById('category-legend').innerHTML = totals.map((c, i) => `
        <div class="flex items-center gap-3">
          <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background:${colors[i%colors.length]}"></span>
          <span class="flex-1 text-sm">${escapeHTML(c.name)}</span>
          <span class="text-sm font-semibold">${number(c.weight)} kg</span>
          <span class="w-10 text-right text-xs text-gray-400">${Math.round(c.weight/total*100)}%</span>
        </div>
      `).join('') || '<p class="text-sm text-gray-400">Belum ada data.</p>';
    }

    function updateCharts() {
      if (!window.Chart) return;

      const months = [];
      const weights = [];
      const period = Number(document.getElementById('dashboard-period').value || 6);
      const now = new Date();

      for (let i = period - 1; i >= 0; i--) {
        const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
        months.push(d.toLocaleDateString('id-ID', {
          month: 'short',
          year: '2-digit'
        }));

        const key = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}`;
        weights.push(deposits.filter(x => x.date.startsWith(key)).reduce((sum, x) => sum + x.weight, 0));
      }

      const ctx1 = document.getElementById('chart-setoran');
      if (chartSetoran) chartSetoran.destroy();

      chartSetoran = new Chart(ctx1, {
        type: 'bar',
        data: {
          labels: months,
          datasets: [{
            label: 'Berat sampah',
            data: weights,
            backgroundColor: '#1E7B34',
            borderRadius: 7,
            maxBarThickness: 38
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false
            }
          },
          scales: {
            x: {
              grid: {
                display: false
              },
              border: {
                display: false
              }
            },
            y: {
              beginAtZero: true,
              grid: {
                color: '#F0F0F2'
              },
              border: {
                display: false
              },
              ticks: {
                callback: v => v + ' kg'
              }
            }
          }
        }
      });

      const totals = getCategoryTotals();
      const colors = ['#1E7B34', '#34D399', '#5FCB7D', '#86EFAC', '#F2B84B', '#F59E0B', '#60A5FA', '#A78BFA', '#EC4899'];
      const ctx2 = document.getElementById('chart-kategori');

      if (chartKategori) chartKategori.destroy();

      chartKategori = new Chart(ctx2, {
        type: 'doughnut',
        data: {
          labels: totals.map(x => x.name),
          datasets: [{
            data: totals.map(x => x.weight),
            backgroundColor: totals.map((_, i) => colors[i % colors.length]),
            borderColor: '#FFFFFF',
            borderWidth: 3
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '68%',
          plugins: {
            legend: {
              display: false
            }
          }
        }
      });
    }

    document.getElementById('dashboard-period').addEventListener('change', updateCharts);

    function renderMembers() {
      const query = document.getElementById('member-search').value.toLowerCase().trim();
      const filter = document.getElementById('member-filter').value;

      const filtered = members.filter(m => {
        const matches = [m.id, m.name, m.email, m.phone].some(x => String(x).toLowerCase().includes(query));
        return matches && (filter === 'all' || m.status === filter);
      });

      document.getElementById('member-table').innerHTML = filtered.map(m => `
        <tr>
          <td class="whitespace-nowrap font-medium text-gray-500">${escapeHTML(m.id)}</td>
          <td><span class="font-semibold">${escapeHTML(m.name)}</span><span class="mt-1 block text-xs text-gray-400">${escapeHTML(m.address)}</span></td>
          <td><span class="block">${escapeHTML(m.email)}</span><span class="mt-1 block text-xs text-gray-400">${escapeHTML(m.phone)}</span></td>
          <td class="whitespace-nowrap font-semibold">${rupiah(m.balance)}</td>
          <td>${badge(m.status)}</td>
          <td><div class="flex items-center gap-1">
            <button title="Detail" onclick="showMemberDetail('${m.id}')" class="rounded-lg p-2 text-gray-500 hover:bg-ios-fill hover:text-brand"><svg class="ic h-4 w-4"><use href="#i-eye"/></svg></button>
            <button title="Edit" onclick="editMember('${m.id}')" class="rounded-lg p-2 text-gray-500 hover:bg-ios-fill hover:text-brand"><svg class="ic h-4 w-4"><use href="#i-edit"/></svg></button>
            <button title="Ubah status" onclick="toggleMember('${m.id}')" class="rounded-lg p-2 text-gray-500 hover:bg-ios-fill"><svg class="ic h-4 w-4"><use href="#i-shield"/></svg></button>
          </div></td>
        </tr>
      `).join('') || '<tr><td colspan="6" class="py-10 text-center text-gray-400">Nasabah tidak ditemukan.</td></tr>';

      document.getElementById('member-total').textContent = members.length;
      document.getElementById('member-active').textContent = members.filter(m => m.status === 'Aktif').length;
      document.getElementById('member-inactive').textContent = members.filter(m => m.status === 'Nonaktif').length;
      document.getElementById('member-count').textContent = `${filtered.length} nasabah ditampilkan`;
      refreshMemberOptions();
    }

    document.getElementById('member-search').addEventListener('input', renderMembers);
    document.getElementById('member-filter').addEventListener('change', renderMembers);

    function openMemberModal(id = '') {
      document.getElementById('member-form').reset();
      document.getElementById('member-edit-id').value = id;
      document.getElementById('member-modal-title').textContent = id ? 'Edit nasabah' : 'Tambah nasabah';

      if (id) {
        const m = memberById(id);
        if (!m) return;
        document.getElementById('member-name').value = m.name;
        document.getElementById('member-email').value = m.email;
        document.getElementById('member-phone').value = m.phone;
        document.getElementById('member-address').value = m.address;
      }

      openModal('member-modal');
    }

    function editMember(id) {
      openMemberModal(id);
    }

    document.getElementById('member-form').addEventListener('submit', async e => {
      e.preventDefault();
      const id = document.getElementById('member-edit-id').value;
      const data = {
        id,
        name: document.getElementById('member-name').value.trim(),
        email: document.getElementById('member-email').value.trim(),
        phone: document.getElementById('member-phone').value.trim(),
        address: document.getElementById('member-address').value.trim()
      };
      try {
        await api('member_save', data);
        closeModal('member-modal');
        await saveAndRefresh(id ? 'Data nasabah berhasil diperbarui.' : 'Nasabah baru berhasil ditambahkan.');
      } catch (err) {
        showToast(err.message);
      }
    });

    async function toggleMember(id) {
      const m = memberById(id);
      if (!m) return;
      const next = m.status === 'Aktif' ? 'Nonaktif' : 'Aktif';
      if (!confirm(`Ubah status ${m.name} menjadi ${next}?`)) return;
      try {
        await api('member_status', {
          id,
          status: next
        });
        await saveAndRefresh(`Status nasabah diubah menjadi ${next}.`);
      } catch (err) {
        showToast(err.message);
      }
    }

    function showMemberDetail(id) {
      const m = memberById(id);
      if (!m) return;

      const history = deposits.filter(d => d.memberId === id);
      const totalWeight = history.reduce((s, d) => s + d.weight, 0);
      const totalValue = history.reduce((s, d) => s + d.total, 0);

      document.getElementById('member-detail').innerHTML = `
        <div class="rounded-2xl bg-[#F5F9F6] p-5">
          <div class="flex items-center gap-3">
            <span class="grid h-12 w-12 place-items-center rounded-full bg-white text-lg font-bold text-brand">${escapeHTML(m.name.split(' ').map(w=>w[0]).slice(0,2).join('').toUpperCase())}</span>
            <div><h3 class="font-bold">${escapeHTML(m.name)}</h3><p class="text-xs text-gray-500">${escapeHTML(m.id)}</p></div>
          </div>
          <div class="mt-4">${badge(m.status)}</div>
        </div>
        <dl class="mt-5 space-y-4 text-sm">
          <div><dt class="text-gray-500">Email</dt><dd class="mt-1 font-medium">${escapeHTML(m.email)}</dd></div>
          <div><dt class="text-gray-500">Telepon</dt><dd class="mt-1 font-medium">${escapeHTML(m.phone)}</dd></div>
          <div><dt class="text-gray-500">Alamat</dt><dd class="mt-1 font-medium">${escapeHTML(m.address)}</dd></div>
          <div><dt class="text-gray-500">Saldo saat ini</dt><dd class="mt-1 text-lg font-bold text-brand">${rupiah(m.balance)}</dd></div>
        </dl>
        <div class="mt-5 grid grid-cols-2 gap-3">
          <div class="rounded-2xl bg-ios-bg p-4"><p class="text-xs text-gray-500">Total setoran</p><p class="mt-1 text-xl font-bold">${history.length} kali</p></div>
          <div class="rounded-2xl bg-ios-bg p-4"><p class="text-xs text-gray-500">Berat tercatat</p><p class="mt-1 text-xl font-bold">${number(totalWeight)} kg</p></div>
        </div>
        <p class="mt-3 text-xs text-gray-500">Nilai historis setoran: ${rupiah(totalValue)}</p>
        <button onclick="closeModal('detail-modal')" class="btn-primary mt-5 w-full">Tutup detail</button>
      `;

      openModal('detail-modal');
    }

    function renderPrices() {
      document.getElementById('price-table').innerHTML = categories.map(c => `
        <tr>
          <td class="font-medium text-gray-500">${escapeHTML(c.id)}</td>
          <td class="font-semibold">${escapeHTML(c.name)}</td>
          <td class="whitespace-nowrap font-semibold">${rupiah(c.price)}</td>
          <td>${badge(c.status)}</td>
          <td class="whitespace-nowrap text-gray-500">${dateText(c.updated)}</td>
          <td><div class="flex gap-1">
            <button onclick="editPrice('${c.id}')" class="rounded-lg p-2 text-gray-500 hover:bg-ios-fill hover:text-brand" title="Edit harga"><svg class="ic h-4 w-4"><use href="#i-edit"/></svg></button>
            <button onclick="togglePrice('${c.id}')" class="rounded-lg p-2 text-gray-500 hover:bg-ios-fill" title="Ubah status"><svg class="ic h-4 w-4"><use href="#i-shield"/></svg></button>
          </div></td>
        </tr>
      `).join('') || '<tr><td colspan="6" class="py-8 text-center text-gray-400">Belum ada kategori.</td></tr>';

      document.getElementById('price-total').textContent = categories.length;
      document.getElementById('price-active').textContent = categories.filter(c => c.status === 'Aktif').length;
      document.getElementById('price-high').textContent = rupiah(Math.max(0, ...categories.filter(c => c.status === 'Aktif').map(c => c.price)));

      document.getElementById('price-history-table').innerHTML = priceHistory.map(h => `
        <tr><td class="whitespace-nowrap">${dateText(h.date)}</td><td>${escapeHTML(h.name)}</td><td>${rupiah(h.old)}</td><td class="font-semibold text-brand">${rupiah(h.price)}</td><td>${escapeHTML(h.by)}</td></tr>
      `).join('') || '<tr><td colspan="5" class="py-8 text-center text-gray-400">Belum ada perubahan harga.</td></tr>';

      refreshCategoryOptions();
    }

    function openPriceModal(id = '') {
      document.getElementById('price-form').reset();
      document.getElementById('price-edit-id').value = id;
      document.getElementById('price-modal-title').textContent = id ? 'Edit jenis sampah' : 'Tambah jenis sampah';

      if (id) {
        const c = categoryById(id);
        if (!c) return;
        document.getElementById('price-name').value = c.name;
        document.getElementById('price-value').value = c.price;
        document.getElementById('price-status').value = c.status;
      }

      openModal('price-modal');
    }

    function editPrice(id) {
      openPriceModal(id);
    }

    document.getElementById('price-form').addEventListener('submit', async e => {
      e.preventDefault();
      const id = document.getElementById('price-edit-id').value;
      const name = document.getElementById('price-name').value.trim();
      const price = Number(document.getElementById('price-value').value);
      const status = document.getElementById('price-status').value;
      if (price < 0 || !Number.isFinite(price)) return showToast('Harga tidak boleh negatif.');
      try {
        await api('category_save', {
          id,
          name,
          price,
          status
        });
        closeModal('price-modal');
        await saveAndRefresh('Data kategori dan harga berhasil disimpan.');
      } catch (err) {
        showToast(err.message);
      }
    });

    async function togglePrice(id) {
      const c = categoryById(id);
      if (!c) return;
      if (c.status === 'Aktif' && deposits.some(d => d.categoryId === id)) {
        if (!confirm('Kategori ini memiliki riwayat transaksi. Nonaktifkan agar tidak dapat dipilih untuk setoran baru?')) return;
      }
      const next = c.status === 'Aktif' ? 'Nonaktif' : 'Aktif';
      try {
        await api('category_status', {
          id,
          status: next
        });
        await saveAndRefresh('Status kategori berhasil diperbarui.');
      } catch (err) {
        showToast(err.message);
      }
    }

    function refreshMemberOptions() {
      const select = document.getElementById('deposit-member');
      if (!select) return;
      const previous = select.value;

      select.innerHTML = '<option value="">Pilih nasabah aktif</option>' +
        members.filter(m => m.status === 'Aktif').map(m =>
          `<option value="${escapeHTML(m.id)}">${escapeHTML(m.id)} — ${escapeHTML(m.name)}</option>`
        ).join('');

      if (members.some(m => m.id === previous && m.status === 'Aktif')) select.value = previous;
    }

    function refreshCategoryOptions() {
      const select = document.getElementById('deposit-category');
      if (!select) return;
      const previous = select.value;

      select.innerHTML = '<option value="">Pilih kategori sampah</option>' +
        categories.filter(c => c.status === 'Aktif').map(c =>
          `<option value="${escapeHTML(c.id)}">${escapeHTML(c.name)} (${rupiah(c.price)}/kg)</option>`
        ).join('');

      if (categories.some(c => c.id === previous && c.status === 'Aktif')) select.value = previous;
      updateCalculation();
    }

    function updateCalculation() {
      const category = categoryById(document.getElementById('deposit-category').value);
      const weight = Math.max(0, Number(document.getElementById('deposit-weight').value) || 0);
      const price = category?.price || 0;

      document.getElementById('calc-weight').textContent = number(weight) + ' kg';
      document.getElementById('calc-price').textContent = rupiah(price);
      document.getElementById('calc-total').textContent = rupiah(weight * price);
      document.getElementById('deposit-price-hint').textContent = category ?
        `Harga aktif ${category.name}: ${rupiah(price)} per kg.` :
        'Harga akan tampil setelah kategori dipilih.';
    }

    document.getElementById('deposit-category').addEventListener('change', updateCalculation);
    document.getElementById('deposit-weight').addEventListener('input', updateCalculation);

    document.getElementById('deposit-date').value = todayISO();

    document.getElementById('deposit-form').addEventListener('reset', () => {
      setTimeout(() => {
        document.getElementById('deposit-date').value = todayISO();
        updateCalculation();
      }, 0);
    });

    document.getElementById('deposit-form').addEventListener('submit', async e => {
      e.preventDefault();
      const member = memberById(document.getElementById('deposit-member').value);
      const category = categoryById(document.getElementById('deposit-category').value);
      const weight = Number(document.getElementById('deposit-weight').value);
      const date = document.getElementById('deposit-date').value;
      if (!member || member.status !== 'Aktif') return showToast('Pilih nasabah aktif.');
      if (!category || category.status !== 'Aktif') return showToast('Pilih kategori sampah aktif.');
      if (!(weight > 0) || !Number.isFinite(weight)) return showToast('Berat harus lebih besar dari nol.');
      if (!date) return showToast('Tanggal setoran wajib diisi.');
      const total = Math.round(weight * category.price);
      try {
        await api('deposit_create', {
          memberId: member.id,
          categoryId: category.id,
          weight,
          date,
          notes: document.getElementById('deposit-notes').value.trim()
        });
        e.target.reset();
        await saveAndRefresh(`Setoran tersimpan. Kredit ${rupiah(total)} ditambahkan ke saldo nasabah.`);
        navigate('setoran');
      } catch (err) {
        showToast(err.message);
      }
    });

    function renderDeposits() {
      document.getElementById('deposit-table').innerHTML = deposits.map(d => `
        <tr>
          <td class="font-medium text-gray-500">${escapeHTML(d.id)}</td>
          <td class="whitespace-nowrap">${dateText(d.date)}</td>
          <td class="font-medium">${escapeHTML(memberName(d.memberId))}</td>
          <td>${escapeHTML(categoryName(d.categoryId))}</td>
          <td class="whitespace-nowrap">${number(d.weight)} kg</td>
          <td class="whitespace-nowrap">${rupiah(d.price)}</td>
          <td class="whitespace-nowrap font-semibold text-brand">${rupiah(d.total)}</td>
        </tr>
      `).join('') || '<tr><td colspan="7" class="py-8 text-center text-gray-400">Belum ada setoran.</td></tr>';
    }

    document.getElementById('pickup-filter').addEventListener('change', renderPickups);

    function renderPickups() {
      const filter = document.getElementById('pickup-filter').value;
      const filtered = pickups.filter(p => filter === 'all' || p.status === filter);

      document.getElementById('pickup-table').innerHTML = filtered.map(p => `
        <tr>
          <td class="font-medium text-gray-500">${escapeHTML(p.code || p.id)}</td>
          <td class="font-semibold">${escapeHTML(memberName(p.memberId))}</td>
          <td class="min-w-48 whitespace-normal">${escapeHTML(p.address)}</td>
          <td class="whitespace-nowrap">${p.estimate} kg</td>
          <td class="whitespace-nowrap">${p.date ? dateText(p.date)+'<br><span class="text-xs text-gray-400">'+escapeHTML(p.time||'')+'</span>' : 'Belum dijadwalkan'}</td>
          <td>${badge(p.status)}</td>
          <td><div class="flex flex-wrap gap-1">
            ${p.status==='Menunggu'||p.status==='Dijadwalkan' ? `<button onclick="openPickupModal('${p.id}')" class="rounded-lg bg-[#E8F5EC] px-3 py-2 text-xs font-semibold text-brand hover:bg-green-100">${p.status==='Menunggu'?'Jadwalkan':'Ubah jadwal'}</button>`:''}
            ${p.status==='Dijadwalkan' ? `<button onclick="completePickup('${p.id}')" class="rounded-lg bg-ios-fill px-3 py-2 text-xs font-semibold hover:bg-gray-200">Selesai</button>`:''}
            ${p.status==='Menunggu'||p.status==='Dijadwalkan' ? `<button onclick="cancelPickup('${p.id}')" class="rounded-lg px-2 py-2 text-xs text-red-600 hover:bg-red-50">Batal</button>`:''}
          </div></td>
        </tr>
      `).join('') || '<tr><td colspan="7" class="py-8 text-center text-gray-400">Tidak ada permintaan.</td></tr>';

      document.getElementById('pickup-total').textContent = pickups.length;
      document.getElementById('pickup-wait').textContent = pickups.filter(p => p.status === 'Menunggu').length;
      document.getElementById('pickup-scheduled').textContent = pickups.filter(p => p.status === 'Dijadwalkan').length;
      document.getElementById('pickup-done').textContent = pickups.filter(p => p.status === 'Selesai').length;
    }

    function openPickupModal(id) {
      const p = pickups.find(x => x.id === id);
      if (!p) return;

      document.getElementById('pickup-edit-id').value = id;
      document.getElementById('pickup-date').value = p.date || todayISO();
      document.getElementById('pickup-time').value = p.time || '09:00';

      const officers = staff.filter(s => s.status === 'Aktif');
      document.getElementById('pickup-officer').innerHTML = officers.map(s =>
        `<option value="${escapeHTML(s.name)}">${escapeHTML(s.name)} — ${escapeHTML(s.role)}</option>`
      ).join('');

      if (p.officer && officers.some(s => s.name === p.officer)) {
        document.getElementById('pickup-officer').value = p.officer;
      }

      openModal('pickup-modal');
    }

    document.getElementById('pickup-form').addEventListener('submit', async e => {
      e.preventDefault();
      const id = document.getElementById('pickup-edit-id').value;
      try {
        await api('pickup_update', {
          id,
          date: document.getElementById('pickup-date').value,
          time: document.getElementById('pickup-time').value,
          officer: document.getElementById('pickup-officer').value,
          status: 'Dijadwalkan'
        });
        closeModal('pickup-modal');
        await saveAndRefresh('Jadwal penjemputan berhasil disimpan.');
      } catch (err) {
        showToast(err.message);
      }
    });

    async function completePickup(id) {
      const p = pickups.find(x => x.id === id);
      if (!p || !confirm('Tandai penjemputan ini sebagai selesai?')) return;
      try {
        await api('pickup_status', {
          id,
          status: 'Selesai'
        });
        await saveAndRefresh('Penjemputan ditandai selesai.');
      } catch (err) {
        showToast(err.message);
      }
    }

    async function cancelPickup(id) {
      const p = pickups.find(x => x.id === id);
      if (!p || !confirm('Batalkan permintaan penjemputan ini?')) return;
      try {
        await api('pickup_status', {
          id,
          status: 'Dibatalkan'
        });
        await saveAndRefresh('Permintaan penjemputan dibatalkan.');
      } catch (err) {
        showToast(err.message);
      }
    }

    document.getElementById('report-start').value = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10);
    document.getElementById('report-end').value = todayISO();

    function getReportData() {
      const type = document.getElementById('report-type').value;
      const start = document.getElementById('report-start').value;
      const end = document.getElementById('report-end').value;

      if (start && end && start > end) {
        showToast('Tanggal mulai tidak boleh melewati tanggal akhir.');
        return null;
      }

      const filtered = deposits.filter(d => (!start || d.date >= start) && (!end || d.date <= end));

      if (type === 'setoran') {
        return {
          title: 'Rincian laporan setoran',
          labels: ['ID Setoran', 'Tanggal', 'Nasabah', 'Kategori', 'Berat (kg)', 'Harga/kg', 'Nilai'],
          rows: filtered.map(d => [d.id, dateText(d.date), memberName(d.memberId), categoryName(d.categoryId), number(d.weight), rupiah(d.price), rupiah(d.total)]),
          stat1: filtered.length,
          stat2: number(filtered.reduce((s, d) => s + d.weight, 0)) + ' kg',
          stat3: rupiah(filtered.reduce((s, d) => s + d.total, 0)),
          label1: 'Total transaksi',
          label2: 'Total berat',
          label3: 'Total nilai'
        };
      }

      if (type === 'saldo') {
        const rows = members.map(m => [m.id, m.name, m.status, rupiah(m.balance)]);
        return {
          title: 'Rincian saldo nasabah',
          labels: ['ID Nasabah', 'Nama', 'Status', 'Saldo saat ini'],
          rows,
          stat1: members.filter(m => m.status === 'Aktif').length + ' aktif',
          stat2: members.length + ' nasabah',
          stat3: rupiah(members.reduce((s, m) => s + m.balance, 0)),
          label1: 'Nasabah aktif',
          label2: 'Total nasabah',
          label3: 'Total saldo'
        };
      }

      if (type === 'stok') {
        const rows = categories.map(c => {
          const weight = filtered.filter(d => d.categoryId === c.id).reduce((s, d) => s + d.weight, 0);
          return [c.id, c.name, number(weight) + ' kg', rupiah(c.price), c.status];
        });
        return {
          title: 'Rincian stok / penerimaan sampah',
          labels: ['Kode', 'Kategori', 'Berat tercatat', 'Harga/kg aktif', 'Status kategori'],
          rows,
          stat1: categories.length + ' kategori',
          stat2: number(filtered.reduce((s, d) => s + d.weight, 0)) + ' kg',
          stat3: rupiah(filtered.reduce((s, d) => s + d.total, 0)),
          label1: 'Kategori',
          label2: 'Berat tercatat',
          label3: 'Nilai penerimaan'
        };
      }

      const rows = filtered.map(d => [
        d.id, dateText(d.date), categoryName(d.categoryId), number(d.weight) + ' kg', rupiah(d.total)
      ]);

      return {
        title: 'Rincian nilai setoran / penerimaan',
        labels: ['ID Transaksi', 'Tanggal', 'Kategori', 'Berat', 'Nilai'],
        rows,
        stat1: filtered.length + ' transaksi',
        stat2: number(filtered.reduce((s, d) => s + d.weight, 0)) + ' kg',
        stat3: rupiah(filtered.reduce((s, d) => s + d.total, 0)),
        label1: 'Transaksi',
        label2: 'Berat tercatat',
        label3: 'Total nilai'
      };
    }

    function renderReport() {
      const report = getReportData();
      if (!report) return;

      document.getElementById('report-table-title').textContent = report.title;
      document.getElementById('report-description').textContent =
        `Periode ${document.getElementById('report-start').value || 'semua tanggal'} sampai ${document.getElementById('report-end').value || 'hari ini'}. Data database SetorIn.`;

      document.getElementById('report-label-1').textContent = report.label1;
      document.getElementById('report-label-2').textContent = report.label2;
      document.getElementById('report-label-3').textContent = report.label3;
      document.getElementById('report-stat-1').textContent = report.stat1;
      document.getElementById('report-stat-2').textContent = report.stat2;
      document.getElementById('report-stat-3').textContent = report.stat3;

      document.getElementById('report-head').innerHTML = '<tr>' + report.labels.map(l => `<th>${escapeHTML(l)}</th>`).join('') + '</tr>';
      document.getElementById('report-body').innerHTML = report.rows.map(row => '<tr>' + row.map(cell => `<td>${escapeHTML(cell)}</td>`).join('') + '</tr>').join('') ||
        `<tr><td colspan="${report.labels.length}" class="py-8 text-center text-gray-400">Tidak ada data untuk periode ini.</td></tr>`;
    }

    function exportReport() {
      const report = getReportData();
      if (!report) return;

      const type = document.getElementById('report-type').value;
      const rows = [report.labels, ...report.rows];

      const csv = '\uFEFF' + rows.map(row =>
        row.map(cell => '"' + String(cell ?? '').replace(/"/g, '""') + '"').join(';')
      ).join('\r\n');

      const blob = new Blob([csv], {
        type: 'text/csv;charset=utf-8;'
      });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `setorin-${type}-${todayISO()}.csv`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);

      showToast('Laporan CSV berhasil diekspor.');
    }

    document.getElementById('report-type').addEventListener('change', renderReport);

    function renderStaff() {
      document.getElementById('staff-table').innerHTML = staff.map(s => `
        <tr>
          <td class="font-semibold">${escapeHTML(s.name)}</td>
          <td>${escapeHTML(s.email)}</td>
          <td>${escapeHTML(s.role)}</td>
          <td class="text-gray-500">${s.role==='Admin utama'?'Akses penuh':'Operasional terbatas'}</td>
          <td>${badge(s.status)}</td>
          <td><div class="flex gap-1">
            <button onclick="editStaff('${s.id}')" class="rounded-lg p-2 text-gray-500 hover:bg-ios-fill hover:text-brand" title="Edit akun"><svg class="ic h-4 w-4"><use href="#i-edit"/></svg></button>
            <button onclick="toggleStaff('${s.id}')" class="rounded-lg p-2 text-gray-500 hover:bg-ios-fill" title="Ubah status"><svg class="ic h-4 w-4"><use href="#i-shield"/></svg></button>
          </div></td>
        </tr>
      `).join('');

      document.getElementById('staff-total').textContent = staff.length;
      document.getElementById('staff-admin').textContent = staff.filter(s => s.role === 'Admin utama' && s.status === 'Aktif').length;
      document.getElementById('staff-operator').textContent = staff.filter(s => s.role === 'Petugas timbang' && s.status === 'Aktif').length;
    }

    function openStaffModal(id = '') {
      document.getElementById('staff-form').reset();
      document.getElementById('staff-edit-id').value = id;
      document.getElementById('staff-modal-title').textContent = id ? 'Edit akun' : 'Tambah akun';

      if (id) {
        const s = staff.find(x => x.id === id);
        if (!s) return;
        document.getElementById('staff-name').value = s.name;
        document.getElementById('staff-email').value = s.email;
        document.getElementById('staff-role').value = s.role;
      }

      openModal('staff-modal');
    }

    function editStaff(id) {
      openStaffModal(id);
    }

    document.getElementById('staff-form').addEventListener('submit', async e => {
      e.preventDefault();
      const id = document.getElementById('staff-edit-id').value;
      const name = document.getElementById('staff-name').value.trim();
      const email = document.getElementById('staff-email').value.trim();
      const role = document.getElementById('staff-role').value;
      try {
        await api('staff_save', {
          id,
          name,
          email,
          role
        });
        closeModal('staff-modal');
        await saveAndRefresh('Data akun berhasil disimpan.');
      } catch (err) {
        showToast(err.message);
      }
    });

    async function toggleStaff(id) {
      const s = staff.find(x => x.id === id);
      if (!s) return;
      const next = s.status === 'Aktif' ? 'Nonaktif' : 'Aktif';
      if (!confirm(`Ubah status akun ${s.name} menjadi ${next}?`)) return;
      try {
        await api('staff_status', {
          id,
          status: next
        });
        await saveAndRefresh('Status akun diperbarui.');
      } catch (err) {
        showToast(err.message);
      }
    }

    function renderAll() {
      renderMembers();
      renderPrices();
      renderDeposits();
      renderPickups();
      renderStaff();
      renderDashboard();
      renderReport();
    }

    document.getElementById('today').textContent =
      new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
      }).format(new Date());

    (async function initSetorIn() {
      try {
        await loadData();
        renderAll();
      } catch (err) {
        showToast('Koneksi database gagal: ' + err.message);
        console.error(err);
      }
      const initialPage = location.hash.replace('#', '');
      if (pageTitles[initialPage]) navigate(initialPage);
    })();
  </script>
<script>
document.getElementById('admin-logout')?.addEventListener('click', async () => {
  try { await fetch('auth.php?action=logout', {method:'POST'}); } finally { location.href='masuk.php'; }
});
</script>
</body>

</html>