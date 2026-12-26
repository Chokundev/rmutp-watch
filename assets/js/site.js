// กล่องลอย: <a data-dialog="id"> หรือ <button data-dialog="id"> เปิด <dialog id="id">
// เบราว์เซอร์ที่ไม่รองรับ <dialog> จะไปตามลิงก์ปกติ
(function () {
    var calm = matchMedia('(prefers-reduced-motion: reduce)');

    // ---------- เปิดและปิดกล่อง ----------
    document.addEventListener('click', function (e) {
        var opener = e.target.closest('[data-dialog]');
        if (opener) {
            var box = document.getElementById(opener.dataset.dialog);
            if (!box || !box.showModal || e.metaKey || e.ctrlKey || e.shiftKey) return;
            e.preventDefault();
            box.showModal();
            if (opener.dataset.slide) box.querySelector('[data-swipe]').go(Number(opener.dataset.slide), true);
            return;
        }
        var open = e.target.closest('dialog');
        if (open && (e.target === open || e.target.closest('[data-close]'))) leave(open);
    });

    // ฟอร์มในกล่องที่กรอกค้างไว้ ถามก่อนทิ้งทุกทางที่ปิดได้
    function typing(box) { return box.querySelector('form[data-dirty]'); }
    function leave(box) {
        if (!typing(box)) { box.close(); return true; }
        ask(box);
        return false;
    }
    var asking;
    function ask(box) {
        if (!asking) {
            asking = document.createElement('dialog');
            asking.className = 'sheet';
            asking.setAttribute('aria-labelledby', 'dropTitleAsk');
            asking.innerHTML = '<div class="sheet-body"><h3 id="dropTitleAsk">ทิ้งข้อมูลที่กรอกไว้ไหม</h3><p>ข้อมูลนี้ยังไม่ได้บันทึก</p><div class="dialog-actions"><button class="btn btn-soft" type="button" data-close autofocus>กรอกต่อ</button><button class="btn btn-primary" type="button">ทิ้งข้อมูล</button></div></div>';
            document.body.append(asking);
        }
        asking.querySelector('.btn-primary').onclick = function () {
            delete typing(box).dataset.dirty;
            asking.close();
            box.close();
        };
        asking.showModal();
    }
    document.addEventListener('input', function (e) {
        var form = e.target.form;
        if (form && form.closest('dialog')) form.dataset.dirty = '1';
    });
    document.addEventListener('reset', function (e) { delete e.target.dataset.dirty; });
    document.addEventListener('cancel', function (e) {
        if (e.target.matches('dialog') && typing(e.target)) { e.preventDefault(); ask(e.target); }
    }, true);
    document.addEventListener('submit', function (e) {
        var box = e.target.method === 'dialog' && e.target.closest('dialog');
        if (box && typing(box)) { e.preventDefault(); ask(box); }
    });

    // ---------- ปัดแผ่นลงเพื่อปิด (มือถือ) ----------
    var small = matchMedia('(max-width: 720px)'), drag = null;
    function stop(close) {
        var d = drag;
        drag = null;
        if (!d || !d.on) return;
        d.box.classList.remove('is-dragging');
        if (close) leave(d.box);
        // ล้างค่าหลังปิด แผ่นจะเลื่อนต่อจากตำแหน่งนิ้ว ถ้าไม่ปิดก็เด้งกลับที่เดิม
        d.box.style.transform = '';
        d.box.style.removeProperty('--pull');
    }
    document.addEventListener('touchstart', function (e) {
        if (e.touches.length > 1) return stop(false);
        var box = e.target.closest('dialog.sheet[open]');
        if (!box || !small.matches || e.target === box || e.target.closest('input, textarea, select')) return;
        drag = { box: box, x: e.touches[0].clientX, y: e.touches[0].clientY, path: [], dy: 0, on: false, top: box.scrollTop <= 0 };
    }, { passive: true });
    document.addEventListener('touchmove', function (e) {
        if (!drag) return;
        var dx = e.touches[0].clientX - drag.x, dy = e.touches[0].clientY - drag.y;
        if (!drag.on) {
            if (Math.abs(dx) < 6 && Math.abs(dy) < 6) return;
            // เนื้อหาเลื่อนอยู่ ปัดขึ้น หรือปัดข้าง ปล่อยให้เลื่อนตามปกติ
            if (!drag.top || dy < 0 || Math.abs(dx) > dy) { drag = null; return; }
            drag.on = true;
            drag.y += dy;
            dy = 0;
            drag.box.classList.add('is-dragging');
        }
        if (e.cancelable) e.preventDefault();
        var pull = Math.max(0, dy);
        drag.dy = pull;
        // จำตำแหน่ง 120 มิลลิวินาทีล่าสุดไว้วัดความเร็วตอนยกนิ้ว
        drag.path.push([e.timeStamp, pull]);
        while (e.timeStamp - drag.path[0][0] > 120) drag.path.shift();
        drag.box.style.transform = 'translateY(' + pull + 'px)';
        drag.box.style.setProperty('--pull', Math.min(1, pull / drag.box.offsetHeight));
    }, { passive: false });
    document.addEventListener('touchend', function (e) {
        if (!drag) return;
        var from = drag.path[0], speed = from ? (drag.dy - from[1]) / Math.max(1, e.timeStamp - from[0]) : 0;
        stop(drag.dy > drag.box.offsetHeight * 0.3 || (speed > 0.4 && drag.dy > 30));
    });
    document.addEventListener('touchcancel', function () { stop(false); });

    // ---------- แถวการ์ดที่ปัดซ้ายขวาได้ มีจุดและปุ่มกำกับเสมอ ----------
    document.querySelectorAll('[data-swipe]').forEach(function (row) {
        var cards = Array.prototype.slice.call(row.children), at = 0;
        var nav = document.createElement('div'), dots = document.createElement('span');
        nav.className = 'swipe-nav';
        dots.className = 'swipe-dots';
        dots.setAttribute('aria-live', 'polite');
        function arrow(step, label) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = step < 0 ? 'swipe-prev' : 'swipe-next';
            b.setAttribute('aria-label', label + ' ' + row.dataset.swipe);
            b.innerHTML = '<svg aria-hidden="true"><use href="#i-back"/></svg>';
            b.addEventListener('click', function () { row.go(at + step); });
            return b;
        }
        var prev = arrow(-1, 'ก่อนหน้า'), next = arrow(1, 'ถัดไป');
        dots.innerHTML = cards.map(function () { return '<i></i>'; }).join('') + '<b class="sr"></b>';
        nav.append(prev, dots, next);
        row.after(nav);
        row.go = function (i, now) {
            i = Math.max(0, Math.min(cards.length - 1, i));
            row.scrollTo({ left: cards[i].offsetLeft - cards[0].offsetLeft, behavior: now || calm.matches ? 'instant' : 'smooth' });
        };
        function mark() {
            var end = row.scrollLeft >= row.scrollWidth - row.clientWidth - 4, best = Infinity;
            cards.forEach(function (c, i) {
                var gap = Math.abs(c.offsetLeft - cards[0].offsetLeft - row.scrollLeft);
                if (gap < best) { best = gap; at = i; }
            });
            if (end && row.scrollLeft > 0) at = cards.length - 1;
            dots.querySelectorAll('i').forEach(function (d, i) { d.className = i === at ? 'on' : ''; });
            dots.lastChild.textContent = (at + 1) + ' จาก ' + cards.length;
            prev.disabled = at === 0;
            next.disabled = at === cards.length - 1;
        }
        var wait;
        row.addEventListener('scroll', function () { cancelAnimationFrame(wait); wait = requestAnimationFrame(mark); }, { passive: true });
        mark();
    });
})();
