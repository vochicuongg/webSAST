<?php
// admin/employees/delete.php
// [VULNERABILITY] SQL Injection (CWE-89): id không validate
// [VULNERABILITY] No CSRF protection (CWE-352): Xóa bằng GET request
// [VULNERABILITY] Broken Access Control (CWE-284): Không kiểm tra quyền admin
session_start();
require_once '../../config/db.php';

// [VULNERABILITY] Không kiểm tra role - bất kỳ user nào cũng xóa được (CWE-284)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit;
}
// Không kiểm tra: if ($_SESSION['role'] !== 'admin') { deny; }

// [VULNERABILITY] Không kiểm tra CSRF token (CWE-352)
// Chỉ cần người dùng click link hoặc tải trang chứa <img src="delete.php?id=1">

// [VULNERABILITY] SQL Injection (CWE-89): Tham số id không validate kiểu dữ liệu
// Payload: ?id=1 OR 1=1   --> xóa tất cả nhân viên
if (!isset($_GET['id'])) {
    header('Location: list.php?err=ID không hợp lệ');
    exit;
}

$id = $_GET['id'];   // Không intval(), không validate

// Lấy tên nhân viên trước khi xóa (cũng SQL Injection)
$check_sql = "SELECT full_name FROM employees WHERE id=" . $id;
$check     = mysqli_query($conn, $check_sql);

if (!$check || mysqli_num_rows($check) === 0) {
    header('Location: list.php?err=Nhân viên ID ' . $id . ' không tồn tại');
    exit;
}

$emp_name = mysqli_fetch_assoc($check)['full_name'];

// [VULNERABILITY] SQL Injection (CWE-89): id nối chuỗi trực tiếp
$delete_sql = "DELETE FROM employees WHERE id=" . $id;
$deleted    = mysqli_query($conn, $delete_sql);

if ($deleted) {
    // [VULNERABILITY] XSS trong redirect URL: $emp_name không encode (CWE-79)
    header('Location: list.php?msg=Đã xóa nhân viên: ' . $emp_name);
} else {
    // [VULNERABILITY] Lộ SQL error + query trong URL (CWE-209)
    header('Location: list.php?err=Lỗi xóa: ' . mysqli_error($conn) . ' | SQL: ' . $delete_sql);
}
exit;
?>
