<?php
// admin/employees/add.php
// [VULNERABILITY] XSS (CWE-79) + No Input Validation (CWE-20) + SQL Injection (CWE-89)
// [VULNERABILITY] Broken Access Control: không kiểm tra role (CWE-284)
session_start();
require_once '../../config/db.php';
$base_url   = '../../';
$page_title = 'Thêm nhân viên';
require_once '../../includes/header.php';

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // [VULNERABILITY] Không validate/sanitize bất kỳ trường nào (CWE-20)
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
    $created_by = $_SESSION['user_id'];

    // [VULNERABILITY] SQL Injection (CWE-89): Dùng nối chuỗi, không prepared statement
    $sql = "INSERT INTO employees (full_name, email, phone, position, salary, department, status, hired_date, address, notes, created_by)
            VALUES (
                '" . $full_name  . "',
                '" . $email      . "',
                '" . $phone      . "',
                '" . $position   . "',
                '" . $salary     . "',
                '" . $department . "',
                '" . $status     . "',
                '" . $hired_date . "',
                '" . $address    . "',
                '" . $notes      . "',
                '" . $created_by . "'
            )";

    if (mysqli_query($conn, $sql)) {
        $new_id = mysqli_insert_id($conn);
        header('Location: list.php?msg=Thêm nhân viên thành công! ID: ' . $new_id);
        exit;
    } else {
        // [VULNERABILITY] Lộ SQL error + query (Information Disclosure, CWE-209)
        $errors[] = 'Lỗi CSDL: ' . mysqli_error($conn);
        $errors[] = 'SQL: ' . $sql;
    }
}
?>

<div class="page-header">
    <h4><i class="bi bi-person-plus"></i>Thêm nhân viên mới</h4>
    <a href="list.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Quay lại
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <!-- [VULNERABILITY] XSS: $errors chưa escape (CWE-79) -->
        <?php foreach($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-person-badge me-1"></i>Thông tin nhân viên</div>
    <div class="card-body">
        <!-- [VULNERABILITY] Không có CSRF token (CWE-352) -->
        <form method="POST" action="add.php">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                    <!-- [VULNERABILITY] Không có maxlength, pattern validation phía server -->
                    <input type="text" name="full_name" class="form-control"
                           value="<?= isset($_POST['full_name']) ? $_POST['full_name'] : '' ?>"
                           placeholder="Nguyễn Văn A">
                    <!-- [VULNERABILITY] XSS: reflect $_POST trực tiếp (CWE-79) -->
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="text" name="email" class="form-control"
                           value="<?= isset($_POST['email']) ? $_POST['email'] : '' ?>"
                           placeholder="email@company.local">
                    <!-- [VULNERABILITY] type="text" thay vì type="email", không validate format -->
                </div>
                <div class="col-md-4">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control"
                           value="<?= isset($_POST['phone']) ? $_POST['phone'] : '' ?>"
                           placeholder="09xxxxxxxx">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Chức vụ</label>
                    <input type="text" name="position" class="form-control"
                           value="<?= isset($_POST['position']) ? $_POST['position'] : '' ?>"
                           placeholder="Software Engineer">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phòng ban</label>
                    <input type="text" name="department" class="form-control"
                           value="<?= isset($_POST['department']) ? $_POST['department'] : '' ?>"
                           placeholder="IT / HR / Finance...">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Mức lương (VNĐ)</label>
                    <input type="text" name="salary" class="form-control"
                           value="<?= isset($_POST['salary']) ? $_POST['salary'] : '' ?>"
                           placeholder="15000000">
                    <!-- [VULNERABILITY] type="text" thay vì number, không validate số -->
                </div>
                <div class="col-md-4">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="active"   <?= (isset($_POST['status'])&&$_POST['status']=='active')  ?'selected':''?>>Đang làm việc</option>
                        <option value="inactive" <?= (isset($_POST['status'])&&$_POST['status']=='inactive')?'selected':''?>>Đã nghỉ việc</option>
                        <option value="on_leave" <?= (isset($_POST['status'])&&$_POST['status']=='on_leave')?'selected':''?>>Nghỉ phép</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ngày vào làm</label>
                    <input type="date" name="hired_date" class="form-control"
                           value="<?= isset($_POST['hired_date']) ? $_POST['hired_date'] : '' ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Địa chỉ</label>
                    <input type="text" name="address" class="form-control"
                           value="<?= isset($_POST['address']) ? $_POST['address'] : '' ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Ghi chú</label>
                    <!-- [VULNERABILITY] Textarea không giới hạn, XSS khi hiển thị lại (CWE-79) -->
                    <textarea name="notes" class="form-control" rows="3"
                              placeholder="Ghi chú tùy ý..."><?= isset($_POST['notes']) ? $_POST['notes'] : '' ?></textarea>
                </div>
            </div>
            <hr>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-save me-1"></i>Lưu nhân viên
                </button>
                <a href="list.php" class="btn btn-outline-secondary">Hủy</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
