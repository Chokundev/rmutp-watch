<?php
session_start();
require_once 'db.php';
require_once 'admin_parts.php';
admin_guard();

$faculty_id = $_GET['faculty_id'] ?? $_POST['faculty_id'] ?? '';
$facStmt = $pdo->prepare("SELECT name, campus FROM faculties WHERE id = ?");
$facStmt->execute([is_string($faculty_id) ? $faculty_id : '']);
$facultyInfo = $facStmt->fetch(PDO::FETCH_ASSOC);
if (!$facultyInfo) {
    header("Location: admin_faculties.php");
    exit;
}

$self = 'admin_contacts.php?faculty_id=' . (int) $faculty_id;
$status_message = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$action = posted('action');
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_token_ok()) {
        $status_message = 'expired';
    } elseif ($action === 'delete') {
        try {
            $pdo->prepare("DELETE FROM contacts WHERE id = ? AND faculty_id = ?")->execute([posted('id'), $faculty_id]);
            admin_done($self, 'delete_success');
        } catch (PDOException $e) {
            $status_message = 'error';
        }
    } elseif ($action === 'add' || $action === 'edit') {
        $values = ['contact_id' => posted('contact_id'), 'position' => posted('position'), 'full_name' => posted('full_name'), 'phone_number' => posted('phone_number')];
        $problem = $values['position'] === '' || $values['full_name'] === '' || $values['phone_number'] === '' ? 'missing' : '';
        if (!$problem) {
            try {
                if ($action === 'add') {
                    $pdo->prepare("INSERT INTO contacts (faculty_id, position, full_name, phone_number) VALUES (?, ?, ?, ?)")
                        ->execute([$faculty_id, $values['position'], $values['full_name'], $values['phone_number']]);
                } else {
                    $pdo->prepare("UPDATE contacts SET position = ?, full_name = ?, phone_number = ? WHERE id = ? AND faculty_id = ?")
                        ->execute([$values['position'], $values['full_name'], $values['phone_number'], $values['contact_id'], $faculty_id]);
                }
                admin_done($self, $action . '_success');
            } catch (PDOException $e) {
                $problem = 'error';
            }
        }
        $form = ['mode' => $action, 'problem' => $problem, 'values' => $values];
    }
}

$contactsStmt = $pdo->prepare("SELECT * FROM contacts WHERE faculty_id = ? ORDER BY id ASC");
$contactsStmt->execute([$faculty_id]);
$contacts = $contactsStmt->fetchAll(PDO::FETCH_ASSOC);
$form_errors = ['missing' => 'กรอกให้ครบทั้งสามช่อง', 'error' => 'ระบบบันทึกไม่สำเร็จ ลองบันทึกอีกครั้ง'];
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('ผู้ติดต่อ ' . h($facultyInfo['name']) . ' - ' . SYSTEM_ADMIN, SYSTEM_ADMIN, false, true); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>
<?php admin_header('admin_faculties.php'); ?>

<main id="main" class="wrap admin-main">
    <div class="page-head">
        <div>
            <a class="back" href="admin_faculties.php"><svg aria-hidden="true"><use href="#i-back"/></svg>คณะทั้งหมด</a>
            <h1>ผู้ติดต่อ <?php echo h($facultyInfo['name']); ?></h1>
            <p><?php echo h($facultyInfo['campus']); ?></p>
        </div>
        <div class="head-actions">
            <a class="btn btn-soft btn-small" href="faculties_info.php#faculty-<?php echo (int) $faculty_id; ?>" target="_blank" rel="noopener">ดูบนหน้าเว็บ</a>
            <button class="btn btn-primary btn-small" type="button" data-form="contactBox" data-mode="add" data-title="เพิ่มผู้ติดต่อ">เพิ่มผู้ติดต่อ</button>
        </div>
    </div>

    <?php admin_flash([
        'add_success' => [true, 'เพิ่มผู้ติดต่อแล้ว'],
        'edit_success' => [true, 'บันทึกผู้ติดต่อแล้ว'],
        'delete_success' => [true, 'ลบผู้ติดต่อแล้ว'],
        'error' => [false, 'ระบบทำรายการไม่สำเร็จ ลองอีกครั้ง'],
    ], $status_message); ?>

    <?php if ($contacts): ?>
    <div class="list">
        <table id="contactsTable">
            <thead><tr><th scope="col">ชื่อ</th><th scope="col">เบอร์โทร</th><th scope="col"><span class="sr">จัดการ</span></th></tr></thead>
            <tbody>
                <?php foreach ($contacts as $c):
                    $values = ['contact_id' => $c['id'], 'position' => $c['position'], 'full_name' => $c['full_name'], 'phone_number' => $c['phone_number']]; ?>
                <tr>
                    <td><strong><?php echo h($c['full_name']); ?></strong><span class="sub"><?php echo h($c['position']); ?></span></td>
                    <td data-label="เบอร์โทร" class="nowrap"><span><?php echo h($c['phone_number']); ?></span></td>
                    <td>
                        <div class="row-actions">
                            <button class="btn btn-soft btn-small" type="button" aria-label="แก้ไข <?php echo h($c['full_name']); ?>" data-form="contactBox" data-mode="edit" data-title="แก้ไขผู้ติดต่อ" data-values="<?php echo json_attr($values); ?>">แก้ไข</button>
                            <button class="btn btn-soft btn-small del" type="button" aria-label="ลบ <?php echo h($c['full_name']); ?>" data-confirm data-id="<?php echo (int) $c['id']; ?>" data-title="ลบ <?php echo h($c['full_name']); ?> ไหม" data-text="ชื่อและเบอร์นี้จะหายจากหน้าเว็บทันที และเอากลับมาไม่ได้">ลบ</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p class="list-empty">คณะนี้ยังไม่มีผู้ติดต่อ หน้าเว็บจะบอกให้โทรหาศูนย์ส่วนกลางแทน</p>
    <?php endif; ?>
</main>

<dialog class="sheet" id="contactBox" aria-labelledby="contactTitle">
    <?php dialog_close(); ?>
    <div class="sheet-body">
        <h3 id="contactTitle"></h3>
        <form class="fields" method="POST" action="<?php echo $self; ?>" data-lock>
            <?php admin_token_field(); ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="faculty_id" value="<?php echo (int) $faculty_id; ?>">
            <input type="hidden" name="contact_id" value="">
            <?php form_error($form ? $form_errors[$form['problem']] : ''); ?>
            <div class="field">
                <label for="full_name">ชื่อและนามสกุล</label>
                <input class="input" type="text" id="full_name" name="full_name" required>
            </div>
            <div class="field">
                <label for="position">ตำแหน่ง</label>
                <input class="input" type="text" id="position" name="position" list="positionOptions" required placeholder="เช่น นายกสโมสรนักศึกษา">
                <datalist id="positionOptions">
                    <option value="รองคณบดีฝ่ายกิจการนักศึกษา">
                    <option value="นายกสโมสรนักศึกษา">
                    <option value="เจ้าหน้าที่กิจการนักศึกษา">
                </datalist>
            </div>
            <div class="field">
                <label for="phone_number">เบอร์โทร</label>
                <input class="input" type="text" inputmode="tel" id="phone_number" name="phone_number" required placeholder="เช่น 081-234-5678">
            </div>
            <div class="dialog-actions">
                <button class="btn btn-primary" type="submit">บันทึก</button>
                <button class="btn btn-soft" type="button" data-close>ยกเลิก</button>
            </div>
        </form>
    </div>
</dialog>

<?php delete_dialog('ลบผู้ติดต่อ', ['faculty_id' => (int) $faculty_id]); ?>
<?php if ($form) reopen_form('contactBox', $form['mode'], $form['mode'] === 'add' ? 'เพิ่มผู้ติดต่อ' : 'แก้ไขผู้ติดต่อ', $form['values']); ?>
<?php admin_footer(); ?>
</body>
</html>
