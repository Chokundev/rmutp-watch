<?php
session_start();
require_once 'db.php';
require_once 'upload_helper.php';
require_once 'admin_parts.php';
admin_guard();

$status_message = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$action = posted('action');
$form = null;

// ตรวจรูปที่แนบมา คืนรหัสข้อผิดพลาด หรือ '' ถ้าใช้ได้หรือไม่ได้แนบ
function upload_problem($field) {
    $error = $_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) return '';
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) return 'too_large';
    if ($error !== UPLOAD_ERR_OK) return 'error';
    return detect_image_extension($_FILES[$field]['tmp_name']) === null ? 'invalid_file' : '';
}

// บันทึกรูปใหม่ คืนชื่อไฟล์ หรือชื่อเดิมถ้าไม่ได้แนบ
function save_upload($field, $old = null) {
    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $old;
    $name = store_uploaded_image($_FILES[$field]['tmp_name']);
    if (!$name) throw new Exception('บันทึกรูปไม่สำเร็จ');
    return $name;
}

function remove_upload($file) {
    if ($file && is_file('uploads/' . basename($file))) unlink('uploads/' . basename($file));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = posted($action === 'delete' ? 'id' : 'faculty_id');
    $name = posted('name');
    $campus = posted('campus');

    if (!$_POST) {
        $status_message = 'too_large'; // เกิน post_max_size ข้อมูลทั้งหมดถูกทิ้ง
    } elseif (!admin_token_ok()) {
        $status_message = 'expired';
    } elseif ($action === 'delete') {
        try {
            $stmt = $pdo->prepare("SELECT building_image, logo_image FROM faculties WHERE id = ?");
            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            $pdo->prepare("DELETE FROM faculties WHERE id = ?")->execute([$id]);
            // ลบไฟล์หลังฐานข้อมูลลบสำเร็จ รูปจะได้ไม่หายถ้าลบคณะไม่ได้
            if ($data) {
                remove_upload($data['building_image']);
                remove_upload($data['logo_image']);
            }
            admin_done('admin_faculties.php', 'delete_success');
        } catch (PDOException $e) {
            $status_message = 'delete_error';
        }
    } elseif ($action === 'add' || $action === 'edit') {
        $problem = $name === '' || $campus === '' ? 'missing' : (upload_problem('building_image') ?: upload_problem('logo_image'));
        if (!$problem) {
            $new = [];
            try {
                $old = ['building_image' => null, 'logo_image' => null];
                if ($action === 'edit') {
                    $stmt = $pdo->prepare("SELECT building_image, logo_image FROM faculties WHERE id = ?");
                    $stmt->execute([$id]);
                    $old = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$old) throw new Exception('ไม่พบคณะนี้');
                }
                foreach (['building_image', 'logo_image'] as $field) $new[$field] = save_upload($field, $old[$field]);

                if ($action === 'add') {
                    $pdo->prepare("INSERT INTO faculties (name, campus, building_image, logo_image) VALUES (?, ?, ?, ?)")
                        ->execute([$name, $campus, $new['building_image'], $new['logo_image']]);
                } else {
                    $pdo->prepare("UPDATE faculties SET name = ?, campus = ?, building_image = ?, logo_image = ? WHERE id = ?")
                        ->execute([$name, $campus, $new['building_image'], $new['logo_image'], $id]);
                }
                foreach ($new as $field => $file) if ($file !== $old[$field]) remove_upload($old[$field]);
                admin_done('admin_faculties.php', $action . '_success');
            } catch (Exception $e) {
                foreach ($new as $field => $file) if ($file !== $old[$field]) remove_upload($file);
                $problem = 'error';
            }
        }
        $form = ['mode' => $action, 'problem' => $problem, 'values' => ['faculty_id' => $id, 'name' => $name, 'campus' => $campus]];
    }
}

$faculties = $pdo->query("
    SELECT f.*,
        (SELECT COUNT(*) FROM contacts c WHERE c.faculty_id = f.id) AS contact_count,
        (SELECT COUNT(*) FROM surveillance_reports r WHERE r.target_faculty_id = f.id) AS report_count,
        (SELECT COUNT(*) FROM complaints p WHERE p.faculty_id = f.id) AS complaint_count
    FROM faculties f ORDER BY f.name ASC
")->fetchAll(PDO::FETCH_ASSOC);
$campuses = array_unique(array_filter(array_column($faculties, 'campus')));

$form_errors = [
    'missing' => 'กรอกชื่อคณะและศูนย์ให้ครบ',
    'invalid_file' => 'ไฟล์ที่แนบไม่ใช่รูป เลือก JPG, PNG หรือ WebP แล้วบันทึกอีกครั้ง',
    'too_large' => 'รูปใหญ่เกินไป เลือกรูปที่เล็กลง แล้วบันทึกอีกครั้ง',
    'error' => 'ระบบบันทึกไม่สำเร็จ ลองบันทึกอีกครั้ง',
];
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('คณะและผู้ติดต่อ - ' . SYSTEM_ADMIN, SYSTEM_ADMIN, false, true); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>
<?php admin_header('admin_faculties.php'); ?>

<main id="main" class="wrap admin-main">
    <div class="page-head">
        <div>
            <h1>คณะและผู้ติดต่อ</h1>
            <p>ข้อมูลชุดนี้แสดงบนหน้าเว็บทันทีที่บันทึก</p>
        </div>
        <button class="btn btn-primary btn-small" type="button" data-form="facultyBox" data-mode="add" data-title="เพิ่มคณะ">เพิ่มคณะ</button>
    </div>

    <?php admin_flash([
        'add_success' => [true, 'เพิ่มคณะแล้ว อย่าลืมใส่ผู้ติดต่อของคณะ'],
        'edit_success' => [true, 'บันทึกข้อมูลคณะแล้ว'],
        'delete_success' => [true, 'ลบคณะแล้ว'],
        'delete_error' => [false, 'ลบคณะนี้ไม่ได้ เพราะยังมีรายงานหรือข้อมูลอื่นผูกอยู่'],
        'too_large' => [false, $form_errors['too_large']],
    ], $status_message); ?>

    <div class="list" data-table="50">
        <div class="list-tools">
            <input class="input" type="search" placeholder="ค้นหาชื่อคณะหรือศูนย์" aria-label="ค้นหาคณะ">
            <p class="list-count" aria-live="polite"></p>
        </div>
        <table id="facultiesTable">
            <thead><tr><th scope="col" aria-sort="ascending"><button type="button">คณะ</button></th><th scope="col">รูปอาคาร</th><th scope="col">ผู้ติดต่อ</th><th scope="col"><span class="sr">จัดการ</span></th></tr></thead>
            <tbody>
                <?php foreach ($faculties as $f):
                    $values = ['faculty_id' => $f['id'], 'name' => $f['name'], 'campus' => $f['campus'], 'building_image' => faculty_image($f['building_image']), 'logo_image' => faculty_image($f['logo_image'])];
                    $linked = "มีผู้ติดต่อ {$f['contact_count']} คน รายงาน {$f['report_count']} ฉบับ และเรื่องร้องเรียน {$f['complaint_count']} เรื่องที่ผูกกับคณะนี้ ข้อมูลคณะ รูป และผู้ติดต่อจะหายถาวร"; ?>
                <tr>
                    <td data-v="<?php echo h($f['name']); ?>"><div class="fac-cell"><?php faculty_logo($f['logo_image']); ?><div><strong><?php echo h($f['name']); ?></strong><span class="sub"><?php echo h($f['campus']); ?></span></div></div></td>
                    <td data-label="รูปอาคาร"><?php echo $f['building_image'] ? '<span>มีแล้ว</span>' : '<span class="missing">ยังไม่มีรูป</span>'; ?></td>
                    <td data-label="ผู้ติดต่อ"><?php echo $f['contact_count'] ? '<span>' . (int) $f['contact_count'] . ' คน</span>' : '<span class="missing">ยังไม่มีเบอร์</span>'; ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-soft btn-small" href="admin_contacts.php?faculty_id=<?php echo (int) $f['id']; ?>">ผู้ติดต่อ</a>
                            <button class="btn btn-soft btn-small" type="button" aria-label="แก้ไข <?php echo h($f['name']); ?>" data-form="facultyBox" data-mode="edit" data-title="แก้ไขคณะ" data-values="<?php echo json_attr($values); ?>">แก้ไข</button>
                            <button class="btn btn-soft btn-small del" type="button" aria-label="ลบ <?php echo h($f['name']); ?>" data-confirm data-id="<?php echo (int) $f['id']; ?>" data-title="ลบ<?php echo h($f['name']); ?>ไหม" data-text="<?php echo h($linked); ?>">ลบ</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="list-empty" hidden>ไม่พบคณะที่ค้นหา</p>
        <button class="btn btn-soft btn-small list-more" type="button" hidden>ดูเพิ่มอีก</button>
    </div>
</main>

<dialog class="sheet sheet-wide" id="facultyBox" aria-labelledby="facultyTitle">
    <?php dialog_close(); ?>
    <div class="sheet-body">
        <h3 id="facultyTitle"></h3>
        <form class="fields" method="POST" action="admin_faculties.php" enctype="multipart/form-data" data-lock>
            <?php admin_token_field(); ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="faculty_id" value="">
            <?php form_error($form ? $form_errors[$form['problem']] : ''); ?>
            <div class="field">
                <label for="name">ชื่อคณะ</label>
                <input class="input" type="text" id="name" name="name" required placeholder="เช่น คณะวิศวกรรมศาสตร์">
            </div>
            <div class="field">
                <label for="campus">ศูนย์</label>
                <input class="input" type="text" id="campus" name="campus" required list="campusList" placeholder="เช่น ศูนย์พระนครเหนือ">
                <datalist id="campusList"><?php foreach ($campuses as $c): ?><option value="<?php echo h($c); ?>"><?php endforeach; ?></datalist>
            </div>
            <div class="pair">
                <div class="field">
                    <label for="building_image">รูปอาคาร</label>
                    <div class="preview" data-preview="building_image" hidden><img src="data:," alt="รูปอาคารที่ใช้อยู่"></div>
                    <input class="file" type="file" id="building_image" name="building_image" accept="image/*">
                    <p class="hint">แนวนอนจะพอดีกับการ์ดที่สุด<span class="only-edit"> ไม่เลือกคือใช้รูปเดิม</span></p>
                </div>
                <div class="field">
                    <label for="logo_image">โลโก้</label>
                    <div class="preview preview-logo" data-preview="logo_image" hidden><img src="data:," alt="โลโก้ที่ใช้อยู่"></div>
                    <input class="file" type="file" id="logo_image" name="logo_image" accept="image/*">
                    <p class="hint">สี่เหลี่ยมจัตุรัส หรือ PNG พื้นโปร่งใส</p>
                </div>
            </div>
            <div class="dialog-actions">
                <button class="btn btn-primary" type="submit">บันทึก</button>
                <button class="btn btn-soft" type="button" data-close>ยกเลิก</button>
            </div>
        </form>
    </div>
</dialog>

<?php delete_dialog('ลบคณะ'); ?>
<?php if ($form) reopen_form('facultyBox', $form['mode'], $form['mode'] === 'add' ? 'เพิ่มคณะ' : 'แก้ไขคณะ', $form['values']); ?>
<?php admin_footer(); ?>
</body>
</html>
