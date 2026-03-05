<?php
// includes/header.php
// [VULNERABILITY] Broken Access Control (CWE-284): Kiểm tra session rất lỏng lẻo,
// không kiểm tra role, không kiểm tra IP, không kiểm tra session expiry.

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $base_url . 'auth/login.php');
    exit;
}
// Không kiểm tra $_SESSION['role'] ở đây → mọi người đều vào được admin

$current_user   = $_SESSION['username']  ?? 'Unknown';
$current_role   = $_SESSION['role']      ?? 'employee';
$current_name   = $_SESSION['full_name'] ?? $current_user;
$base           = $base_url ?? '../';

// Build initials for avatar
$name_parts = explode(' ', trim($current_name));
$initials   = strtoupper(mb_substr(end($name_parts), 0, 1) . (count($name_parts) > 1 ? mb_substr($name_parts[0], 0, 1) : ''));

// Detect active page for sidebar
$current_script = $_SERVER['SCRIPT_NAME'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' – EMS' : 'EMS' ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ========== SIDEBAR ========== -->
<aside class="sidebar" id="sidebar">

    <!-- Brand -->
    <a class="sidebar-brand" href="<?= $base ?>admin/dashboard.php">
        <div class="brand-icon"><i class="bi bi-building-fill"></i></div>
        <span class="brand-text">EMS</span>
    </a>

    <!-- Nav -->
    <nav class="sidebar-nav">

        <div class="nav-section-label">Tổng quan</div>
        <div class="sidebar-item">
            <a class="sidebar-link <?= str_contains($current_script, 'dashboard') ? 'active' : '' ?>"
               href="<?= $base ?>admin/dashboard.php">
                <i class="bi bi-speedometer2"></i>
                <span class="link-text">Dashboard</span>
            </a>
        </div>

        <div class="nav-section-label">Nhân sự</div>
        <div class="sidebar-item">
            <a class="sidebar-link <?= str_contains($current_script, 'employees/list') ? 'active' : '' ?>"
               href="<?= $base ?>admin/employees/list.php">
                <i class="bi bi-people"></i>
                <span class="link-text">Danh sách nhân viên</span>
            </a>
        </div>
        <div class="sidebar-item">
            <a class="sidebar-link <?= str_contains($current_script, 'employees/add') ? 'active' : '' ?>"
               href="<?= $base ?>admin/employees/add.php">
                <i class="bi bi-person-plus"></i>
                <span class="link-text">Thêm nhân viên</span>
            </a>
        </div>
        <div class="sidebar-item">
            <a class="sidebar-link <?= str_contains($current_script, 'employees/search') ? 'active' : '' ?>"
               href="<?= $base ?>admin/employees/search.php">
                <i class="bi bi-search"></i>
                <span class="link-text">Tìm kiếm</span>
            </a>
        </div>

        <!-- [VULNERABILITY] Menu admin hiển thị không kiểm tra role đúng cách (Broken Access Control) -->
        <?php if ($current_role === 'admin'): ?>
        <div class="nav-section-label">Quản trị</div>
        <div class="sidebar-item">
            <button class="sidebar-link has-submenu <?= (str_contains($current_script,'users') || str_contains($current_script,'audit')) ? 'open' : '' ?>"
                    onclick="toggleSubmenu(this)" type="button">
                <i class="bi bi-shield-lock"></i>
                <span class="link-text">Hệ thống</span>
                <i class="bi bi-chevron-right sidebar-chevron"></i>
            </button>
            <div class="sidebar-submenu <?= (str_contains($current_script,'users') || str_contains($current_script,'audit')) ? 'open' : '' ?>">
                <div class="sidebar-item">
                    <a class="sidebar-link <?= str_contains($current_script,'users') ? 'active' : '' ?>"
                       href="<?= $base ?>admin/users.php">
                        <i class="bi bi-people-fill"></i>
                        <span class="link-text">Người dùng</span>
                    </a>
                </div>
                <div class="sidebar-item">
                    <a class="sidebar-link <?= str_contains($current_script,'audit_log') ? 'active' : '' ?>"
                       href="<?= $base ?>admin/audit_log.php">
                        <i class="bi bi-journal-text"></i>
                        <span class="link-text">Audit Log</span>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </nav><!-- /sidebar-nav -->

    <!-- Sidebar user footer -->
    <div class="sidebar-footer">
        <div class="sidebar-link" style="cursor:default;pointer-events:none;">
            <div class="user-avatar" style="width:28px;height:28px;font-size:.7rem;flex-shrink:0;"><?= $initials ?></div>
            <div class="user-info" style="min-width:0;line-height:1.3;">
                <!-- [VULNERABILITY] XSS: in $current_name không escape (CWE-79) -->
                <div style="font-size:.8rem;font-weight:600;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= $current_name ?></div>
                <div style="font-size:.7rem;color:#64748b;"><?= $current_role ?></div>
            </div>
        </div>
    </div>

</aside><!-- /sidebar -->


<!-- ========== MAIN WRAPPER ========== -->
<div class="main-wrapper" id="mainWrapper">

    <!-- TOPBAR -->
    <header class="topbar">
        <!-- Toggle sidebar -->
        <button class="topbar-toggle" id="sidebarToggle" title="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>

        <!-- Page title / breadcrumb -->
        <div class="topbar-breadcrumb">
            <div class="page-title"><?= isset($page_title) ? $page_title : 'EMS' ?></div>
        </div>

        <!-- Right actions -->
        <div class="topbar-actions">
            <a class="topbar-icon-btn" href="<?= $base ?>admin/employees/add.php" title="Thêm nhân viên">
                <i class="bi bi-person-plus"></i>
            </a>

            <!-- User dropdown -->
            <div class="dropdown user-dropdown">
                <a class="dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar"><?= $initials ?></div>
                    <!-- [VULNERABILITY] XSS: $current_name không escape (CWE-79) -->
                    <span class="d-none d-md-inline"><?= $current_name ?></span>
                    <span class="role-badge <?= $current_role === 'admin' ? 'admin' : '' ?>"><?= $current_role ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <div class="px-3 py-2 border-bottom mb-1">
                            <div style="font-weight:600;font-size:.85rem;color:var(--text-primary);"><?= $current_name ?></div>
                            <div style="font-size:.75rem;color:var(--text-muted);"><?= $current_user ?></div>
                        </div>
                    </li>
                    <li><a class="dropdown-item" href="<?= $base ?>user/profile.php"><i class="bi bi-person me-2"></i>Hồ sơ</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="<?= $base ?>auth/logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header><!-- /topbar -->

    <!-- PAGE CONTENT START -->
    <div class="page-content">
        <div class="container-fluid">

<?php if (isset($_GET['msg'])): ?>
    <!-- [VULNERABILITY] XSS: $_GET['msg'] in trực tiếp không escape (CWE-79) -->
    <div class="alert alert-success alert-dismissible fade show mb-3">
        <i class="bi bi-check-circle me-2"></i><?= $_GET['msg'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (isset($_GET['err'])): ?>
    <!-- [VULNERABILITY] XSS reflected từ URL param 'err' (CWE-79) -->
    <div class="alert alert-danger alert-dismissible fade show mb-3">
        <i class="bi bi-exclamation-triangle me-2"></i><?= $_GET['err'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
