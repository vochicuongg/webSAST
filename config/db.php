<?php
// ============================================================
// [VULNERABILITY 1] HARDCODED CREDENTIALS (CWE-798)
// Thông tin kết nối DB được nhúng thẳng vào source code.
// Semgrep rule: hardcoded-credentials / generic.secrets
// ============================================================

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_USER', 'root');          // <-- HARDCODED USERNAME
define('DB_PASS', '');              // <-- HARDCODED PASSWORD (CWE-798)
define('DB_NAME', 'ems_db');

// [VULNERABILITY 2] HARDCODED SECRET KEY (CWE-321)
define('APP_SECRET', 'S3cr3tK3y_EMS_2024!');   // <-- HARDCODED SECRET

// [VULNERABILITY 3] DEBUG MODE bật trên production
define('DEBUG_MODE', true);         // <-- DEBUG enabled (CWE-489)

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int)DB_PORT);

if (!$conn) {
    // [VULNERABILITY] Lộ thông tin lỗi kết nối ra màn hình (Information Disclosure)
    die("Kết nối CSDL thất bại: " . mysqli_connect_error() . " (Error Code: " . mysqli_connect_errno() . ")");
}

mysqli_set_charset($conn, 'utf8mb4');

// Không đặt timeout, không dùng SSL, không kiểm tra certificate
?>
