<?php
session_start();
require_once "../db.php";

// Admin login check
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Dashboard statistics
$total_users = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role='student'"
)->fetch_assoc()["total"];

$total_items = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM items"
)->fetch_assoc()["total"];

$total_lost = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM items WHERE post_type='Lost'"
)->fetch_assoc()["total"];

$total_found = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM items WHERE post_type='Found'"
)->fetch_assoc()["total"];

$total_claims = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM claims"
)->fetch_assoc()["total"];

$pending_claims = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status='Pending'"
)->fetch_assoc()["total"];

$approved_claims = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status='Approved'"
)->fetch_assoc()["total"];

$rejected_claims = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE claim_status='Rejected'"
)->fetch_assoc()["total"];

$returned_items = (int) $conn->query(
    "SELECT COUNT(*) AS total FROM items WHERE status='Returned'"
)->fetch_assoc()["total"];

// Claim percentages
$pending_percent = $total_claims > 0
    ? round(($pending_claims / $total_claims) * 100, 1)
    : 0;

$approved_percent = $total_claims > 0
    ? round(($approved_claims / $total_claims) * 100, 1)
    : 0;

$rejected_percent = $total_claims > 0
    ? round(($rejected_claims / $total_claims) * 100, 1)
    : 0;

// Recent items
$recent_items = $conn->query(
    "SELECT item_name, post_type, location, status, created_at
     FROM items
     ORDER BY created_at DESC
     LIMIT 5"
);

$admin_name = htmlspecialchars(
    $_SESSION["name"] ?? "Admin",
    ENT_QUOTES,
    "UTF-8"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | CampusFind</title>

    <link rel="stylesheet" href="../style.css">
</head>

<body class="adm-body">

<div class="adm-layout">

    <!-- SIDEBAR -->
    <aside class="adm-sidebar">

        <div class="adm-brand">

            <div class="adm-brand-icon">C</div>

            <div>
                <h2>Campus<span>Find</span></h2>
                <p>ADMIN PANEL</p>
            </div>

        </div>

        <div class="adm-nav-title">
            MAIN MENU
        </div>

        <nav class="adm-navigation">

            <!-- Dashboard -->
            <a href="admin_dashboard.php"
               class="adm-nav-link active">

                <span>▦</span>
                Dashboard

            </a>

            <!-- User Management -->
            <a href="admin_users.php"
               class="adm-nav-link">

                <span>♙</span>
                User Management

            </a>

            <!-- Item Management - NEW -->
            <a href="admin_items.php"
               class="adm-nav-link">

                <span>▣</span>
                Item Management

            </a>

            <!-- Claim Management -->
            <a href="admin_claims.php"
               class="adm-nav-link">

                <span>▤</span>
                Claim Management

            </a>
                        <!-- Database Analytics -->
            <a href="admin_analytics.php"
               class="adm-nav-link">
                <span>📊</span>
                Analytics
            </a>

                        <!-- Activity Logs -->
            <a href="admin_logs.php"
               class="adm-nav-link">
                <span>☰</span>
                Activity Logs
            </a>

                        <!-- Student Feedback -->
            <a href="admin_feedback.php"
               class="adm-nav-link">
                <span>★</span>
                Feedback
            </a>
            
            <!-- View Website -->
            <a href="../index.php"
               class="adm-nav-link">

                <span>⌂</span>
                View Website

            </a>

        </nav>


        <!-- SIDEBAR BOTTOM -->
        <div class="adm-sidebar-bottom">

            <div class="adm-admin-profile">

                <div class="adm-admin-avatar">
                    A
                </div>

                <div>
                    <strong>Administrator</strong>
                    <p>System Admin</p>
                </div>

            </div>

            <a href="../logout.php"
               class="adm-logout">

                ↪ Logout

            </a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="adm-main">

        <!-- TOPBAR -->
        <header class="adm-topbar">

            <div>

                <span class="adm-top-label">
                    CAMPUS LOST & FOUND
                </span>

                <h1>Dashboard Overview</h1>

                <p>
                    Welcome back, <?= $admin_name ?>!
                    Here's your system overview.
                </p>

            </div>

            <div class="adm-top-profile">

                <div class="adm-top-avatar">
                    A
                </div>

                <div>

                    <strong>
                        <?= $admin_name ?>
                    </strong>

                    <span>
                        Administrator
                    </span>

                </div>

            </div>

        </header>


        <!-- WELCOME BANNER -->
        <section class="adm-welcome">

            <div class="adm-welcome-content">

                <span class="adm-welcome-tag">
                    ADMIN CONTROL CENTER
                </span>

                <h2>
                    Manage your campus
                    lost & found system
                </h2>

                <p>
                    Monitor activities, manage students,
                    review claims and track reported items
                    from one dashboard.
                </p>

                <!-- Updated button -->
                <a href="admin_items.php"
                   class="adm-welcome-btn">

                    Manage Items →

                </a>

            </div>

            <div class="adm-welcome-decoration">
                ◈
            </div>

        </section>


        <!-- STATISTICS HEADING -->
        <div class="adm-section-heading">

            <div>

                <h2>System Statistics</h2>

                <p>
                    Current overview of your system
                </p>

            </div>

            <span class="adm-section-tag">
                Live Database Data
            </span>

        </div>


        <!-- STATISTICS CARDS -->
        <section class="adm-stats-grid">

            <!-- Total Students -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-students">
                    ♙
                </div>

                <span>Total Students</span>

                <h3><?= $total_users ?></h3>

                <p>Registered student accounts</p>

            </div>


            <!-- Total Items -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-items">
                    ▦
                </div>

                <span>Total Items</span>

                <h3><?= $total_items ?></h3>

                <p>All reported items</p>

            </div>


            <!-- Lost Items -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-lost">
                    ⌕
                </div>

                <span>Lost Items</span>

                <h3><?= $total_lost ?></h3>

                <p>Total lost reports</p>

            </div>


            <!-- Found Items -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-found">
                    ✓
                </div>

                <span>Found Items</span>

                <h3><?= $total_found ?></h3>

                <p>Total found reports</p>

            </div>


            <!-- Total Claims -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-claims">
                    ▤
                </div>

                <span>Total Claims</span>

                <h3><?= $total_claims ?></h3>

                <p>Submitted claim requests</p>

            </div>


            <!-- Pending Claims -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-pending">
                    ◷
                </div>

                <span>Pending Claims</span>

                <h3><?= $pending_claims ?></h3>

                <p>Awaiting review</p>

            </div>


            <!-- Approved Claims -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-approved">
                    ✓
                </div>

                <span>Approved Claims</span>

                <h3><?= $approved_claims ?></h3>

                <p>Successfully approved</p>

            </div>


            <!-- Rejected Claims -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-rejected">
                    ×
                </div>

                <span>Rejected Claims</span>

                <h3><?= $rejected_claims ?></h3>

                <p>Rejected requests</p>

            </div>


            <!-- Returned Items -->
            <div class="adm-stat-card">

                <div class="adm-stat-icon icon-returned">
                    ↩
                </div>

                <span>Returned Items</span>

                <h3><?= $returned_items ?></h3>

                <p>Items marked as returned</p>

            </div>

        </section>


        <!-- ANALYTICS AND QUICK MANAGEMENT -->
        <section class="adm-bottom-grid">

            <!-- CLAIM ANALYTICS -->
            <div class="adm-content-card">

                <div class="adm-card-header">

                    <h2>Claim Analytics</h2>

                    <p>
                        Claim status distribution
                    </p>

                </div>


                <!-- Pending Progress -->
                <div class="adm-progress-item">

                    <div class="adm-progress-info">

                        <span>Pending Claims</span>

                        <strong>
                            <?= $pending_percent ?>%
                        </strong>

                    </div>

                    <div class="adm-progress-track">

                        <div
                            class="adm-progress-fill pending"
                            style="width: <?= $pending_percent ?>%"
                        ></div>

                    </div>

                </div>


                <!-- Approved Progress -->
                <div class="adm-progress-item">

                    <div class="adm-progress-info">

                        <span>Approved Claims</span>

                        <strong>
                            <?= $approved_percent ?>%
                        </strong>

                    </div>

                    <div class="adm-progress-track">

                        <div
                            class="adm-progress-fill approved"
                            style="width: <?= $approved_percent ?>%"
                        ></div>

                    </div>

                </div>


                <!-- Rejected Progress -->
                <div class="adm-progress-item">

                    <div class="adm-progress-info">

                        <span>Rejected Claims</span>

                        <strong>
                            <?= $rejected_percent ?>%
                        </strong>

                    </div>

                    <div class="adm-progress-track">

                        <div
                            class="adm-progress-fill rejected"
                            style="width: <?= $rejected_percent ?>%"
                        ></div>

                    </div>

                </div>

            </div>


            <!-- QUICK MANAGEMENT -->
            <div class="adm-content-card">

                <div class="adm-card-header">

                    <h2>Quick Management</h2>

                    <p>
                        Frequently used admin actions
                    </p>

                </div>

                <div class="adm-quick-links">

                    <!-- Manage Users -->
                    <a href="admin_users.php">

                        <span class="adm-quick-icon">
                            ♙
                        </span>

                        <span>

                            <strong>
                                Manage Users
                            </strong>

                            <small>
                                View and edit students
                            </small>

                        </span>

                        <b>›</b>

                    </a>


                    <!-- Manage Items - NEW -->
                    <a href="admin_items.php">

                        <span class="adm-quick-icon">
                            ▣
                        </span>

                        <span>

                            <strong>
                                Manage Items
                            </strong>

                            <small>
                                View, edit and manage
                                lost & found items
                            </small>

                        </span>

                        <b>›</b>

                    </a>


                    <!-- Manage Claims -->
                    <a href="admin_claims.php">

                        <span class="adm-quick-icon">
                            ▤
                        </span>

                        <span>

                            <strong>
                                Manage Claims
                            </strong>

                            <small>
                                Review student claims
                            </small>

                        </span>

                        <b>›</b>

                    </a>


                    <!-- View Website -->
                    <a href="../index.php">

                        <span class="adm-quick-icon">
                            ⌂
                        </span>

                        <span>

                            <strong>
                                View Website
                            </strong>

                            <small>
                                Open CampusFind homepage
                            </small>

                        </span>

                        <b>›</b>

                    </a>

                </div>

            </div>

        </section>


        <!-- RECENT ITEMS -->
        <section class="adm-content-card adm-recent-section">

            <div class="adm-card-header">

                <h2>Recently Reported Items</h2>

                <p>
                    Latest five lost and found reports
                </p>

            </div>

            <div class="adm-table-wrapper">

                <table class="adm-table">

                    <thead>

                        <tr>
                            <th>Item Name</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Reported</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($recent_items && $recent_items->num_rows > 0): ?>

                        <?php while ($item = $recent_items->fetch_assoc()): ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= htmlspecialchars(
                                            $item["item_name"] ?? "Unnamed Item",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </strong>

                                </td>

                                <td>

                                    <span class="adm-type-badge <?= $item["post_type"] === "Lost" ? "lost" : "found" ?>">

                                        <?= htmlspecialchars(
                                            $item["post_type"] ?? "",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $item["location"] ?? "Not specified",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $item["status"] ?? "",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars(
                                        $item["created_at"] ?? "",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="5"
                                class="adm-empty-table">

                                No recent items found.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- FOOTER -->
        <footer class="adm-footer">

            <span>

                &copy; <?= date("Y") ?> CampusFind.
                Campus Lost & Found Management System.

            </span>

            <span>
                Admin Control Panel
            </span>

        </footer>

    </main>

</div>

</body>
</html>
