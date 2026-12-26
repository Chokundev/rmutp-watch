<?php require_once 'site_parts.php'; ?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('เข้าสู่ระบบ - ' . SYSTEM_ADMIN, SYSTEM_ADMIN . ' สำหรับทีมแอดมินของศูนย์เฝ้าระวัง มทร.พระนคร', true, true); ?>
<body>
<?php site_icons(); ?>

<main id="main" class="login login-admin">
    <?php login_side('key', 'ดูแลทุกเรื่องที่น้อง ๆ ไว้ใจเล่า', '#6fab3a', '<use class="pop" style="--i:1" href="#spark" x="410" y="90" width="42" height="42" fill="#652d92"/>
                <use class="pop" style="--i:2" href="#petal" x="20" y="150" width="40" height="60" fill="#e77bc4" transform="rotate(-28 40 180)"/>
                <use class="pop" style="--i:3" href="#lock" x="396" y="424" width="96" height="114"/>'); ?>

    <div class="login-main">
        <?php login_brand(); ?>
        <h1 class="page-title"><?php echo SYSTEM_ADMIN; ?></h1>
        <p class="lead">สำหรับทีมแอดมินของศูนย์ ใช้บัญชี Google ที่ศูนย์อนุญาตไว้เท่านั้น</p>
        <div id="loginNotice" role="alert"></div>
        <div class="fields">
            <button class="btn google-btn" type="button" id="googleLoginBtn">
                <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                <span>เข้าสู่ระบบด้วยบัญชี Google</span>
            </button>
            <p class="hint">มาส่งรายงานการลงพื้นที่ <a href="login.php">เข้าระบบรายงานผลที่นี่</a></p>
        </div>
        <?php login_back(); ?>
    </div>
</main>

<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-auth.js"></script>
<script>
(function () {
    const btn = document.getElementById('googleLoginBtn'), label = btn.innerHTML;
    const box = document.getElementById('loginNotice');

    function notice(title, text) {
        box.innerHTML = '<div class="notice"><svg aria-hidden="true"><use href="#i-warn"/></svg><div><strong></strong><span></span></div></div>';
        box.querySelector('strong').textContent = title;
        box.querySelector('span').textContent = text;
    }
    function ready() {
        btn.innerHTML = label;
        btn.disabled = false;
    }
    window.addEventListener('pageshow', e => { if (e.persisted) ready(); });

    if (typeof firebase === 'undefined') {
        notice('ติดต่อ Google ไม่ได้', 'เช็กอินเทอร์เน็ตหรือตัวบล็อกโฆษณา แล้วเปิดหน้านี้ใหม่');
        btn.disabled = true;
        return;
    }

    const firebaseConfig = {
        apiKey: "AIzaSyCIlWHVcNocoyH8kQUSPgJ_1RplZ5ayDIM",
        authDomain: "sci-rmutp-stsu.firebaseapp.com",
        projectId: "sci-rmutp-stsu",
        storageBucket: "sci-rmutp-stsu.firebasestorage.app",
        messagingSenderId: "1086698857092",
        appId: "1:1086698857092:web:db97701000fc821a2c98d1",
        measurementId: "G-1EMBN1F4BE"
    };

    if (!firebase.apps.length) {
        firebase.initializeApp(firebaseConfig);
    }
    const auth = firebase.auth();
    const provider = new firebase.auth.GoogleAuthProvider();

    btn.addEventListener('click', async () => {
        btn.disabled = true;
        btn.innerHTML = '<span class="spin" aria-hidden="true"></span><span>กำลังตรวจสอบ</span>';
        box.textContent = '';

        let user;
        try {
            user = (await auth.signInWithPopup(provider)).user;
        } catch (error) {
            ready();
            // ปิดหน้าต่าง Google เอง ไม่ต้องแจ้งอะไร
            if (['auth/popup-closed-by-user', 'auth/cancelled-popup-request'].includes(error.code)) return;
            if (error.code === 'auth/popup-blocked') return notice('เบราว์เซอร์บล็อกหน้าต่าง Google', 'อนุญาตป๊อปอัปของเว็บนี้ แล้วกดอีกครั้ง');
            return notice('เข้าสู่ระบบกับ Google ไม่สำเร็จ', 'ลองกดอีกครั้ง (' + (error.code || error.message) + ')');
        }

        try {
            // PHP ตรวจ token กับ Google และเช็กสิทธิ์ในฐานข้อมูล
            const response = await fetch('admin_session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ idToken: await user.getIdToken() })
            });
            const data = await response.json();
            if (data.status === 'success') {
                window.location.href = 'admin_dashboard.php';
                return;
            }
            // ไม่มีสิทธิ์ ต้องออกจาก Firebase ด้วย เพื่อให้เลือกบัญชีอื่นได้
            if (data.status === 'unauthorized') await auth.signOut();
            notice(data.status === 'unauthorized' ? 'บัญชีนี้ยังไม่มีสิทธิ์' : 'เข้าสู่ระบบไม่สำเร็จ', data.message);
        } catch (error) {
            console.error(error);
            notice('ระบบของศูนย์ไม่ตอบกลับ', 'รอสักครู่แล้วกดเข้าสู่ระบบอีกครั้ง');
        }
        ready();
    });
})();
</script>
</body>
</html>
