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
    var dir = document.getElementById('dir'), small = matchMedia('(max-width: 720px)'), busy = false;

    // มือถือ: รายการเดิมเลื่อนออก รายการใหม่เลื่อนเข้าทางเดียวกับที่ปัด
    function slide(chip, way, x) {
        var out = [{ transform: 'translate3d(' + x + 'px,0,0)', opacity: 1 }, { transform: 'translate3d(' + (-way * 140 + x) + 'px,0,0)', opacity: 0 }];
        busy = true;
        dir.style.transform = '';
        chips.scrollTo({ left: chip.offsetLeft - 40, behavior: 'smooth' });
        dir.animate(out, { duration: 130, easing: 'ease-out', fill: 'both' }).finished.then(function (old) {
            show(chip.dataset.campus);
            var top = dir.getBoundingClientRect().top + scrollY - 140;
            if (scrollY > top) scrollTo({ top: top, behavior: 'instant' });
            dir.animate([{ transform: 'translate3d(' + way * 60 + 'px,0,0)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 300, easing: 'cubic-bezier(0.22, 0.8, 0.3, 1)' });
            old.cancel();
            busy = false;
        });
    }
    function current() { return chips.querySelector('[aria-pressed="true"]'); }
    chips.addEventListener('click', function (e) {
        var chip = e.target.closest('.chip'), on = current();
        if (!chip || busy || chip === on) return;
        if (calm.matches || !dir.animate) return show(chip.dataset.campus);
        if (small.matches || !document.startViewTransition) return slide(chip, on.compareDocumentPosition(chip) & 4 ? 1 : -1, 0);
        // ตั้งชื่อเฉพาะตอนกรอง การ์ดที่เหลือจึงเลื่อนไปที่ใหม่แทนการกระโดด
        cards.forEach(function (card) { card.style.viewTransitionName = card.id; });
        document.startViewTransition(function () { show(chip.dataset.campus); })
            .finished.finally(function () { cards.forEach(function (card) { card.style.viewTransitionName = ''; }); });
    });

    // ปัดซ้ายขวาแล้วรายการขยับตามนิ้ว เว้นขอบจอไว้ให้ท่าย้อนกลับของเครื่อง
    var pan = null;
    dir.addEventListener('touchstart', function (e) {
        var t = e.touches[0];
        pan = !busy && small.matches && e.touches.length === 1 && t.clientX > 28 && t.clientX < innerWidth - 28 ? { x: t.clientX, y: t.clientY, dx: 0, path: [] } : null;
    }, { passive: true });
    dir.addEventListener('touchmove', function (e) {
        if (!pan) return;
        var dx = e.touches[0].clientX - pan.x, dy = e.touches[0].clientY - pan.y;
        if (!pan.on) {
            if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
            if (Math.abs(dx) < Math.abs(dy) * 1.3) { pan = null; return; }
            pan.on = true;
            pan.x += dx;
            dx = 0;
        }
        pan.to = dx < 0 ? current().nextElementSibling : current().previousElementSibling;
        // สุดทางแล้วหนืดขึ้น บอกว่าไม่มีต่อ
        pan.dx = pan.to ? dx : dx * 0.25;
        pan.path.push([e.timeStamp, dx]);
        while (e.timeStamp - pan.path[0][0] > 120) pan.path.shift();
        if (!calm.matches) dir.style.transform = 'translate3d(' + pan.dx + 'px,0,0)';
    }, { passive: true });
    function drop(e, cancel) {
        var p = pan;
        pan = null;
        if (!p || !p.on) return;
        var last = p.path[p.path.length - 1], speed = (last[1] - p.path[0][1]) / Math.max(1, e.timeStamp - p.path[0][0]);
        var go = !cancel && p.to && (Math.abs(p.dx) > 90 || (Math.abs(speed) > 0.35 && speed * p.dx > 0 && Math.abs(p.dx) > 24));
        if (go) {
            if (calm.matches) return show(p.to.dataset.campus);
            return slide(p.to, p.dx < 0 ? 1 : -1, p.dx);
        }
        dir.style.transform = '';
        if (!calm.matches) dir.animate([{ transform: 'translate3d(' + p.dx + 'px,0,0)' }, { transform: 'none' }], { duration: 320, easing: 'cubic-bezier(0.32, 0.72, 0, 1)' });
    }
    dir.addEventListener('touchend', function (e) { drop(e, false); }, { passive: true });
    dir.addEventListener('touchcancel', function (e) { drop(e, true); }, { passive: true });
})();
</script>
</body>
</html>
