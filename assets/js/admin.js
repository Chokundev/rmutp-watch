// หลังบ้าน: ตารางค้นหาและเรียงได้, กล่องเพิ่มและแก้ไข, กล่องยืนยันลบ, กล่องรายละเอียด
(function () {
    var $ = function (s, el) { return (el || document).querySelector(s); };
    var $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };

    // เอา ?status= ออก ไม่ให้ข้อความเดิมโผล่ซ้ำตอนรีเฟรช
    var url = new URL(location.href);
    if (url.searchParams.has('status')) {
        url.searchParams.delete('status');
        history.replaceState(null, '', url);
    }

    // จอเล็กเมนูเลื่อนแนวนอน เลื่อนให้เห็นหน้าปัจจุบัน
    var here = $('.admin-top [aria-current]'), nav = here && here.closest('nav');
    if (nav) nav.scrollLeft = here.offsetLeft - nav.offsetLeft - 20;

    // ---------- ตาราง ----------
    function setupTable(box) {
        var step = Number(box.dataset.table) || 20, limit = step;
        var body = $('tbody', box), rows = $$('tr', body);
        var search = $('input[type=search]', box), filters = $$('[data-filter]', box);
        var count = $('.list-count', box), more = $('.list-more', box), empty = $('.list-empty', box);
        rows.forEach(function (r) { r.searchText = r.textContent.toLowerCase().replace(/\s+/g, ' '); });

        function draw() {
            var words = search.value.toLowerCase().trim().split(/\s+/);
            var found = rows.filter(function (r) {
                return words.every(function (w) { return r.searchText.indexOf(w) > -1; }) &&
                    filters.every(function (f) { return !f.value || r.dataset[f.dataset.filter] === f.value; });
            });
            rows.forEach(function (r) { r.hidden = true; });
            found.slice(0, limit).forEach(function (r) { r.hidden = false; });
            var shown = Math.min(limit, found.length);
            count.textContent = shown < found.length ? 'แสดง ' + shown + ' จาก ' + found.length + ' รายการ' : found.length + ' รายการ';
            more.hidden = shown >= found.length;
            empty.hidden = found.length > 0;
            $('table', box).hidden = found.length === 0;
        }
        function reset() { limit = step; draw(); }
        search.addEventListener('input', reset);
        filters.forEach(function (f) { f.addEventListener('change', reset); });
        more.addEventListener('click', function () {
            var next = limit;
            limit += step;
            draw();
            var focus = $$('tr:not([hidden])', body)[next];
            focus = focus && $('a, button', focus);
            if (focus) focus.focus();
        });

        $$('th button', box).forEach(function (btn) {
            btn.addEventListener('click', function () {
                var th = btn.parentNode, i = th.cellIndex;
                var dir = th.getAttribute('aria-sort') === 'ascending' ? -1 : 1;
                $$('th', box).forEach(function (t) { t.removeAttribute('aria-sort'); });
                th.setAttribute('aria-sort', dir === 1 ? 'ascending' : 'descending');
                var key = function (r) { var c = r.cells[i]; return c.dataset.v !== undefined ? c.dataset.v : c.textContent.trim(); };
                rows.sort(function (a, b) { return dir * key(a).localeCompare(key(b), 'th', { numeric: true }); });
                rows.forEach(function (r) { body.appendChild(r); });
                reset();
            });
        });
        box.setFilters = function (values) {
            search.value = '';
            filters.forEach(function (f) { f.value = values[f.dataset.filter] || ''; });
            reset();
        };
        draw();
    }
    $$('[data-table]').forEach(setupTable);

    // ---------- แท็บในหน้าภาพรวม ----------
    function openTab(name) {
        $$('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== name; });
        $$('[data-tab]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.tab === name)); });
    }

    // ---------- กล่องเพิ่มและแก้ไข ----------
    function openForm(box, values, mode, title) {
        var form = $('form:not([method=dialog])', box);
        form.reset();
        form.dataset.mode = mode;
        $('h3', box).textContent = title;
        form.elements.action.value = mode;
        Object.keys(values).forEach(function (k) {
            var field = form.elements[k], pic = $('[data-preview="' + k + '"]', form);
            if (field && field.type !== 'file') field.value = values[k] === null ? '' : values[k];
            if (pic) {
                pic.hidden = !values[k];
                if (values[k]) $('img', pic).src = values[k];
            }
        });
        if (mode === 'add') $$('[data-preview]', form).forEach(function (p) { p.hidden = true; });
        $$('[data-required-on]', form).forEach(function (f) { f.required = f.dataset.requiredOn === mode; });
        box.showModal();
    }

    // ---------- กล่องรายละเอียด ----------
    function photo(src) {
        var a = document.createElement('a'), img = new Image(), label = document.createElement('span');
        a.href = src;
        a.target = '_blank';
        a.rel = 'noopener';
        img.alt = 'รูปหลักฐาน กดเพื่อเปิดเต็ม';
        // รูป HEIC เปิดดูไม่ได้ในบางเบราว์เซอร์ ให้กดเปิดไฟล์แทน
        img.onerror = function () { img.remove(); label.textContent = 'เปิดไฟล์รูป'; };
        img.src = src;
        a.append(label, img);
        return a;
    }
    function contactLink(text) {
        var digits = text.replace(/[\s()-]/g, ''), a = document.createElement('a');
        if (/^\+?\d{9,12}$/.test(digits)) a.href = 'tel:' + digits;
        else if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text)) a.href = 'mailto:' + text;
        else return document.createTextNode(text);
        a.textContent = text;
        return a;
    }
    function openDetail(d) {
        var box = document.getElementById('detailBox'), list = $('dl', box), pics = $('.evidence', box);
        $('h3', box).textContent = d.title;
        list.textContent = '';
        d.rows.forEach(function (r) {
            var div = document.createElement('div'), dt = document.createElement('dt'), dd = document.createElement('dd');
            dt.textContent = r[0];
            dd.append(r[0] === 'ติดต่อกลับ' ? contactLink(r[1]) : r[1]);
            div.append(dt, dd);
            list.append(div);
        });
        $('.detail-text', box).textContent = d.text;
        pics.textContent = '';
        d.images.forEach(function (src) { pics.append(photo(src)); });
        $('.evidence-title', box).textContent = d.images.length ? 'รูปหลักฐาน ' + d.images.length + ' รูป' : 'ไม่มีรูปแนบ';
        box.showModal();
        box.scrollTop = 0;
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-form], [data-confirm], [data-detail], [data-tab], [data-go]');
        if (!b) return;
        if (b.dataset.form && !('reopen' in b.dataset)) $$('.form-error').forEach(function (p) { p.remove(); });
        if (b.dataset.form) openForm(document.getElementById(b.dataset.form), JSON.parse(b.dataset.values || '{}'), b.dataset.mode, b.dataset.title);
        else if ('confirm' in b.dataset) {
            var box = document.getElementById('deleteBox');
            $('[name=id]', box).value = b.dataset.id;
            document.getElementById('deleteTitle').textContent = b.dataset.title;
            document.getElementById('deleteText').textContent = b.dataset.text;
            box.showModal();
        }
        else if (b.dataset.detail) openDetail(JSON.parse(b.dataset.detail));
        else if (b.dataset.tab) openTab(b.dataset.tab);
        else {
            var go = JSON.parse(b.dataset.go);
            if (go.tab) openTab(go.tab);
            $$('[data-table]').forEach(function (t) { t.setFilters(go); });
            document.getElementById('lists').scrollIntoView();
        }
    });

    // เซิร์ฟเวอร์ปฏิเสธฟอร์ม ให้เปิดกล่องเดิมพร้อมข้อมูลที่กรอกไว้
    var again = $('[data-reopen]');
    if (again) again.click();

    // กันกดบันทึกซ้ำ
    document.addEventListener('submit', function (e) {
        var btn = e.target.matches('[data-lock]') && $('[type=submit]', e.target);
        if (btn) setTimeout(function () { btn.disabled = true; });
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) $$('[data-lock] [type=submit]').forEach(function (b) { b.disabled = false; });
    });
})();
