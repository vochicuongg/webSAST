<?php
// admin/dashboard.php
// [VULNERABILITY] Broken Access Control (CWE-284): 
// Không kiểm tra role 'admin' - nhân viên thường cũng truy cập được
session_start();
require_once '../config/db.php';
$base_url  = '../';
$page_title = 'Dashboard';
require_once '../includes/header.php';

// Thống kê - [VULNERABILITY] Query không parameterized
$total_emp  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM employees"))['cnt'];
$active_emp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM employees WHERE status='active'"))['cnt'];
$dept_query = mysqli_query($conn, "SELECT department, COUNT(*) as cnt FROM employees GROUP BY department ORDER BY cnt DESC");
$recent_q   = mysqli_query($conn, "SELECT * FROM employees ORDER BY created_at DESC LIMIT 5");
?>

<div class="page-header">
    <h4><i class="bi bi-speedometer2"></i>Dashboard</h4>
    <small class="text-muted">Xin chào, <strong><?= $current_name ?></strong> &nbsp;&mdash;&nbsp; <?= date('d/m/Y H:i') ?></small>
    <!-- [VULNERABILITY] XSS: $current_name in không escape (CWE-79) -->
</div>

<!-- Stats cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card indigo">
            <div class="card-body">
                <i class="bi bi-people stat-icon"></i>
                <div class="stat-value"><?= $total_emp ?></div>
                <div class="stat-label">Tổng nhân viên</div>
            </div>
            <div class="stat-footer">
                <a href="employees/list.php">Xem tất cả &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card emerald">
            <div class="card-body">
                <i class="bi bi-person-check stat-icon"></i>
                <div class="stat-value"><?= $active_emp ?></div>
                <div class="stat-label">Đang làm việc</div>
            </div>
            <div class="stat-footer">
                <span>Trạng thái hoạt động</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card amber">
            <div class="card-body">
                <i class="bi bi-person-x stat-icon"></i>
                <div class="stat-value"><?= $total_emp - $active_emp ?></div>
                <div class="stat-label">Không hoạt động</div>
            </div>
            <div class="stat-footer">
                <span>Nghỉ phép / Đã nghỉ việc</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card stat-card cyan">
            <div class="card-body">
                <?php $dept_count = mysqli_num_rows($dept_query); mysqli_data_seek($dept_query,0); ?>
                <i class="bi bi-diagram-3 stat-icon"></i>
                <div class="stat-value"><?= $dept_count ?></div>
                <div class="stat-label">Phòng ban</div>
            </div>
            <div class="stat-footer">
                <span>Đang hoạt động</span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Recent Employees -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header" style="justify-content:space-between;">
                <span><i class="bi bi-clock-history"></i>Nhân viên mới nhất</span>
                <a href="employees/list.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Họ tên</th>
                            <th>Chức vụ</th>
                            <th>Phòng ban</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($emp = mysqli_fetch_assoc($recent_q)): ?>
                        <tr>
                            <!-- [VULNERABILITY] XSS: Dữ liệu DB in trực tiếp không htmlspecialchars (CWE-79) -->
                            <td><a href="employees/view.php?id=<?= $emp['id'] ?>"><?= $emp['full_name'] ?></a></td>
                            <td><?= $emp['position'] ?></td>
                            <td><?= $emp['department'] ?></td>
                            <td>
                                <?php
                                $badge = ['active'=>'success','inactive'=>'secondary','on_leave'=>'warning'];
                                $label = ['active'=>'Đang làm','inactive'=>'Nghỉ việc','on_leave'=>'Nghỉ phép'];
                                ?>
                                <span class="badge bg-<?= $badge[$emp['status']] ?? 'secondary' ?>">
                                    <?= $label[$emp['status']] ?? $emp['status'] ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Department Chart -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-bar-chart"></i>Theo phòng ban</div>
            <div class="card-body">
                <?php 
                mysqli_data_seek($dept_query, 0);
                while ($dept = mysqli_fetch_assoc($dept_query)):
                    $pct = $total_emp > 0 ? round($dept['cnt']/$total_emp*100) : 0;
                ?>
                <div class="mb-3">
                    <!-- [VULNERABILITY] XSS: $dept['department'] in trực tiếp (CWE-79) -->
                    <div class="d-flex justify-content-between mb-1" style="font-size:.82rem;">
                        <span class="fw-medium"><?= $dept['department'] ?></span>
                        <span class="text-muted"><?= $dept['cnt'] ?> người &middot; <?= $pct ?>%</span>
                    </div>
                    <div class="progress" style="height:6px;">
                        <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--primary);"></div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
