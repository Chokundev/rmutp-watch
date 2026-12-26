<?php
// เริ่มต้น Session เพื่อให้รู้จัก Session ปัจจุบัน
session_start();

// 1. ล้างค่าตัวแปร Session ทั้งหมดที่เก็บไว้
$_SESSION = array();

// 2. ลบ Cookie ของ Session ในเบราว์เซอร์ (เพื่อความปลอดภัยขั้นสุด)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. ทำลาย Session ทิ้งอย่างสมบูรณ์
session_destroy();

// 4. นำทางผู้ใช้กลับไปยังหน้าเข้าสู่ระบบของ Admin
header("Location: admin_login.php");
exit;
?>