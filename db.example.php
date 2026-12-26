<?php
// ตัวอย่าง: คัดลอกเป็น db.php แล้วใส่ค่าของ Hosting (db.php ไม่ขึ้น git)
// แก้ไขข้อมูลด้านล่างให้ตรงกับ Hosting ของคุณ
// $host = 'localhost';
// $dbname = 'rmutp_watch'; // ชื่อฐานข้อมูล
// $username = 'root';      // Username ฐานข้อมูล
// $password = '';          // Password ฐานข้อมูล

$host = 'localhost';
$dbname = 'your_database';
$username = 'your_username';
$password = 'your_password';

// บน localhost เท่านั้น: ใช้ค่าจาก db.local.php ถ้ามีไฟล์นี้ (บนโฮสต์จะข้ามส่วนนี้และใช้ค่าด้านบน)
$requestHost = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
if (in_array($requestHost, ['localhost', '127.0.0.1'], true) && is_file(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // ตั้งค่า Error Mode ให้แสดง Exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ไม่สามารถเชื่อมต่อฐานข้อมูลได้: " . $e->getMessage());
}
?>