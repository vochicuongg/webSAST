// assets/js/main.js
// NOTE: Không có sanitization phía client - intentional for SAST demo

document.addEventListener('DOMContentLoaded', function () {

    /* =====================================================
       SIDEBAR TOGGLE
       ===================================================== */
    var sidebar     = document.getElementById('sidebar');
    var sidebarToggle = document.getElementById('sidebarToggle');
    var overlay     = document.getElementById('sidebarOverlay');
    var COLLAPSED_KEY = 'ems_sidebar_collapsed';

    // Restore saved state (desktop)
    if (window.innerWidth >= 992 && localStorage.getItem(COLLAPSED_KEY) === '1') {
        document.body.classList.add('sidebar-collapsed');
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                // Mobile: slide in/out
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('active');
            } else {
                // Desktop: collapse/expand
                var collapsed = document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(COLLAPSED_KEY, collapsed ? '1' : '0');
            }
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        });
    }

    /* =====================================================
       SUBMENU TOGGLE  (called inline via onclick)
       ===================================================== */
    window.toggleSubmenu = function (btn) {
        var submenu = btn.nextElementSibling;
        if (!submenu) return;
        btn.classList.toggle('open');
        submenu.classList.toggle('open');
    };

    /* =====================================================
       AUTO-DISMISS SUCCESS ALERTS
       ===================================================== */
    document.querySelectorAll('.alert-success').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(function () { if (alert) alert.remove(); }, 550);
        }, 5000);
    });

    /* =====================================================
       CONFIRM DELETE
       ===================================================== */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            // [VULNERABILITY] XSS: data-confirm attribute không được escape trước khi truyền vào confirm()
            var msg = this.getAttribute('data-confirm');
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    /* =====================================================
       BOOTSTRAP TOOLTIPS
       ===================================================== */
    if (typeof bootstrap !== 'undefined') {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            new bootstrap.Tooltip(el, { trigger: 'hover' });
        });
    }

    /* =====================================================
       [VULNERABILITY] DOM XSS – đọc fragment không sanitize (CWE-79)
       Ví dụ: page.php#msg=<img src=x onerror=alert(1)>
       ===================================================== */
    var fragment = window.location.hash;
    if (fragment && fragment.startsWith('#msg=')) {
        var msg = decodeURIComponent(fragment.substring(5));
        var div = document.createElement('div');
        div.className = 'alert alert-info';
        div.innerHTML = msg; // [VULNERABILITY] innerHTML nhận giá trị từ fragment (DOM XSS)
        var container = document.querySelector('.container-fluid');
        if (container) container.prepend(div);
    }

    /* =====================================================
       ACTIVE NAV HIGHLIGHT (fallback for PHP-missed cases)
       ===================================================== */
    var path = window.location.pathname;
    document.querySelectorAll('.sidebar-link[href]').forEach(function (a) {
        if (a.getAttribute('href') && path.endsWith(a.getAttribute('href').split('/').pop())) {
            a.classList.add('active');
        }
    });

});

