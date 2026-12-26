<?php
require_once 'db.php';
require_once 'upload_helper.php';
require_once 'site_parts.php';

// ดึงข้อมูลคณะทั้งหมดมาใส่ใน Dropdown
$stmt = $pdo->query("SELECT id, name, campus, logo_image FROM faculties ORDER BY name ASC");
$faculties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$status_message = '';
$old = [
    'reporter_contact' => trim((string) ($_POST['reporter_contact'] ?? '')),
    'faculty_id' => (string) ($_POST['faculty_id'] ?? ''),
    'incident_details' => trim((string) ($_POST['incident_details'] ?? '')),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รูปรวมกันเกิน post_max_size แล้ว PHP จะทิ้งข้อมูลทั้งหมดที่ส่งมา
    if (!$_POST && !$_FILES) {
        $status_message = 'too_large';
    } elseif ($old['reporter_contact'] === '' || $old['faculty_id'] === '' || $old['incident_details'] === '') {
        $status_message = 'missing';
    } elseif (isset($_FILES['evidence_images']['error']) && array_intersect((array) $_FILES['evidence_images']['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE])) {
        $status_message = 'too_large';
    } elseif (isset($_FILES['evidence_images']['name'][0]) && !all_uploads_are_images($_FILES['evidence_images'])) {
        $status_message = 'invalid_file';
    } else try {
        $pdo->beginTransaction();

        // บันทึกข้อมูลการร้องเรียน
        $insertStmt = $pdo->prepare("INSERT INTO complaints (reporter_contact, incident_details, faculty_id) VALUES (?, ?, ?)");
        $insertStmt->execute([$old['reporter_contact'], $old['incident_details'], $old['faculty_id']]);
        $complaint_id = $pdo->lastInsertId();

        // จัดการอัปโหลดรูปภาพหลักฐาน
        if (isset($_FILES['evidence_images']) && $_FILES['evidence_images']['name'][0] != '') {
            $total_files = min(count($_FILES['evidence_images']['name']), 10); // บังคับไม่เกิน 10 รูป

            for ($i = 0; $i < $total_files; $i++) {
                if ($_FILES['evidence_images']['error'][$i] === UPLOAD_ERR_OK) {
                    $new_filename = store_uploaded_image($_FILES['evidence_images']['tmp_name'][$i], 'complaint_');

                    if ($new_filename) {
                        $imgStmt = $pdo->prepare("INSERT INTO complaint_images (complaint_id, image_path) VALUES (?, ?)");
                        $imgStmt->execute([$complaint_id, $new_filename]);
                    }
                }
            }
        }
        $pdo->commit();

        // ไปหน้ายืนยันด้วย redirect เพื่อให้กดรีเฟรชแล้วไม่ส่งเรื่องซ้ำ
        header('Location: complaint_form.php?sent=1', true, 303);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $status_message = 'error';
    }
}

$sent = $_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['sent']);

$notices = [
    'missing' => ['ยังกรอกไม่ครบ', 'เลือกคณะ เล่าสิ่งที่เจอ และใส่ช่องทางติดต่อกลับ แล้วกดส่งอีกครั้ง'],
    'invalid_file' => ['มีไฟล์ที่ไม่ใช่รูป', 'แนบได้เฉพาะ JPG, PNG, HEIC และ WebP ข้อความที่พิมพ์ไว้ยังอยู่ เลือกรูปใหม่แล้วกดส่งอีกครั้ง'],
    'too_large' => ['รูปใหญ่เกินไป', 'ข้อความที่พิมพ์ไว้ยังอยู่ ลดจำนวนรูปหรือเลือกรูปที่เล็กลง แล้วกดส่งอีกครั้ง'],
    'error' => ['ระบบบันทึกเรื่องไม่สำเร็จ', 'ข้อความที่พิมพ์ไว้ยังอยู่ กดส่งอีกครั้ง ถ้ายังไม่ได้ โทรหาศูนย์ได้เลย'],
];
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('แจ้งเหตุ - ศูนย์เฝ้าระวัง RMUTP', 'เล่ากิจกรรมรับน้องหรือประชุมเชียร์ที่ไม่เหมาะสมให้ศูนย์เฝ้าระวัง มทร.พระนคร'); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>

<?php site_header('index.php', false); ?>

<main id="main">
<?php if ($sent): ?>
    <div class="wrap">
    <div class="sent" id="sentPage" data-draft="complaint_form_data">
        <?php sent_scene('thanks', 'heart', '#e77bc4'); ?>
        <div class="sent-text">
            <h1 class="page-title" tabindex="-1">ได้รับเรื่องแล้ว ขอบคุณที่บอกเรา</h1>
            <p class="lead">การเล่าเรื่องแบบนี้ต้องใช้ความกล้า ต่อจากนี้ให้ทีมศูนย์ช่วยดูแล</p>
            <ol class="steps">
                <li><h3>รับเรื่อง</h3><p>เรื่องของคุณอยู่กับทีมแอดมินของศูนย์แล้ว</p></li>
                <li><h3>ตรวจสอบ</h3><p>ทีมศูนย์ดูรายละเอียดและตรวจสอบเรื่องที่แจ้ง</p></li>
                <li><h3>ติดต่อกลับ</h3><p>เราติดต่อผ่านช่องทางที่คุณให้ไว้</p></li>
            </ol>
            <div class="hero-actions">
                <a class="btn btn-primary" href="index.php">กลับหน้าแรก</a>
                <a class="btn btn-soft" href="complaint_form.php">แจ้งอีกเรื่อง</a>
            </div>
        </div>
    </div>
    </div>
<?php else: ?>
    <?php form_band('แจ้งเหตุถึงศูนย์เฝ้าระวัง', 'index.php', mascot('note')); ?>
    <div class="wrap report report-to">
        <aside class="report-side">
            <div class="aside">
                <div class="aside-text">
                    <h2 class="field-label">ใครเห็นข้อมูลของคุณ</h2>
                    <ul class="safe-list">
                        <li><svg aria-hidden="true"><use href="#i-check"/></svg><div>เห็นเฉพาะทีมแอดมินของศูนย์</div></li>
                        <li><svg aria-hidden="true"><use href="#i-check"/></svg><div>ไม่แสดงบนหน้าเว็บสาธารณะ</div></li>
                        <li><svg aria-hidden="true"><use href="#i-check"/></svg><div>ใช้ช่องทางที่ให้ไว้เพื่อติดต่อเรื่องนี้</div></li>
                    </ul>
                    <p class="aside-where"><strong>ที่ตั้งศูนย์</strong>สำนักงานสภานักศึกษาและองค์การนักศึกษา ชั้น 4 อาคารกองพัฒนานักศึกษา มทร.พระนคร ศูนย์เทเวศร์</p>
                </div>
            </div>
            <p class="urgent">ถ้ามีคนอยู่ในอันตรายตอนนี้ โทร <a href="tel:1669">1669</a> หรือ <a href="tel:191">191</a> ก่อน</p>
        </aside>

        <div class="report-main">
            <?php if ($status_message): ?>
            <?php form_notice($notices[$status_message][0], $notices[$status_message][1]); ?>
            <?php endif; ?>
            <?php form_parts(['เหตุการณ์', 'รูปหลักฐาน', 'ติดต่อกลับ']); ?>

            <form id="complaintForm" class="fields" method="POST" action="complaint_form.php" enctype="multipart/form-data"
                  data-draft="complaint_form_data" <?php echo upload_limits(); ?>>

                <section class="part" id="part-1" aria-labelledby="part-1-title">
                    <div class="part-head"><h2 id="part-1-title">เหตุการณ์</h2><p>เล่าเท่าที่จำได้ก็พอ ไม่ต้องเรียบเรียงให้สวย</p></div>
                    <?php faculty_field('faculty_id', 'เกิดขึ้นที่คณะไหน', $faculties, $old['faculty_id'], 'เลือกคณะที่เกิดเหตุ'); ?>
                    <div class="field">
                        <label for="incident_details">เกิดอะไรขึ้น</label>
                        <p class="hint" id="incident_details_hint">ถ้าจำได้ บอกวัน เวลา สถานที่ และคนที่เกี่ยวข้องด้วย</p>
                        <textarea class="input" id="incident_details" name="incident_details" rows="6" required aria-describedby="incident_details_hint incident_details_error" placeholder="เช่น เย็นวันพุธ รุ่นพี่ให้อยู่ต่อที่ลานกิจกรรมจนเกือบสองทุ่ม ใครขอกลับก่อนจะโดนตะคอก"><?php echo h($old['incident_details']); ?></textarea>
                        <p class="field-error" id="incident_details_error"><svg aria-hidden="true"><use href="#i-warn"/></svg>เล่าสิ่งที่เจอสั้น ๆ ก็ได้</p>
                    </div>
                </section>

                <section class="part" id="part-2" aria-labelledby="part-2-title">
                    <div class="part-head"><h2 id="part-2-title">รูปหลักฐาน</h2><p>รูปช่วยให้ตรวจสอบง่ายขึ้น แต่ไม่มีก็แจ้งได้</p></div>
                    <?php photo_field('แนบรูป', 'ข้ามได้', 'complaintFileCountError'); ?>
                </section>

                <section class="part" id="part-3" aria-labelledby="part-3-title">
                    <div class="part-head"><h2 id="part-3-title">ติดต่อกลับ</h2><p>ไม่ต้องบอกชื่อ ใช้แค่ช่องทางเดียว</p></div>
                    <div class="field">
                        <label for="reporter_contact">ให้เราติดต่อกลับทางไหน</label>
                        <p class="hint" id="reporter_contact_hint">อีเมล เบอร์โทร หรือ LINE ID อย่างใดอย่างหนึ่ง ทีมแอดมินของศูนย์เท่านั้นที่เห็น</p>
                        <input class="input" type="text" id="reporter_contact" name="reporter_contact" required aria-describedby="reporter_contact_hint reporter_contact_error" placeholder="เช่น 081-234-5678" value="<?php echo h($old['reporter_contact']); ?>">
                        <p class="field-error" id="reporter_contact_error"><svg aria-hidden="true"><use href="#i-warn"/></svg>ใส่ช่องทางติดต่อกลับหนึ่งอย่าง</p>
                    </div>
                </section>

                <p class="hint">ข้อความที่พิมพ์ไว้จะอยู่ในเครื่องนี้จนกว่าจะส่งสำเร็จ<br><button class="text-btn" type="button" data-dialog="clearBox">ล้างแบบฟอร์ม</button></p>
                <div class="send">
                    <button class="btn btn-primary" type="submit" id="submitComplaintBtn"><svg aria-hidden="true"><use href="#i-chat"/></svg><span>ส่งเรื่องถึงศูนย์เฝ้าระวัง</span></button>
                </div>
            </form>
        </div>
    </div>

    <?php faculty_picker($faculties, 'เกิดขึ้นที่คณะไหน'); ?>
    <?php clear_form_dialog(); ?>
<?php endif; ?>
</main>

<?php site_footer(!$sent); ?>
<script src="<?php echo asset('assets/js/report-form.js'); ?>" defer></script>
</body>
</html>
