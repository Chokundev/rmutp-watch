<?php
session_start();
require_once 'db.php';
require_once 'site_parts.php';

// ออกจากระบบรายงาน: ล้างเฉพาะสิทธิ์รายงาน ไม่ยุ่งกับสิทธิ์แอดมินที่อาจเปิดอยู่ในเบราว์เซอร์เดียวกัน
if (isset($_POST['logout'])) {
    unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['faculty_id']);
    session_regenerate_id(true);
    header("Location: login.php?out=1");
    exit;
}

$error = '';
$typed_username = ''; // ห้ามแสดง $username ตรง ๆ เพราะ db.php ใช้ชื่อตัวแปรนี้เก็บชื่อผู้ใช้ฐานข้อมูล

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = trim((string) ($_POST['password'] ?? ''));

    // ดึงข้อมูล IP และ Browser ของผู้ใช้
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    // ดึงข้อมูลผู้ใช้จากฐานข้อมูล
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // ตรวจสอบรหัสผ่านกับ Hash ในฐานข้อมูล
    if ($user && password_verify($password, $user['password'])) {
        
        // บันทึกประวัติ: เข้าสู่ระบบ "สำเร็จ"
        $logStmt = $pdo->prepare("INSERT INTO login_logs (username_attempted, user_id, status, ip_address, user_agent) VALUES (?, ?, 'success', ?, ?)");
        $logStmt->execute([$username, $user['id'], $ip_address, $user_agent]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['faculty_id'] = $user['faculty_id'];
        header("Location: surveillance_form.php");
        exit;
    } else {
        
        // บันทึกประวัติ: เข้าสู่ระบบ "ไม่สำเร็จ"
        $logStmt = $pdo->prepare("INSERT INTO login_logs (username_attempted, user_id, status, ip_address, user_agent) VALUES (?, NULL, 'failed', ?, ?)");
        $logStmt->execute([$username, $ip_address, $user_agent]);

        $typed_username = $username;
        $error = 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('เข้าสู่ระบบ - ' . SYSTEM_REPORT, SYSTEM_REPORT . ' สำหรับทีมลงพื้นที่เฝ้าระวัง มทร.พระนคร'); ?>
<body>
<?php site_icons(); ?>

<main id="main" class="login">
    <?php login_side('walk', 'ขอบคุณที่ช่วยดูแลน้อง ๆ', '#652d92', '<use class="pop" style="--i:1" href="#spark" x="20" y="120" width="42" height="42" fill="#ffc145"/>
                <use class="pop" style="--i:2" href="#heart" x="410" y="70" width="54" height="52" fill="#e77bc4"/>
                <use class="pop" style="--i:3" href="#megaphone" x="-20" y="436" width="120" height="100"/>
                <use class="pop" style="--i:4" href="#petal" x="430" y="300" width="40" height="60" fill="#6fab3a" transform="rotate(24 450 330)"/>'); ?>

    <div class="login-main">
        <?php login_brand(); ?>
        <h1 class="page-title"><?php echo SYSTEM_REPORT; ?></h1>
        <p class="lead">สำหรับทีมลงพื้นที่เฝ้าระวังทุกทีม</p>

        <?php if ($error): ?>
        <?php form_notice(h($error), 'ลองเช็กตัวพิมพ์เล็กใหญ่และภาษาของแป้นพิมพ์ แล้วกรอกอีกครั้ง'); ?>
        <?php elseif (isset($_GET['expired'])): ?>
        <?php form_notice('หมดเวลาใช้งานแล้ว', 'รายงานยังไม่ได้ส่ง เข้าสู่ระบบอีกครั้งแล้วข้อความที่พิมพ์ไว้จะกลับมา ส่วนรูปต้องเลือกใหม่'); ?>
        <?php elseif (isset($_GET['out'])): ?>
        <p class="done" role="status"><svg aria-hidden="true"><use href="#i-check"/></svg>ออกจากระบบแล้ว</p>
        <?php endif; ?>

        <form class="fields" method="POST" action="login.php" id="loginForm">
            <div class="field">
                <label for="username">ชื่อผู้ใช้งาน</label>
                <input class="input" type="text" id="username" name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" value="<?php echo h($typed_username); ?>">
            </div>
            <div class="field">
                <label for="password">รหัสผ่าน</label>
                <div class="reveal">
                    <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
                    <button type="button" id="revealBtn" aria-controls="password" aria-pressed="false" aria-label="แสดงรหัสผ่าน" hidden>แสดง</button>
                </div>
            </div>
            <div class="send">
                <button class="btn btn-primary" type="submit">เข้าสู่ระบบ</button>
                <p class="hint">ลืมรหัสผ่านหรือยังไม่มีบัญชี <a href="index.php#contact">โทรหาศูนย์ส่วนกลาง</a><br>ใช้ครั้งแรก <a href="guide.php">อ่านคู่มือทีมลงพื้นที่</a></p>
            </div>
        </form>
        <?php login_back(); ?>
    </div>
</main>

<script>
(function () {
    var box = document.getElementById('password'), btn = document.getElementById('revealBtn');
    btn.hidden = false;
    btn.addEventListener('click', function () {
        var show = box.type === 'password';
        box.type = show ? 'text' : 'password';
        btn.textContent = show ? 'ซ่อน' : 'แสดง';
        btn.setAttribute('aria-pressed', String(show));
        box.focus();
    });
    // ซ่อนกลับก่อนส่ง เพื่อไม่ให้เบราว์เซอร์จำรหัสผ่านเป็นข้อความธรรมดา
    document.getElementById('loginForm').addEventListener('submit', function () { box.type = 'password'; });
})();
</script>
</body>
</html>
