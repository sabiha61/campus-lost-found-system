<?php
session_start();
require_once "../db.php";
require_once "../includes/pagination.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

function esc($v) {
    return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8");
}

$total = (int)($conn->query("SELECT COUNT(*) AS total FROM activity_logs")->fetch_assoc()["total"] ?? 0);
$pagination = pagination_from_request($total, 15);
$perPage = $pagination["per_page"];
$offset = $pagination["offset"];

// Fetch activity logs with scalar subqueries for user name and role
$stmt = $conn->prepare("
    SELECT
        l.log_id,
        l.action,
        l.entity_type,
        l.entity_id,
        l.details,
        l.created_at,
        (SELECT u.name FROM users u WHERE u.user_id = l.user_id) AS user_name,
        (SELECT u.role FROM users u WHERE u.user_id = l.user_id) AS user_role
    FROM activity_logs l
    ORDER BY l.created_at DESC, l.log_id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $perPage, $offset);
$stmt->execute();
$logs = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Activity Logs | CampusFind Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .an-wrap { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        .an-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .an-card { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .an-table { width: 100%; border-collapse: collapse; }
        .an-table th, .an-table td { padding: 10px 12px; border-bottom: 1px solid #eee; text-align: left; }
        .an-table th { background: #f8f9fb; font-weight: 600; }
        .an-btn { padding: 8px 14px; background: #2563eb; color: #fff; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
<div class="an-wrap">
    <div class="an-head">
        <h1>Activity Logs</h1>
        <a href="admin_dashboard.php" class="an-btn">Back to Dashboard</a>
    </div>

    <div class="an-card">
        <?php if ($logs && $logs->num_rows > 0): ?>
            <table class="an-table">
                <tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th></tr>
                <?php while ($log = $logs->fetch_assoc()): ?>
                    <tr>
                        <td><?= esc($log["created_at"]) ?></td>
                        <td><?= esc($log["user_name"] ?? "Unknown") ?> (<?= esc($log["user_role"] ?? "") ?>)</td>
                        <td><?= esc($log["action"]) ?></td>
                        <td><?= esc($log["entity_type"] ?? "—") ?> <?= !empty($log["entity_id"]) ? "#" . (int)$log["entity_id"] : "" ?></td>
                        <td><?= esc($log["details"] ?? "—") ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
            <?= render_pagination("admin_logs.php", $pagination) ?>
        <?php else: ?>
            <p>No activity recorded yet. Submit a claim or approve a return to see the Trigger log it automatically.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>