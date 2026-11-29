<?php
session_start();
require_once "../db.php";
require_once "../includes/pagination.php";

// Allow only logged-in admins
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

function esc($v) {
    return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8");
}

// Summary stats for feedback
$avgRow = $conn->query("SELECT COUNT(*) AS total, ROUND(AVG(rating), 2) AS avg_rating FROM feedback")->fetch_assoc();
$average = $avgRow["avg_rating"] !== null ? $avgRow["avg_rating"] : "—";
$totalFeedback = (int)($avgRow["total"] ?? 0);

$pagination = pagination_from_request($totalFeedback, 12);
$perPage = $pagination["per_page"];
$offset = $pagination["offset"];

// Fetch feedback list using scalar subqueries for student and item details
$stmt = $conn->prepare("
    SELECT
        f.feedback_id,
        f.rating,
        f.comment,
        f.created_at,
        f.item_id,
        (SELECT u.name FROM users u WHERE u.user_id = f.user_id) AS student_name,
        (SELECT u.student_id FROM users u WHERE u.user_id = f.user_id) AS student_id,
        (SELECT i.item_name FROM items i WHERE i.item_id = f.item_id) AS item_name
    FROM feedback f
    ORDER BY f.created_at DESC, f.feedback_id DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $perPage, $offset);
$stmt->execute();
$rows = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Feedback | CampusFind Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .an-wrap { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        .an-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .an-stats { display: flex; gap: 16px; margin-bottom: 20px; }
        .an-stat { background: #fff; border-radius: 12px; padding: 16px 24px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .an-stat strong { display: block; font-size: 24px; }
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
        <h1>Student Feedback</h1>
        <a href="admin_dashboard.php" class="an-btn">Back to Dashboard</a>
    </div>

    <div class="an-stats">
        <div class="an-stat"><strong><?= esc($average) ?></strong><span>Average Rating</span></div>
        <div class="an-stat"><strong><?= $totalFeedback ?></strong><span>Total Reviews</span></div>
    </div>

    <div class="an-card">
        <?php if ($rows && $rows->num_rows > 0): ?>
            <table class="an-table">
                <tr><th>Date</th><th>Student</th><th>Item</th><th>Rating</th><th>Comment</th></tr>
                <?php while ($row = $rows->fetch_assoc()): ?>
                    <tr>
                        <td><?= esc($row["created_at"]) ?></td>
                        <td><?= esc($row["student_name"] ?? "Unknown") ?> (<?= esc($row["student_id"] ?? "") ?>)</td>
                        <td><?= esc($row["item_name"] ?? "Removed item") ?></td>
                        <td><?= (int)$row["rating"] ?> / 5</td>
                        <td><?= nl2br(esc($row["comment"] ?? "—")) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
            <?= render_pagination("admin_feedback.php", $pagination) ?>
        <?php else: ?>
            <p>No feedback has been submitted yet.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>