/* UniFind - auth.js: hành vi cho trang đăng nhập và đăng ký */
(function () {
    'use strict';

    // Nút hiện / ẩn mật khẩu: <button data-toggle="id-của-ô-nhập">
    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        });
    });

    // Danh sách quy tắc mật khẩu (trang đăng ký): tick xanh khi đạt
    var pw = document.getElementById('password');
    var rules = document.getElementById('pw-rules');
    if (pw && rules) {
        var tests = {
            len: function (v) { return v.length >= 8 && v.length <= 64; },
            letter: function (v) { return /[A-Za-z]/.test(v); },
            digit: function (v) { return /\d/.test(v); }
        };
        var update = function () {
            rules.querySelectorAll('li').forEach(function (li) {
                li.classList.toggle('is-ok', tests[li.getAttribute('data-rule')](pw.value));
            });
        };
        pw.addEventListener('input', update);
        update();
    }

    // Chặn bấm đúp nút gửi
    document.querySelectorAll('form.form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"]');
            if (btn) { window.setTimeout(function () { btn.disabled = true; }, 0); }
        });
    });
})();
