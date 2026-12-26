<?php
session_start();
require_once 'db.php';
require_once 'monitor_parts.php';
admin_guard();

if (($_GET['action'] ?? '') === 'fetch_live_data') monitor_json($pdo);

monitor_page_start('จอรวม NEXUS'); ?>
<body data-api="nexus_dashboard.php?action=fetch_live_data" data-every="5000">
<?php site_icons(); ?>
<?php monitor_header('nexus_dashboard.php', 'จอรวม NEXUS'); ?>

<main class="mon-main mon-nexus">
    <div class="mon-stats mon-stats-big"><?php monitor_stats(); ?></div>
    <div class="tiles" id="tiles" data-empty="ยังไม่มีคณะในระบบ"></div>
    <section class="mon-feed" aria-labelledby="feedTitle">
        <h2 id="feedTitle">เข้ามาล่าสุด</h2>
        <div class="mon-list" id="feed" data-empty="ยังไม่มีเรื่องเข้ามา"></div>
    </section>
</main>
<?php monitor_legend(); ?>
<?php monitor_page_end();
