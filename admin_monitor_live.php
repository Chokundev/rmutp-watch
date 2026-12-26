<?php
session_start();
require_once 'db.php';
require_once 'monitor_parts.php';
admin_guard();

if (isset($_GET['api'])) monitor_json($pdo, true);

monitor_page_start('จอรายการสด'); ?>
<body data-api="admin_monitor_live.php?api=1" data-every="3000">
<?php site_icons(); ?>
<?php monitor_header('admin_monitor_live.php', 'จอรายการสด'); ?>

<main class="mon-main mon-live">
    <section aria-labelledby="complaintsTitle">
        <header>
            <h2 id="complaintsTitle">เรื่องร้องเรียนล่าสุด</h2>
            <?php monitor_stat('complaint', 'ทั้งหมด', 'i-chat'); ?>
        </header>
        <div class="mon-list" id="complaints" data-empty="ยังไม่มีเรื่องร้องเรียน"></div>
    </section>
    <section aria-labelledby="reportsTitle">
        <header>
            <h2 id="reportsTitle">รายงานลงพื้นที่ล่าสุด</h2>
            <?php monitor_stat('abnormal', 'ไม่ปกติ', 'i-warn'); ?>
            <?php monitor_stat('normal', 'ปกติ', 'i-tick'); ?>
        </header>
        <div class="mon-list" id="reports" data-empty="ยังไม่มีรายงานลงพื้นที่"></div>
    </section>
</main>
<p class="mon-legend">กดที่รายการเพื่อดูรายละเอียด รูป และช่องทางติดต่อ รายการพื้นสีเข้ามาใน 24 ชั่วโมงนี้</p>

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
<?php monitor_page_end();
