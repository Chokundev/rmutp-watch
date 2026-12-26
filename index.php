<?php
// หน้าแรกต้องเปิดได้เสมอ แม้ฐานข้อมูลมีปัญหา ส่วน 9 คณะจะเหลือเป็นลิงก์แทน
define('DB_OPTIONAL', true);
require_once 'db.php';
require_once 'site_parts.php';

$faculties = load_faculties($pdo);

$signs = [
    ['icon' => 'hit', 'title' => 'มีความรุนแรงหรือละเมิดสิทธิ', 'text' => 'ทั้งทางร่างกาย คำพูด หรือล้ำเส้นเรื่องส่วนตัว', 'ref' => 'นโยบายข้อ 3'],
    ['icon' => 'drink', 'title' => 'มีเหล้า บุหรี่ หรือสารเสพติด', 'text' => 'ห้ามทุกชนิดในกิจกรรมรับน้องและประชุมเชียร์', 'ref' => 'นโยบายข้อ 6'],
    ['icon' => 'clock', 'title' => 'เลิกช้ากว่าหกโมงเย็น', 'text' => 'กิจกรรมต้องจบไม่เกิน 18.00&nbsp;น. และออกจากมหาวิทยาลัยก่อน 19.00&nbsp;น.', 'ref' => 'นโยบายข้อ 10'],
    ['icon' => 'pin', 'title' => 'พาไปจัดนอกมหาวิทยาลัย', 'text' => 'กิจกรรมต้องจัดภายในมหาวิทยาลัยเท่านั้น', 'ref' => 'นโยบายข้อ 9'],
];

$faqs = [
    ['ใครเห็นข้อมูลของฉันบ้าง', 'เฉพาะทีมแอดมินของศูนย์เฝ้าระวัง ทีมใช้ช่องทางที่คุณให้ไว้เพื่อติดต่อกลับเรื่องที่แจ้ง'],
    ['ต้องบอกชื่อไหม', 'ไม่ต้อง ฟอร์มไม่ถามชื่อ ขอแค่ช่องทางติดต่อกลับหนึ่งอย่าง จะเป็นอีเมล เบอร์โทร หรือ LINE ก็ได้'],
    ['ไม่มีรูปหรือหลักฐาน แจ้งได้ไหม', 'ได้ เล่าวัน เวลา สถานที่ และสิ่งที่เห็นก็พอ ถ้ามีรูป แนบได้สูงสุด 10 รูป'],
    ['แจ้งแทนเพื่อนหรือรุ่นน้องได้ไหม', 'ได้ ใส่ช่องทางติดต่อของคุณ แล้วเล่าเท่าที่รู้'],
    ['น้องใหม่ไม่เข้าร่วมกิจกรรมได้ไหม', 'ได้ ประกาศของมหาวิทยาลัยให้น้องเลือกเข้าร่วมหรือไม่เข้าร่วมก็ได้ และรุ่นพี่ต้องบอกวัน เวลา สถานที่ และลักษณะกิจกรรมล่วงหน้าทุกครั้ง'],
    ['ใช้เครื่องของคนอื่นแจ้ง ต้องระวังอะไร', 'ข้อความที่พิมพ์ค้างไว้จะถูกจำอยู่ในเบราว์เซอร์นั้นจนกว่าจะส่งสำเร็จ ถ้าไม่ส่งแล้ว กดล้างแบบฟอร์มก่อนปิดหน้า'],
];

$central_contacts = central_contacts();
?>
<!DOCTYPE html>
<html lang="th">
<?php site_head('ศูนย์เฝ้าระวังกิจกรรมรับน้องใหม่และประชุมเชียร์ RMUTP', 'แจ้งกิจกรรมรับน้องและประชุมเชียร์ที่ไม่เหมาะสมใน มทร.พระนคร ดูแลโดยสภานักศึกษาและองค์การนักศึกษา'); ?>
<body>
<a class="skip" href="#main">ข้ามไปเนื้อหา</a>

<?php site_icons(); ?>

<?php site_header(''); ?>

<main id="main">
    <section class="hero">
        <svg class="scene scene-left" viewBox="0 0 440 560" aria-hidden="true">
            <circle class="pop" cx="236" cy="306" r="196" fill="#e6d8f1"/>
            <use class="pop" style="--i:3" href="#petal" x="34" y="92" width="44" height="66" fill="#e77bc4" transform="rotate(-28 56 125)"/>
            <use class="pop" style="--i:4" href="#petal" x="82" y="58" width="34" height="51" fill="#6fab3a" transform="rotate(18 99 84)"/>
            <use class="pop" style="--i:5" href="#spark" x="380" y="110" width="38" height="38" fill="#ffc145"/>
            <use class="pop" style="--i:7" href="#spark" x="14" y="250" width="26" height="26" fill="#ffc145"/>
            <circle class="pop" style="--i:6" cx="24" cy="412" r="15" fill="#e77bc4"/>
            <circle class="pop" style="--i:8" cx="408" cy="222" r="10" fill="#6fab3a"/>
            <use class="pop" style="--i:9" href="#megaphone" x="0" y="438" width="112" height="94"/>
            <image class="rise" href="images/brand/mascot.webp" x="96" y="36" width="288" height="514"/>
            <use class="pop" style="--i:10" href="#heart" x="366" y="442" width="58" height="56" fill="#e77bc4"/>
        </svg>

        <div class="hero-text">
            <div class="hero-org">
                <img src="images/brand/mark.svg" alt="" width="96" height="96">
                <img src="images/brand/sc-logo.webp" alt="RMUTP Student Council &amp; Organization" width="96" height="96">
            </div>
            <p class="hero-owner"><strong>สภานักศึกษาและองค์การนักศึกษา</strong> <span class="keep">มหาวิทยาลัยเทคโนโลยีราชมงคลพระนคร</span></p>
            <h1>ศูนย์เฝ้าระวัง</h1>
            <p class="hero-event">กิจกรรมรับน้องใหม่และประชุมเชียร์ มทร.พระนคร</p>
            <p class="hero-line"><span class="keep">เจอกิจกรรมที่ไม่โอเค เล่าให้พี่ฟังได้</span> <span class="keep">เราคอยดูแลให้ทุกคนปลอดภัย</span></p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="complaint_form.php"><svg aria-hidden="true"><use href="#i-chat"/></svg>แจ้งเหตุ</a>
                <a class="btn btn-soft" href="#contact"><svg aria-hidden="true"><use href="#i-phone"/></svg>โทรหาศูนย์</a>
            </div>
        </div>

        <svg class="scene scene-right" viewBox="0 0 420 560" aria-hidden="true">
            <circle class="pop" style="--i:1" cx="136" cy="196" r="92" fill="#f6f1fa"/>
            <circle class="pop" style="--i:2" cx="292" cy="388" r="112" fill="#f6f1fa"/>
            <g class="pop" style="--i:3"><g transform="rotate(7 250 190)">
                <rect x="186" y="70" width="140" height="244" rx="28" fill="#2e1440"/>
                <rect x="196" y="80" width="120" height="224" rx="19" fill="#fff"/>
                <path fill="#e6d8f1" d="M224 104h58c9 0 16 7 16 16v18c0 9-7 16-16 16h-48l-14 11c-2 2-5 0-5-3v-43c0-8 3-15 9-15Z"/>
                <path stroke="#652d92" stroke-width="7" stroke-linecap="round" d="M230 122h50M230 137h30"/>
                <path fill="#652d92" d="M232 184h48c9 0 16 7 16 16v44c0 3-3 5-5 3l-13-10h-46c-9 0-16-7-16-16v-21c0-9 7-16 16-16Z"/>
                <use href="#heart" x="241" y="195" width="30" height="29" fill="#fff"/>
                <rect x="214" y="268" width="84" height="20" rx="10" fill="#ffc145"/>
            </g></g>
            <use class="pop" style="--i:5" href="#shield" x="66" y="132" width="122" height="134" fill="#6fab3a"/>
            <use class="pop" style="--i:6" href="#drum" x="216" y="334" width="150" height="138"/>
            <use class="pop" style="--i:7" href="#lock" x="98" y="326" width="80" height="95"/>
            <use class="pop" style="--i:8" href="#whistle" x="76" y="462" width="104" height="76"/>
            <use class="pop" style="--i:9" href="#spark" x="122" y="56" width="42" height="42" fill="#ffc145"/>
            <use class="pop" style="--i:10" href="#spark" x="366" y="288" width="30" height="30" fill="#e77bc4"/>
            <use class="pop" style="--i:11" href="#petal" x="366" y="116" width="38" height="57" fill="#e77bc4" transform="rotate(34 385 144)"/>
            <circle class="pop" style="--i:12" cx="40" cy="300" r="14" fill="#ffc145"/>
            <circle class="pop" style="--i:13" cx="226" cy="506" r="12" fill="#652d92"/>
            <use class="pop" style="--i:14" href="#petal" x="356" y="478" width="34" height="51" fill="#6fab3a" transform="rotate(62 373 503)"/>
        </svg>
    </section>

    <section class="section wrap" id="signs">
        <div class="section-head">
            <h2>แบบนี้ไม่ใช่แค่ประเพณี แจ้งได้เลย</h2>
            <p>มหาวิทยาลัยมีเกณฑ์จัดกิจกรรมปีการศึกษา 2569 ชัดเจน ถ้าเจอข้อไหนข้างล่างนี้ บอกเราได้ แม้ยังไม่แน่ใจก็เล่ามาก่อน</p>
        </div>
        <div class="signs">
            <article class="sign sign-lead">
                <svg viewBox="0 0 220 180" aria-hidden="true">
                    <circle cx="110" cy="96" r="80" fill="#4b1d70"/>
                    <g transform="translate(4 48) scale(0.95)"><path fill="#e77bc4" d="M34 62h18l7 26c1.500 5-2 9-7 9h-5c-4 0-7-2-8-6Z"/><path fill="#ffc145" d="M30 28 88 5c5-2 9 1 9 6v66c0 5-4 8-9 6L30 62Z"/><rect x="6" y="26" width="34" height="38" rx="14" fill="#e77bc4"/></g>
                    <path fill="#fff" d="M158 44h28c13 0 22 9 22 22v22c0 13-9 22-22 22h-8l-17 15c-3 2-6 1-6-3v-12c-11-2-19-10-19-22V66c0-13 9-22 22-22Z"/>
                    <path stroke="#652d92" stroke-width="8" stroke-linecap="round" d="m160 66 24 24M184 66l-24 24"/>
                </svg>
                <h3>ถูกบังคับหรือกดดันให้เข้าร่วม</h3>
                <p>การเข้าร่วมต้องมาจากความสมัครใจ ไม่ว่าก่อนหรือหลังกิจกรรม</p>
                <small>นโยบายข้อ 1</small>
            </article>
            <?php foreach ($signs as $s): ?>
            <article class="sign">
                <svg viewBox="0 0 76 76" aria-hidden="true">
                    <?php if ($s['icon'] === 'hit'): ?>
                    <path fill="#e77bc4" d="m38 2 8 16 17-7-4 18 15 9-15 9 4 18-17-7-8 16-8-16-17 7 4-18-15-9 15-9-4-18 17 7Z"/><path stroke="#2e1440" stroke-width="7" stroke-linecap="round" d="M38 26v14"/><circle cx="38" cy="51" r="4.500" fill="#2e1440"/>
                    <?php elseif ($s['icon'] === 'drink'): ?>
                    <path fill="#ffc145" d="M12 18h40v44c0 6-4 10-10 10H22c-6 0-10-4-10-10Z"/><path fill="none" stroke="#ffc145" stroke-width="7" d="M52 30h6c5 0 8 3 8 8v8c0 5-3 8-8 8h-6"/><path fill="#fff" d="M8 20c0-7 6-11 12-9 3-7 15-8 19-1 8-3 17 2 17 10 0 5-4 8-8 8H15c-4 0-7-3-7-8Z"/><path stroke="#652d92" stroke-width="7" stroke-linecap="round" d="M8 68 66 8"/>
                    <?php elseif ($s['icon'] === 'clock'): ?>
                    <circle cx="38" cy="38" r="36" fill="#652d92"/><circle cx="38" cy="38" r="26" fill="#fff"/><path stroke="#2e1440" stroke-width="6" stroke-linecap="round" d="M38 20v36"/><circle cx="38" cy="38" r="5" fill="#e77bc4"/>
                    <?php else: ?>
                    <ellipse cx="38" cy="68" rx="22" ry="6" fill="#e6d8f1"/><path fill="#6fab3a" d="M38 2c15 0 26 11 26 25 0 17-17 29-23 38-1.500 2-4.500 2-6 0C29 56 12 44 12 27 12 13 23 2 38 2Z"/><circle cx="38" cy="27" r="11" fill="#fff"/>
                    <?php endif; ?>
                </svg>
                <h3><?php echo $s['title']; ?></h3>
                <p><?php echo $s['text']; ?></p>
                <small><?php echo $s['ref']; ?></small>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="signs-note">สรุปจากประกาศของมหาวิทยาลัย อ่านเกณฑ์ครบทุกข้อได้ใน <a href="announce.php">ประกาศฉบับเต็ม</a></p>
    </section>

    <section class="section wrap" id="steps">
        <div class="section-head"><h2>แจ้งแล้วเกิดอะไรขึ้น</h2></div>
        <ol class="steps">
            <li><h3>เล่าให้เราฟัง</h3><p>เลือกคณะ เล่าสิ่งที่เจอ และใส่ช่องทางติดต่อกลับ มีรูปก็แนบมาได้</p></li>
            <li><h3>ทีมศูนย์ตรวจสอบ</h3><p>สภานักศึกษาและองค์การนักศึกษาดูรายละเอียด แล้วตรวจสอบเรื่องที่แจ้ง</p></li>
            <li><h3>ติดต่อกลับหาคุณ</h3><p>เราติดต่อผ่านช่องทางที่คุณเลือกให้ไว้ ถ้าต้องการข้อมูลเพิ่มหรือมีความคืบหน้า</p></li>
        </ol>
    </section>

    <section class="section wrap" id="faculties">
        <div class="section-head">
            <h2>ศูนย์ประสานงาน 9 คณะ</h2>
            <p>ทุกคณะมีรองคณบดีและนายกสโมสรคอยดูแล เลือกคณะของคุณเพื่อดูชื่อและเบอร์โทร หรือ<a href="faculties_info.php">ดูทุกคณะพร้อมกัน</a></p>
        </div>
        <?php if ($faculties): ?>
        <ul class="facs">
            <?php foreach ($faculties as $f): ?>
            <li>
                <a class="fac" href="faculties_info.php#faculty-<?php echo (int) $f['id']; ?>" data-dialog="fac-<?php echo (int) $f['id']; ?>">
                    <?php faculty_logo($f['logo_image']); ?>
                    <span class="fac-name"><strong><?php echo h($f['name']); ?></strong><?php echo h($f['campus']); ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php foreach ($faculties as $f): $building = faculty_image($f['building_image']); ?>
        <dialog class="sheet" id="fac-<?php echo (int) $f['id']; ?>" aria-labelledby="fac-h-<?php echo (int) $f['id']; ?>">
            <form method="dialog"><button class="sheet-close" aria-label="ปิด"><svg aria-hidden="true"><use href="#i-close"/></svg></button></form>
            <?php if ($building): ?><img class="sheet-pic" src="<?php echo h($building); ?>" alt="" loading="lazy"><?php endif; ?>
            <div class="sheet-body">
                <h3 id="fac-h-<?php echo (int) $f['id']; ?>"><?php echo h($f['name']); ?></h3>
                <p><?php echo h($f['campus']); ?></p>
                <?php faculty_calls($f['contacts'], '#contact'); ?>
            </div>
        </dialog>
        <?php endforeach; ?>
        <?php else: ?>
        <a class="btn btn-soft" href="faculties_info.php">ดูรายชื่อผู้ประสานงาน 9 คณะ</a>
        <?php endif; ?>
    </section>

    <section class="rules" id="announce">
        <div class="wrap rules-in">
            <div class="rules-text">
                <h2><span class="keep">ประกาศมาตรการรับน้อง</span> <span class="keep">ปีการศึกษา 2569</span></h2>
                <dl class="rules-list">
                    <div><dt>วันที่จัดได้</dt><dd>15 ถึง 19 มิ.ย.</dd></div>
                    <div><dt>เวลาเลิก</dt><dd>ไม่เกิน 18.00&nbsp;น.</dd></div>
                    <div><dt>สถานที่</dt><dd>ในมหาวิทยาลัย</dd></div>
                    <div><dt>การเข้าร่วม</dt><dd>สมัครใจทุกคน</dd></div>
                </dl>
                <div class="rules-actions">
                    <a class="btn btn-ink" href="announce.php">อ่านประกาศ</a>
                    <a class="btn btn-paper" href="announcement.pdf" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="#i-doc"/></svg>เปิดไฟล์ PDF</a>
                </div>
            </div>
            <a class="rules-pic" href="announce.php" tabindex="-1" aria-hidden="true"><img src="images/brand/announce-1.webp" alt="" loading="lazy"></a>
        </div>
    </section>

    <section class="safe" id="safe">
        <div class="wrap safe-in">
            <div class="safe-pic">
                <?php if ($pic = mascot('listen')): ?>
                <img src="<?php echo $pic; ?>" alt="มาสคอตของสภานักศึกษาและองค์การนักศึกษา ตั้งใจฟัง" loading="lazy">
                <?php else: ?>
                <svg viewBox="0 0 400 400" aria-hidden="true">
                    <use href="#shield" x="70" y="50" width="260" height="286" fill="#6fab3a"/>
                    <use href="#lock" x="246" y="222" width="126" height="150"/>
                    <use href="#heart" x="24" y="254" width="92" height="88" fill="#e77bc4"/>
                    <use href="#spark" x="330" y="50" width="48" height="48" fill="#ffc145"/>
                    <use href="#spark" x="30" y="90" width="34" height="34" fill="#652d92"/>
                </svg>
                <?php endif; ?>
            </div>
            <div class="safe-text">
                <h2>เล่าได้อย่างสบายใจ</h2>
                <ul class="safe-list">
                    <li><svg aria-hidden="true"><use href="#i-check"/></svg><div><strong>เห็นเฉพาะทีมแอดมินของศูนย์</strong>ช่องทางติดต่อและเรื่องที่คุณเล่า ไม่แสดงบนหน้าเว็บสาธารณะ</div></li>
                    <li><svg aria-hidden="true"><use href="#i-check"/></svg><div><strong>ไม่ต้องบอกชื่อ</strong>ใช้แค่ช่องทางติดต่อกลับหนึ่งอย่าง</div></li>
                    <li><svg aria-hidden="true"><use href="#i-check"/></svg><div><strong>ไม่ต้องมีหลักฐานก็เล่าได้</strong>รูปภาพช่วยให้ตรวจสอบง่ายขึ้น แต่ไม่บังคับ</div></li>
                </ul>
                <div><a class="btn btn-primary" href="complaint_form.php"><svg aria-hidden="true"><use href="#i-chat"/></svg>แจ้งเหตุ</a></div>
            </div>
        </div>
    </section>

    <section class="section wrap faq" id="faq">
        <h2>คำถามที่พบบ่อย</h2>
        <div>
            <?php foreach ($faqs as $f): ?>
            <details><summary><?php echo $f[0]; ?></summary><p><?php echo $f[1]; ?></p></details>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="section wrap" id="contact">
        <div class="section-head">
            <h2>อยากคุยกับคน โทรได้เลย</h2>
            <p>สำนักงานสภานักศึกษาและองค์การนักศึกษา ชั้น 4 อาคารกองพัฒนานักศึกษา มทร.พระนคร ศูนย์เทเวศร์</p>
        </div>
        <ul class="people">
            <?php foreach ($central_contacts as $c): ?>
            <li>
                <div class="person-pic"><img src="images/people/<?php echo $c['photo']; ?>.webp" alt="<?php echo $c['name']; ?>" width="720" height="800" loading="lazy"></div>
                <strong><?php echo $c['name']; ?></strong>
                <span><?php echo $c['pos']; ?></span>
                <a class="btn btn-primary btn-small" href="tel:<?php echo $c['tel']; ?>" aria-label="โทรหา <?php echo $c['name']; ?> <?php echo $c['tel_display']; ?>"><svg aria-hidden="true"><use href="#i-phone"/></svg><?php echo $c['tel_display']; ?></a>
            </li>
            <?php endforeach; ?>
        </ul>
        <p class="urgent">ถ้ามีคนบาดเจ็บหรืออยู่ในอันตรายตอนนี้ โทร <a href="tel:1669">1669</a> (การแพทย์ฉุกเฉิน) หรือ <a href="tel:191">191</a> (ตำรวจ) ก่อน แล้วค่อยแจ้งเรา</p>
    </section>
</main>

<?php site_footer(); ?>
</body>
</html>
