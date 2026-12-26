<?php
// ส่วนที่จอมอนิเตอร์ทั้งสามใช้ร่วมกัน: ข้อมูลสด, แถบบน, แถบแจ้งเตือน
require_once 'admin_parts.php';

// อายุของเรื่องคำนวณจากนาฬิกาฐานข้อมูล เวลาบนเครื่องที่ต่อจอเพี้ยนก็ไม่กระทบ
// $details = true ส่งช่องทางติดต่อและรูปไปด้วย ใช้เฉพาะจอที่กดดูรายละเอียดได้ ไม่ใช้กับจอที่แขวนให้คนอื่นเห็น
function monitor_data($pdo, $details = false) {
    $data = ['stats' => [
        'complaint' => (int) $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn(),
        'abnormal' => (int) $pdo->query("SELECT COUNT(*) FROM surveillance_reports WHERE status = 'abnormal'")->fetchColumn(),
        'normal' => (int) $pdo->query("SELECT COUNT(*) FROM surveillance_reports WHERE status = 'normal'")->fetchColumn(),
    ]];

    $data['faculties'] = [];
    $rows = $pdo->query("
        SELECT f.id, f.name, f.campus, f.logo_image, f.building_image,
            (SELECT COUNT(*) FROM complaints c WHERE c.faculty_id = f.id) AS complaint,
            (SELECT COUNT(*) FROM surveillance_reports r WHERE r.target_faculty_id = f.id AND r.status = 'abnormal') AS abnormal,
            (SELECT COUNT(*) FROM surveillance_reports r WHERE r.target_faculty_id = f.id AND r.status = 'normal') AS normal,
            (SELECT TIMESTAMPDIFF(SECOND, MAX(c.created_at), NOW()) FROM complaints c WHERE c.faculty_id = f.id) AS complaint_age,
            (SELECT TIMESTAMPDIFF(SECOND, MAX(r.created_at), NOW()) FROM surveillance_reports r WHERE r.target_faculty_id = f.id AND r.status = 'abnormal') AS abnormal_age
        FROM faculties f ORDER BY f.campus ASC, f.id ASC
    ");
    foreach ($rows as $f) {
        $data['faculties'][] = [
            'id' => (int) $f['id'],
            'name' => $f['name'],
            'campus' => $f['campus'] ?: 'ไม่ระบุศูนย์',
            'logo' => faculty_image($f['logo_image']),
            'photo' => faculty_image($f['building_image']),
            'complaint' => (int) $f['complaint'],
            'abnormal' => (int) $f['abnormal'],
            'normal' => (int) $f['normal'],
            'complaint_age' => $f['complaint_age'] === null ? null : (int) $f['complaint_age'],
            'abnormal_age' => $f['abnormal_age'] === null ? null : (int) $f['abnormal_age'],
        ];
    }

    $complaints = $pdo->query("
        SELECT c.id, 'complaint' AS status, c.incident_details AS text, c.reporter_contact AS person, c.created_at,
            TIMESTAMPDIFF(SECOND, c.created_at, NOW()) AS age, f.name AS faculty, f.campus
        FROM complaints c LEFT JOIN faculties f ON c.faculty_id = f.id
        ORDER BY c.id DESC LIMIT 12
    ")->fetchAll(PDO::FETCH_ASSOC);
    $reports = $pdo->query("
        SELECT r.id, r.status, r.description AS text, r.inspector_name AS person, r.created_at,
            TIMESTAMPDIFF(SECOND, r.created_at, NOW()) AS age, f.name AS faculty, f.campus
        FROM surveillance_reports r LEFT JOIN faculties f ON r.target_faculty_id = f.id
        ORDER BY r.id DESC LIMIT 12
    ")->fetchAll(PDO::FETCH_ASSOC);

    $data['complaints'] = monitor_items($pdo, $complaints, 'complaint_images', 'complaint_id', $details);
    $data['reports'] = monitor_items($pdo, $reports, 'surveillance_images', 'report_id', $details);
    return $data;
}

function monitor_items($pdo, $rows, $table, $key, $details) {
    if (!$rows) return [];
    $ids = implode(',', array_map('intval', array_column($rows, 'id')));
    $images = $pdo->query("SELECT $key, image_path FROM $table WHERE $key IN ($ids) ORDER BY id ASC")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    $items = [];
    foreach ($rows as $r) {
        $complaint = $r['status'] === 'complaint';
        $files = $images[$r['id']] ?? [];
        $when = short_date($r['created_at']);
        $item = [
            'id' => (int) $r['id'],
            'status' => $complaint ? 'complaint' : ($r['status'] === 'normal' ? 'normal' : 'abnormal'),
            'faculty' => $r['faculty'] ?? 'ไม่ระบุคณะ',
            'text' => $r['text'],
            'age' => max(0, (int) $r['age']),
            'when' => preg_replace('/ 25\d\d /', ' ', $when),
            'photos' => count($files),
        ];
        if ($details) {
            $info = [[$complaint ? 'ติดต่อกลับ' : 'ผู้ตรวจ', $r['person']], [$complaint ? 'เวลาแจ้ง' : 'เวลาส่ง', $when], ['ศูนย์', $r['campus'] ?: 'ไม่ระบุศูนย์']];
            if (!$complaint) array_unshift($info, ['สถานการณ์', $item['status'] === 'normal' ? 'ปกติ' : 'ไม่ปกติ']);
            $item['detail'] = ['title' => ($complaint ? 'เรื่องร้องเรียน ' : 'รายงาน ') . $item['faculty'], 'text' => $r['text'], 'images' => image_urls($files), 'rows' => $info];
        }
        $items[] = $item;
    }
    return $items;
}

function monitor_json($pdo, $details = false) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(monitor_data($pdo, $details), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function monitor_stat($key, $label, $icon) { ?>
<p class="mon-stat is-<?php echo $key; ?>"><svg aria-hidden="true"><use href="#<?php echo $icon; ?>"/></svg><b data-stat="<?php echo $key; ?>">0</b><span><?php echo $label; ?></span></p>
<?php }

function monitor_stats() {
    monitor_stat('complaint', 'เรื่องร้องเรียน', 'i-chat');
    monitor_stat('abnormal', 'ไม่ปกติ', 'i-warn');
    monitor_stat('normal', 'ปกติ', 'i-tick');
}

function monitor_header($current, $title, $stats = false) {
    $screens = ['admin_monitor_live.php' => 'รายการสด', 'nexus_dashboard.php' => 'จอรวม', 'tv_dashboard_old.php' => 'จอทีวี']; ?>
<header class="mon-top">
    <div class="mon-brand">
        <img src="images/brand/mark.svg" alt="" width="48" height="48">
        <div><h1><?php echo $title; ?></h1><p id="net" role="status">กำลังเชื่อมต่อ</p></div>
    </div>
    <?php if ($stats): ?><div class="mon-stats"><?php monitor_stats(); ?></div><?php endif; ?>
    <div class="mon-tools">
        <nav aria-label="เลือกจอ">
            <?php foreach ($screens as $url => $label): ?><a href="<?php echo $url; ?>"<?php if ($url === $current) echo ' aria-current="page"'; ?>><?php echo $label; ?></a><?php endforeach; ?>
        </nav>
        <div>
            <button type="button" id="soundBtn" aria-pressed="false">เปิดเสียงเตือน</button>
            <button type="button" id="fullBtn" hidden>เต็มจอ</button>
            <a href="admin_dashboard.php">ออกจากจอ</a>
        </div>
    </div>
    <div class="mon-clock"><b id="clock">00:00</b><span id="date"></span></div>
</header>
<button class="alarm" id="alarm" type="button" hidden><svg aria-hidden="true"><use href="#i-chat"/></svg><span><b></b><span></span></span></button>
<?php }

function monitor_legend() { ?>
<p class="mon-legend"><span class="is-complaint">มีเรื่องร้องเรียนใหม่</span><span class="is-abnormal">มีรายงานไม่ปกติใหม่</span>พื้นสีหมายถึงเข้ามาใน 24 ชั่วโมงนี้ ตัวเลขคือยอดสะสมทั้งหมด</p>
<?php }

function monitor_page_start($title, $analytics = false) { ?>
<!DOCTYPE html>
<html lang="th" class="mon">
<?php ob_start(); site_head($title . ' - ' . SYSTEM_ADMIN, SYSTEM_ADMIN, $analytics, true);
    echo str_replace('</head>', "    <link rel=\"stylesheet\" href=\"" . asset('assets/css/monitor.css') . "\">\n</head>", ob_get_clean());
}

function monitor_page_end() { ?>
<script src="<?php echo asset('assets/js/monitor.js'); ?>" defer></script>
</body>
</html>
<?php }
