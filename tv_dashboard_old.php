<?php
session_start();
require_once 'db.php';
require_once 'monitor_parts.php';
admin_guard();

if (isset($_GET['api'])) monitor_json($pdo);

monitor_page_start('จอทีวี 9 คณะ'); ?>
<body data-api="tv_dashboard_old.php?api=1" data-every="10000">
<?php site_icons(); ?>
<?php monitor_header('tv_dashboard_old.php', 'จอทีวี 9 คณะ', true); ?>

<main class="mon-main">
    <div class="tiles tiles-photo" id="tiles" data-empty="ยังไม่มีคณะในระบบ"></div>
</main>
<?php monitor_legend(); ?>
<?php monitor_page_end();
