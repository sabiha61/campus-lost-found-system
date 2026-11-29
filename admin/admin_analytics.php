<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

function esc($v) {
    return htmlspecialchars((string)($v ?? ""), ENT_QUOTES, "UTF-8");
}

// 1. Nested Subquery (HAVING >= AVG): Categories with above-average item counts
$topCategories = $conn->query("
    SELECT c.category_name, COUNT(i.item_id) AS total_items
    FROM categories c
    JOIN items i ON i.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    HAVING COUNT(i.item_id) >= (
        SELECT AVG(cat_cnt) FROM (
            SELECT COUNT(*) AS cat_cnt FROM items GROUP BY category_id
        ) AS sub
    )
    ORDER BY total_items DESC
");

// 2. View (NOT EXISTS + Scalar Subquery): Active found items with no claims yet
$unclaimed = $conn->query("SELECT * FROM vw_unclaimed_found_items ORDER BY item_date DESC");

// 3. View (Correlated Subqueries): Student activity summary
$userSummary = $conn->query("SELECT * FROM vw_user_activity_summary ORDER BY total_posts DESC, items_recovered DESC");

// 4. IN + Scalar Subquery: Items with high-confidence AI matches (>= 70%)
$highMatches = $conn->query("
    SELECT item_id, item_name, post_type, location,
           (SELECT MAX(m.match_score) FROM ai_matching_cache m WHERE m.source_item_id = items.item_id) AS best_score
    FROM items
    WHERE item_id IN (
        SELECT source_item_id FROM ai_matching_cache WHERE match_score >= 70
    )
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DBMS Analytics | CampusFind Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .an-wrap { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        .an-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .an-card { background: #fff; border-radius: 12px; padding: 20px; margin-bottom: 22px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .an-card h2 { margin: 0 0 12px; font-size: 18px; }
        .an-table { width: 100%; border-collapse: collapse; }
        .an-table th, .an-table td { padding: 10px 12px; border-bottom: 1px solid #eee; text-align: left; }
        .an-table th { background: #f8f9fb; font-weight: 600; }
        .an-btn { padding: 8px 14px; background: #2563eb; color: #fff; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
<div class="an-wrap">
    <div class="an-head">
        <h1>Database Analytics (Subqueries & Views)</h1>
        <a href="admin_dashboard.php" class="an-btn">Back to Dashboard</a>
    </div>

    <div class="an-card">
        <h2>1. Above-Average Categories (Nested Subquery)</h2>
        <table class="an-table">
            <tr><th>Category</th><th>Total Items</th></tr>
            <?php while ($r = $topCategories->fetch_assoc()): ?>
                <tr><td><?= esc($r['category_name']) ?></td><td><?= (int)$r['total_items'] ?></td></tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="an-card">
        <h2>2. Unclaimed Found Items (NOT EXISTS Subquery View)</h2>
        <table class="an-table">
            <tr><th>Item</th><th>Category</th><th>Location</th><th>Reported By</th><th>Date</th></tr>
            <?php while ($r = $unclaimed->fetch_assoc()): ?>
                <tr>
                    <td><?= esc($r['item_name']) ?></td>
                    <td><?= esc($r['category_name']) ?></td>
                    <td><?= esc($r['location']) ?></td>
                    <td><?= esc($r['reported_by'] ?? 'Unknown') ?></td>
                    <td><?= esc($r['item_date']) ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="an-card">
        <h2>3. Student Activity Summary (Correlated Subquery View)</h2>
        <table class="an-table">
            <tr><th>Name</th><th>Student ID</th><th>Posts</th><th>Claims</th><th>Recovered</th><th>Avg Rating</th></tr>
            <?php while ($r = $userSummary->fetch_assoc()): ?>
                <tr>
                    <td><?= esc($r['name']) ?></td>
                    <td><?= esc($r['student_id']) ?></td>
                    <td><?= (int)$r['total_posts'] ?></td>
                    <td><?= (int)$r['total_claims'] ?></td>
                    <td><?= (int)$r['items_recovered'] ?></td>
                    <td><?= esc($r['avg_rating'] ?? '—') ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="an-card">
        <h2>4. High-Confidence AI Matches (IN Subquery)</h2>
        <table class="an-table">
            <tr><th>Item</th><th>Type</th><th>Location</th><th>Best Match Score</th></tr>
            <?php while ($r = $highMatches->fetch_assoc()): ?>
                <tr>
                    <td><?= esc($r['item_name']) ?></td>
                    <td><?= esc($r['post_type']) ?></td>
                    <td><?= esc($r['location']) ?></td>
                    <td><?= (int)$r['best_score'] ?>%</td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>