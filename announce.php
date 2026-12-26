<?php
require_once 'site_parts.php';

// สรุปจาก announcement.pdf แต่ละข้อ: [หัวข้อ, รายละเอียด, ข้อในประกาศ]
$groups = [
    ['สิทธิของน้องใหม่', 'เรื่องที่น้องทุกคนควรรู้ก่อนไปร่วมกิจกรรม', [
        ['การเข้าร่วมต้องสมัครใจ', 'ห้ามบังคับหรือกดดัน ไม่ว่าก่อนหรือหลังกิจกรรม', 'นโยบายข้อ 1'],
        ['เลือกไม่เข้าร่วมก็ได้', 'รุ่นพี่ต้องแจ้งวัน เวลา สถานที่ และลักษณะกิจกรรมล่วงหน้าทุกครั้ง เพื่อให้น้องตัดสินใจเอง', 'มาตรการข้อ 6'],
        ['ต้องไม่รุนแรงและไม่ละเมิดสิทธิส่วนบุคคล', '', 'นโยบายข้อ 3'],
        ['ต้องไม่กระทบการเรียน', '', 'นโยบายข้อ 7'],
        ['ผู้ปกครองเข้ามาสังเกตการณ์ได้', '', 'นโยบายข้อ 12'],
    ]],
    ['กติกาของคนจัดกิจกรรม', 'ใช้กับทุกคณะ ทุกสาขา และทุกหน่วยงาน', [
        ['ต้องได้รับอนุมัติก่อนจัด', 'ส่งรายละเอียดโครงการให้หน่วยงานต้นสังกัดเป็นลายลักษณ์อักษร', 'มาตรการข้อ 2'],
        ['จัดได้วันที่ 15 ถึง 19 มิถุนายน 2569 เท่านั้น', '', 'นโยบายข้อ 11'],
        ['จบไม่เกิน 18.00&nbsp;น.', 'นักศึกษาต้องออกจากมหาวิทยาลัยก่อน 19.00&nbsp;น.', 'นโยบายข้อ 10'],
        ['จัดภายในมหาวิทยาลัยเท่านั้น', 'ห้ามจัดนอกมหาวิทยาลัยโดยเด็ดขาด', 'นโยบายข้อ 9'],
        ['ห้ามสุรา บุหรี่ และสารเสพติดทุกชนิด', '', 'นโยบายข้อ 6'],
        ['มีอาจารย์หรือเจ้าหน้าที่ดูแลตลอดเวลา', 'และจัดโดยนักศึกษาปัจจุบันเท่านั้น', 'นโยบายข้อ 8'],
        ['รุ่นพี่ที่รับผิดชอบต้องผ่านการคัดเลือก', 'และได้รับการเตรียมความพร้อมก่อนจัดกิจกรรม', 'มาตรการข้อ 5'],
    ]],
    ['ถ้ามีคนฝ่าฝืน', 'สิ่งที่มหาวิทยาลัยและคณะทำได้ตามประกาศ', [
        ['สั่งระงับกิจกรรมได้ทันที', 'และผู้ดูแลกิจกรรมต้องรายงานข้อเท็จจริงให้มหาวิทยาลัยทราบ', 'มาตรการข้อ 9.1'],
        ['ลงโทษทางวินัย', 'กรณีเกิดความรุนแรงหรือล่วงละเมิดสิทธิส่วนบุคคลของนักศึกษาใหม่', 'มาตรการข้อ 9.3'],
        ['พักการศึกษา 1 ภาคการศึกษา', 'กรณีจัดกิจกรรมนอกเหนือจากวัน เวลา และสถานที่ที่กำหนด', 'มาตรการข้อ 9.4'],
    ]],
];
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('ประกาศมาตรการรับน้อง ปีการศึกษา 2569 - ศูนย์เฝ้าระวัง RMUTP', 'เกณฑ์และมาตรการจัดกิจกรรมประชุมเชียร์ต้อนรับน้องใหม่ มทร.พระนคร ปีการศึกษา 2569', false); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>

<?php site_header(); ?>

<main id="main">
    <section class="paper-hero">
        <div class="wrap rules-in">
            <div class="rules-text">
                <a class="back" href="index.php"><svg aria-hidden="true"><use href="#i-back"/></svg>กลับหน้าแรก</a>
                <h1 class="page-title"><span class="keep">ประกาศมาตรการรับน้อง</span> <span class="keep">ปีการศึกษา 2569</span></h1>
                <p class="issued">ประกาศมหาวิทยาลัยเทคโนโลยีราชมงคลพระนคร ลงวันที่ 4 มิถุนายน 2569</p>
                <dl class="rules-list">
                    <div><dt>วันที่จัดได้</dt><dd>15 ถึง 19 มิ.ย.</dd></div>
                    <div><dt>เวลาเลิก</dt><dd>ไม่เกิน 18.00&nbsp;น.</dd></div>
                    <div><dt>สถานที่</dt><dd>ในมหาวิทยาลัย</dd></div>
                    <div><dt>การเข้าร่วม</dt><dd>สมัครใจทุกคน</dd></div>
                </dl>
                <div class="rules-actions">
                    <a class="btn btn-ink" href="announcement.pdf" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-doc"/></svg>เปิดไฟล์ PDF</a>
                    <a class="btn btn-paper" href="#pages">ดูประกาศตัวจริง</a>
                </div>
            </div>
            <div class="rules-pic"><img src="images/brand/announce-1.webp" alt="" width="1200" height="1696"></div>
        </div>
    </section>

    <div class="section wrap">
        <?php foreach ($groups as $g): ?>
        <section class="clauses">
            <div><h2><?php echo $g[0]; ?></h2><p><?php echo $g[1]; ?></p></div>
            <ul class="clause-list">
                <?php foreach ($g[2] as $c): ?>
                <li><strong><?php echo $c[0]; ?></strong><small><?php echo $c[2]; ?></small><?php if ($c[1]): ?><p><?php echo $c[1]; ?></p><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endforeach; ?>
    </div>

    <section class="section wrap" id="pages">
        <div class="section-head">
            <h2>ประกาศตัวจริง</h2>
            <p>ข้อความด้านบนเป็นสรุปของศูนย์ ถ้าต่างจากประกาศ ให้ยึดตามประกาศฉบับนี้</p>
        </div>
        <div class="pages">
            <?php foreach ([1, 2, 3] as $n): ?>
            <a class="page-btn" href="images/brand/announce-<?php echo $n; ?>.webp" data-dialog="pagesBox" data-slide="<?php echo $n - 1; ?>"><img src="images/brand/announce-<?php echo $n; ?>.webp" alt="" width="1200" height="1696" loading="lazy"><span>หน้า <?php echo $n; ?></span></a>
            <?php endforeach; ?>
        </div>
        <dialog class="sheet sheet-paper" id="pagesBox" aria-label="ประกาศตัวจริง 3 หน้า">
            <form method="dialog"><button class="sheet-close" aria-label="ปิด"><svg aria-hidden="true"><use href="#i-close"/></svg></button></form>
            <div class="paper-pages" data-swipe="หน้าประกาศ">
                <?php foreach ([1, 2, 3] as $n): ?>
                <img src="images/brand/announce-<?php echo $n; ?>.webp" alt="ภาพสแกนประกาศหน้า <?php echo $n; ?> อ่านแบบข้อความได้จากไฟล์ PDF หรือสรุปในหน้านี้" width="1200" height="1696" loading="lazy">
                <?php endforeach; ?>
            </div>
        </dialog>
    </section>

    <section class="wrap ask">
        <div class="ask-in">
            <div><h2>เจอกิจกรรมที่ไม่ตรงตามนี้</h2><p>เล่าให้ศูนย์ฟังได้ ไม่ต้องบอกชื่อ</p></div>
            <a class="btn btn-primary" href="complaint_form.php"><svg aria-hidden="true"><use href="#i-chat"/></svg>แจ้งเหตุ</a>
        </div>
    </section>
</main>

<?php site_footer(); ?>
</body>
</html>
