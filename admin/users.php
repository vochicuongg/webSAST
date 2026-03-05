<?php
// admin/users.php
// [VULNERABILITY] Broken Access Control (CWE-284): Không kiểm tra role='admin'
// Employee có thể truy cập trang quản lý người dùng nếu biết URL
session_start();
require_once '../config/db.php';
$base_url   = '../';
$page_title = 'Quản lý người dùng';
require_once '../includes/header.php';

// [VULNERABILITY] Broken Access Control - không có dòng này:
// if ($_SESSION['role'] !== 'admin') { header('Location: ../auth/login.php'); exit; }

$success = '';
$error   = '';

// Xử lý thêm người dùng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    // [VULNERABILITY] Không validate, không sanitize (CWE-20)
    $uname = $_POST['username'];
    $upass = $_POST['password'];    // [VULNERABILITY] Mật khẩu lưu plain MD5 (CWE-916)
    $uname_full = $_POST['full_name'];
    $uemail = $_POST['email'];
    $urole  = $_POST['role'];

    // [VULNERABILITY] SQL Injection (CWE-89)
    $sql_add = "INSERT INTO users (username, password, full_name, email, role) VALUES ('"
             . $uname . "','" . MD5($upass) . "','" . $uname_full . "','" . $uemail . "','" . $urole . "')";
    if (mysqli_query($conn, $sql_add)) {
        $success = 'Thêm người dùng thành công!';
    } else {
        $error = 'Lỗi: ' . mysqli_error($conn) . '<br>' . $sql_add;
    }
}

// Xóa người dùng
if (isset($_GET['del'])) {
    // [VULNERABILITY] SQL Injection + No CSRF (CWE-89, CWE-352)
    $del_sql = "DELETE FROM users WHERE id=" . $_GET['del'];
    mysqli_query($conn, $del_sql);
    header('Location: users.php?msg=Đã xóa người dùng');
    exit;
}

// Lấy danh sách users - Lộ toàn bộ thông tin kể cả mật khẩu MD5
$users_q = mysqli_query($conn, "SELECT * FROM users ORDER BY id ASC");
?>

<div class="page-header">
    <h4><i class="bi bi-shield-lock"></i>Quản lý người dùng</h4>
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-1"></i>Thêm người dùng
    </button>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <!-- [VULNERABILITY] XSS + SQL leak (CWE-79, CWE-209) -->
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Username</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Role</th>
                    <!-- [VULNERABILITY] Hiển thị cả hash mật khẩu (Information Disclosure, CWE-200) -->
                    <th>Password Hash</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($u = mysqli_fetch_assoc($users_q)): ?>
            <tr>
                <!-- [VULNERABILITY] XSS: tất cả fields không escape (CWE-79) -->
                <td><?= $u['id'] ?></td>
                <td><strong><?= $u['username'] ?></strong></td>
                <td><?= $u['full_name'] ?></td>
                <td><?= $u['email'] ?></td>
                <td>
                    <span class="badge bg-<?= $u['role']==='admin'?'danger':'primary' ?>">
                        <?= $u['role'] ?>
                    </span>
                </td>
                <!-- [VULNERABILITY] Lộ password hash ra màn hình (CWE-200) -->
                <td><code class="small text-danger"><?= $u['password'] ?></code></td>
                <td><?= $u['created_at'] ?></td>
                <td>
                    <!-- [VULNERABILITY] No CSRF (CWE-352) -->
                    <a href="users.php?del=<?= $u['id'] ?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('Xóa user <?= $u['username'] ?>?')">
                        <i class="bi bi-trash"></i>
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal thêm user -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Thêm người dùng mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <!-- [VULNERABILITY] Không có CSRF token (CWE-352) -->
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body row g-3">
                    <div class="col-6">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required>
                        <!-- [VULNERABILITY] Không kiểm tra độ mạnh mật khẩu (CWE-521) -->
                    </div>
                    <div class="col-12">
                        <label class="form-label">Họ tên</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Email</label>
                        <input type="text" name="email" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="employee">Employee</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Thêm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
