<?php
// user/profile.php
// [VULNERABILITY] Broken Access Control (CWE-284): Employee có thể xem/sửa profile của người khác
// chỉ cần thay ?id= trong URL
session_start();
require_once '../config/db.php';
$base_url   = '../';
$page_title = 'Hồ sơ cá nhân';
require_once '../includes/header.php';

// [VULNERABILITY] Broken Access Control (CWE-284)
// Nếu không truyền ?id thì dùng session, nhưng nếu truyền ?id khác → xem người khác
$view_id = isset($_GET['id']) ? $_GET['id'] : $_SESSION['user_id'];
// Không kiểm tra: if ($view_id != $_SESSION['user_id'] && $_SESSION['role'] != 'admin') { deny }

// [VULNERABILITY] SQL Injection (CWE-89): $view_id nối thẳng
$sql  = "SELECT * FROM users WHERE id=" . $view_id;
$res  = mysqli_query($conn, $sql);
$user_data = ($res && mysqli_num_rows($res) > 0) ? mysqli_fetch_assoc($res) : null;

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_data) {
    // [VULNERABILITY] Không validate, không kiểm tra quyền (CWE-20, CWE-284)
    $full_name = $_POST['full_name'];
    $email     = $_POST['email'];
    $new_pass  = $_POST['new_password'];
    $uid       = $_POST['uid'];

    // [VULNERABILITY] SQL Injection (CWE-89)
    if (!empty($new_pass)) {
        // [VULNERABILITY] Mật khẩu lưu dưới MD5 - thuật toán yếu (CWE-916)
        $upd = "UPDATE users SET full_name='" . $full_name . "', email='" . $email . "', password='" . MD5($new_pass) . "' WHERE id=" . $uid;
    } else {
        $upd = "UPDATE users SET full_name='" . $full_name . "', email='" . $email . "' WHERE id=" . $uid;
    }

    if (mysqli_query($conn, $upd)) {
        $_SESSION['full_name'] = $full_name;
        $success = 'Cập nhật thành công!';
        $res     = mysqli_query($conn, "SELECT * FROM users WHERE id=" . $uid);
        $user_data = mysqli_fetch_assoc($res);
    } else {
        $error = 'Lỗi: ' . mysqli_error($conn);
    }
}
?>

<div class="page-header">
    <h4><i class="bi bi-person-circle"></i>Hồ sơ cá nhân</h4>
</div>

<?php if ($success): ?>
    <!-- [VULNERABILITY] XSS: $success không escape (CWE-79) -->
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<?php if (!$user_data): ?>
    <div class="alert alert-warning">Không tìm thấy người dùng.</div>
<?php else: ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body py-4">
                <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                     style="width:80px;height:80px;font-size:2rem;">
                    <?= strtoupper(substr($user_data['full_name'], 0, 1)) ?>
                </div>
                <!-- [VULNERABILITY] XSS: $user_data fields không escape (CWE-79) -->
                <h5><?= $user_data['full_name'] ?></h5>
                <p class="text-muted"><?= $user_data['email'] ?></p>
                <span class="badge bg-<?= $user_data['role']==='admin'?'danger':'primary' ?>">
                    <?= strtoupper($user_data['role']) ?>
                </span>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Chỉnh sửa thông tin</div>
            <div class="card-body">
                <!-- [VULNERABILITY] Không có CSRF token (CWE-352) -->
                <form method="POST">
                    <input type="hidden" name="uid" value="<?= $user_data['id'] ?>">
                    <!-- [VULNERABILITY] IDOR: uid edit được, user có thể sửa account khác (CWE-284) -->
                    <div class="mb-3">
                        <label class="form-label">Tên đăng nhập</label>
                        <input type="text" class="form-control" value="<?= $user_data['username'] ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Họ và tên</label>
                        <input type="text" name="full_name" class="form-control" value="<?= $user_data['full_name'] ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="text" name="email" class="form-control" value="<?= $user_data['email'] ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu mới <small class="text-muted">(để trống nếu không đổi)</small></label>
                        <input type="password" name="new_password" class="form-control" placeholder="Mật khẩu mới">
                        <!-- [VULNERABILITY] Không yêu cầu mật khẩu cũ để xác nhận (CWE-287) -->
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Cập nhật
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
