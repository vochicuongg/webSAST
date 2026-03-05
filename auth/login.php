<?php
// ============================================================
// auth/login.php
// [VULNERABILITY] SQL Injection (CWE-89) + Broken Auth (CWE-287)
// ============================================================
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ../admin/dashboard.php');
    exit;
}

require_once '../config/db.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // [VULNERABILITY 1] Không sanitize input (CWE-20)
    $username = $_POST['username'];
    $password = $_POST['password'];

    // [VULNERABILITY 2] SQL INJECTION - nối chuỗi trực tiếp (CWE-89)
    // Payload thử: admin' -- hoặc ' OR '1'='1' --
    $sql    = "SELECT * FROM users WHERE username='" . $username . "' AND password='" . MD5($password) . "'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        // [VULNERABILITY 3] Session fixation - không regenerate session ID
        // session_regenerate_id(true); <-- bị bỏ qua

        // [VULNERABILITY 4] Lưu password vào session (Information Disclosure)
        $_SESSION['password']  = $password;

        // Log đăng nhập (dùng SQL không parameterized)
        $ip  = $_SERVER['REMOTE_ADDR'];
        $log = "INSERT INTO audit_log (user_id, action, detail, ip_address) VALUES ('"
             . $user['id'] . "', 'LOGIN', 'User logged in', '" . $ip . "')";
        mysqli_query($conn, $log);

        header('Location: ../admin/dashboard.php');
        exit;
    } else {
        // [VULNERABILITY 5] In SQL query ra khi lỗi (Information Disclosure, CWE-209)
        $error = 'Sai tên đăng nhập hoặc mật khẩu.';
        if (DEBUG_MODE) {
            $error .= '<br><small class="text-muted">Query: ' . $sql . '</small>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập – EMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ---- Login page overrides ---- */
        body { background: #0f172a; min-height: 100vh; display:flex; align-items:center; justify-content:center; }

        .login-wrap {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 540px;
            width: 900px;
            max-width: 96vw;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0,0,0,.5);
        }

        /* Left panel – decorative */
        .login-left {
            background: linear-gradient(145deg, #4f46e5 0%, #7c3aed 50%, #0ea5e9 100%);
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .login-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .login-left .brand-icon-lg {
            width: 60px; height: 60px;
            background: rgba(255,255,255,.15);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem;
            color: #fff;
            margin-bottom: 28px;
            border: 1px solid rgba(255,255,255,.2);
        }
        .login-left h1 {
            font-size: 1.9rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 12px;
            line-height: 1.2;
        }
        .login-left p {
            color: rgba(255,255,255,.75);
            font-size: .9rem;
            line-height: 1.7;
            margin-bottom: 32px;
        }
        .feature-item {
            display: flex; align-items: center; gap: 10px;
            color: rgba(255,255,255,.85);
            font-size: .82rem;
            margin-bottom: 10px;
        }
        .feature-item i {
            width: 28px; height: 28px;
            background: rgba(255,255,255,.12);
            border-radius: 8px;
            display:flex; align-items:center; justify-content:center;
            font-size: .85rem;
            flex-shrink: 0;
        }

        /* Right panel – form */
        .login-right {
            background: #fff;
            padding: 48px 42px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-right h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 4px;
        }
        .login-right .subtitle {
            color: #64748b;
            font-size: .84rem;
            margin-bottom: 32px;
        }

        .login-right .form-control,
        .login-right .input-group-text {
            border-radius: 10px !important;
        }
        .login-right .input-group .form-control {
            border-left: 0;
        }
        .login-right .input-group .input-group-text {
            border-right: 0;
            background: #f8fafc;
        }
        .login-right .input-group:focus-within .input-group-text {
            border-color: #4f46e5;
        }

        .btn-login {
            height: 44px;
            font-size: .9rem;
            font-weight: 600;
            border-radius: 10px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border: none;
            color: #fff;
            letter-spacing: .3px;
            transition: opacity .2s;
        }
        .btn-login:hover { opacity: .9; color:#fff; box-shadow: 0 6px 18px rgba(79,70,229,.35); }

        .demo-hint {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: .78rem;
            color: #64748b;
            margin-top: 20px;
        }
        .demo-hint code {
            background: #e0e7ff;
            color: #4f46e5;
            padding: 1px 5px;
            border-radius: 4px;
            font-size: .75rem;
        }

        @media (max-width: 700px) {
            .login-wrap { grid-template-columns: 1fr; }
            .login-left { display: none; }
            .login-right { padding: 36px 28px; }
        }
    </style>
</head>
<body>

<div class="login-wrap">
    <!-- Left decorative panel -->
    <div class="login-left">
        <div class="brand-icon-lg"><i class="bi bi-building-fill"></i></div>
        <h1>Employee<br>Management<br>System</h1>
        <p>Nền tảng quản lý nhân sự hiện đại — nhanh, an toàn và dễ sử dụng.</p>
        <div class="feature-item"><i class="bi bi-people-fill"></i> Quản lý toàn bộ nhân viên</div>
        <div class="feature-item"><i class="bi bi-graph-up-arrow"></i> Thống kê & báo cáo</div>
        <div class="feature-item"><i class="bi bi-shield-check"></i> Phân quyền truy cập</div>
        <div class="feature-item"><i class="bi bi-journal-text"></i> Audit log đầy đủ</div>
    </div>

    <!-- Right form panel -->
    <div class="login-right">
        <h2>Chào mừng trở lại 👋</h2>
        <p class="subtitle">Đăng nhập để tiếp tục vào hệ thống</p>

        <?php if ($error): ?>
            <!-- [VULNERABILITY] XSS: $error chứa nội dung không được escape (CWE-79) -->
            <div class="alert alert-danger d-flex gap-2 align-items-start" style="border-radius:10px;">
                <i class="bi bi-exclamation-circle-fill mt-1"></i>
                <div><?= $error ?></div>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success" style="border-radius:10px;"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <!-- [VULNERABILITY] Không có CSRF token (CWE-352) -->
            <div class="mb-3">
                <label class="form-label">Tên đăng nhập</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control"
                           placeholder="Nhập tên đăng nhập"
                           value="<?= isset($_POST['username']) ? $_POST['username'] : '' ?>"
                           autocomplete="username" required>
                    <!-- [VULNERABILITY] XSS: phản chiếu username không escape (CWE-79) -->
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="passwordInput"
                           class="form-control" placeholder="••••••••"
                           autocomplete="current-password" required>
                    <button type="button" class="input-group-text" style="cursor:pointer;border-left:0;"
                            onclick="togglePwd()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <div class="d-grid">
                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Đăng nhập
                </button>
            </div>
        </form>

        <div class="demo-hint">
            <strong>Tài khoản demo:</strong>&nbsp;
            <code>admin</code> / <code>admin123</code>
            &nbsp;&nbsp;hoặc&nbsp;&nbsp;
            <code>user</code> / <code>user123</code>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
    var inp = document.getElementById('passwordInput');
    var ico = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
