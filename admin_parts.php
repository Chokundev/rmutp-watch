<?php
// ส่วนที่หน้าหลังบ้านใช้ร่วมกัน: ตรวจสิทธิ์, กันฟอร์มปลอม, แถบบน, กล่องยืนยันลบ
require_once 'site_parts.php';

function admin_guard() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: admin_login.php");
        exit;
    }
    if (empty($_SESSION['admin_token'])) $_SESSION['admin_token'] = bin2hex(random_bytes(32));
}

// ทุกฟอร์มที่แก้หรือลบข้อมูลต้องมาจากหน้าหลังบ้านจริง
function admin_token_field() {
    echo '<input type="hidden" name="token" value="' . $_SESSION['admin_token'] . '">';
}

function admin_token_ok() {
    return isset($_POST['token']) && is_string($_POST['token']) && hash_equals($_SESSION['admin_token'], $_POST['token']);
}

// ข้อความจากฟอร์ม ตัดช่องว่างหัวท้าย
function posted($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}

// ทำสำเร็จแล้ว redirect เพื่อให้กดรีเฟรชแล้วไม่ทำซ้ำ
function admin_done($url, $status) {
    header('Location: ' . $url . (strpos($url, '?') === false ? '?' : '&') . 'status=' . $status, true, 303);
    exit;
}

function json_attr($data) {
    return h(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
}

function image_urls($files) {
    return array_map(function ($f) { return 'uploads/' . rawurlencode(basename($f)); }, $files);
}

function short_date($value) {
    $months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $t = strtotime($value);
    return date('j ', $t) . $months[(int) date('n', $t)] . ' ' . (date('Y', $t) + 543) . date(' H.i', $t) . ' น.';
}

function admin_header($current) {
    $links = [
        'admin_dashboard.php' => 'ภาพรวม',
        'admin_faculties.php' => 'คณะและผู้ติดต่อ',
        'admin_users.php' => 'บัญชีผู้ใช้',
        'admin_logs.php' => 'ประวัติเข้าระบบ',
    ]; ?>
<header class="top admin-top">
    <div class="wrap top-in">
        <a class="brand" href="admin_dashboard.php">
            <img src="images/brand/mark.svg" alt="" width="48" height="48">
            <span><span class="brand-name">ศูนย์เฝ้าระวัง</span><span class="brand-sub"><?php echo SYSTEM_ADMIN; ?></span></span>
        </a>
        <nav aria-label="เมนูระบบบริหารจัดการ">
            <ul>
                <?php foreach ($links as $url => $label): ?>
                <li><a href="<?php echo $url; ?>"<?php if ($url === $current) echo ' aria-current="page"'; ?>><?php echo $label; ?></a></li>
                <?php endforeach; ?>
                <li><a href="admin_monitor_live.php" target="_blank" rel="noopener">จอสด</a></li>
            </ul>
        </nav>
        <div class="who">
            <p><strong><?php echo h($_SESSION['admin_name'] ?? 'ผู้ดูแลระบบ'); ?></strong><span><?php echo h($_SESSION['admin_email'] ?? ''); ?></span></p>
            <a class="btn btn-soft btn-small" href="admin_logout.php">ออก<span>จากระบบ</span></a>
        </div>
    </div>
</header>
<?php
    tab_bar([
        ['admin_dashboard.php', 'ภาพรวม', 'i-home'],
        ['admin_faculties.php', 'คณะ', 'i-building'],
        ['admin_users.php', 'บัญชี', 'i-user'],
        ['admin_logs.php', 'ประวัติ', 'i-clock'],
        ['admin_monitor_live.php', 'จอสด', 'i-screen', ' target="_blank" rel="noopener"'],
    ], $current, 'เมนูล่าง');
}

// $messages: ['status' => [สำเร็จหรือไม่, ข้อความ]]
function admin_flash($messages, $status) {
    $messages['expired'] = [false, 'หน้านี้เปิดค้างไว้นานเกินไป ยังไม่ได้บันทึก ลองทำอีกครั้ง'];
    if (!isset($messages[$status])) return;
    list($ok, $text) = $messages[$status]; ?>
<div class="flash<?php if (!$ok) echo ' flash-bad'; ?>" role="<?php echo $ok ? 'status' : 'alert'; ?>">
    <svg aria-hidden="true"><use href="#<?php echo $ok ? 'i-check' : 'i-warn'; ?>"/></svg><?php echo $text; ?>
</div>
<?php }

// ฟอร์มที่เซิร์ฟเวอร์ปฏิเสธ: เปิดกล่องเดิมพร้อมข้อมูลที่กรอก (ไม่ส่งรหัสผ่านกลับมา)
function reopen_form($box, $mode, $title, $values) { ?>
<button type="button" hidden data-reopen data-form="<?php echo $box; ?>" data-mode="<?php echo $mode; ?>" data-title="<?php echo h($title); ?>" data-values="<?php echo json_attr($values); ?>"></button>
<?php }

function form_error($text) {
    if ($text) echo '<p class="field-error is-on form-error" role="alert"><svg aria-hidden="true"><use href="#i-warn"/></svg>' . $text . '</p>';
}

function dialog_close() { ?>
<form method="dialog"><button class="sheet-close" aria-label="ปิด"><svg aria-hidden="true"><use href="#i-close"/></svg></button></form>
<?php }

// ปุ่มลบใช้ data-confirm พร้อม data-id, data-title, data-text
function delete_dialog($button, $extra = []) { ?>
<dialog class="sheet" id="deleteBox" aria-labelledby="deleteTitle">
    <form class="sheet-body" method="POST" data-lock>
        <?php admin_token_field(); ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="">
        <?php foreach ($extra as $k => $v): ?><input type="hidden" name="<?php echo $k; ?>" value="<?php echo h($v); ?>"><?php endforeach; ?>
        <h3 id="deleteTitle"></h3>
        <p id="deleteText"></p>
        <div class="dialog-actions">
            <button class="btn btn-danger" type="submit"><?php echo $button; ?></button>
            <button class="btn btn-soft" type="button" data-close autofocus>เก็บไว้</button>
        </div>
    </form>
</dialog>
<?php }

function admin_footer() { ?>
<script src="<?php echo asset('assets/js/admin.js'); ?>" defer></script>
<?php }
