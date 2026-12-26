// จอมอนิเตอร์: ดึงข้อมูลสด วาดช่องคณะและรายการ เตือนเมื่อมีเรื่องใหม่ และบอกเมื่อข้อมูลหยุดอัปเดต
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var body = document.body, every = Number(body.dataset.every);
    var DAY = 86400, ALARM_MS = 20000;
    var ICONS = { complaint: 'i-chat', abnormal: 'i-warn', normal: 'i-tick' };

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }
    function icon(name) {
        var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg'), use = document.createElementNS(ns, 'use');
        svg.setAttribute('aria-hidden', 'true');
        use.setAttribute('href', '#' + name);
        svg.append(use);
        return svg;
    }
    function img(src, cls) {
        var i = new Image();
        i.alt = '';
        i.onerror = function () { i.remove(); };
        i.className = cls || '';
        i.src = src;
        return i;
    }
    function ago(s) {
        if (s < 60) return 'เมื่อสักครู่';
        if (s < 3600) return Math.floor(s / 60) + ' นาทีที่แล้ว';
        return Math.floor(s / 3600) + ' ชม. ที่แล้ว';
    }
    function pad(n) { return String(n).padStart(2, '0'); }

    // ---------- วาด ----------
    var arriving = {}, drawn = {};
    // วาดใหม่เฉพาะเมื่อสิ่งที่เห็นเปลี่ยน รูปจะไม่กะพริบ และตำแหน่งที่เลื่อนหรือเลือกไว้ไม่หาย
    function draw(id, items, make) {
        var box = $(id), sign = JSON.stringify(items);
        if (!box || drawn[id] === sign) return;
        drawn[id] = sign;
        var focus = box.contains(document.activeElement) && document.activeElement.dataset.key;
        box.replaceChildren.apply(box, items.length ? items.map(make) : [el('p', 'mon-none', box.dataset.empty)]);
        if (focus) {
            var again = box.querySelector('[data-key="' + focus + '"]');
            if (again) again.focus({ preventScroll: true });
        }
    }

    function tileView(f) {
        var c = f.complaint_age !== null && f.complaint_age < DAY, a = f.abnormal_age !== null && f.abnormal_age < DAY;
        return {
            name: f.name, campus: f.campus, logo: f.logo, photo: f.photo, nums: [['complaint', f.complaint], ['abnormal', f.abnormal], ['normal', f.normal]],
            hot: c ? 'complaint' : a ? 'abnormal' : '',
            news: c ? 'ร้องเรียน ' + ago(f.complaint_age) : a ? 'ไม่ปกติ ' + ago(f.abnormal_age) : '',
            arriving: !!arriving['f' + f.name]
        };
    }
    var LABEL = { complaint: 'ร้องเรียน', abnormal: 'ไม่ปกติ', normal: 'ปกติ' };
    function makeTile(t) {
        var box = el('article', 'tile' + (t.hot ? ' is-hot is-' + t.hot : '') + (t.arriving ? ' is-arriving' : ''));
        var top = el('div', 'tile-top'), logo = el('div', 'tile-logo'), names = el('div'), nums = el('div', 'tile-nums');
        logo.append(t.logo ? img(t.logo) : icon('i-building'));
        names.append(el('h3', '', t.name), el('p', t.news ? 'tile-new' : 'tile-sub', t.news || t.campus));
        top.append(logo, names);
        t.nums.forEach(function (n) {
            var s = el('span', 'num is-' + n[0] + (n[1] ? '' : ' is-zero'));
            s.append(icon(ICONS[n[0]]), String(n[1]), el('span', 'sr', LABEL[n[0]]));
            nums.append(s);
        });
        box.append(top, nums);
        if (t.photo && $('tiles').classList.contains('tiles-photo')) box.append(img(t.photo, 'tile-photo'));
        return box;
    }

    function itemView(i) {
        return { key: i.status[0] + i.id, status: i.status, faculty: i.faculty, text: i.text, photos: i.photos, hot: i.age < DAY,
            age: i.age < DAY ? ago(i.age) : i.when, detail: i.detail, arriving: !!arriving[i.status[0] + i.id] };
    }
    function makeItem(i) {
        var box = el(i.detail ? 'button' : 'article', 'item is-' + i.status + (i.hot ? ' is-hot' : '') + (i.arriving ? ' is-arriving' : ''));
        var main = el('div'), head = el('div', 'item-head');
        box.dataset.key = i.key;
        if (i.detail) {
            box.type = 'button';
            box.dataset.detail = JSON.stringify(i.detail);
        }
        head.append(el('b', '', i.faculty), el('span', 'item-age', i.age));
        main.append(head, el('p', 'item-text', i.text));
        if (i.photos) {
            var p = el('p', 'item-pics');
            p.append(icon('i-image'), 'มีรูป ' + i.photos + ' รูป');
            main.append(p);
        }
        box.append(icon(ICONS[i.status]), el('span', 'sr', LABEL[i.status]), main);
        return box;
    }

    function render(d) {
        document.querySelectorAll('[data-stat]').forEach(function (s) { s.textContent = d.stats[s.dataset.stat]; });
        draw('tiles', d.faculties.map(tileView), makeTile);
        draw('complaints', d.complaints.map(itemView), makeItem);
        draw('reports', d.reports.map(itemView), makeItem);
        var feed = d.complaints.concat(d.reports).sort(function (a, b) { return a.age - b.age; }).slice(0, 12);
        draw('feed', feed.map(itemView), makeItem);
    }

    // ---------- เตือนเมื่อมีเรื่องใหม่ ----------
    var seen = null, alarmTimer;
    function check(d) {
        var list = d.complaints.concat(d.reports.filter(function (r) { return r.status === 'abnormal'; }));
        // จำเลขล่าสุดของทั้งตาราง ไม่ใช่เฉพาะที่ไม่ปกติ ลบรายงานแล้วเรื่องเก่าโผล่กลับมาจะไม่เตือนซ้ำ
        var newest = function (rows, from) { return rows.reduce(function (m, i) { return Math.max(m, i.id); }, from); };
        var fresh = seen ? list.filter(function (i) { return i.id > seen[i.status]; }) : [];
        seen = seen || { complaint: 0, abnormal: 0 };
        seen.complaint = newest(d.complaints, seen.complaint);
        seen.abnormal = newest(d.reports, seen.abnormal);
        if (!fresh.length) return;

        fresh.forEach(function (i) {
            [i.status[0] + i.id, 'f' + i.faculty].forEach(function (k) {
                arriving[k] = true;
                setTimeout(function () { delete arriving[k]; }, ALARM_MS);
            });
        });
        var first = fresh[0], bar = $('alarm'), more = fresh.length - 1;
        bar.className = 'alarm is-' + first.status;
        bar.querySelector('use').setAttribute('href', '#' + ICONS[first.status]);
        bar.querySelector('b').textContent = (first.status === 'complaint' ? 'เรื่องร้องเรียนใหม่ ' : 'รายงานไม่ปกติ ') + first.faculty;
        bar.querySelector('span span').textContent = more ? 'และอีก ' + more + ' เรื่องที่เข้ามาพร้อมกัน' : 'เข้ามาเมื่อสักครู่';
        bar.hidden = false;
        clearTimeout(alarmTimer);
        alarmTimer = setTimeout(function () { bar.hidden = true; }, ALARM_MS);
        chime(first.status);
    }
    $('alarm').addEventListener('click', function () { this.hidden = true; });

    // ---------- เสียง: เบราว์เซอร์ยอมให้มีเสียงหลังมีคนกดก่อนหนึ่งครั้ง ----------
    var audio, soundOn = false, soundBtn = $('soundBtn');
    function chime(status) {
        if (!soundOn || !audio) return;
        var notes = status === 'complaint' ? [880, 1175, 880, 1175, 880, 1175] : [660, 880, 660, 880];
        notes.forEach(function (hz, n) {
            var t = audio.currentTime + n * 0.28, o = audio.createOscillator(), g = audio.createGain();
            o.type = 'triangle';
            o.frequency.value = hz;
            g.gain.setValueAtTime(0.0001, t);
            g.gain.exponentialRampToValueAtTime(0.6, t + 0.02);
            g.gain.exponentialRampToValueAtTime(0.0001, t + 0.26);
            o.connect(g).connect(audio.destination);
            o.start(t);
            o.stop(t + 0.28);
        });
    }
    soundBtn.addEventListener('click', function () {
        soundOn = !soundOn;
        if (soundOn) {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            audio.resume();
            chime('abnormal');
        }
        soundBtn.setAttribute('aria-pressed', String(soundOn));
        soundBtn.textContent = soundOn ? 'เสียงเตือนเปิดอยู่' : 'เปิดเสียงเตือน';
    });

    // ---------- เต็มจอ และกันจอดับ ----------
    var full = $('fullBtn');
    if (document.documentElement.requestFullscreen) {
        full.hidden = false;
        full.addEventListener('click', function () {
            if (document.fullscreenElement) document.exitFullscreen();
            else document.documentElement.requestFullscreen();
        });
        document.addEventListener('fullscreenchange', function () { full.textContent = document.fullscreenElement ? 'ย่อจอ' : 'เต็มจอ'; });
    }
    function stayAwake() {
        if (navigator.wakeLock && document.visibilityState === 'visible') navigator.wakeLock.request('screen').catch(function () {});
    }
    document.addEventListener('visibilitychange', stayAwake);
    stayAwake();

    // ---------- ดึงข้อมูล ----------
    var fails = 0, lastOk = '', lost;
    function clockText(d) { return pad(d.getHours()) + '.' + pad(d.getMinutes()) + '.' + pad(d.getSeconds()); }
    function setLost(text, link) {
        body.classList.toggle('is-offline', !!text);
        if (lost) lost.remove();
        lost = null;
        if (!text) return;
        lost = el('p', 'lost', text);
        lost.setAttribute('role', 'alert');
        if (link) {
            var a = el('a', '', ' เข้าสู่ระบบอีกครั้ง');
            a.href = 'admin_login.php';
            lost.append(a);
        }
        body.append(lost);
    }
    async function load() {
        var stop = new AbortController(), timer = setTimeout(function () { stop.abort(); }, 10000);
        try {
            var res = await fetch(body.dataset.api, { cache: 'no-store', signal: stop.signal });
            if (res.redirected) {
                setLost('หมดเวลาเข้าสู่ระบบ จอนี้หยุดอัปเดตแล้ว', true);
                return; // ต้องเข้าสู่ระบบใหม่ ดึงต่อก็ไม่ได้ข้อมูล
            }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            var d = await res.json();
            check(d);
            render(d);
            fails = 0;
            lastOk = clockText(new Date());
            $('net').textContent = 'อัปเดตล่าสุด ' + lastOk + ' น.';
            if (lost) setLost('');
        } catch (e) {
            fails++;
            if (fails === 2) setLost('ขาดการเชื่อมต่อ ' + (lastOk ? 'ข้อมูลบนจอหยุดที่เวลา ' + lastOk + ' น. ' : '') + 'กำลังลองใหม่');
        } finally {
            clearTimeout(timer);
        }
        setTimeout(load, every);
    }

    function tick() {
        var now = new Date();
        $('clock').textContent = pad(now.getHours()) + ':' + pad(now.getMinutes());
        $('date').textContent = now.toLocaleDateString('th-TH', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
    }
    tick();
    setInterval(tick, 1000);
    load();
})();
