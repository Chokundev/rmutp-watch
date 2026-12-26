// ฟอร์มแจ้งเหตุและฟอร์มรายงานลงพื้นที่ใช้ไฟล์นี้ร่วมกัน
// <form data-draft="คีย์"> เก็บร่างใน localStorage, <div id="sentPage" data-draft="คีย์"> คือหน้ายืนยันหลังส่ง
(function () {
    var MAX = 10;
    var store = {
        get: function (s, k) { try { return s.getItem(k); } catch (e) { return null; } },
        set: function (s, k, v) { try { s.setItem(k, v); } catch (e) { /* โหมดส่วนตัวบางรุ่นเขียนไม่ได้ */ } },
        del: function (s, k) { try { s.removeItem(k); } catch (e) { /* เช่นเดียวกัน */ } }
    };
    var sent = document.getElementById('sentPage');
    var form = document.querySelector('form[data-draft]');
    if (!sent && !form) return;
    var KEY = (sent || form).dataset.draft, SENDING = KEY + '_sending';

    // หน้ายืนยัน: ล้างร่างเฉพาะเมื่อเพิ่งส่งจากแท็บนี้จริง
    if (sent) {
        if (store.get(sessionStorage, SENDING)) store.del(localStorage, KEY);
        store.del(sessionStorage, SENDING);
        sent.querySelector('h1').focus({ preventScroll: true });
        return;
    }

    var fields = Array.prototype.filter.call(form.elements, function (f) { return f.name && f.type !== 'file'; });
    var input = document.getElementById('evidence_images');
    var photoField = document.getElementById('photoField');
    var photoError = photoField.querySelector('.field-error span');
    var chosen = document.getElementById('file-chosen-text');
    var shots = document.getElementById('shots');
    var drop = document.getElementById('drop');
    var button = form.querySelector('[type=submit]');
    var notice = document.getElementById('notice');
    var maxFile = Number(form.dataset.maxFile) || Infinity;
    var maxTotal = Number(form.dataset.maxTotal) || Infinity;
    var files = [];

    function value(f) {
        if (f.type !== 'radio') return f.value.trim();
        var on = form.querySelector('[name="' + f.name + '"]:checked');
        return on ? on.value : '';
    }

    form.noValidate = true;
    store.del(sessionStorage, SENDING);
    if (notice) notice.focus();

    // ร่างข้อความในเบราว์เซอร์ ใช้คีย์เดิมเพื่อให้ร่างที่ค้างอยู่ยังใช้ได้
    try {
        var saved = JSON.parse(store.get(localStorage, KEY)) || {};
        fields.filter(function (f) { return !value(f) && saved[f.name]; }).forEach(function (f) {
            if (f.type === 'radio') f.checked = f.value === saved[f.name];
            else f.value = saved[f.name];
        });
    } catch (e) { /* ร่างเสีย ใช้ฟอร์มว่าง */ }

    // มือถือ: เลือกคณะจากแผ่นที่มีโลโก้ ค่าจริงยังอยู่ใน select เดิม
    var select = form.querySelector('[data-pick]'), picker = document.getElementById('pickBox');
    var pick = document.createElement('button');
    pick.type = 'button';
    pick.className = 'input pick';
    pick.setAttribute('aria-haspopup', 'dialog');
    select.classList.add('has-pick');
    select.after(pick);
    function showPick() {
        var on = null;
        picker.querySelectorAll('[data-value]').forEach(function (b) {
            var same = b.dataset.value === select.value;
            b.setAttribute('aria-pressed', String(same));
            if (same) on = b;
        });
        pick.textContent = '';
        if (on) pick.append(on.querySelector('.fac-logo').cloneNode(true));
        var text = document.createElement('span');
        text.textContent = on ? on.querySelector('strong').textContent : 'เลือกคณะ';
        pick.append(text);
        pick.setAttribute('aria-label', select.labels[0].textContent + ' ' + text.textContent);
    }
    pick.addEventListener('click', function () { picker.showModal(); });
    select.addEventListener('focus', function () { if (pick.offsetParent) pick.focus(); });
    select.addEventListener('change', showPick);
    picker.addEventListener('click', function (e) {
        var b = e.target.closest('[data-value]');
        if (!b) return;
        select.value = b.dataset.value;
        ['input', 'change'].forEach(function (n) { select.dispatchEvent(new Event(n, { bubbles: true })); });
        picker.close();
    });
    showPick();

    // ติ๊กส่วนที่กรอกครบแล้วบนแถบความคืบหน้า
    function showParts() {
        document.querySelectorAll('.parts a').forEach(function (a) {
            var part = document.querySelector(a.hash);
            var need = fields.filter(function (f) { return part.contains(f); });
            var done = need.length ? need.every(function (f) { return value(f) !== ''; }) : files.length > 0;
            a.classList.toggle('is-done', done);
            a.querySelector('.sr').textContent = done ? ' กรอกแล้ว' : '';
        });
    }
    form.addEventListener('input', showParts);
    form.addEventListener('change', showParts);

    function saveDraft() {
        var data = {};
        fields.forEach(function (f) { data[f.name] = f.type === 'radio' ? value(f) : f.value; });
        store.set(localStorage, KEY, JSON.stringify(data));
    }
    form.addEventListener('input', saveDraft);
    form.addEventListener('change', saveDraft);

    function check(f) {
        var ok = value(f) !== '';
        f.closest('.field').classList.toggle('is-wrong', !ok);
        if (f.type !== 'radio') f.setAttribute('aria-invalid', String(!ok));
        return ok;
    }
    fields.forEach(function (f) {
        f.addEventListener('input', function () { if (f.closest('.is-wrong')) check(f); });
    });

    function icon(name) {
        var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        var use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        use.setAttribute('href', '#' + name);
        svg.setAttribute('aria-hidden', 'true');
        svg.appendChild(use);
        return svg;
    }
    function mb(bytes) { return Math.floor(bytes / 1048576 * 10) / 10 + ' MB'; }

    function photoProblem() {
        var total = files.reduce(function (sum, f) { return sum + f.size; }, 0);
        if (files.length > MAX) return 'แนบได้ไม่เกิน ' + MAX + ' รูป ตอนนี้มี ' + files.length + ' รูป';
        if (files.some(function (f) { return f.size > maxFile; })) return 'รูปที่มีกรอบแดงใหญ่เกิน ' + mb(maxFile) + ' เอาออกก่อนส่ง';
        // เผื่อที่ให้ข้อความในฟอร์ม
        if (total > maxTotal - 65536) return 'รูปรวมกันใหญ่เกิน ' + mb(maxTotal) + ' เอาออกบางรูปก่อนส่ง';
        return '';
    }

    function showPhotos() {
        shots.querySelectorAll('img').forEach(function (img) { URL.revokeObjectURL(img.src); });
        shots.textContent = '';
        files.forEach(function (file, i) {
            var li = document.createElement('li'), name = document.createElement('span');
            var remove = document.createElement('button'), img = new Image();
            li.className = 'shot' + (file.size > maxFile ? ' is-big' : '');
            name.textContent = file.name;
            // HEIC เปิดดูไม่ได้ในบางเบราว์เซอร์ จึงมีไอคอนกับชื่อไฟล์รองไว้ข้างหลัง
            img.alt = '';
            img.onerror = function () { img.remove(); };
            img.src = URL.createObjectURL(file);
            remove.type = 'button';
            remove.setAttribute('aria-label', 'เอารูป ' + file.name + ' ออก');
            remove.appendChild(icon('i-close'));
            remove.addEventListener('click', function () {
                files.splice(i, 1);
                sync();
                (shots.querySelectorAll('button')[Math.min(i, files.length - 1)] || input).focus();
            });
            li.append(icon('i-image'), name, img, remove);
            shots.appendChild(li);
        });
        chosen.textContent = files.length ? 'เลือกแล้ว ' + files.length + ' จาก ' + MAX + ' รูป' : 'แนบได้สูงสุด ' + MAX + ' รูป';
        document.getElementById('dropTitle').textContent = files.length ? 'เพิ่มรูปอีก' : 'เลือกรูปหรือถ่ายรูป';
        var problem = photoProblem();
        photoError.textContent = problem;
        photoField.classList.toggle('is-wrong', !!problem);
        showParts();
    }

    // ใส่รายการรูปที่เหลือกลับเข้า input เพื่อให้ฟอร์มส่งแบบปกติ
    function sync() {
        var dt = new DataTransfer();
        files.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
        showPhotos();
    }
    function add(list) {
        Array.prototype.forEach.call(list, function (f) {
            var dup = files.some(function (g) { return g.name === f.name && g.size === f.size && g.lastModified === f.lastModified; });
            if (!dup) files.push(f);
        });
        sync();
    }
    input.addEventListener('change', function () { add(Array.prototype.slice.call(input.files)); });
    ['dragenter', 'dragover'].forEach(function (n) { drop.addEventListener(n, function () { drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function () { drop.classList.remove('is-over'); }); });

    var label = button.innerHTML;
    form.addEventListener('submit', function (e) {
        // ตรวจตามลำดับที่เห็นบนหน้า
        var wrong = fields.filter(function (f) { return !check(f); });
        if (wrong.length || photoProblem()) {
            e.preventDefault();
            (wrong[0] === select && pick.offsetParent ? pick : wrong[0] || input).focus();
            return;
        }
        if (button.disabled) { e.preventDefault(); return; }
        store.set(sessionStorage, SENDING, '1');
        button.disabled = true;
        button.innerHTML = '<span class="spin" aria-hidden="true"></span><span>กำลังส่ง</span>';
    });
    // กดย้อนกลับมาหน้านี้ ปุ่มต้องกดได้อีกครั้ง
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        button.disabled = false;
        button.innerHTML = label;
    });

    document.getElementById('clearBtn').addEventListener('click', function () {
        fields.forEach(function (f) {
            if (f.type === 'radio') f.checked = false;
            else f.value = '';
            f.closest('.field').classList.remove('is-wrong');
            f.removeAttribute('aria-invalid');
        });
        files = [];
        sync();
        showPick();
        store.del(localStorage, KEY);
        if (notice) notice.remove();
    });
    showParts();
})();
