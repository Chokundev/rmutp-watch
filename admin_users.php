<?php
session_start();
require_once 'db.php';
require_once 'admin_parts.php';
admin_guard();

const ROLES = ['club' => 'สโมสรนักศึกษา', 'central' => 'ทีมศูนย์ส่วนกลาง', 'admin' => 'ผู้ดูแลระบบสูงสุด'];
const MIN_PASSWORD = 6;

$status_message = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$action = posted('action');
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_token_ok()) {
        $status_message = 'expired';
    } elseif ($action === 'delete') {
        try {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([posted('id')]);
            admin_done('admin_users.php', 'delete_success');
        } catch (PDOException $e) {
            $status_message = 'delete_error';
        }
    } elseif ($action === 'add' || $action === 'edit') {
        $id = $action === 'edit' ? posted('user_id') : '0';
        $new_username = posted('username');
        $new_password = posted('password');
        $role = posted('role');
        // ไม่เลือกคณะ คือส่วนกลาง เก็บเป็น NULL
        $faculty_id = posted('faculty_id') ?: null;

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
        $checkStmt->execute([$new_username, $id]);

        $problem = '';
        if ($new_username === '' || !isset(ROLES[$role]) || ($action === 'add' && $new_password === '')) $problem = 'missing';
        elseif ($new_password !== '' && strlen($new_password) < MIN_PASSWORD) $problem = 'short_password';
        elseif ($checkStmt->fetchColumn() > 0) $problem = 'duplicate';

        if (!$problem) {
            try {
                if ($action === 'add') {
                    $pdo->prepare("INSERT INTO users (username, password, role, faculty_id) VALUES (?, ?, ?, ?)")
                        ->execute([$new_username, password_hash($new_password, PASSWORD_DEFAULT), $role, $faculty_id]);
                } elseif ($new_password !== '') {
                    $pdo->prepare("UPDATE users SET username = ?, password = ?, role = ?, faculty_id = ? WHERE id = ?")
                        ->execute([$new_username, password_hash($new_password, PASSWORD_DEFAULT), $role, $faculty_id, $id]);
                } else {
                    $pdo->prepare("UPDATE users SET username = ?, role = ?, faculty_id = ? WHERE id = ?")
                        ->execute([$new_username, $role, $faculty_id, $id]);
                }
                admin_done('admin_users.php', $action . '_success');
            } catch (PDOException $e) {
                $problem = 'error';
            }
        }
        $form = ['mode' => $action, 'problem' => $problem, 'values' => ['user_id' => $id, 'username' => $new_username, 'role' => $role, 'faculty_id' => $faculty_id]];
    }
}

$faculties = $pdo->query("SELECT id, name FROM faculties ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$users = $pdo->query("
    SELECT u.id, u.username, u.role, u.faculty_id, f.name AS faculty_name
    FROM users u LEFT JOIN faculties f ON u.faculty_id = f.id
    ORDER BY u.username ASC
")->fetchAll(PDO::FETCH_ASSOC);

$form_errors = [
    'missing' => 'กรอกชื่อผู้ใช้ รหัสผ่าน และบทบาทให้ครบ',
    'short_password' => 'รหัสผ่านต้องยาวอย่างน้อย ' . MIN_PASSWORD . ' ตัว',
    'duplicate' => 'มีคนใช้ชื่อผู้ใช้นี้แล้ว ตั้งชื่ออื่น',
    'error' => 'ระบบบันทึกไม่สำเร็จ ลองบันทึกอีกครั้ง',
];
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('บัญชีผู้ใช้ - ' . SYSTEM_ADMIN, SYSTEM_ADMIN, false, true); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>
<?php admin_header('admin_users.php'); ?>

<main id="main" class="wrap admin-main">
    <div class="page-head">
        <div>
            <h1>บัญชีผู้ใช้</h1>
            <p>ใช้เข้า<?php echo SYSTEM_REPORT; ?> ส่วนระบบบริหารจัดการนี้ใช้บัญชี Google แยกต่างหาก</p>
        </div>
        <button class="btn btn-primary btn-small" type="button" data-form="userBox" data-mode="add" data-title="เพิ่มบัญชี" data-values="{&quot;role&quot;:&quot;club&quot;}">เพิ่มบัญชี</button>
    </div>

    <?php admin_flash([
        'add_success' => [true, 'เพิ่มบัญชีแล้ว'],
        'edit_success' => [true, 'บันทึกบัญชีแล้ว'],
        'delete_success' => [true, 'ลบบัญชีแล้ว'],
        'delete_error' => [false, 'ลบบัญชีนี้ไม่ได้ เพราะยังมีรายงานผูกอยู่'],
    ], $status_message); ?>

    <div class="list" data-table="25">
        <div class="list-tools">
            <input class="input" type="search" placeholder="ค้นหาชื่อผู้ใช้หรือคณะ" aria-label="ค้นหาบัญชี">
            <select class="input" data-filter="role" aria-label="บทบาท">
                <option value="">ทุกบทบาท</option>
                <?php foreach (ROLES as $key => $label): ?><option value="<?php echo $key; ?>"><?php echo $label; ?></option><?php endforeach; ?>
            </select>
            <p class="list-count" aria-live="polite"></p>
        </div>
        <table id="usersTable">
            <thead><tr><th scope="col" aria-sort="ascending"><button type="button">ชื่อผู้ใช้</button></th><th scope="col"><button type="button">บทบาท</button></th><th scope="col"><button type="button">สังกัด</button></th><th scope="col"><span class="sr">จัดการ</span></th></tr></thead>
            <tbody>
                <?php foreach ($users as $u):
                    $values = ['user_id' => $u['id'], 'username' => $u['username'], 'role' => $u['role'], 'faculty_id' => $u['faculty_id']]; ?>
                <tr data-role="<?php echo h($u['role']); ?>">
                    <td><strong><?php echo h($u['username']); ?></strong></td>
                    <td data-label="บทบาท"><span class="tag <?php echo $u['role'] === 'club' ? 'tag-plain' : 'tag-warn'; ?>"><?php echo h(ROLES[$u['role']] ?? $u['role']); ?></span></td>
                    <td data-label="สังกัด"><span><?php echo h($u['faculty_name'] ?? 'ศูนย์ส่วนกลาง'); ?></span></td>
                    <td>
                        <div class="row-actions">
                            <button class="btn btn-soft btn-small" type="button" aria-label="แก้ไข <?php echo h($u['username']); ?>" data-form="userBox" data-mode="edit" data-title="แก้ไขบัญชี" data-values="<?php echo json_attr($values); ?>">แก้ไข</button>
                            <button class="btn btn-soft btn-small del" type="button" aria-label="ลบ <?php echo h($u['username']); ?>" data-confirm data-id="<?php echo (int) $u['id']; ?>" data-title="ลบบัญชี <?php echo h($u['username']); ?> ไหม" data-text="บัญชีนี้จะเข้าสู่ระบบไม่ได้อีก และเอากลับมาไม่ได้">ลบ</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="list-empty" hidden>ไม่พบบัญชีที่ค้นหา</p>
        <button class="btn btn-soft btn-small list-more" type="button" hidden>ดูเพิ่มอีก</button>
    </div>
</main>

<dialog class="sheet" id="userBox" aria-labelledby="userTitle">
    <?php dialog_close(); ?>
    <div class="sheet-body">
        <h3 id="userTitle"></h3>
        <form class="fields" method="POST" action="admin_users.php" autocomplete="off" data-lock>
            <?php admin_token_field(); ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="user_id" value="">
            <?php form_error($form ? $form_errors[$form['problem']] : ''); ?>
            <div class="field">
                <label for="username">ชื่อผู้ใช้</label>
                <input class="input" type="text" id="username" name="username" required autocomplete="off" autocapitalize="none" spellcheck="false">
            </div>
            <div class="field">
                <label for="password"><span class="only-add">รหัสผ่าน</span><span class="only-edit">รหัสผ่านใหม่</span></label>
                <input class="input" type="password" id="password" name="password" minlength="<?php echo MIN_PASSWORD; ?>" autocomplete="new-password" data-required-on="add" aria-describedby="password_hint">
                <p class="hint" id="password_hint">อย่างน้อย <?php echo MIN_PASSWORD; ?> ตัว<span class="only-edit"> เว้นว่างไว้ถ้าไม่เปลี่ยน</span></p>
            </div>
            <div class="field">
                <label for="role">บทบาท</label>
                <select class="input" id="role" name="role" required>
                    <?php foreach (ROLES as $key => $label): ?><option value="<?php echo $key; ?>"><?php echo $label; ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="faculty_id">สังกัด</label>
                <select class="input" id="faculty_id" name="faculty_id">
                    <option value="">ศูนย์ส่วนกลาง (สภาและองค์การนักศึกษา)</option>
                    <?php foreach ($faculties as $f): ?><option value="<?php echo (int) $f['id']; ?>"><?php echo h($f['name']); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="dialog-actions">
                <button class="btn btn-primary" type="submit">บันทึก</button>
                <button class="btn btn-soft" type="button" data-close>ยกเลิก</button>
            </div>
        </form>
    </div>
</dialog>

<?php delete_dialog('ลบบัญชี'); ?>
<?php if ($form) reopen_form('userBox', $form['mode'], $form['mode'] === 'add' ? 'เพิ่มบัญชี' : 'แก้ไขบัญชี', $form['values']); ?>
<?php admin_footer(); ?>
</body>
</html>
