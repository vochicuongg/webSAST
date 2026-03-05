<?php
// admin/employees/edit.php
// [VULNERABILITY] SQL Injection (CWE-89): id + tất cả fields nối chuỗi trực tiếp
// [VULNERABILITY] XSS (CWE-79): Phản chiếu dữ liệu không escape
// [VULNERABILITY] Broken Access Control (CWE-284): Employee có thể sửa nhân viên khác
session_start();
require_once '../../config/db.php';
$base_url   = '../../';
$page_title = 'Chỉnh sửa nhân viên';
require_once '../../includes/header.php';

// [VULNERABILITY] SQL Injection (CWE-89): $_GET['id'] không validate, nối trực tiếp
// Payload: ?id=1 OR 1=1
$id  = isset($_GET['id']) ? $_GET['id'] : (isset($_POST['id']) ? $_POST['id'] : '');
$sql = "SELECT * FROM employees WHERE id=" . $id;

$result = mysqli_query($conn, $sql);
if (!$result || mysqli_num_rows($result) === 0) {
    die('<div class="container mt-4"><div class="alert alert-danger">Nhân viên không tồn tại. Query: <code>' . $sql . '</code></div></div>');
}
$emp = mysqli_fetch_assoc($result);

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // [VULNERABILITY] Không sanitize/validate đầu vào (CWE-20)
    $full_name  = $_POST['full_name'];
    $email      = $_POST['email'];
    $phone      = $_POST['phone'];
    $position   = $_POST['position'];
    $salary     = $_POST['salary'];
    $department = $_POST['department'];
    $status     = $_POST['status'];
    $hired_date = $_POST['hired_date'];
    $address    = $_POST['address'];
    $notes      = $_POST['notes'];
    $post_id    = $_POST['id'];

    // [VULNERABILITY] SQL Injection (CWE-89): Tất cả biến nối chuỗi, không dùng prepared statement
    // Payload notes: '; UPDATE users SET password=MD5('hacked') WHERE username='admin'; --
    $update_sql = "UPDATE employees SET
        full_name='"  . $full_name  . "',
        email='"      . $email      . "',
        phone='"      . $phone      . "',
        position='"   . $position   . "',
        salary='"     . $salary     . "',
        department='" . $department . "',
        status='"     . $status     . "',
        hired_date='" . $hired_date . "',
        address='"    . $address    . "',
        notes='"      . $notes      . "'
        WHERE id="    . $post_id;

    if (mysqli_query($conn, $update_sql)) {
        // Re-fetch updated data
        $result = mysqli_query($conn, "SELECT * FROM employees WHERE id=" . $post_id);
        $emp    = mysqli_fetch_assoc($result);
        header('Location: view.php?id=' . $post_id . '&msg=Cập nhật thành công!');
        exit;
    } else {
        // [VULNERABILITY] Lộ query (Information Disclosure, CWE-209)
        $errors[] = 'Lỗi: ' . mysqli_error($conn);
        $errors[] = 'SQL: ' . $update_sql;
    }
}
?>

<div class="page-header">
    <!-- [VULNERABILITY] XSS: $emp['full_name'] không escape (CWE-79) -->
    <h4><i class="bi bi-pencil"></i>Sửa: <?= $emp['full_name'] ?></h4>
    <div class="d-flex gap-2">
        <a href="view.php?id=<?= $id ?>"  class="btn btn-info btn-sm"><i class="bi bi-eye me-1"></i>Xem</a>
        <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Quay lại</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?>
        <!-- [VULNERABILITY] XSS: in error + SQL query ra HTML (CWE-79, CWE-209) -->
    </ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-person-badge me-1"></i>Thông tin nhân viên</div>
    <div class="card-body">
        <!-- [VULNERABILITY] Không có CSRF token (CWE-352) -->
        <form method="POST" action="edit.php?id=<?= $id ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                    <!-- [VULNERABILITY] XSS: Dữ liệu từ DB phản chiếu không escape (CWE-79) -->
                    <input type="text" name="full_name" class="form-control" value="<?= $emp['full_name'] ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="text" name="email" class="form-control" value="<?= $emp['email'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Điện thoại</label>
                    <input type="text" name="phone" class="form-control" value="<?= $emp['phone'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Chức vụ</label>
                    <input type="text" name="position" class="form-control" value="<?= $emp['position'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phòng ban</label>
                    <input type="text" name="department" class="form-control" value="<?= $emp['department'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Mức lương (VNĐ)</label>
                    <input type="text" name="salary" class="form-control" value="<?= $emp['salary'] ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="active"   <?= $emp['status']=='active'  ?'selected':''?>>Đang làm việc</option>
                        <option value="inactive" <?= $emp['status']=='inactive'?'selected':''?>>Đã nghỉ việc</option>
                        <option value="on_leave" <?= $emp['status']=='on_leave'?'selected':''?>>Nghỉ phép</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ngày vào làm</label>
                    <input type="date" name="hired_date" class="form-control" value="<?= $emp['hired_date'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Địa chỉ</label>
                    <input type="text" name="address" class="form-control" value="<?= $emp['address'] ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Ghi chú</label>
                    <!-- [VULNERABILITY] XSS Stored: notes in trực tiếp (CWE-79) -->
                    <textarea name="notes" class="form-control" rows="3"><?= $emp['notes'] ?></textarea>
                </div>
            </div>
            <hr>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Cập nhật
                </button>
                <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
