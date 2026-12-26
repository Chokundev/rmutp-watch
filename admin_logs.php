<?php
session_start();
require_once 'db.php';
require_once 'admin_parts.php';
admin_guard();

// ย่อ User Agent ให้อ่านง่าย (Android มีคำว่า Linux และ iPhone มีคำว่า Mac จึงต้องเช็กก่อน)
function simplifyUserAgent($ua) {
    $browsers = ['Edg' => 'Edge', 'Firefox|FxiOS' => 'Firefox', 'Chrome|CriOS' => 'Chrome', 'Safari' => 'Safari'];
    $systems = ['iPhone|iPad' => 'iOS', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac' => 'macOS', 'Linux' => 'Linux'];
    $find = function ($list) use ($ua) {
        foreach ($list as $pattern => $name) if (preg_match("/$pattern/i", (string) $ua)) return $name;
        return 'ไม่ทราบ';
    };
    return [$find($browsers), $find($systems)];
}

// ประวัติล่าสุด 1,000 รายการ
$logs = $pdo->query("SELECT * FROM login_logs ORDER BY created_at DESC LIMIT 1000")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('ประวัติเข้าระบบ - ' . SYSTEM_ADMIN, SYSTEM_ADMIN, false, true); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>
<?php admin_header('admin_logs.php'); ?>

<main id="main" class="wrap admin-main">
    <div class="page-head">
        <div>
            <h1>ประวัติเข้าระบบ</h1>
            <p>การเข้า<?php echo SYSTEM_REPORT; ?> 1,000 ครั้งล่าสุด</p>
        </div>
    </div>

    <div class="list" data-table="25">
        <div class="list-tools">
            <input class="input" type="search" placeholder="ค้นหาชื่อผู้ใช้หรือ IP" aria-label="ค้นหาประวัติ">
            <select class="input" data-filter="status" aria-label="ผลการเข้าสู่ระบบ">
                <option value="">ทุกผลลัพธ์</option>
                <option value="failed">ไม่สำเร็จ</option>
                <option value="success">สำเร็จ</option>
            </select>
            <p class="list-count" aria-live="polite"></p>
        </div>
        <table id="logsTable">
            <thead><tr><th scope="col"><button type="button">ชื่อที่พิมพ์</button></th><th scope="col"><button type="button">ผล</button></th><th scope="col"><button type="button">IP</button></th><th scope="col"><button type="button">อุปกรณ์</button></th><th scope="col" aria-sort="descending"><button type="button">เวลา</button></th></tr></thead>
            <tbody>
                <?php foreach ($logs as $log): $ok = $log['status'] === 'success'; list($browser, $system) = simplifyUserAgent($log['user_agent']); ?>
                <tr data-status="<?php echo $ok ? 'success' : 'failed'; ?>">
                    <td><strong><?php echo h($log['username_attempted'] ?: 'ไม่ได้พิมพ์'); ?></strong></td>
                    <td data-label="ผล"><span class="tag <?php echo $ok ? 'tag-ok' : 'tag-bad'; ?>"><?php echo $ok ? 'สำเร็จ' : 'ไม่สำเร็จ'; ?></span></td>
                    <td data-label="IP"><span><?php echo h($log['ip_address']); ?></span></td>
                    <td data-label="อุปกรณ์"><span title="<?php echo h($log['user_agent']); ?>"><?php echo $browser . ' บน ' . $system; ?></span></td>
                    <td data-label="เวลา" class="nowrap" data-v="<?php echo h($log['created_at']); ?>"><span><?php echo short_date($log['created_at']); ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="list-empty" hidden><?php echo $logs ? 'ไม่พบประวัติที่ค้นหา' : 'ยังไม่มีประวัติเข้าระบบ'; ?></p>
        <button class="btn btn-soft btn-small list-more" type="button" hidden>ดูเพิ่มอีก</button>
    </div>
</main>

<?php admin_footer(); ?>
</body>
</html>
