<?php
// admin/employees/search.php
// [VULNERABILITY] SQL Injection (CWE-89): keyword nối chuỗi trực tiếp – nguy hiểm nhất
// [VULNERABILITY] XSS Reflected (CWE-79): keyword echo lại không escape
session_start();
require_once '../../config/db.php';
$base_url   = '../../';
$page_title = 'Tìm kiếm nhân viên';
require_once '../../includes/header.php';

$keyword  = '';
$results  = null;
$searched = false;
$exec_sql = '';

if (isset($_GET['q']) || isset($_POST['q'])) {
    $searched = true;
    // [VULNERABILITY] Không sanitize input (CWE-20)
    $keyword = isset($_POST['q']) ? $_POST['q'] : $_GET['q'];
    $field   = isset($_GET['field']) ? $_GET['field'] : 'full_name';

    // [VULNERABILITY] Whitelist field bị bỏ qua - $field cũng có thể inject (CWE-89)
    // [VULNERABILITY] SQL Injection nặng nề nhất trong hệ thống (CWE-89)
    // Payload 1: ' OR '1'='1     → Lấy tất cả nhân viên
    // Payload 2: ' UNION SELECT 1,username,password,email,5,6,7,8,9,10,11,12,13 FROM users-- 
    //            → Lấy tài khoản + mật khẩu MD5
    // Payload 3: ' AND SLEEP(5)-- → Time-based blind injection
    $exec_sql = "SELECT * FROM employees WHERE " . $field . " LIKE '%" . $keyword . "%' ORDER BY id ASC";

    $results = mysqli_query($conn, $exec_sql);
    if (!$results) {
        // [VULNERABILITY] Lộ query lỗi (CWE-209)
        $db_error = mysqli_error($conn);
    }
}
?>

<div class="page-header">
    <h4><i class="bi bi-search"></i>Tìm kiếm nhân viên</h4>
    <a href="list.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Danh sách
    </a>
</div>

<!-- Search Form -->
<div class="card mb-4">
    <div class="card-body">
        <!-- [VULNERABILITY] Không có CSRF token (CWE-352) -->
        <form method="GET" action="search.php" class="row g-2">
            <div class="col-md-3">
                <label class="form-label">Tìm trong trường</label>
                <select name="field" class="form-select">
                    <option value="full_name"  <?= isset($_GET['field'])&&$_GET['field']=='full_name' ?'selected':''?>>Họ tên</option>
                    <option value="email"      <?= isset($_GET['field'])&&$_GET['field']=='email'     ?'selected':''?>>Email</option>
                    <option value="phone"      <?= isset($_GET['field'])&&$_GET['field']=='phone'     ?'selected':''?>>Điện thoại</option>
                    <option value="position"   <?= isset($_GET['field'])&&$_GET['field']=='position'  ?'selected':''?>>Chức vụ</option>
                    <option value="department" <?= isset($_GET['field'])&&$_GET['field']=='department'?'selected':''?>>Phòng ban</option>
                    <!-- [VULNERABILITY] Field không được whitelist validate ở backend (CWE-89) -->
                </select>
            </div>
            <div class="col-md-7">
                <label class="form-label">Từ khóa tìm kiếm</label>
                <!-- [VULNERABILITY] XSS: Value từ GET reflect không escape (CWE-79) -->
                <input type="text" name="q" class="form-control"
                       value="<?= $keyword ?>"
                       placeholder="Nhập tên, email, điện thoại...">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i>Tìm kiếm
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($searched): ?>
    <!-- [VULNERABILITY] XSS Reflected: keyword echo lại HTML không escape (CWE-79) -->
    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Kết quả tìm kiếm cho: <strong>"<?= $keyword ?>"</strong>
        <?php if (defined('DEBUG_MODE') && DEBUG_MODE): ?>
            <br><code class="text-danger">SQL: <?= $exec_sql ?></code>
            <!-- [VULNERABILITY] Lộ toàn bộ SQL query (Information Disclosure, CWE-209) -->
        <?php endif; ?>
    </div>

    <?php if (isset($db_error)): ?>
        <div class="alert alert-danger">
            <!-- [VULNERABILITY] Lộ SQL error (CWE-209) -->
            <strong>Database Error:</strong> <?= $db_error ?><br>
            <code><?= $exec_sql ?></code>
        </div>
    <?php elseif ($results && mysqli_num_rows($results) > 0): ?>
        <div class="card">
            <div class="card-header">
                Tìm thấy <strong><?= mysqli_num_rows($results) ?></strong> kết quả
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>#ID</th>
                                <th>Họ tên</th>
                                <th>Email</th>
                                <th>Điện thoại</th>
                                <th>Chức vụ</th>
                                <th>Phòng ban</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($emp = mysqli_fetch_assoc($results)): ?>
                        <tr>
                            <!-- [VULNERABILITY] XSS (CWE-79): Stored XSS nếu dữ liệu trong DB có script -->
                            <td><?= $emp['id'] ?></td>
                            <td>
                                <?php
                                // Highlight từ khóa - [VULNERABILITY] XSS trong highlight (CWE-79)
                                echo str_ireplace($keyword,
                                    '<mark>' . $keyword . '</mark>',
                                    $emp['full_name']
                                );
                                ?>
                            </td>
                            <td><?= $emp['email'] ?></td>
                            <td><?= $emp['phone'] ?></td>
                            <td><?= $emp['position'] ?></td>
                            <td><?= $emp['department'] ?></td>
                            <td>
                                <?php
                                $badge = ['active'=>'success','inactive'=>'danger','on_leave'=>'warning'];
                                $label = ['active'=>'Đang làm','inactive'=>'Nghỉ việc','on_leave'=>'Nghỉ phép'];
                                ?>
                                <span class="badge bg-<?= $badge[$emp['status']]??'secondary' ?>">
                                    <?= $label[$emp['status']] ?? $emp['status'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="view.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-info" title="Xem"><i class="bi bi-eye"></i></a>
                                <a href="edit.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-warning" title="Sửa"><i class="bi bi-pencil"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <!-- [VULNERABILITY] XSS: $keyword echo lại không escape (CWE-79) -->
            Không tìm thấy nhân viên nào với từ khóa: <strong>"<?= $keyword ?>"</strong>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="text-center text-muted py-5">
        <i class="bi bi-search display-1 mb-3 d-block opacity-25"></i>
        <p>Nhập từ khóa để tìm kiếm nhân viên</p>
        <p class="small">Bạn có thể tìm theo tên, email, điện thoại, chức vụ hoặc phòng ban</p>
    </div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
