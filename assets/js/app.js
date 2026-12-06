/* UniFind - app.js: hành vi chung cho các trang sau đăng nhập */
(function () {
    'use strict';

    // Form có data-confirm="câu hỏi": hỏi lại trước khi gửi (xóa tin, khóa tài khoản...)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirm'))) { ev.preventDefault(); }
        });
    });

    // Đóng menu tài khoản khi bấm ra ngoài hoặc nhấn Esc
    var menu = document.querySelector('.user-menu');
    if (menu) {
        document.addEventListener('click', function (ev) { if (!menu.contains(ev.target)) { menu.removeAttribute('open'); } });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { menu.removeAttribute('open'); } });
    }
})();
