<?php
// admin/audit_log.php
// [VULNERABILITY] Broken Access Control (CWE-284): Không kiểm tra role
session_start();
require_once '../config/db.php';
$base_url   = '../';
$page_title = 'Audit Log';
require_once '../includes/header.php';

// [VULNERABILITY] SQL Injection trong filter (CWE-89)
$user_filter = isset($_GET['user_id']) ? $_GET['user_id'] : '';
$where = "WHERE 1=1";
if ($user_filter != '') {
    $where .= " AND user_id=" . $user_filter;  // No intval, no parameterization
}

$sql     = "SELECT al.*, u.username FROM audit_log al LEFT JOIN users u ON al.user_id=u.id " . $where . " ORDER BY al.created_at DESC LIMIT 200";
$log_res = mysqli_query($conn, $sql);
?>

<div class="page-header">
    <h4><i class="bi bi-journal-text"></i>Audit Log</h4>
    <div>
        <a href="audit_log.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Xóa lọc
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Người dùng</th>
                        <th>Hành động</th>
                        <th>Chi tiết</th>
                        <th>IP Address</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($log = mysqli_fetch_assoc($log_res)): ?>
                <tr>
                    <!-- [VULNERABILITY] XSS: log data in trực tiếp (CWE-79) -->
                    <!-- Nếu IP, detail, username chứa script sẽ được execute -->
                    <td><?= $log['id'] ?></td>
                    <td>
                        <a href="audit_log.php?user_id=<?= $log['user_id'] ?>">
                            <?= $log['username'] ?? 'N/A' ?>
                        </a>
                        <!-- [VULNERABILITY] XSS trong href (CWE-79) -->
                    </td>
                    <td>
                        <?php
                        $badge = ['LOGIN'=>'success','LOGOUT'=>'secondary','DELETE'=>'danger','UPDATE'=>'warning'];
                        ?>
                        <span class="badge bg-<?= $badge[$log['action']] ?? 'info' ?>">
                            <?= $log['action'] ?>
                        </span>
                    </td>
                    <td><?= $log['detail'] ?></td>
                    <!-- [VULNERABILITY] XSS: IP address in trực tiếp (CWE-79) -->
                    <!-- Attacker có thể inject XSS vào IP header -->
                    <td><code><?= $log['ip_address'] ?></code></td>
                    <td><?= $log['created_at'] ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
