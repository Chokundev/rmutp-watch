// กล่องลอย: <a data-dialog="id"> หรือ <button data-dialog="id"> เปิด <dialog id="id">
// เบราว์เซอร์ที่ไม่รองรับ <dialog> จะไปตามลิงก์ปกติ
document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-dialog]');
    if (opener) {
        var box = document.getElementById(opener.dataset.dialog);
        if (!box || !box.showModal || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        box.showModal();
        return;
    }
    var open = e.target.closest('dialog');
    if (open && (e.target === open || e.target.closest('[data-close]'))) open.close();
});
