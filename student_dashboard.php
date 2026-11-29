
<?php
session_start();

require_once "db.php";
require_once "includes/csrf.php";
require_once "includes/notifications.php";

// Student access check
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$student_name = $_SESSION["name"] ?? "Student";

function dashboardEscape($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Navbar values
$navRole = strtolower(trim($_SESSION["role"] ?? ""));
$navName = $student_name;
$navDashboard = "student_dashboard.php";
$navClaims = "my_claims.php";

$navInitial = function_exists("mb_substr")
    ? mb_strtoupper(mb_substr($navName, 0, 1))
    : strtoupper(substr($navName, 0, 1));

// Notifications
$notifications = getUnreadNotifications($conn, $user_id);
$unreadCount = getUnreadCount($conn, $user_id);

// Item statistics
$itemStats = [
    "total_items" => 0,
    "lost_items" => 0,
    "found_items" => 0
];

$itemQuery = $conn->prepare(
    "SELECT
        COUNT(*) AS total_items,
        COALESCE(SUM(CASE WHEN post_type = 'Lost' THEN 1 ELSE 0 END), 0) AS lost_items,
        COALESCE(SUM(CASE WHEN post_type = 'Found' THEN 1 ELSE 0 END), 0) AS found_items
     FROM items
     WHERE user_id = ?"
);

if ($itemQuery) {
    $itemQuery->bind_param("i", $user_id);
    $itemQuery->execute();

    $result = $itemQuery->get_result()->fetch_assoc();

    if ($result) {
        $itemStats = $result;
    }

    $itemQuery->close();
}

// Claim statistics
$claimStats = [
    "total_claims" => 0,
    "approved_claims" => 0
];

$claimQuery = $conn->prepare(
    "SELECT
        COUNT(*) AS total_claims,
        COALESCE(SUM(CASE WHEN claim_status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved_claims
     FROM claims
     WHERE user_id = ?"
);

if ($claimQuery) {
    $claimQuery->bind_param("i", $user_id);
    $claimQuery->execute();

    $result = $claimQuery->get_result()->fetch_assoc();

    if ($result) {
        $claimStats = $result;
    }

    $claimQuery->close();
}

// Recent posts
$recentItems = $conn->prepare(
    "SELECT item_id, item_name, post_type, location, item_date, status
     FROM items
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 5"
);

$recentItemsResult = null;

if ($recentItems) {
    $recentItems->bind_param("i", $user_id);
    $recentItems->execute();
    $recentItemsResult = $recentItems->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | CampusFind</title>

    <link rel="stylesheet" href="style.css?v=21">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="cf-home-pro ha-body sp-body">

<!-- Sidebar toggle -->
<input type="checkbox" id="cf-sidebar-check" class="cf-sidebar-check">

<!-- Sidebar -->
<aside class="cf-sidebar">

    <div class="cf-sidebar-brand">

        <a href="index.php" class="logo">
            Campus<span>Find</span>
        </a>

        <label for="cf-sidebar-check"
               class="cf-sidebar-close"
               aria-label="Close sidebar">
            &times;
        </label>

    </div>

    <p class="cf-home-menu-label">MAIN MENU</p>

    <nav class="cf-sidebar-nav">

        <a href="index.php">
            <span class="cf-nav-icon">⌂</span>
            Home
        </a>

        <a href="items.php">
            <span class="cf-nav-icon">▤</span>
            Browse All Items
        </a>

        <a href="items.php?post_type=Lost">
            <span class="cf-nav-icon">⌕</span>
            Lost Items
        </a>

        <a href="items.php?post_type=Found">
            <span class="cf-nav-icon">✓</span>
            Found Items
        </a>

        <div class="cf-sidebar-divider"></div>

        <p class="cf-home-menu-label">MY ACCOUNT</p>

        <a href="student_dashboard.php" class="active">
            <span class="cf-nav-icon">▦</span>
            Dashboard
        </a>

        <a href="profile.php">
            <span class="cf-nav-icon">◉</span>
            My Profile
        </a>

        <a href="my_items.php">
            <span class="cf-nav-icon">▣</span>
            My Posted Items
        </a>

        <a href="saved_items.php">
            <span class="cf-nav-icon">☆</span>
            Saved Items
        </a>

        <a href="my_claims.php">
            <span class="cf-nav-icon">♧</span>
            My Claims
        </a>

        <div class="cf-sidebar-divider"></div>

        <a href="logout.php" class="cf-logout-link">
            <span class="cf-nav-icon">↪</span>
            Logout
        </a>

    </nav>

    <div class="cf-sidebar-bottom">
        CampusFind · Lost & Found
    </div>

</aside>

<label for="cf-sidebar-check"
       class="cf-sidebar-overlay"
       aria-label="Close sidebar">
</label>


<div class="cf-page-shell ha-page sp-page">

    <!-- Navbar: same as Browse Items -->
    <header class="ha-nav">

        <div class="ha-container ha-nav-inner">

            <div class="ha-nav-left">

                <label for="cf-sidebar-check"
                       class="ha-menu-btn"
                       aria-label="Open menu">
                    <i class="fa-solid fa-bars-staggered"></i>
                </label>

                <a href="index.php" class="ha-logo">
                    <span class="ha-logo-mark">
                        <i class="fa-solid fa-magnifying-glass-location"></i>
                    </span>

                    <span class="ha-logo-text">
                        Campus<b>Find</b>
                    </span>
                </a>

            </div>

            <nav class="ha-links" aria-label="Main">

                <a href="index.php">Home</a>
                <a href="items.php">Browse</a>
                <a href="index.php#how-it-works">How it works</a>
                <a href="index.php#recent">Recent</a>
                <a href="student_dashboard.php" class="active">Dashboard</a>

            </nav>

            <div class="ha-actions">

                <a href="student_dashboard.php"
                   class="ha-user"
                   title="<?= dashboardEscape($navName) ?>">

                    <span class="ha-avatar">
                        <?= dashboardEscape($navInitial) ?>
                    </span>

                    <span class="ha-user-name">
                        <?= dashboardEscape($navName) ?>
                    </span>

                </a>

                <a href="logout.php"
                   class="ha-btn ha-btn-line ha-btn-sm"
                   title="Logout">

                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>

                </a>

            </div>

        </div>

    </header>


    <main>

        <!-- Hero: same background and overlay as Browse Items -->
        <section class="sp-hero dashboard-hero">

            <div class="ha-container sp-hero-inner">

                <nav class="sp-crumbs ha-fade" aria-label="Breadcrumb">

                    <a href="index.php">
                        <i class="fa-solid fa-house"></i>
                        Home
                    </a>

                    <i class="fa-solid fa-chevron-right"></i>

                    <span>Student Dashboard</span>

                </nav>

                <h1 class="ha-fade" style="--d: 0.08s">
                    Student <span>Dashboard</span>
                </h1>

                <p class="sp-hero-lead ha-fade" style="--d: 0.16s">
                    Welcome back,
                    <strong><?= dashboardEscape($student_name) ?></strong>!
                    Manage your reports, claims and campus activities in one place.
                </p>

            </div>

        </section>


        <!-- Dashboard content -->
        <div class="ha-container dashboard-content">

            <!-- Statistics -->
            <section class="dashboard-section">

                <div class="sp-summary dashboard-summary">

                    <div class="sp-summary-stat">

                        <span class="dashboard-summary-icon">
                            <i class="fa-solid fa-chart-line"></i>
                        </span>

                        <span>
                            <small>Your Activity Overview</small>
                            <strong>Dashboard Summary</strong>
                        </span>

                    </div>

                    <div class="dashboard-summary-note">
                        <i class="fa-regular fa-calendar-check"></i>
                        Your CampusFind activity
                    </div>

                </div>


                <div class="dashboard-stat-grid">

                    <div class="dashboard-stat-card">
                        <div class="dashboard-stat-icon stat-blue">
                            <i class="fa-solid fa-box-open"></i>
                        </div>
                        <div>
                            <span>Total Items Posted</span>
                            <strong><?= (int)$itemStats["total_items"] ?></strong>
                        </div>
                    </div>


                    <div class="dashboard-stat-card">
                        <div class="dashboard-stat-icon stat-orange">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>
                        <div>
                            <span>Lost Items</span>
                            <strong><?= (int)$itemStats["lost_items"] ?></strong>
                        </div>
                    </div>


                    <div class="dashboard-stat-card">
                        <div class="dashboard-stat-icon stat-green">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <div>
                            <span>Found Items</span>
                            <strong><?= (int)$itemStats["found_items"] ?></strong>
                        </div>
                    </div>


                    <div class="dashboard-stat-card">
                        <div class="dashboard-stat-icon stat-purple">
                            <i class="fa-solid fa-hand-holding-heart"></i>
                        </div>
                        <div>
                            <span>Total Claims</span>
                            <strong><?= (int)$claimStats["total_claims"] ?></strong>
                        </div>
                    </div>


                    <div class="dashboard-stat-card">
                        <div class="dashboard-stat-icon stat-teal">
                            <i class="fa-solid fa-check-double"></i>
                        </div>
                        <div>
                            <span>Approved Claims</span>
                            <strong><?= (int)$claimStats["approved_claims"] ?></strong>
                        </div>
                    </div>

                </div>

            </section>


            <!-- Quick Actions -->
            <section class="dashboard-section">

                <div class="dashboard-heading">

                    <div>
                        <span class="dashboard-kicker">SHORTCUTS</span>
                        <h2>Quick Actions</h2>
                        <p>Quick access to your CampusFind activities.</p>
                    </div>

                </div>


                <div class="dashboard-action-grid">

                    <a href="report.php" class="dashboard-action-card">

                        <span class="dashboard-action-icon action-teal">
                            <i class="fa-solid fa-plus"></i>
                        </span>

                        <strong>Report an Item</strong>
                        <small>Submit a lost or found report</small>

                        <i class="fa-solid fa-arrow-right dashboard-action-arrow"></i>

                    </a>


                    <a href="my_items.php" class="dashboard-action-card">

                        <span class="dashboard-action-icon action-blue">
                            <i class="fa-solid fa-box"></i>
                        </span>

                        <strong>My Posted Items</strong>
                        <small>Manage your submitted reports</small>

                        <i class="fa-solid fa-arrow-right dashboard-action-arrow"></i>

                    </a>


                    <a href="my_claims.php" class="dashboard-action-card">

                        <span class="dashboard-action-icon action-purple">
                            <i class="fa-solid fa-hand-holding-heart"></i>
                        </span>

                        <strong>My Claims</strong>
                        <small>Track your claim requests</small>

                        <i class="fa-solid fa-arrow-right dashboard-action-arrow"></i>

                    </a>


                    <a href="saved_items.php" class="dashboard-action-card">

                        <span class="dashboard-action-icon action-orange">
                            <i class="fa-solid fa-bookmark"></i>
                        </span>

                        <strong>Saved Items</strong>
                        <small>View your bookmarked items</small>

                        <i class="fa-solid fa-arrow-right dashboard-action-arrow"></i>

                    </a>

                </div>

            </section>


            <!-- Notifications -->
            <section class="dashboard-section">

                <div class="dashboard-heading dashboard-heading-row">

                    <div>
                        <span class="dashboard-kicker">LATEST UPDATES</span>
                        <h2>
                            <i class="fa-regular fa-bell"></i>
                            Notifications
                        </h2>
                        <p>Updates about your claims and activities.</p>
                    </div>

                    <span class="dashboard-unread">
                        <?= (int)$unreadCount ?> Unread
                    </span>

                </div>


                <div class="dashboard-panel">

                    <?php if (!empty($notifications)): ?>

                        <?php foreach ($notifications as $note): ?>

                            <div class="dashboard-notification">

                                <span class="dashboard-notification-icon">
                                    <i class="fa-solid fa-bell"></i>
                                </span>

                                <div class="dashboard-notification-body">

                                    <strong>
                                        <?= dashboardEscape($note["title"]) ?>
                                    </strong>

                                    <p>
                                        <?= dashboardEscape($note["message"]) ?>
                                    </p>

                                    <small>
                                        <i class="fa-regular fa-clock"></i>

                                        <?= date(
                                            "d M Y, h:i A",
                                            strtotime($note["created_at"])
                                        ) ?>
                                    </small>

                                </div>

                            </div>

                        <?php endforeach; ?>


                        <form method="POST"
                              action="mark_notifications_read.php"
                              class="dashboard-read-form">

                            <?= csrf_field() ?>

                            <button type="submit" class="ha-btn ha-btn-teal ha-btn-sm">
                                <i class="fa-solid fa-check-double"></i>
                                Mark All as Read
                            </button>

                        </form>

                    <?php else: ?>

                        <div class="dashboard-empty">

                            <span>
                                <i class="fa-regular fa-bell-slash"></i>
                            </span>

                            <h3>No new notifications</h3>

                            <p>
                                You're all caught up. New updates will appear here.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </section>


            <!-- Recent Posts -->
            <section class="dashboard-section">

                <div class="dashboard-heading dashboard-heading-row">

                    <div>
                        <span class="dashboard-kicker">YOUR REPORTS</span>
                        <h2>My Recent Posts</h2>
                        <p>Your five most recently submitted items.</p>
                    </div>

                    <a href="my_items.php" class="dashboard-view-all">
                        View All
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>


                <div class="dashboard-table-panel">

                    <?php if ($recentItemsResult && $recentItemsResult->num_rows > 0): ?>

                        <div class="dashboard-table-scroll">

                            <table class="dashboard-table">

                                <thead>
                                    <tr>
                                        <th>Item Name</th>
                                        <th>Type</th>
                                        <th>Location</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php while ($item = $recentItemsResult->fetch_assoc()): ?>

                                        <tr>

                                            <td class="dashboard-item-title">
                                                <?= dashboardEscape($item["item_name"]) ?>
                                            </td>

                                            <td>
                                                <span class="dashboard-type <?= strtolower($item["post_type"]) === "lost" ? "dashboard-lost" : "dashboard-found" ?>">
                                                    <?= dashboardEscape($item["post_type"]) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <i class="fa-solid fa-location-dot dashboard-location-icon"></i>
                                                <?= dashboardEscape($item["location"]) ?>
                                            </td>

                                            <td>
                                                <?= dashboardEscape($item["item_date"]) ?>
                                            </td>

                                            <td>
                                                <span class="dashboard-status">
                                                    <?= dashboardEscape($item["status"]) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <a href="item_details.php?id=<?= (int)$item["item_id"] ?>"
                                                   class="dashboard-view-link">
                                                    View
                                                </a>
                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="dashboard-empty">

                            <span>
                                <i class="fa-solid fa-box-open"></i>
                            </span>

                            <h3>No items posted yet</h3>

                            <p>Your reported items will appear here.</p>

                            <a href="report.php" class="ha-btn ha-btn-teal ha-btn-sm">
                                <i class="fa-solid fa-plus"></i>
                                Report Your First Item
                            </a>

                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </div>

    </main>

</div>

<?php
if ($recentItems) {
    $recentItems->close();
}
?>

</body>
</html>
