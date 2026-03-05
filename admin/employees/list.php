<?php
// admin/employees/list.php
// [VULNERABILITY] XSS (CWE-79): Dữ liệu từ DB in thẳng ra HTML không escape
// [VULNERABILITY] Broken Access Control (CWE-284): Không kiểm tra role
session_start();
require_once '../../config/db.php';
$base_url   = '../../';
$page_title = 'Danh sách nhân viên';
require_once '../../includes/header.php';

// Filter theo phòng ban - [VULNERABILITY] Input không được validate
$dept_filter   = isset($_GET['dept'])   ? $_GET['dept']   : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// [VULNERABILITY] SQL Injection: $dept_filter nối thẳng vào query (CWE-89)
$where = "WHERE 1=1";
if ($dept_filter != '') {
    $where .= " AND department='" . $dept_filter . "'";
}
if ($status_filter != '') {
    $where .= " AND status='" . $status_filter . "'";
}

$sql    = "SELECT * FROM employees " . $where . " ORDER BY id ASC";
$result = mysqli_query($conn, $sql);
if (!$result) {
    // [VULNERABILITY] Lộ query lỗi (Information Disclosure, CWE-209)
    die("Query Error: " . mysqli_error($conn) . "<br>SQL: " . $sql);
}

// Lấy danh sách phòng ban cho filter
$depts_q = mysqli_query($conn, "SELECT DISTINCT department FROM employees ORDER BY department");
?>

<div class="page-header">
    <h4><i class="bi bi-people"></i>Danh sách nhân viên</h4>
    <a href="add.php" class="btn btn-success"><i class="bi bi-person-plus me-1"></i>Thêm nhân viên</a>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form class="row g-2 align-items-end" method="GET">
            <!-- [VULNERABILITY] XSS reflected: $dept_filter, $status_filter in trực tiếp (CWE-79) -->
            <div class="col-auto">
                <label class="form-label small mb-1">Phòng ban</label>
                <select name="dept" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <?php while ($d = mysqli_fetch_assoc($depts_q)): ?>
                    <option value="<?= $d['department'] ?>" <?= $dept_filter==$d['department']?'selected':'' ?>>
                        <?= $d['department'] ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-1">Trạng thái</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Tất cả --</option>
                    <option value="active"   <?= $status_filter=='active'  ?'selected':''?>>Đang làm</option>
                    <option value="inactive" <?= $status_filter=='inactive'?'selected':''?>>Nghỉ việc</option>
                    <option value="on_leave" <?= $status_filter=='on_leave'?'selected':''?>>Nghỉ phép</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
                <a href="list.php" class="btn btn-outline-secondary btn-sm ms-1">Xóa lọc</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="search.php" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-search me-1"></i>Tìm kiếm nâng cao
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th>Điện thoại</th>
                        <th>Chức vụ</th>
                        <th>Phòng ban</th>
                        <th>Mức lương</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Không có dữ liệu</td></tr>
                <?php else: ?>
                <?php while ($emp = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <!-- [VULNERABILITY] XSS (CWE-79): Toàn bộ dữ liệu in trực tiếp không htmlspecialchars -->
                    <td><?= $emp['id'] ?></td>
                    <td><strong><?= $emp['full_name'] ?></strong></td>
                    <td><?= $emp['email'] ?></td>
                    <td><?= $emp['phone'] ?></td>
                    <td><?= $emp['position'] ?></td>
                    <td><?= $emp['department'] ?></td>
                    <td><?= number_format($emp['salary'], 0, ',', '.') ?> VNĐ</td>
                    <td>
                        <?php
                        $badge = ['active'=>'success','inactive'=>'danger','on_leave'=>'warning'];
                        $label = ['active'=>'Đang làm','inactive'=>'Nghỉ việc','on_leave'=>'Nghỉ phép'];
                        ?>
                        <span class="badge bg-<?= $badge[$emp['status']] ?? 'secondary'?>">
                            <?= $label[$emp['status']] ?? $emp['status'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <a href="view.php?id=<?= $emp['id'] ?>"   class="btn btn-sm btn-info"    title="Xem"><i class="bi bi-eye"></i></a>
                        <a href="edit.php?id=<?= $emp['id'] ?>"   class="btn btn-sm btn-warning" title="Sửa"><i class="bi bi-pencil"></i></a>
                        <!-- [VULNERABILITY] Xóa bằng GET request, không có CSRF (CWE-352) -->
                        <a href="delete.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-danger"  title="Xóa"
                           onclick="return confirm('Xác nhận xóa nhân viên: <?= $emp['full_name'] ?>?')">
                           <!-- [VULNERABILITY] XSS trong onclick confirm: $emp['full_name'] không escape (CWE-79) -->
                           <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer text-muted small">
        Hiển thị <?= mysqli_num_rows($result) ?> nhân viên
        <?php if ($dept_filter || $status_filter): ?>
            | Lọc: 
            <!-- [VULNERABILITY] XSS reflected từ filter params (CWE-79) -->
            <?= $dept_filter ? 'Phòng ban: <strong>'.$dept_filter.'</strong>' : '' ?>
            <?= $status_filter ? ' Trạng thái: <strong>'.$status_filter.'</strong>' : '' ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
