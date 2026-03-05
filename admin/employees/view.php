<?php
// admin/employees/view.php
// [VULNERABILITY] XSS (CWE-79): Hiển thị dữ liệu nhân viên không escape
// [VULNERABILITY] SQL Injection (CWE-89): id từ GET nối thẳng vào query
// [VULNERABILITY] Broken Access Control (CWE-284): Employee xem được mọi nhân viên
session_start();
require_once '../../config/db.php';
$base_url   = '../../';
$page_title = 'Chi tiết nhân viên';
require_once '../../includes/header.php';

// [VULNERABILITY] SQL Injection (CWE-89): $_GET['id'] nối thẳng vào query
// Payload: ?id=1 UNION SELECT 1,username,password,email,5,6,7,8,9,10,11,12,13 FROM users--
$id  = $_GET['id'];
$sql = "SELECT * FROM employees WHERE id=" . $id;

$result = mysqli_query($conn, $sql);
if (!$result || mysqli_num_rows($result) === 0) {
    // [VULNERABILITY] Lộ query trong thông báo lỗi (CWE-209)
    die('<div class="container mt-4"><div class="alert alert-danger">Không tìm thấy nhân viên. <br>Query: <code>' . $sql . '</code></div></div>');
}
$emp = mysqli_fetch_assoc($result);
?>

<div class="page-header">
    <!-- [VULNERABILITY] XSS: $emp['full_name'] in trực tiếp (CWE-79) -->
    <h4><i class="bi bi-person-badge"></i>Chi tiết: <?= $emp['full_name'] ?></h4>
    <div class="d-flex gap-2">
        <a href="edit.php?id=<?= $id ?>" class="btn btn-warning btn-sm">
            <i class="bi bi-pencil me-1"></i>Chỉnh sửa
        </a>
        <a href="list.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Quay lại
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header fw-semibold">Thông tin cơ bản</div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tbody>
                        <!-- [VULNERABILITY] XSS (CWE-79): Tất cả trường in không htmlspecialchars -->
                        <tr>
                            <th width="180" class="text-muted">Mã nhân viên</th>
                            <td><span class="badge bg-secondary">#<?= $emp['id'] ?></span></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Họ và tên</th>
                            <td><strong><?= $emp['full_name'] ?></strong></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Email</th>
                            <td><a href="mailto:<?= $emp['email'] ?>"><?= $emp['email'] ?></a></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Điện thoại</th>
                            <td><?= $emp['phone'] ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Chức vụ</th>
                            <td><?= $emp['position'] ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Phòng ban</th>
                            <td><?= $emp['department'] ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Mức lương</th>
                            <td><strong class="text-success"><?= number_format($emp['salary'],0,',','.') ?> VNĐ</strong></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Trạng thái</th>
                            <td>
                                <?php
                                $badge = ['active'=>'success','inactive'=>'danger','on_leave'=>'warning'];
                                $label = ['active'=>'Đang làm việc','inactive'=>'Đã nghỉ việc','on_leave'=>'Đang nghỉ phép'];
                                ?>
                                <span class="badge bg-<?= $badge[$emp['status']]??'secondary' ?>">
                                    <?= $label[$emp['status']] ?? $emp['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Ngày vào làm</th>
                            <td><?= $emp['hired_date'] ? date('d/m/Y', strtotime($emp['hired_date'])) : '–' ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Địa chỉ</th>
                            <td><?= $emp['address'] ?: '–' ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Ghi chú</th>
                            <!-- [VULNERABILITY] XSS Stored: notes có thể chứa script (CWE-79) -->
                            <td><?= $emp['notes'] ?: '–' ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Ngày tạo</th>
                            <td><?= $emp['created_at'] ?></td>
                        </tr>
                        <tr>
                            <th class="text-muted">Cập nhật</th>
                            <td><?= $emp['updated_at'] ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold">Thao tác nhanh</div>
            <div class="card-body d-grid gap-2">
                <a href="edit.php?id=<?= $emp['id'] ?>" class="btn btn-warning">
                    <i class="bi bi-pencil me-1"></i>Chỉnh sửa thông tin
                </a>
                <!-- [VULNERABILITY] Xóa qua GET, không CSRF token (CWE-352) -->
                <a href="delete.php?id=<?= $emp['id'] ?>" class="btn btn-outline-danger"
                   onclick="return confirm('Xác nhận xóa nhân viên <?= $emp['full_name'] ?>?')">
                   <!-- [VULNERABILITY] XSS trong onclick (CWE-79) -->
                    <i class="bi bi-trash me-1"></i>Xóa nhân viên
                </a>
                <a href="list.php" class="btn btn-outline-secondary">
                    <i class="bi bi-list me-1"></i>Danh sách nhân viên
                </a>
            </div>
        </div>

        <!-- Raw data dump - Information Disclosure -->
        <?php if (defined('DEBUG_MODE') && DEBUG_MODE): ?>
        <div class="card mt-3 border-warning">
            <div class="card-header bg-warning text-dark fw-semibold small">
                <!-- [VULNERABILITY] Debug dump lộ toàn bộ data (CWE-200) -->
                <i class="bi bi-bug me-1"></i>DEBUG: Raw Data
            </div>
            <div class="card-body">
                <pre class="small mb-0"><?= print_r($emp, true) ?></pre>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
