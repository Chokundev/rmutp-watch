<?php
session_start();
require_once 'db.php';
require_once 'upload_helper.php';
require_once 'site_parts.php';

// ตรวจสอบการ Login
if (!isset($_SESSION['user_id'])) {
    // ถ้าหมดเวลาระหว่างกดส่ง ให้หน้าเข้าสู่ระบบบอกว่าข้อความยังอยู่
    header("Location: login.php" . ($_SERVER['REQUEST_METHOD'] === 'POST' ? '?expired=1' : ''));
    exit;
}

// 1. ดึงข้อมูลผู้ใช้งานปัจจุบัน (เพื่อนำไปแสดงบนหน้าเว็บ)
$userStmt = $pdo->prepare("
    SELECT u.username, u.role, f.name as faculty_name 
    FROM users u 
    LEFT JOIN faculties f ON u.faculty_id = f.id 
    WHERE u.id = ?
");
$userStmt->execute([$_SESSION['user_id']]);
$currentUser = $userStmt->fetch(PDO::FETCH_ASSOC);

// 2. ดึงข้อมูลคณะทั้งหมดมาใส่ใน Dropdown
$stmt = $pdo->query("SELECT id, name, campus, logo_image FROM faculties ORDER BY name ASC");
$faculties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$status_message = '';
$old = [];
foreach (['inspector_name', 'target_faculty_id', 'description', 'status'] as $key) {
    $old[$key] = trim((string) ($_POST[$key] ?? ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รูปรวมกันเกิน post_max_size แล้ว PHP จะทิ้งข้อมูลทั้งหมดที่ส่งมา
    if (!$_POST && !$_FILES) {
        $status_message = 'too_large';
    } elseif (in_array('', $old, true) || !in_array($old['status'], ['normal', 'abnormal'], true)) {
        $status_message = 'missing';
    } elseif (isset($_FILES['evidence_images']['error']) && array_intersect((array) $_FILES['evidence_images']['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE])) {
        $status_message = 'too_large';
    } elseif (isset($_FILES['evidence_images']['name'][0]) && !all_uploads_are_images($_FILES['evidence_images'])) {
        $status_message = 'invalid_file';
    } else try {
        $pdo->beginTransaction();

        // บันทึกข้อมูลรายงาน
        $insertStmt = $pdo->prepare("INSERT INTO surveillance_reports (user_id, inspector_name, target_faculty_id, description, status) VALUES (?, ?, ?, ?, ?)");
        $insertStmt->execute([$_SESSION['user_id'], $old['inspector_name'], $old['target_faculty_id'], $old['description'], $old['status']]);
        $report_id = $pdo->lastInsertId();

        // จัดการอัปโหลดรูปภาพหลักฐาน
        if (isset($_FILES['evidence_images']) && $_FILES['evidence_images']['name'][0] != '') {
            $total_files = min(count($_FILES['evidence_images']['name']), 10); // บังคับไม่เกิน 10 รูป

            for ($i = 0; $i < $total_files; $i++) {
                if ($_FILES['evidence_images']['error'][$i] === UPLOAD_ERR_OK) {
                    $new_filename = store_uploaded_image($_FILES['evidence_images']['tmp_name'][$i]);

                    if ($new_filename) {
                        $imgStmt = $pdo->prepare("INSERT INTO surveillance_images (report_id, image_path) VALUES (?, ?)");
                        $imgStmt->execute([$report_id, $new_filename]);
                    }
                }
            }
        }
        $pdo->commit();

        // ไปหน้ายืนยันด้วย redirect เพื่อให้กดรีเฟรชแล้วไม่ส่งรายงานซ้ำ
        header('Location: surveillance_form.php?sent=1', true, 303);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $status_message = 'error';
    }
}

$sent = $_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['sent']);

// รายงานล่าสุดของบัญชีนี้ ให้เช็กได้ว่าส่งเข้าแล้ว จะได้ไม่ส่งซ้ำ
$recentStmt = $pdo->prepare("
    SELECT r.status, r.created_at, f.name AS faculty_name, (SELECT COUNT(*) FROM surveillance_images i WHERE i.report_id = r.id) AS images
    FROM surveillance_reports r LEFT JOIN faculties f ON r.target_faculty_id = f.id
    WHERE r.user_id = ? ORDER BY r.id DESC LIMIT 3
");
$recentStmt->execute([$_SESSION['user_id']]);
$recent = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

function recent_reports($recent) {
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.']; ?>
<ul class="recent">
    <?php foreach ($recent as $r): $t = strtotime($r['created_at']); ?>
    <li>
        <strong><?php echo h($r['faculty_name'] ?? 'ไม่ระบุคณะ'); ?></strong>
        <span><?php echo date('j ', $t) . $months[(int) date('n', $t)] . date(' H.i', $t); ?>&nbsp;น.<?php if ($r['images'] > 0) echo ' แนบ ' . (int) $r['images'] . ' รูป'; ?></span>
        <em class="tag <?php echo $r['status'] === 'abnormal' ? 'tag-warn' : 'tag-ok'; ?>"><?php echo $r['status'] === 'abnormal' ? 'ไม่ปกติ' : 'ปกติ'; ?></em>
    </li>
    <?php endforeach; ?>
</ul>
<?php }

$notices = [
    'missing' => ['ยังกรอกไม่ครบ', 'เติมช่องที่ยังว่าง แล้วกดส่งรายงานอีกครั้ง'],
    'invalid_file' => ['มีไฟล์ที่ไม่ใช่รูป', 'แนบได้เฉพาะ JPG, PNG, HEIC และ WebP ข้อความที่พิมพ์ไว้ยังอยู่ เลือกรูปใหม่แล้วกดส่งรายงานอีกครั้ง'],
    'too_large' => ['รูปใหญ่เกินไป', 'ข้อความที่พิมพ์ไว้ยังอยู่ ลดจำนวนรูปหรือเลือกรูปที่เล็กลง แล้วกดส่งรายงานอีกครั้ง'],
    'error' => ['ระบบบันทึกรายงานไม่สำเร็จ', 'ข้อความที่พิมพ์ไว้ยังอยู่ กดส่งรายงานอีกครั้ง ถ้ายังไม่ได้ โทรหาศูนย์ส่วนกลาง'],
];
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('ส่งรายงาน - ' . SYSTEM_REPORT, SYSTEM_REPORT . ' สำหรับทีมลงพื้นที่เฝ้าระวัง มทร.พระนคร'); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>

<header class="top">
    <div class="wrap top-in">
        <a class="brand" href="index.php">
            <img src="images/brand/mark.svg" alt="" width="48" height="48">
            <span><span class="brand-name">ศูนย์เฝ้าระวัง</span><span class="brand-sub"><?php echo SYSTEM_REPORT; ?></span></span>
        </a>
        <form class="who" method="POST" action="login.php">
            <?php if ($currentUser): ?>
            <p><strong><?php echo h($currentUser['username']); ?></strong><span><?php echo h($currentUser['faculty_name'] ?? 'ทีมศูนย์ส่วนกลาง'); ?></span></p>
            <?php endif; ?>
            <button class="btn btn-soft btn-small" type="submit" name="logout" value="1">ออก<span>จากระบบ</span></button>
        </form>
    </div>
</header>

<main id="main">
<?php if ($sent): ?>
    <div class="wrap">
    <div class="sent" id="sentPage" data-draft="surveillance_form_data">
        <?php sent_scene('cheer', 'shield', '#6fab3a'); ?>
        <div class="sent-text">
            <h1 class="page-title" tabindex="-1">ส่งรายงานแล้ว ขอบคุณที่ลงพื้นที่</h1>
            <p class="lead">รายงานเข้าระบบของศูนย์ส่วนกลางแล้ว ถ้าไปดูหลายคณะ ส่งแยกคณะละหนึ่งรายงาน</p>
            <?php if ($recent): ?>
            <h2 class="field-label">รายงานล่าสุดของคุณ</h2>
            <?php recent_reports($recent); ?>
            <?php endif; ?>
            <div class="hero-actions">
                <a class="btn btn-primary" href="surveillance_form.php">ส่งอีกรายงาน</a>
                <a class="btn btn-soft" href="index.php">กลับหน้าแรก</a>
            </div>
        </div>
    </div>
    </div>
<?php else: ?>
    <?php form_band('รายงานถึงศูนย์เฝ้าระวัง', ''); ?>
    <div class="wrap report">
        <div class="report-main">
            <?php if ($status_message) form_notice($notices[$status_message][0], $notices[$status_message][1]); ?>
            <?php form_parts(['สถานการณ์', 'รายละเอียด', 'ผู้ตรวจ']); ?>

            <form id="surveillanceForm" class="fields" method="POST" action="surveillance_form.php" enctype="multipart/form-data"
                  data-draft="surveillance_form_data" <?php echo upload_limits(); ?>>

                <section class="part" id="part-1" aria-labelledby="part-1-title">
                    <div class="part-head"><h2 id="part-1-title">สถานการณ์</h2><p>ส่งได้ทั้งวันที่ปกติและวันที่พบเรื่องน่าห่วง หนึ่งคณะต่อหนึ่งรายงาน</p></div>
                    <?php faculty_field('target_faculty_id', 'ไปดูที่คณะไหน', $faculties, $old['target_faculty_id'], 'เลือกคณะที่ไปเฝ้าระวัง'); ?>
                    <fieldset class="field" aria-describedby="status_error">
                        <legend class="field-label">สถานการณ์เป็นอย่างไร</legend>
                        <div class="choices">
                            <label class="choice choice-ok"><input type="radio" name="status" value="normal" required<?php if ($old['status'] === 'normal') echo ' checked'; ?>><span><strong>ปกติ</strong>กิจกรรมเรียบร้อยดี</span></label>
                            <label class="choice choice-warn"><input type="radio" name="status" value="abnormal" required<?php if ($old['status'] === 'abnormal') echo ' checked'; ?>><span><strong>พบสิ่งไม่ปกติ</strong>อยากให้ศูนย์เข้ามาดู</span></label>
                        </div>
                        <p class="field-error" id="status_error"><svg aria-hidden="true"><use href="#i-warn"/></svg>เลือกหนึ่งข้อ</p>
                    </fieldset>
                </section>

                <section class="part" id="part-2" aria-labelledby="part-2-title">
                    <div class="part-head"><h2 id="part-2-title">รายละเอียด</h2></div>
                    <div class="field">
                        <label for="description">กิจกรรมทำอะไรบ้าง</label>
                        <p class="hint" id="description_hint">บอกเวลาเริ่มและเลิก ถ้าพบสิ่งไม่ปกติ บอกจุดเกิดเหตุด้วย</p>
                        <textarea class="input" id="description" name="description" rows="5" required aria-describedby="description_hint description_error" placeholder="เช่น แนะนำตัวและซ้อมเพลงเชียร์ที่ลานกิจกรรม เริ่ม 16.00 เลิก 17.30 น. มีอาจารย์อยู่ด้วยตลอด"><?php echo h($old['description']); ?></textarea>
                        <p class="field-error" id="description_error"><svg aria-hidden="true"><use href="#i-warn"/></svg>เล่าสิ่งที่เห็นสั้น ๆ ก็ได้</p>
                    </div>
                    <?php photo_field('รูปจากพื้นที่', 'ไม่มีก็ส่งได้', 'fileCountError'); ?>
                </section>

                <section class="part" id="part-3" aria-labelledby="part-3-title">
                    <div class="part-head"><h2 id="part-3-title">ผู้ตรวจ</h2></div>
                    <div class="field">
                        <label for="inspector_name">ชื่อและนามสกุลผู้ตรวจ</label>
                        <input class="input" type="text" id="inspector_name" name="inspector_name" required autocomplete="name" aria-describedby="inspector_name_error" value="<?php echo h($old['inspector_name']); ?>">
                        <p class="field-error" id="inspector_name_error"><svg aria-hidden="true"><use href="#i-warn"/></svg>ใส่ชื่อคนที่ลงพื้นที่</p>
                    </div>
                </section>

                <p class="hint">ข้อความที่พิมพ์ไว้จะอยู่ในเครื่องนี้จนกว่าจะส่งสำเร็จ<br><button class="text-btn" type="button" data-dialog="clearBox">ล้างแบบฟอร์ม</button></p>
                <div class="send">
                    <button class="btn btn-primary" type="submit" id="submitBtn"><svg aria-hidden="true"><use href="#i-doc"/></svg><span>ส่งรายงาน</span></button>
                </div>
            </form>
        </div>

        <aside class="report-side">
            <div class="aside">
                <div class="aside-text">
                    <h2 class="field-label">ดูอะไรบ้างตอนลงพื้นที่</h2>
                    <ul class="safe-list">
                        <li><svg aria-hidden="true"><use href="#i-check"/></svg><div>น้องเข้าร่วมด้วยความสมัครใจ</div></li>
                        <li><svg aria-hidden="true"><use href="#i-check"/></svg><div>จัดในมหาวิทยาลัย และเลิกไม่เกิน 18.00&nbsp;น.</div></li>
                        <li><svg aria-hidden="true"><use href="#i-check"/></svg><div>มีอาจารย์หรือเจ้าหน้าที่ดูแลตลอดเวลา</div></li>
                        <li><svg aria-hidden="true"><use href="#i-check"/></svg><div>ไม่มีความรุนแรง สุรา บุหรี่ หรือสารเสพติด</div></li>
                    </ul>
                    <p class="aside-more"><a href="announce.php">อ่านประกาศทั้งหมด</a><br><a href="guide.php">วิธีใช้ระบบทีละขั้นตอน</a></p>
                </div>
            </div>
            <?php if ($recent): ?>
            <h2 class="field-label recent-title">รายงานล่าสุดของคุณ</h2>
            <?php recent_reports($recent); ?>
            <?php endif; ?>
            <p class="urgent">ถ้ามีคนอยู่ในอันตรายตอนนี้ โทร <a href="tel:1669">1669</a> หรือ <a href="tel:191">191</a> ก่อน</p>
        </aside>
    </div>

    <?php faculty_picker($faculties, 'ไปดูที่คณะไหน'); ?>
    <?php clear_form_dialog(); ?>
<?php endif; ?>
</main>

<?php site_footer(true); ?>
<script src="<?php echo asset('assets/js/report-form.js'); ?>" defer></script>
</body>
</html>
