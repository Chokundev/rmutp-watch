<?php
session_start();
// เรียกใช้ db.php เพื่อเชื่อมต่อฐานข้อมูล
require_once 'db.php'; 
require_once 'firebase_auth.php';

// รับค่าจาก AJAX เมื่อ Login Google สำเร็จ
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['idToken'])) {
    // ใช้อีเมลจาก token ที่ Google เซ็นรับรองเท่านั้น ไม่ใช้อีเมลที่เบราว์เซอร์ส่งมา
    try {
        $claims = verify_firebase_token($data['idToken']);
    } catch (Exception $e) {
        error_log('admin_session: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'เซิร์ฟเวอร์ติดต่อ Google เพื่อยืนยันตัวตนไม่ได้ กรุณาลองใหม่']);
        exit;
    }
    if ($claims === null) {
        echo json_encode(['status' => 'error', 'message' => 'ยืนยันตัวตนกับ Google ไม่สำเร็จ กรุณาเข้าสู่ระบบใหม่']);
        exit;
    }
    $email = trim($claims['email']);

    try {
        // ตรวจสอบว่าอีเมลนี้มีอยู่ในตาราง authorized_admins หรือไม่
        $stmt = $pdo->prepare("SELECT * FROM authorized_admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin) {
            // เจออีเมลในระบบ แปลว่าได้รับอนุญาต
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_name'] = $admin['name']; // เก็บชื่อไว้ใช้งานได้ด้วย
            
            echo json_encode(['status' => 'success']);
        } else {
            // ล็อกอินผ่าน Google สำเร็จ แต่อีเมลไม่มีสิทธิ์เข้าใช้งาน
            echo json_encode([
                'status' => 'unauthorized', 
                'message' => 'อีเมลนี้ ('.$email.') ไม่ได้รับอนุญาตให้เข้าใช้ระบบบริหารจัดการข้อมูลการเฝ้าระวัง'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล']);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน']);
}
?>