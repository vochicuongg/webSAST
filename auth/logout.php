<?php
// auth/logout.php
session_start();

// [VULNERABILITY] Không kiểm tra CSRF token trước khi logout (CWE-352)
// Kẻ tấn công có thể forcelogout người dùng bằng link ảnh/iframe

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

if ($user_id) {
    require_once '../config/db.php';
    $ip  = $_SERVER['REMOTE_ADDR'];
    // [VULNERABILITY] SQL Injection trong audit log
    $log = "INSERT INTO audit_log (user_id, action, detail, ip_address) VALUES ('"
         . $user_id . "', 'LOGOUT', 'User logged out', '" . $ip . "')";
    mysqli_query($conn, $log);
}

// [VULNERABILITY] session_destroy nhưng không xóa cookie, không unset đúng cách
session_destroy();
// Thiếu: setcookie(session_name(), '', time()-3600);
// Thiếu: session_unset();

header('Location: ../auth/login.php');
exit;
?>
