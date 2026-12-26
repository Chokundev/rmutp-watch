<?php
// ส่วนที่ทุกหน้าสาธารณะใช้ร่วมกัน: head, ไอคอน, แถบบน, ท้ายหน้า

// ชื่อทางการของสองระบบ แก้ที่นี่ที่เดียว
const SYSTEM_ADMIN = 'ระบบบริหารจัดการข้อมูลการเฝ้าระวัง';
const SYSTEM_REPORT = 'ระบบรายงานผลการเฝ้าระวัง';

function h($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// คณะพร้อมผู้ติดต่อ คืน [] เมื่อฐานข้อมูลใช้ไม่ได้ เพื่อให้หน้าเว็บยังเปิดได้
function load_faculties($pdo) {
    if (!$pdo) return [];
    try {
        $faculties = [];
        foreach ($pdo->query("SELECT id, name, campus, logo_image, building_image FROM faculties ORDER BY name ASC") as $row) {
            $row['contacts'] = [];
            $faculties[$row['id']] = $row;
        }
        foreach ($pdo->query("SELECT faculty_id, position, full_name, phone_number FROM contacts ORDER BY id ASC") as $row) {
            if (isset($faculties[$row['faculty_id']])) $faculties[$row['faculty_id']]['contacts'][] = $row;
        }
        return $faculties;
    } catch (PDOException $e) {
        return [];
    }
}

// ใช้รูปย่อถ้ามี รูปที่แอดมินเพิ่งอัปโหลดใหม่จะใช้ไฟล์จริงจาก uploads/
// ผู้ติดต่อของศูนย์ส่วนกลาง ใช้ทั้งหน้าแรกและคู่มือ
function central_contacts() {
    return [
        ['pos' => 'ผอ.กองพัฒนานักศึกษา', 'name' => 'น.ส.มัลลิกา วีระสัย', 'photo' => 'mallika', 'tel' => '0814304658', 'tel_display' => '081-430-4658'],
        ['pos' => 'หัวหน้างานกิจกรรมนักศึกษา', 'name' => 'นายธีรพล ชมชื่น', 'photo' => 'teerapol', 'tel' => '0621954328', 'tel_display' => '062-195-4328'],
        ['pos' => 'ประธานสภานักศึกษา', 'name' => 'นายธีระยุทธ เสนจันทร์', 'photo' => 'teerayut', 'tel' => '0971784104', 'tel_display' => '097-178-4104'],
        ['pos' => 'นายกองค์การนักศึกษา', 'name' => 'นายธีรชานนท์ พวงเงิน', 'photo' => 'teerachanon', 'tel' => '0928406111', 'tel_display' => '092-840-6111'],
    ];
}

function faculty_image($file) {
    if (empty($file)) return '';
    $file = basename($file);
    $small = 'images/faculties/' . $file . '.webp';
    return is_file(__DIR__ . '/' . $small) ? 'images/faculties/' . rawurlencode($file) . '.webp' : 'uploads/' . rawurlencode($file);
}

function faculty_logo($file) {
    $logo = faculty_image($file); ?>
<span class="fac-logo"><?php if ($logo): ?><img src="<?php echo h($logo); ?>" alt="" loading="lazy"><?php else: ?><svg aria-hidden="true"><use href="#i-building"/></svg><?php endif; ?></span>
<?php }

// เบอร์สำหรับกดโทร "02-665-3777 ต่อ 7501" ได้ "026653777,7501" (จุลภาคคือรอสายติดแล้วกดเบอร์ต่อ)
function tel_number($phone) {
    $parts = preg_split('/ต่อ|ext\.?|#/iu', (string) $phone, 2);
    $digits = array_map(function ($p) { return preg_replace('/[^0-9+]/', '', $p); }, $parts);
    return implode(',', array_filter($digits, 'strlen'));
}

function faculty_calls($contacts, $central) {
    if (!$contacts) { ?>
<p class="calls-none">คณะนี้ยังไม่มีเบอร์ในระบบ โทรหา<a href="<?php echo $central; ?>" data-close>ศูนย์ส่วนกลาง</a>ได้เลย</p>
<?php return; } ?>
<ul class="calls">
    <?php foreach ($contacts as $c): $tel = tel_number($c['phone_number']); ?>
    <li>
        <div><strong><?php echo h($c['full_name']); ?></strong><span><?php echo h($c['position']); ?></span></div>
        <?php if ($tel): ?><a class="btn btn-soft btn-small" href="tel:<?php echo $tel; ?>" aria-label="โทรหา <?php echo h($c['full_name'] . ' ' . $c['phone_number']); ?>"><svg aria-hidden="true"><use href="#i-phone"/></svg><?php echo h($c['phone_number']); ?></a><?php endif; ?>
    </li>
    <?php endforeach; ?>
</ul>
<?php }

function ini_bytes($key) {
    $value = trim((string) ini_get($key));
    $units = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824];
    $unit = strtolower(substr($value, -1));
    return (int) $value * ($units[$unit] ?? 1);
}

// ขีดจำกัดของเซิร์ฟเวอร์ ให้ฟอร์มเตือนเรื่องขนาดรูปได้ก่อนส่ง
function upload_limits() {
    return 'data-max-file="' . ini_bytes('upload_max_filesize') . '" data-max-total="' . ini_bytes('post_max_size') . '"';
}

function photo_field($label, $optional, $error_id) { ?>
<div class="field" id="photoField">
    <label for="evidence_images"><?php echo $label; ?> <span class="optional"><?php echo $optional; ?></span></label>
    <div class="drop" id="drop">
        <svg aria-hidden="true"><use href="#i-image"/></svg>
        <div><strong id="dropTitle">เลือกรูปหรือถ่ายรูป</strong><span class="hint" id="file-chosen-text" aria-live="polite">แนบได้สูงสุด 10 รูป</span></div>
        <input type="file" id="evidence_images" name="evidence_images[]" multiple accept="image/*" aria-describedby="file-chosen-text <?php echo $error_id; ?>">
    </div>
    <p class="field-error" id="<?php echo $error_id; ?>" role="alert"><svg aria-hidden="true"><use href="#i-warn"/></svg><span></span></p>
    <ul class="shots" id="shots"></ul>
</div>
<?php }

function form_notice($title, $text) { ?>
<div class="notice" id="notice" role="alert" tabindex="-1">
    <svg aria-hidden="true"><use href="#i-warn"/></svg>
    <div><strong><?php echo $title; ?></strong><?php echo $text; ?></div>
</div>
<?php }

function clear_form_dialog() { ?>
<dialog class="sheet" id="clearBox" aria-labelledby="clearTitle">
    <div class="sheet-body">
        <h3 id="clearTitle">ล้างแบบฟอร์มนี้ไหม</h3>
        <p>ข้อความและรูปที่เลือกไว้จะหายไปจากเครื่องนี้ และเอากลับมาไม่ได้</p>
        <div class="dialog-actions">
            <button class="btn btn-primary" type="button" id="clearBtn" data-close>ล้างแบบฟอร์ม</button>
            <button class="btn btn-soft" type="button" data-close>เก็บไว้ก่อน</button>
        </div>
    </div>
</dialog>
<?php }

// $admin = true ใส่สไตล์หลังบ้าน ไม่ให้ค้นเจอ และไม่โหลดหน้าสาธารณะล่วงหน้า
function site_head($title, $description, $analytics = true, $admin = false) { ?>
<head>
<?php if ($analytics): ?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-0X4B06RGXP"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-0X4B06RGXP');
    </script>
<?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $title; ?></title>
    <meta name="description" content="<?php echo $description; ?>">
    <meta name="theme-color" content="#652d92">
    <link rel="icon" type="image/svg+xml" href="images/brand/mark.svg">
    <link rel="preload" href="assets/fonts/mitr-500-thai.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/css/motion.css">
    <link rel="stylesheet" href="assets/css/site.css">
<?php if ($admin): ?>
    <link rel="stylesheet" href="assets/css/admin.css">
    <meta name="robots" content="noindex">
<?php else: ?>
    <!-- โหลดหน้าถัดไปล่วงหน้าเมื่อกำลังจะกด ให้เปลี่ยนหน้าได้ต่อเนื่อง -->
    <script type="speculationrules">{"prefetch":[{"urls":["index.php","complaint_form.php","announce.php","faculties_info.php"],"eagerness":"moderate"}]}</script>
<?php endif; ?>
    <script src="assets/js/site.js" defer></script>
</head>
<?php }

function site_icons() { ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
        <symbol id="spark" viewBox="0 0 24 24"><path d="M12 0c1 8 4 11 12 12-8 1-11 4-12 12-1-8-4-11-12-12 8-1 11-4 12-12Z"/></symbol>
        <symbol id="i-phone" viewBox="0 0 24 24"><path fill="currentColor" d="M7.2 2.5c.7-.2 1.400.2 1.700.8l1.6 3.6c.3.6.1 1.3-.4 1.7L8.3 10c1.2 2.5 3.2 4.5 5.7 5.7l1.4-1.8c.4-.5 1.1-.7 1.7-.4l3.6 1.6c.6.3 1 1 .8 1.7l-.7 3.1c-.2.8-.9 1.3-1.6 1.3C10.2 21.2 2.8 13.8 2.8 4.8c0-.8.5-1.5 1.3-1.6l3.1-.7Z"/></symbol>
        <symbol id="i-chat" viewBox="0 0 24 24"><path fill="currentColor" d="M7 3h10a5 5 0 0 1 5 5v5a5 5 0 0 1-5 5h-5l-5 3.7c-.6.4-1.3 0-1.2-.7l.4-3.1A5 5 0 0 1 2 13V8a5 5 0 0 1 5-5Z"/></symbol>
        <symbol id="i-close" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></symbol>
        <symbol id="i-doc" viewBox="0 0 24 24"><path fill="currentColor" fill-rule="evenodd" d="M7 2h7l6 6v11a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3V5a3 3 0 0 1 3-3Zm1.5 10a1 1 0 1 0 0 2h7a1 1 0 1 0 0-2h-7Zm0 4a1 1 0 1 0 0 2h4a1 1 0 1 0 0-2h-4Z"/></symbol>
        <symbol id="i-building" viewBox="0 0 24 24"><path fill="currentColor" d="M12 2 2 8v2h20V8L12 2ZM4 12v6h3v-6H4Zm6.5 0v6h3v-6h-3Zm6.5 0v6h3v-6h-3ZM2 20v2h20v-2H2Z"/></symbol>
        <symbol id="i-check" viewBox="0 0 32 32"><circle cx="16" cy="16" r="16" fill="#652d92"/><path fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" d="m9.5 16.5 4.5 4.5 8.5-9.5"/></symbol>
        <symbol id="shield" viewBox="0 0 80 88"><path d="M40 3c11 8 21 11 32 11 2.5 0 4 1.5 4 4v22c0 22-15 36-33 44-2 .9-4 .9-6 0C19 76 4 62 4 40V18c0-2.5 1.5-4 4-4 11 0 21-3 32-11Z"/><path fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" d="m25 43 11 11 20-22"/></symbol>
        <symbol id="heart" viewBox="0 0 48 46"><path d="M24 43C8 32 2 23 4 14 6 4 18 2 24 12 30 2 42 4 44 14c2 9-4 18-20 29Z"/></symbol>
        <symbol id="drum" viewBox="0 0 120 110"><path fill="#e77bc4" d="M12 44v38c0 12 21 22 48 22s48-10 48-22V44Z"/><path fill="none" stroke="#fff" stroke-width="5" stroke-linejoin="round" d="m14 60 16 34 16-28 14 34 14-34 16 28 16-34"/><ellipse cx="60" cy="42" rx="48" ry="20" fill="#652d92"/><ellipse cx="60" cy="40" rx="40" ry="14" fill="#f6f1fa"/><path stroke="#ffc145" stroke-width="7" stroke-linecap="round" d="M50 36 18 8M74 38l34-26"/><circle cx="51" cy="37" r="7" fill="#ffc145"/><circle cx="73" cy="39" r="7" fill="#ffc145"/></symbol>
        <symbol id="megaphone" viewBox="0 0 120 100"><path fill="#652d92" d="M34 62h18l7 26c1.5 5-2 9-7 9h-5c-4 0-7-2-8-6Z"/><path fill="#ffc145" d="M30 28 88 5c5-2 9 1 9 6v66c0 5-4 8-9 6L30 62Z"/><rect x="6" y="26" width="34" height="38" rx="14" fill="#652d92"/><path fill="none" stroke="#e77bc4" stroke-width="7" stroke-linecap="round" d="M108 32c5 7 5 17 0 24"/></symbol>
        <symbol id="whistle" viewBox="0 0 110 80"><path fill="#6fab3a" d="M44 14h52c5 0 8 3 8 8v10c0 5-3 8-8 8H74a32 32 0 1 1-30-26Z"/><circle cx="43" cy="45" r="13" fill="#fff"/><rect x="62" y="14" width="12" height="12" fill="#fff"/><path fill="none" stroke="#2e1440" stroke-width="5" stroke-linecap="round" d="M14 34C2 26 4 10 18 6"/></symbol>
        <symbol id="lock" viewBox="0 0 64 76"><path fill="none" stroke="#2e1440" stroke-width="9" d="M18 36V22a14 14 0 0 1 28 0v14"/><rect x="4" y="32" width="56" height="42" rx="14" fill="#ffc145"/><circle cx="32" cy="50" r="6" fill="#2e1440"/><rect x="29" y="50" width="6" height="13" rx="3" fill="#2e1440"/></symbol>
        <symbol id="petal" viewBox="0 0 40 60"><path d="M20 0c16 16 20 38 0 60C0 38 4 16 20 0Z"/></symbol>
        <symbol id="i-back" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M11 5l-7 7 7 7M5 12h15"/></symbol>
        <symbol id="i-image" viewBox="0 0 24 24"><path fill="currentColor" d="M5 4h14a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3Zm3 3a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-3.5 10.5h15l-4.8-6.4a1 1 0 0 0-1.6 0L10.5 15 9 13.2a1 1 0 0 0-1.5 0l-3 4.3Z"/></symbol>
        <symbol id="i-tick" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="m4 13 5.500 5.500L20 6.500"/></symbol>
        <symbol id="i-warn" viewBox="0 0 24 24"><path fill="currentColor" d="M10.3 3.7a2 2 0 0 1 3.4 0l8 14A2 2 0 0 1 20 20.7H4a2 2 0 0 1-1.7-3l8-14ZM12 8a1 1 0 0 0-1 1v4.5a1 1 0 1 0 2 0V9a1 1 0 0 0-1-1Zm0 7.7a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 0 0 0-2.4Z"/></symbol>
    </defs>
</svg>
<?php }

// มาสคอตแยกตามท่า: วางไฟล์ images/brand/mascot-<ท่า>.webp หรือ .png (พื้นโปร่งใส เต็มตัว) แล้วขึ้นเอง
// ยังไม่มีไฟล์ คืนค่า '' ให้หน้านั้นใช้ภาพประกอบเรียบแทน จะได้ไม่ใช้ท่าเดิมซ้ำทั้งเว็บ
function mascot($pose) {
    foreach (['webp', 'png'] as $ext) {
        $file = "images/brand/mascot-$pose.$ext";
        if (is_file(__DIR__ . '/' . $file)) return $file;
    }
    return '';
}

// ภาพหน้าส่งสำเร็จ $art คือสัญลักษณ์หลักที่ใช้เมื่อยังไม่มีรูปท่านั้น
function sent_scene($pose, $art, $color) { $pic = mascot($pose); ?>
<svg class="scene" viewBox="0 0 440 560" aria-hidden="true">
    <circle cx="220" cy="306" r="196" fill="#e6d8f1"/>
    <use class="pop" style="--i:1" href="#petal" x="34" y="92" width="44" height="66" fill="#e77bc4" transform="rotate(-28 56 125)"/>
    <use class="pop" style="--i:2" href="#spark" x="380" y="110" width="38" height="38" fill="#ffc145"/>
    <?php if ($pic): ?>
    <image class="rise" href="<?php echo $pic; ?>" x="40" y="30" width="360" height="520" preserveAspectRatio="xMidYMax meet"/>
    <?php else: ?>
    <use class="rise" href="#<?php echo $art; ?>" x="110" y="186" width="220" height="240" fill="<?php echo $color; ?>"/>
    <use class="pop" style="--i:3" href="#spark" x="70" y="420" width="46" height="46" fill="#652d92"/>
    <use class="pop" style="--i:4" href="#petal" x="350" y="400" width="44" height="66" fill="#6fab3a" transform="rotate(24 372 433)"/>
    <?php endif; ?>
</svg>
<?php }

// หน้าเข้าสู่ระบบเป็นหน้าเดี่ยว ไม่มีแถบบนและท้ายหน้า ฝั่งภาพมีมาสคอตเต็มตัวยืนบนพื้น
function login_side($pose, $say, $ground, $decor) { ?>
<div class="login-side">
    <p class="login-say"><?php echo $say; ?></p>
    <svg class="login-pic" viewBox="0 0 480 600" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
        <ellipse cx="240" cy="700" rx="1100" ry="180" fill="<?php echo $ground; ?>"/>
        <?php echo $decor; ?>
        <image class="rise" href="<?php echo mascot($pose) ?: 'images/brand/mascot.webp'; ?>" x="60" y="10" width="360" height="560" preserveAspectRatio="xMidYMax meet"/>
    </svg>
</div>
<?php }

function login_brand() { ?>
<a class="brand" href="index.php">
    <img src="images/brand/mark.svg" alt="" width="48" height="48">
    <span><span class="brand-name">ศูนย์เฝ้าระวัง</span><span class="brand-sub">รับน้องและประชุมเชียร์ RMUTP</span></span>
</a>
<?php }

function login_back() { ?>
<a class="back login-back" href="index.php"><svg aria-hidden="true"><use href="#i-back"/></svg>กลับหน้าแรก</a>
<?php }

// $home = '' เมื่ออยู่หน้าแรก เพื่อให้เมนูเลื่อนในหน้าเดิม
function site_header($home = 'index.php', $show_report = true) { ?>
<header class="top">
    <div class="wrap top-in">
        <a class="brand" href="index.php">
            <img src="images/brand/mark.svg" alt="" width="48" height="48">
            <span><span class="brand-name">ศูนย์เฝ้าระวัง</span><span class="brand-sub">รับน้องและประชุมเชียร์ RMUTP</span></span>
        </a>
        <nav aria-label="เมนูหลัก">
            <ul>
                <li><a href="<?php echo $home; ?>#signs">แบบไหนควรแจ้ง</a></li>
                <li><a href="<?php echo $home; ?>#steps">ขั้นตอน</a></li>
                <li><a href="<?php echo $home; ?>#faculties">9 คณะ</a></li>
                <li><a href="<?php echo $home; ?>#announce">ประกาศ</a></li>
                <li><a href="<?php echo $home; ?>#faq">คำถาม</a></li>
                <li><a href="<?php echo $home; ?>#contact">ติดต่อ</a></li>
            </ul>
        </nav>
        <?php if ($show_report): ?>
        <a class="btn btn-primary btn-small" href="complaint_form.php">แจ้งเหตุ</a>
        <?php else: ?>
        <a class="btn btn-soft btn-small" href="index.php#contact"><svg aria-hidden="true"><use href="#i-phone"/></svg>โทรหาศูนย์</a>
        <?php endif; ?>
    </div>
</header>
<?php }

function site_footer() { ?>
<footer class="foot">
    <div class="wrap">
        <div class="foot-in">
            <a class="brand" href="index.php">
                <img src="images/brand/mark.svg" alt="" width="72" height="72">
                <span><span class="brand-name">ศูนย์เฝ้าระวัง</span><span class="brand-sub">กิจกรรมรับน้องใหม่และประชุมเชียร์ RMUTP</span></span>
            </a>
            <div class="foot-org">
                <img src="images/brand/sc-logo.webp" alt="RMUTP Student Council &amp; Organization" width="480" height="480" loading="lazy">
                <p>ดูแลโดยสภานักศึกษาและองค์การนักศึกษา<br>มหาวิทยาลัยเทคโนโลยีราชมงคลพระนคร</p>
            </div>
        </div>
        <p class="foot-copy">&copy; <?php echo date('Y'); ?> สภานักศึกษาและองค์การนักศึกษา มทร.พระนคร</p>
    </div>
</footer>
<?php }
