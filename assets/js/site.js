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
            swipeable(asking);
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

    function stop(close, speed) {
        var d = drag;
        drag = null;
        if (!d || !d.on) return;
        var box = d.box, veil = d.veil, left = d.height - d.dy;
        box.classList.remove('is-dragging');
        if (close && typing(box)) { ask(box); close = false; }
        // ปิดด้วยความเร็วต่อจากนิ้ว ยิ่งสะบัดแรงยิ่งไปเร็ว ถ้าไม่ปิดก็เด้งกลับที่เดิม
        var time = close ? Math.max(140, Math.min(320, left / Math.max(speed, 1.1) * 1.5)) : 420;
        if (calm.matches) time = 1;
        if (close) {
            box.style.transitionDuration = time + 'ms';
            box.style.transitionTimingFunction = 'cubic-bezier(0.2, 0.6, 0.35, 1)';
            box.close();
        }
        box.style.transform = '';
        setTimeout(function () {
            box.style.transitionDuration = box.style.transitionTimingFunction = '';
            if (veil) veil.cancel();
        }, time + 60);
        if (veil) {
            veil.updatePlaybackRate((close ? 1000 - veil.currentTime : -Math.max(1, veil.currentTime)) / time);
            veil.play();
        }
    }
    function start(e) {
        if (e.touches.length > 1) return stop(false);
        var box = e.currentTarget;
        if (!small.matches || e.target === box || e.target.closest('input, textarea, select')) return;
        drag = { box: box, x: e.touches[0].clientX, y: e.touches[0].clientY, path: [], dy: 0, on: false, top: box.scrollTop <= 0 };
    }
    function move(e) {
        if (!drag) return;
        var dx = e.touches[0].clientX - drag.x, dy = e.touches[0].clientY - drag.y;
        if (!drag.on) {
            if (Math.abs(dx) < 6 && Math.abs(dy) < 6) return;
            // เนื้อหาเลื่อนอยู่ ปัดขึ้น หรือปัดข้าง ปล่อยให้เลื่อนตามปกติ
            if (!drag.top || dy < 0 || Math.abs(dx) > dy) { drag = null; return; }
            drag.on = true;
            // แผ่นอาจยังเลื่อนไม่สุด จับต่อจากตำแหน่งที่เห็นอยู่ ไม่ให้กระโดด
            var at = Math.max(0, new DOMMatrix(getComputedStyle(drag.box).transform).m42);
            drag.y += dy - at;
            dy = at;
            drag.height = drag.box.offsetHeight;
            drag.box.classList.add('is-dragging');
            // ฉากหลังจางตามนิ้ว ใช้ animation ที่หยุดไว้ เบราว์เซอร์จึงไม่ต้องคำนวณสไตล์ทั้งแผ่นใหม่
            try {
                drag.veil = drag.box.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 1000, fill: 'both', pseudoElement: '::backdrop' });
                drag.veil.pause();
            } catch (err) { drag.veil = null; }
        }
        if (e.cancelable) e.preventDefault();
        drag.dy = Math.max(0, dy);
        // จำตำแหน่ง 120 มิลลิวินาทีล่าสุดไว้วัดความเร็วตอนยกนิ้ว
        drag.path.push([e.timeStamp, drag.dy]);
        while (e.timeStamp - drag.path[0][0] > 120) drag.path.shift();
        drag.box.style.transform = 'translate3d(0,' + drag.dy + 'px,0)';
        if (drag.veil) drag.veil.currentTime = Math.min(990, drag.dy / drag.height * 1000);
    }
    function end(e) {
        if (!drag) return;
        var from = drag.path[0], speed = from ? (drag.dy - from[1]) / Math.max(1, e.timeStamp - from[0]) : 0;
        stop(drag.dy > drag.height * 0.3 || (speed > 0.4 && drag.dy > 30), speed);
    }
    // ผูกกับแผ่นโดยตรง หน้าเว็บส่วนอื่นจึงเลื่อนได้ทันทีโดยไม่ต้องรอสคริปต์
    function swipeable(box) {
        box.addEventListener('touchstart', start, { passive: true });
        box.addEventListener('touchmove', move, { passive: false });
        box.addEventListener('touchend', end);
        box.addEventListener('touchcancel', function () { stop(false); });
    }
    document.querySelectorAll('dialog.sheet').forEach(swipeable);
    // iOS แสดงสถานะกด (:active) เมื่อหน้ามีตัวรับการแตะ
    document.addEventListener('touchstart', function () {}, { passive: true });

    // เตรียมรูปในแผ่นตั้งแต่นิ้วแตะปุ่ม แผ่นเลื่อนขึ้นมาพร้อมรูปเลย
    function warm(e) {
        var opener = e.target.closest('[data-dialog]'), box = opener && document.getElementById(opener.dataset.dialog);
        if (!box) return;
        box.querySelectorAll('img[loading="lazy"]').forEach(function (img) {
            img.loading = 'eager';
            if (img.decode) img.decode().catch(function () {});
        });
    }
    document.addEventListener('pointerdown', warm, { passive: true });
    document.addEventListener('focusin', warm);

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
        var shown = -1;
        function mark() {
            var x = row.scrollLeft, end = x > 0 && x >= row.scrollWidth - row.clientWidth - 4, best = Infinity;
            cards.forEach(function (c, i) {
                var gap = Math.abs(c.offsetLeft - cards[0].offsetLeft - x);
                if (gap < best) { best = gap; at = i; }
            });
            if (end) at = cards.length - 1;
            if (at === shown) return;
            shown = at;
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
