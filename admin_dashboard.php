<?php
session_start();
require_once 'db.php';
require_once 'admin_parts.php';
admin_guard();

// 1. ดึงข้อมูลภาพรวมสถิติทั้งหมด
$statStmt = $pdo->query("SELECT status, COUNT(*) as count FROM surveillance_reports GROUP BY status");
$stats = $statStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$normal_count = $stats['normal'] ?? 0;
$abnormal_count = $stats['abnormal'] ?? 0;
$complaint_count = $pdo->query("SELECT COUNT(*) FROM complaints")->fetchColumn();

// 2. ดึงข้อมูลคณะและสถิติแยกรายคณะ
$facStatsStmt = $pdo->query("
    SELECT f.*,
        (SELECT COUNT(*) FROM surveillance_reports sr WHERE sr.target_faculty_id = f.id AND sr.status = 'normal') as normal_count,
        (SELECT COUNT(*) FROM surveillance_reports sr WHERE sr.target_faculty_id = f.id AND sr.status = 'abnormal') as abnormal_count,
        (SELECT COUNT(*) FROM complaints c WHERE c.faculty_id = f.id) as complaint_count
    FROM faculties f
");
$facultiesData = $facStatsStmt->fetchAll(PDO::FETCH_ASSOC);

// รวบรวมข้อมูลเป็นภาพรวมแยกตามศูนย์การศึกษา
$campusSummary = [];
foreach($facultiesData as $fac) {
    $campusName = !empty($fac['campus']) ? $fac['campus'] : 'ไม่ระบุศูนย์การศึกษา';
    
    if(!isset($campusSummary[$campusName])) {
        $campusSummary[$campusName] = [
            'faculty_count' => 0,
            'normal_count' => 0,
            'abnormal_count' => 0,
            'complaint_count' => 0
        ];
    }
    
    $campusSummary[$campusName]['faculty_count'] += 1;
    $campusSummary[$campusName]['normal_count'] += $fac['normal_count'];
    $campusSummary[$campusName]['abnormal_count'] += $fac['abnormal_count'];
    $campusSummary[$campusName]['complaint_count'] += $fac['complaint_count'];
}
ksort($campusSummary);

// 3. ดึงข้อมูลรายงานและร้องเรียน สำหรับแสดงใน Modal DataTables
$reports = $pdo->query("
    SELECT r.*, f.name as faculty_name, f.campus 
    FROM surveillance_reports r 
    LEFT JOIN faculties f ON r.target_faculty_id = f.id 
    ORDER BY r.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$complaints = $pdo->query("
    SELECT c.*, f.name as faculty_name, f.campus 
    FROM complaints c 
    LEFT JOIN faculties f ON c.faculty_id = f.id 
    ORDER BY c.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// รูปหลักฐาน จัดกลุ่มตามรายงานและเรื่องร้องเรียน
$reportImages = $pdo->query("SELECT report_id, image_path FROM surveillance_images ORDER BY id ASC")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
$complaintImages = $pdo->query("SELECT complaint_id, image_path FROM complaint_images ORDER BY id ASC")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);

function campus_filter($campusSummary) { ?>
<select class="input" data-filter="campus" aria-label="ศูนย์">
    <option value="">ทุกศูนย์</option>
    <?php foreach ($campusSummary as $name => $_): ?><option><?php echo h($name); ?></option><?php endforeach; ?>
</select>
<?php }

function pics_cell($n) {
    if ($n) echo '<span class="has-pics"><svg aria-hidden="true"><use href="#i-image"/></svg>' . $n . ' รูป</span>';
}

function count_cell($n, $go) { ?>
<td class="num<?php if (!$n) echo ' zero'; ?>"><?php if ($n): ?><button class="link-btn" type="button" data-go="<?php echo json_attr($go); ?>"><?php echo (int) $n; ?></button><?php else: ?>0<?php endif; ?></td>
<?php }
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('ภาพรวม - ' . SYSTEM_ADMIN, SYSTEM_ADMIN, true, true); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>
<?php admin_header('admin_dashboard.php'); ?>

<main id="main" class="wrap admin-main">
    <div class="page-head">
        <div>
            <h1>ภาพรวม</h1>
            <p>กดที่ตัวเลขเพื่อดูรายการนั้น</p>
        </div>
        <div class="head-actions">
            <a class="btn btn-soft btn-small" href="nexus_dashboard.php" target="_blank" rel="noopener">เปิดจอรวม NEXUS</a>
            <a class="btn btn-soft btn-small" href="tv_dashboard_old.php" target="_blank" rel="noopener">เปิดจอทีวี 9 คณะ</a>
        </div>
    </div>

    <div class="stats">
        <button class="stat stat-complaint" type="button" data-go="<?php echo json_attr(['tab' => 'complaints']); ?>"><b><?php echo (int) $complaint_count; ?></b>เรื่องร้องเรียน</button>
        <button class="stat stat-warn" type="button" data-go="<?php echo json_attr(['tab' => 'reports', 'status' => 'abnormal']); ?>"><b><?php echo (int) $abnormal_count; ?></b>รายงานไม่ปกติ</button>
        <button class="stat stat-ok" type="button" data-go="<?php echo json_attr(['tab' => 'reports', 'status' => 'normal']); ?>"><b><?php echo (int) $normal_count; ?></b>รายงานปกติ</button>
    </div>

    <section class="campus" aria-labelledby="campusTitle">
        <h2 id="campusTitle">แยกตามศูนย์</h2>
        <?php if ($campusSummary): ?>
        <table>
            <thead><tr><th scope="col">ศูนย์</th><th scope="col" class="num">ร้องเรียน</th><th scope="col" class="num">ไม่ปกติ</th><th scope="col" class="num">ปกติ</th></tr></thead>
            <tbody>
                <?php foreach ($campusSummary as $name => $sum): ?>
                <tr>
                    <td><strong><?php echo h($name); ?></strong><span class="sub"><?php echo $sum['faculty_count']; ?> คณะ</span></td>
                    <?php count_cell($sum['complaint_count'], ['tab' => 'complaints', 'campus' => $name]); ?>
                    <?php count_cell($sum['abnormal_count'], ['tab' => 'reports', 'campus' => $name, 'status' => 'abnormal']); ?>
                    <?php count_cell($sum['normal_count'], ['tab' => 'reports', 'campus' => $name, 'status' => 'normal']); ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="list-empty">ยังไม่มีคณะในระบบ <a href="admin_faculties.php">เพิ่มคณะแรก</a></p>
        <?php endif; ?>
    </section>

    <section class="lists" id="lists" aria-label="รายการทั้งหมด">
        <div class="chips" role="group" aria-label="เลือกรายการ">
            <button class="chip" type="button" data-tab="complaints" aria-pressed="true">เรื่องร้องเรียน</button>
            <button class="chip" type="button" data-tab="reports" aria-pressed="false">รายงานลงพื้นที่</button>
        </div>

        <div class="list" data-panel="complaints" data-table="20">
            <div class="list-tools">
                <input class="input" type="search" placeholder="ค้นหารายละเอียด คณะ หรือช่องทางติดต่อ" aria-label="ค้นหาเรื่องร้องเรียน">
                <?php campus_filter($campusSummary); ?>
                <p class="list-count" aria-live="polite"></p>
            </div>
            <table id="complaintsTable">
                <thead><tr><th scope="col">เรื่อง</th><th scope="col"><button type="button">คณะ</button></th><th scope="col"><button type="button">ติดต่อกลับ</button></th><th scope="col">รูป</th><th scope="col" aria-sort="descending"><button type="button">เวลาแจ้ง</button></th></tr></thead>
                <tbody>
                    <?php foreach ($complaints as $c):
                        $campus = $c['campus'] ?: 'ไม่ระบุศูนย์การศึกษา';
                        $faculty = $c['faculty_name'] ?? 'ไม่ระบุคณะ';
                        $images = image_urls($complaintImages[$c['id']] ?? []);
                        $detail = ['title' => 'เรื่องร้องเรียน ' . $faculty, 'text' => $c['incident_details'], 'images' => $images, 'rows' => [['เวลาแจ้ง', short_date($c['created_at'])], ['ติดต่อกลับ', $c['reporter_contact']], ['ศูนย์', $campus]]]; ?>
                    <tr data-campus="<?php echo h($campus); ?>">
                        <td><button class="link-btn" type="button" data-detail="<?php echo json_attr($detail); ?>"><span class="excerpt"><?php echo h($c['incident_details']); ?></span></button></td>
                        <td data-label="คณะ"><div><?php echo h($faculty); ?><span class="sub"><?php echo h($campus); ?></span></div></td>
                        <td data-label="ติดต่อกลับ"><span><?php echo h($c['reporter_contact']); ?></span></td>
                        <td><?php pics_cell(count($images)); ?></td>
                        <td data-label="เวลาแจ้ง" class="nowrap" data-v="<?php echo h($c['created_at']); ?>"><span><?php echo short_date($c['created_at']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="list-empty" hidden>ไม่พบเรื่องร้องเรียนตามที่เลือก</p>
            <button class="btn btn-soft btn-small list-more" type="button" hidden>ดูเพิ่มอีก</button>
        </div>

        <div class="list" data-panel="reports" data-table="20" hidden>
            <div class="list-tools">
                <input class="input" type="search" placeholder="ค้นหารายละเอียด คณะ หรือชื่อผู้ตรวจ" aria-label="ค้นหารายงาน">
                <?php campus_filter($campusSummary); ?>
                <select class="input" data-filter="status" aria-label="สถานการณ์">
                    <option value="">ทุกสถานการณ์</option>
                    <option value="abnormal">ไม่ปกติ</option>
                    <option value="normal">ปกติ</option>
                </select>
                <p class="list-count" aria-live="polite"></p>
            </div>
            <table id="reportsTable">
                <thead><tr><th scope="col">กิจกรรม</th><th scope="col"><button type="button">สถานการณ์</button></th><th scope="col"><button type="button">คณะ</button></th><th scope="col"><button type="button">ผู้ตรวจ</button></th><th scope="col">รูป</th><th scope="col" aria-sort="descending"><button type="button">เวลาส่ง</button></th></tr></thead>
                <tbody>
                    <?php foreach ($reports as $r):
                        $campus = $r['campus'] ?: 'ไม่ระบุศูนย์การศึกษา';
                        $faculty = $r['faculty_name'] ?? 'ไม่ระบุคณะ';
                        $ok = $r['status'] === 'normal';
                        $images = image_urls($reportImages[$r['id']] ?? []);
                        $detail = ['title' => 'รายงาน ' . $faculty, 'text' => $r['description'], 'images' => $images, 'rows' => [['สถานการณ์', $ok ? 'ปกติ' : 'ไม่ปกติ'], ['ผู้ตรวจ', $r['inspector_name']], ['เวลาส่ง', short_date($r['created_at'])], ['ศูนย์', $campus]]]; ?>
                    <tr data-campus="<?php echo h($campus); ?>" data-status="<?php echo $ok ? 'normal' : 'abnormal'; ?>">
                        <td><button class="link-btn" type="button" data-detail="<?php echo json_attr($detail); ?>"><span class="excerpt"><?php echo h($r['description']); ?></span></button></td>
                        <td data-label="สถานการณ์"><span class="tag <?php echo $ok ? 'tag-ok' : 'tag-warn'; ?>"><?php echo $ok ? 'ปกติ' : 'ไม่ปกติ'; ?></span></td>
                        <td data-label="คณะ"><div><?php echo h($faculty); ?><span class="sub"><?php echo h($campus); ?></span></div></td>
                        <td data-label="ผู้ตรวจ"><span><?php echo h($r['inspector_name']); ?></span></td>
                        <td><?php pics_cell(count($images)); ?></td>
                        <td data-label="เวลาส่ง" class="nowrap" data-v="<?php echo h($r['created_at']); ?>"><span><?php echo short_date($r['created_at']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="list-empty" hidden>ไม่พบรายงานตามที่เลือก</p>
            <button class="btn btn-soft btn-small list-more" type="button" hidden>ดูเพิ่มอีก</button>
        </div>
    </section>
</main>

<dialog class="sheet sheet-wide" id="detailBox" aria-labelledby="detailTitle">
    <?php dialog_close(); ?>
    <div class="sheet-body detail">
        <h3 id="detailTitle"></h3>
        <dl></dl>
        <p class="detail-text"></p>
        <p class="evidence-title"></p>
        <div class="evidence"></div>
    </div>
</dialog>

<?php admin_footer(); ?>
</body>
</html>
