<?php
declare(strict_types=1);
$host = 'localhost'; $dbname = 'db_setorin'; $username = 'root'; $password = '';
try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false
    ]);
} catch (PDOException $e) {
    error_log('SetorIn DB: '.$e->getMessage());
    http_response_code(500);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || isset($_GET['action'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success'=>false,'message'=>'Koneksi database gagal. Pastikan MySQL dan database db_setorin aktif.']);
    } else echo 'Koneksi database gagal. Pastikan MySQL dan database db_setorin aktif.';
    exit;
}
