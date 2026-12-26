<?php
define('DB_OPTIONAL', true);
require_once 'db.php';
require_once 'site_parts.php';

$faculties = load_faculties($pdo);
$campuses = array_values(array_unique(array_filter(array_column($faculties, 'campus'))));
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('ศูนย์ประสานงาน 9 คณะ - ศูนย์เฝ้าระวัง RMUTP', 'ชื่อและเบอร์โทรผู้ประสานงานกิจกรรมรับน้องของทั้ง 9 คณะ มทร.พระนคร'); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<?php site_icons(); ?>

<?php site_header(); ?>

<main id="main">
    <div class="wrap">
        <div class="dir-head">
            <a class="back" href="index.php"><svg aria-hidden="true"><use href="#i-back"/></svg>กลับหน้าแรก</a>
            <h1 class="page-title">ศูนย์ประสานงาน 9 คณะ</h1>
            <p class="lead">โทรหารองคณบดีหรือนายกสโมสรของคณะคุณได้โดยตรง</p>
        </div>

        <?php if ($faculties): ?>
        <?php if (count($campuses) > 1): ?>
        <div class="chips" id="chips" role="group" aria-label="เลือกดูตามศูนย์" hidden>
            <button class="chip" type="button" data-campus="" aria-pressed="true">ทุกศูนย์</button>
            <?php foreach ($campuses as $campus): ?>
            <button class="chip" type="button" data-campus="<?php echo h($campus); ?>" aria-pressed="false"><?php echo h($campus); ?></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <p class="sr" id="dirCount" aria-live="polite"></p>

        <div class="dir" id="dir">
            <?php foreach ($faculties as $f): $id = (int) $f['id']; $building = faculty_image($f['building_image']); ?>
            <article class="dir-card" id="faculty-<?php echo $id; ?>" data-campus="<?php echo h($f['campus']); ?>">
                <div class="dir-pic"><?php if ($building): ?><img src="<?php echo h($building); ?>" alt="" loading="lazy"><?php else: ?><svg aria-hidden="true"><use href="#i-building"/></svg><?php endif; ?></div>
                <div class="dir-body">
                    <div class="dir-title">
                        <?php faculty_logo($f['logo_image']); ?>
                        <div><h2><?php echo h($f['name']); ?></h2><p><?php echo h($f['campus']); ?></p></div>
                    </div>
                    <?php faculty_calls($f['contacts'], 'index.php#contact'); ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="notice" style="margin-top:28px">
            <svg aria-hidden="true"><use href="#i-warn"/></svg>
            <div><strong>ตอนนี้โหลดรายชื่อคณะไม่ได้</strong>ลองเปิดหน้านี้ใหม่อีกครั้ง หรือ<a href="index.php#contact">โทรหาศูนย์ส่วนกลาง</a>ได้เลย</div>
        </div>
        <?php endif; ?>
    </div>

    <section class="wrap ask">
        <div class="ask-in">
            <div><h2>ไม่สะดวกคุยกับคณะ</h2><p>แจ้งศูนย์ส่วนกลางได้โดยตรง ไม่ต้องบอกชื่อ</p></div>
            <div class="rules-actions">
                <a class="btn btn-primary" href="complaint_form.php"><svg aria-hidden="true"><use href="#i-chat"/></svg>แจ้งเหตุ</a>
                <a class="btn btn-paper" href="index.php#contact"><svg aria-hidden="true"><use href="#i-phone"/></svg>โทรหาศูนย์</a>
            </div>
        </div>
    </section>
</main>

<?php site_footer(); ?>
<script>
(function () {
    var chips = document.getElementById('chips');
    if (!chips) return;
    chips.hidden = false;
    var cards = document.querySelectorAll('.dir-card');
    var calm = matchMedia('(prefers-reduced-motion: reduce)');

    function show(campus) {
        var n = 0;
        cards.forEach(function (card) {
            card.hidden = campus !== '' && card.dataset.campus !== campus;
            if (!card.hidden) n++;
        });
        chips.querySelectorAll('.chip').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.campus === campus)); });
        document.getElementById('dirCount').textContent = 'แสดง ' + n + ' คณะ';
    }
    chips.addEventListener('click', function (e) {
        var chip = e.target.closest('.chip');
        if (!chip) return;
        if (!document.startViewTransition || calm.matches) return show(chip.dataset.campus);
        // ตั้งชื่อเฉพาะตอนกรอง การ์ดที่เหลือจึงเลื่อนไปที่ใหม่แทนการกระโดด
        cards.forEach(function (card) { card.style.viewTransitionName = card.id; });
        document.startViewTransition(function () { show(chip.dataset.campus); })
            .finished.finally(function () { cards.forEach(function (card) { card.style.viewTransitionName = ''; }); });
    });
})();
</script>
</body>
</html>
