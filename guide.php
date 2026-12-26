<?php
// คู่มือทีมลงพื้นที่: อ่านบนเว็บได้ และเป็นต้นฉบับของ guide.pdf (A4 แนวตั้ง)
// สร้าง PDF ใหม่: เปิด guide.php?pdf=1 ใน Chrome แล้วสั่งพิมพ์เป็น PDF ขนาด A4 ไม่มีขอบ เปิดกราฟิกพื้นหลัง
require_once 'site_parts.php';
header('X-Robots-Tag: noindex');

// ลิงก์ใน PDF ต้องชี้ไปเว็บจริงเสมอ
$pdf = isset($_GET['pdf']);
$site = $pdf ? 'https://sc-so.rmutp.ac.th/rmutp-watch/' : '';

function phone($shot, $alt, $ring = null, $class = '') {
    $bar = in_array($shot, ['login', 'login-wrong', 'expired'], true) ? '#e6d8f1' : '#fff'; ?>
<div class="phone <?php echo $class; ?>">
    <div class="phone-bar" style="background:<?php echo $bar; ?>" aria-hidden="true"><span>17.45</span><i></i><svg viewBox="0 0 28 14"><rect x="1" y="1" width="22" height="12" rx="4" fill="none" stroke="currentColor" stroke-width="1.500"/><rect x="3.500" y="3.500" width="14" height="7" rx="2" fill="currentColor"/><path d="M25 5v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></div>
    <div class="phone-screen">
        <img src="images/guide/<?php echo $shot; ?>.jpg" alt="<?php echo $alt; ?>" width="780" height="1688">
        <?php if ($ring): ?><b class="ring" style="left:<?php echo $ring[0]; ?>%;top:<?php echo $ring[1]; ?>%;width:<?php echo $ring[2]; ?>%;height:<?php echo $ring[3]; ?>%"></b><?php endif; ?>
    </div>
</div>
<?php }

$steps = [
    ['เข้าสู่ระบบ', 'login', [6.15, 89.38, 87.69, 6.64], [
        'เปิดเว็บ <a class="url" href="' . $site . 'login.php"><span>sc-so.rmutp.ac.th</span><wbr><span>/rmutp-watch</span><wbr><span>/login.php</span></a>',
        'ใส่<strong>ชื่อผู้ใช้งาน</strong>และ<strong>รหัสผ่าน</strong>ที่ศูนย์ให้ทีมไว้',
        'กดปุ่ม <strong>เข้าสู่ระบบ</strong>',
    ], 'กด “แสดง” ในช่องรหัสผ่าน เพื่อดูว่าพิมพ์ถูกไหม'],
    ['เลือกคณะที่ไปดู', 'faculty', [5.13, 31.82, 89.74, 7.01], [
        'กดช่อง <strong>ไปดูที่คณะไหน</strong>',
        'เลือกคณะที่ลงพื้นที่จากรายชื่อ',
    ], 'หนึ่งรายงานใช้กับหนึ่งคณะ ถ้าไปสามคณะ ให้ส่งสามรายงาน'],
    ['บอกสถานการณ์', 'status', [5.13, 15.85, 89.74, 23.79], [
        'เลือก <strong>ปกติ</strong> ถ้ากิจกรรมเรียบร้อยดี',
        'เลือก <strong>พบสิ่งไม่ปกติ</strong> ถ้าอยากให้ศูนย์เข้ามาดู',
    ], 'วันที่ปกติก็ต้องส่ง ศูนย์จะได้รู้ว่ามีทีมไปดูแล้ว'],
    ['เล่าสิ่งที่เห็น', 'detail', [5.13, 19.79, 89.74, 22.51], [
        'พิมพ์ว่ากิจกรรม<strong>ทำอะไรบ้าง</strong>',
        'บอก<strong>เวลาเริ่มและเลิก</strong>',
        'ถ้าไม่ปกติ บอก<strong>จุดเกิดเหตุ</strong>ด้วย',
    ], '<strong>ตัวอย่างเมื่อไม่ปกติ</strong> ลานหน้าอาคาร 2 เริ่ม 16.30 น. ตอน 18.20 น. ยังไม่เลิก และไม่เห็นอาจารย์อยู่ด้วย'],
    ['แนบรูป', 'photos', [5.13, 15.88, 89.74, 12.06], [
        'กด <strong>เลือกรูปหรือถ่ายรูป</strong>',
        'เลือกรูปจากเครื่อง หรือถ่ายใหม่ตอนนั้น',
        'กดกากบาทบนรูปที่ไม่ต้องการ เพื่อเอาออก',
    ], 'แนบได้สูงสุด 10 รูป ถ้าไม่มีรูปก็ส่งรายงานได้'],
    ['ใส่ชื่อ แล้วส่ง', 'send', [5.13, 27.14, 89.74, 6.64], [
        'ใส่<strong>ชื่อและนามสกุล</strong>ของคนที่ลงพื้นที่',
        'เลื่อนขึ้นไปอ่านทวนอีกครั้ง',
        'กดปุ่ม <strong>ส่งรายงาน</strong> แล้วรอสักครู่',
    ], 'ถ้ามีรูปหลายรูปอาจใช้เวลาส่งนานขึ้น อย่าปิดหน้าจอระหว่างที่ปุ่มขึ้นว่า “กำลังส่ง”'],
    ['รอหน้ายืนยัน', 'sent', null, [
        'เห็นคำว่า <strong>ส่งรายงานแล้ว</strong> แปลว่ารายงานถึงศูนย์แล้ว',
        'ถ้ายังไม่เห็นหน้านี้ แปลว่ายังส่งไม่สำเร็จ',
    ], 'ไม่ต้องส่งซ้ำ และไม่ต้องส่งรูปให้ศูนย์ทางอื่นอีก'],
    ['เช็กรายงานที่ส่ง', 'recent', [5.13, 17.1, 89.74, 18], [
        'เลื่อนลงมาดู <strong>รายงานล่าสุดของคุณ</strong>',
        'เช็กชื่อคณะ เวลา และจำนวนรูป',
        'ถ้ายังมีอีกคณะ กด <strong>ส่งอีกรายงาน</strong>',
    ], 'ระบบแสดง 3 รายงานล่าสุดของบัญชีที่ใช้อยู่ ถ้าหลายคนใช้บัญชีเดียวกัน จะเห็นรายงานของทุกคนรวมกัน'],
    ['ออกจากระบบ', 'form', [62.5, 0.9, 32.5, 6.2], [
        'กด <strong>ออกจากระบบ</strong> ที่มุมขวาบน',
        'เห็นคำว่า <strong>ออกจากระบบแล้ว</strong> เป็นอันเสร็จ',
    ], 'ถ้ายืมโทรศัพท์คนอื่นและมีรายงานที่ยังไม่ได้ส่ง ให้กด “ล้างแบบฟอร์ม” ใต้ปุ่มส่งก่อนออก'],
];

$n = 1;
function page_foot() { global $n; $n++; ?>
<p class="page-foot"><img src="images/brand/mark.svg" alt="" width="28" height="28">คู่มือทีมลงพื้นที่<span>หน้า <?php echo $n; ?></span></p>
<?php }
?>
<!DOCTYPE html>
<html lang="th">
<?php ob_start(); site_head('คู่มือทีมลงพื้นที่ - ' . SYSTEM_REPORT, 'วิธีส่งรายงานลงพื้นที่จากโทรศัพท์ ทีละขั้นตอน', !$pdf);
echo str_replace('</head>', "    <link rel=\"stylesheet\" href=\"assets/css/guide.css\">\n</head>", ob_get_clean()); ?>
<body class="guide">
<?php site_icons(); ?>

<header class="top">
    <div class="wrap top-in">
        <?php login_brand(); ?>
        <a class="btn btn-primary btn-small" href="login.php">เข้าสู่ระบบ</a>
    </div>
</header>

<main id="main">
    <section class="page cover">
        <div class="cover-text">
            <img class="cover-mark" src="images/brand/mark.svg" alt="" width="96" height="96">
            <h1>คู่มือทีมลงพื้นที่</h1>
            <p class="cover-lead">ส่งรายงานจากโทรศัพท์<br>ทีละขั้นตอน</p>
            <p class="screen-only"><a class="btn btn-primary" href="guide.pdf" download="คู่มือทีมลงพื้นที่.pdf"><svg aria-hidden="true"><use href="#i-doc"/></svg>ดาวน์โหลด PDF</a></p>
        </div>
        <div class="cover-phones">
            <?php phone('status', 'หน้าเลือกสถานการณ์ในฟอร์มรายงาน', null, 'phone-back'); ?>
            <?php phone('sent', 'หน้ายืนยันว่าส่งรายงานแล้ว'); ?>
        </div>
        <p class="cover-org"><?php echo SYSTEM_REPORT; ?><br>ศูนย์เฝ้าระวังกิจกรรมรับน้องใหม่และประชุมเชียร์ มทร.พระนคร</p>
    </section>

    <section class="page prep">
        <h2>ก่อนออกไปลงพื้นที่</h2>
        <ul class="ticks">
            <li><svg aria-hidden="true"><use href="#i-check"/></svg><div><strong>มีชื่อผู้ใช้และรหัสผ่านของทีม</strong>ถ้ายังไม่มี โทรหาศูนย์ส่วนกลาง เบอร์อยู่หน้าสุดท้าย</div></li>
            <li><svg aria-hidden="true"><use href="#i-check"/></svg><div><strong>โทรศัพท์มีเน็ตและแบตเตอรี่พอ</strong>ใช้เบราว์เซอร์ในเครื่องได้เลย ไม่ต้องลงแอป</div></li>
            <li><svg aria-hidden="true"><use href="#i-check"/></svg><div><strong>ลองเข้าสู่ระบบก่อนวันจริง</strong>จะได้แก้ทันถ้าเข้าไม่ได้</div></li>
        </ul>
        <div class="look">
            <h2>ถึงพื้นที่แล้ว ดู 4 เรื่องนี้</h2>
            <ol>
                <li>น้องเข้าร่วมด้วยความสมัครใจ</li>
                <li>จัดในมหาวิทยาลัย และเลิกไม่เกิน 18.00&nbsp;น.</li>
                <li>มีอาจารย์หรือเจ้าหน้าที่ดูแลตลอดเวลา</li>
                <li>ไม่มีความรุนแรง สุรา บุหรี่ หรือสารเสพติด</li>
            </ol>
            <p>ถ้าข้อไหนไม่เป็นแบบนี้ ให้เลือก “พบสิ่งไม่ปกติ” ในรายงาน</p>
        </div>
        <p class="sos"><svg aria-hidden="true"><use href="#i-warn"/></svg><span>มีคนอยู่ในอันตราย โทร <a href="tel:1669">1669</a> หรือ <a href="tel:191">191</a> ก่อน แล้วค่อยส่งรายงาน</span></p>
        <?php page_foot(); ?>
    </section>

    <?php foreach ($steps as $i => $s): ?>
    <section class="page step tint-<?php echo $i % 4; ?>" id="step<?php echo $i + 1; ?>">
        <div class="step-text">
            <p class="step-no"><span class="sr">ขั้นที่ </span><?php echo $i + 1; ?></p>
            <h2><?php echo $s[0]; ?></h2>
            <ul><?php foreach ($s[3] as $line): ?><li><?php echo $line; ?></li><?php endforeach; ?></ul>
            <p class="tip"><?php echo $s[4]; ?></p>
            <?php page_foot(); ?>
        </div>
        <div class="step-phone"><?php phone($s[1], 'หน้าจอขั้นที่ ' . ($i + 1) . ' ' . $s[0], $s[2]); ?></div>
    </section>
    <?php endforeach; ?>

    <section class="page fix">
        <h2>เจอหน้าจอแบบนี้ ทำอย่างไร</h2>
        <?php foreach ([
            ['login-wrong', 'เข้าสู่ระบบไม่ได้', 'เช็กตัวพิมพ์เล็กใหญ่ และดูว่าแป้นพิมพ์เป็นภาษาอังกฤษไหม ถ้ายังไม่ได้ โทรหาศูนย์ส่วนกลาง', 'shot-notice'],
            ['missing', 'มีกรอบสีแดง', 'ช่องนั้นยังไม่ได้กรอก เติมให้ครบแล้วกดส่งรายงานอีกครั้ง', 'shot-top'],
            ['expired', 'หมดเวลาใช้งาน', 'เข้าสู่ระบบใหม่ในเครื่องเดิม ข้อความที่พิมพ์ไว้จะกลับมา แต่ต้องเลือกรูปใหม่', 'shot-notice'],
        ] as $f): ?>
        <div class="fix-row">
            <?php phone($f[0], 'หน้าจอเมื่อ' . $f[1], null, 'phone-cut ' . $f[3]); ?>
            <div><h3><?php echo $f[1]; ?></h3><p><?php echo $f[2]; ?></p></div>
        </div>
        <?php endforeach; ?>
        <?php page_foot(); ?>
    </section>

    <section class="page asks">
        <h2>คำถามที่พบบ่อย</h2>
        <dl>
            <dt>เน็ตหลุดตอนกดส่ง ต้องทำอย่างไร</dt>
            <dd>เปิดหน้ารายงานใหม่ในเครื่องเดิม แล้วดู “รายงานล่าสุดของคุณ” ก่อน ถ้ายังไม่มีรายงานนั้น ให้เลือกรูปใหม่แล้วกดส่งอีกครั้ง</dd>
            <dt>ส่งไปแล้วแต่กรอกผิด แก้ได้ไหม</dt>
            <dd>แก้เองในระบบไม่ได้ โทรบอกศูนย์ส่วนกลาง</dd>
            <dt>ระบบบอกว่ารูปใหญ่เกินไป</dt>
            <dd>เอารูปที่มีกรอบแดงออก หรือลดจำนวนรูป ข้อความที่พิมพ์ไว้ยังอยู่</dd>
        </dl>
        <h2 class="call-title">โทรหาศูนย์ส่วนกลาง</h2>
        <ul class="call-list">
            <?php foreach (central_contacts() as $c): ?>
            <li><div><strong><?php echo $c['name']; ?></strong><?php echo $c['pos']; ?></div><a href="tel:<?php echo $c['tel']; ?>"><?php echo $c['tel_display']; ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php page_foot(); ?>
    </section>
</main>

<?php site_footer(); ?>
</body>
</html>
