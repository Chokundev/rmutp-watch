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
// ที่อยู่เว็บจริง ใช้กับรูปตอนแชร์ลิงก์ ซึ่ง LINE และ Facebook ต้องการที่อยู่เต็ม
const SITE_URL = 'https://sc-so.rmutp.ac.th/rmutp-watch/';

// ต่อท้ายเวลาแก้ไฟล์ อัปโหลดไฟล์ใหม่แล้วโทรศัพท์จะไม่ค้างของเก่า
function asset($file) {
    return $file . '?v=' . (@filemtime(__DIR__ . '/' . $file) ?: 1);
}

// รูปแชร์แยกตามระบบ หน้าที่ต้องเข้าสู่ระบบจะถูกส่งไปหน้าเข้าสู่ระบบของตัวเองอยู่แล้ว
function share_meta($title, $description) {
    $page = basename($_SERVER['SCRIPT_NAME']);
    $image = 'main';
    if (in_array($page, ['login.php', 'surveillance_form.php', 'guide.php'], true)) $image = 'report';
    elseif (preg_match('/^(admin_|nexus_|tv_)/', $page)) $image = 'admin'; ?>
    <meta property="og:type" content="website">
    <meta property="og:locale" content="th_TH">
    <meta property="og:site_name" content="ศูนย์เฝ้าระวังกิจกรรมรับน้องและประชุมเชียร์ มทร.พระนคร">
    <meta property="og:title" content="<?php echo $title; ?>">
    <meta property="og:description" content="<?php echo $description; ?>">
    <meta property="og:url" content="<?php echo SITE_URL . ($page === 'index.php' ? '' : $page); ?>">
    <meta property="og:image" content="<?php echo SITE_URL . asset("images/brand/share-$image.jpg"); ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?php echo $title; ?>">
    <meta name="twitter:card" content="summary_large_image">
<?php }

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
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo $title; ?></title>
    <meta name="description" content="<?php echo $description; ?>">
    <meta name="theme-color" content="#652d92">
<?php share_meta($title, $description); ?>
    <!-- ใช้ favicon ของเว็บหลักเหมือนเดิม -->
    <link rel="icon" type="image/x-icon" href="https://sc-so.rmutp.ac.th/assets/images/favicon.ico">
    <link rel="apple-touch-icon" href="images/brand/app-180.png">
    <meta name="apple-mobile-web-app-title" content="ศูนย์เฝ้าระวัง">
<?php if (!$admin): ?>
    <link rel="manifest" href="manifest.json">
<?php endif; ?>
    <link rel="preload" href="assets/fonts/mitr-500-thai.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/anuphan-thai.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?php echo asset('assets/css/motion.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset('assets/css/site.css'); ?>">
<?php if ($admin): ?>
    <link rel="stylesheet" href="<?php echo asset('assets/css/admin.css'); ?>">
    <meta name="robots" content="noindex">
<?php else: ?>
    <!-- โหลดหน้าถัดไปล่วงหน้าเมื่อกำลังจะกด ให้เปลี่ยนหน้าได้ต่อเนื่อง -->
    <script type="speculationrules">{"prerender":[{"urls":["index.php","announce.php","faculties_info.php"],"eagerness":"moderate"}],"prefetch":[{"urls":["complaint_form.php"],"eagerness":"moderate"}]}</script>
<?php endif; ?>
    <script src="<?php echo asset('assets/js/site.js'); ?>" defer></script>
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
        <symbol id="i-home" viewBox="0 0 24 24"><path fill="currentColor" d="M10.600 2.900a2.200 2.200 0 0 1 2.800 0l7.500 6.200c.7.600 1.100 1.400 1.100 2.300V19a3 3 0 0 1-3 3h-3.500a1 1 0 0 1-1-1v-4.500a2.500 2.500 0 0 0-5 0V21a1 1 0 0 1-1 1H5a3 3 0 0 1-3-3v-7.600c0-.9.4-1.700 1.100-2.300Z"/></symbol>
        <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="7.500" r="5" fill="currentColor"/><path fill="currentColor" d="M12 14c5 0 9 2.700 9 6 0 1.200-.9 2-2 2H5c-1.100 0-2-.8-2-2 0-3.300 4-6 9-6Z"/></symbol>
        <symbol id="i-clock" viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1.200 5v4.500l3 1.800a1.200 1.200 0 1 1-1.200 2l-3.600-2.100a1.200 1.200 0 0 1-.6-1V7a1.200 1.200 0 1 1 2.400 0Z"/></symbol>
        <symbol id="i-screen" viewBox="0 0 24 24"><path fill="currentColor" d="M5 3h14a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3h-6v2h3a1 1 0 1 1 0 2H8a1 1 0 1 1 0-2h3v-2H5a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/></symbol>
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
    <span><span class="brand-name">ศูนย์เฝ้าระวัง</span><span class="brand-sub">กิจกรรมรับน้องและประชุมเชียร์ มทร.พระนคร</span></span>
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
            <span><span class="brand-name">ศูนย์เฝ้าระวัง</span><span class="brand-sub">กิจกรรมรับน้องและประชุมเชียร์ มทร.พระนคร</span></span>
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
        <a class="btn btn-primary btn-small top-report" href="complaint_form.php">แจ้งเหตุ</a>
        <?php else: ?>
        <a class="btn btn-soft btn-small top-call" href="index.php#contact" data-dialog="callBox" aria-label="โทรหาศูนย์"><svg aria-hidden="true"><use href="#i-phone"/></svg><span>โทรหาศูนย์</span></a>
        <?php endif; ?>
    </div>
</header>
<?php if ($show_report) site_tabs(); ?>
<dialog class="sheet" id="callBox" aria-labelledby="callTitle">
    <form method="dialog"><button class="sheet-close" aria-label="ปิด"><svg aria-hidden="true"><use href="#i-close"/></svg></button></form>
    <div class="sheet-body">
        <h3 id="callTitle">โทรหาศูนย์เฝ้าระวัง</h3>
        <p>สภานักศึกษาและองค์การนักศึกษา มทร.พระนคร</p>
        <ul class="calls">
            <?php foreach (central_contacts() as $c): ?>
            <li><div><strong><?php echo $c['name']; ?></strong><span><?php echo $c['pos']; ?></span></div><a class="btn btn-soft btn-small" href="tel:<?php echo $c['tel']; ?>"><svg aria-hidden="true"><use href="#i-phone"/></svg><?php echo $c['tel_display']; ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</dialog>
<?php }

// แถบเมนูล่างบนมือถือ: [ลิงก์, ชื่อ, ไอคอน, คุณสมบัติเพิ่ม] $current คือลิงก์ของหน้านี้
function tab_bar($items, $current, $label) { ?>
<nav class="tabs" aria-label="<?php echo $label; ?>">
    <ul>
        <?php foreach ($items as $t): ?>
        <li><a href="<?php echo $t[0]; ?>"<?php if ($t[0] === $current) echo ' aria-current="page"'; echo $t[3] ?? ''; ?>><svg aria-hidden="true"><use href="#<?php echo $t[2]; ?>"/></svg><span><?php echo $t[1]; ?></span></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
<?php }

function site_tabs() {
    tab_bar([
        ['index.php', 'หน้าแรก', 'i-home'],
        ['faculties_info.php', '9 คณะ', 'i-building'],
        ['complaint_form.php', 'แจ้งเหตุ', 'i-chat', ' class="tab-main"'],
        ['announce.php', 'ประกาศ', 'i-doc'],
        ['index.php#contact', 'โทร', 'i-phone', ' data-dialog="callBox"'],
    ], basename($_SERVER['SCRIPT_NAME']), 'เมนูล่าง');
}

// หัวฟอร์ม: บอกให้ชัดว่าข้อมูลส่งถึงใคร
function form_band($title, $back, $pic = '') { ?>
<section class="band">
    <div class="wrap band-in">
        <div class="band-text">
            <?php if ($back): ?><a class="back" href="<?php echo $back; ?>"><svg aria-hidden="true"><use href="#i-back"/></svg>กลับหน้าแรก</a><?php endif; ?>
            <div class="band-logos">
                <img src="images/brand/mark.svg" alt="ศูนย์เฝ้าระวัง" width="64" height="64">
                <img src="images/brand/sc-logo.webp" alt="RMUTP Student Council &amp; Organization" width="64" height="64">
            </div>
            <h1 class="page-title"><?php echo $title; ?></h1>
            <p><span class="keep">กิจกรรมรับน้องใหม่และประชุมเชียร์</span> <span class="keep">มทร.พระนคร</span></p>
            <p class="band-by">ดูแลโดยสภานักศึกษาและองค์การนักศึกษา</p>
        </div>
        <?php if ($pic): ?><img class="band-pic" src="<?php echo $pic; ?>" alt=""><?php endif; ?>
    </div>
</section>
<?php }

// ความคืบหน้าของฟอร์ม report-form.js เป็นคนติ๊กเมื่อกรอกครบ
function form_parts($names) { ?>
<nav class="parts" aria-label="ส่วนของแบบฟอร์ม">
    <ol>
        <?php foreach ($names as $i => $name): ?>
        <li><a href="#part-<?php echo $i + 1; ?>"><b><span><?php echo $i + 1; ?></span><svg aria-hidden="true"><use href="#i-tick"/></svg></b><?php echo $name; ?><em class="sr"></em></a></li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php }

// ช่องเลือกคณะ: คอมใช้ select ปกติ มือถือเปิดแผ่นเลือกพร้อมโลโก้คณะ
function faculty_field($name, $label, $faculties, $value, $error) { ?>
<div class="field">
    <label for="<?php echo $name; ?>"><?php echo $label; ?></label>
    <select class="input" id="<?php echo $name; ?>" name="<?php echo $name; ?>" data-pick="pickBox" required aria-describedby="<?php echo $name; ?>_error">
        <option value="">เลือกคณะ</option>
        <?php foreach ($faculties as $f): ?>
        <option value="<?php echo (int) $f['id']; ?>"<?php if ($value === (string) $f['id']) echo ' selected'; ?>><?php echo h($f['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <p class="field-error" id="<?php echo $name; ?>_error"><svg aria-hidden="true"><use href="#i-warn"/></svg><?php echo $error; ?></p>
</div>
<?php }

function faculty_picker($faculties, $title) { ?>
<dialog class="sheet" id="pickBox" aria-labelledby="pickTitle">
    <form method="dialog"><button class="sheet-close" aria-label="ปิด"><svg aria-hidden="true"><use href="#i-close"/></svg></button></form>
    <div class="sheet-body">
        <h3 id="pickTitle"><?php echo $title; ?></h3>
        <ul class="picks">
            <?php foreach ($faculties as $f): ?>
            <li><button type="button" data-value="<?php echo (int) $f['id']; ?>"><?php faculty_logo($f['logo_image']); ?><span><strong><?php echo h($f['name']); ?></strong><?php echo h($f['campus']); ?></span><svg class="pick-on" aria-hidden="true"><use href="#i-check"/></svg></button></li>
            <?php endforeach; ?>
        </ul>
    </div>
</dialog>
<?php }

// $short ใช้กับหน้าฟอร์ม: ไม่มีลิงก์ที่พาคนออกไประหว่างกรอก
function site_footer($short = false) {
    $home = basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? '' : 'index.php'; ?>
<footer class="foot<?php if ($short) echo ' foot-short'; ?>">
    <?php if (!$short): ?>
    <svg class="foot-ground" viewBox="0 0 1360 150" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
        <path fill="#652d92" d="M0 151V112C220 70 470 58 680 58s460 12 680 54v39Z"/>
        <use href="#megaphone" x="392" y="-14" width="104" height="88"/>
        <use href="#drum" x="532" y="-32" width="108" height="99"/>
        <use href="#shield" x="672" y="-36" width="86" height="96" fill="#6fab3a"/>
        <use href="#lock" x="790" y="-14" width="62" height="74"/>
        <use href="#whistle" x="880" y="4" width="86" height="63"/>
        <use href="#petal" x="350" y="-60" width="26" height="39" fill="#e77bc4" transform="rotate(-24 363 -40)"/>
        <use href="#spark" x="642" y="-66" width="28" height="28" fill="#ffc145"/>
        <use href="#heart" x="858" y="-54" width="34" height="33" fill="#e77bc4"/>
        <use href="#petal" x="980" y="-40" width="24" height="36" fill="#6fab3a" transform="rotate(30 992 -22)"/>
        <circle cx="506" cy="-44" r="8" fill="#6fab3a"/>
    </svg>
    <?php endif; ?>
    <div class="wrap">
        <div class="foot-in">
            <div class="foot-brand">
                <div class="foot-logos">
                    <img src="images/brand/mark.svg" alt="" width="84" height="84">
                    <img src="images/brand/sc-logo.webp" alt="RMUTP Student Council &amp; Organization" width="84" height="84" loading="lazy">
                </div>
                <p class="foot-name">ศูนย์เฝ้าระวัง</p>
                <p class="foot-full"><span class="keep">กิจกรรมรับน้องใหม่และประชุมเชียร์</span> <span class="keep">มทร.พระนคร</span></p>
                <p class="foot-by">ดูแลโดยสภานักศึกษาและองค์การนักศึกษา</p>
            </div>
            <div class="foot-place">
                <h2>มาหาเราได้ที่</h2>
                <p>สำนักงานสภานักศึกษาและองค์การนักศึกษา <span class="keep">ชั้น 4 อาคารกองพัฒนานักศึกษา</span> <span class="keep">มทร.พระนคร ศูนย์เทเวศร์</span></p>
                <?php if (!$short): ?>
                <a class="btn btn-paper btn-small" href="index.php#contact" data-dialog="callBox"><svg aria-hidden="true"><use href="#i-phone"/></svg>โทรหาศูนย์</a>
                <?php endif; ?>
            </div>
            <?php if (!$short): ?>
            <nav class="foot-links" aria-label="ลิงก์ท้ายหน้า">
                <h2>ดูต่อ</h2>
                <ul>
                    <li><a href="<?php echo $home; ?>#signs">แบบไหนควรแจ้ง</a></li>
                    <li><a href="<?php echo $home; ?>#steps">แจ้งแล้วเกิดอะไรขึ้น</a></li>
                    <li class="in-tabs"><a href="faculties_info.php">ศูนย์ประสานงาน 9 คณะ</a></li>
                    <li class="in-tabs"><a href="announce.php">ประกาศมาตรการรับน้อง</a></li>
                    <li><a href="<?php echo $home; ?>#faq">คำถามที่พบบ่อย</a></li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
        <div class="foot-end">
            <p>มีคนอยู่ในอันตราย โทร <a href="tel:1669">1669</a> หรือ <a href="tel:191">191</a> ก่อน</p>
            <p>&copy; <?php echo date('Y'); ?> สภานักศึกษาและองค์การนักศึกษา มทร.พระนคร</p>
        </div>
    </div>
</footer>
<?php }
