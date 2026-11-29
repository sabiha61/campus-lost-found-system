<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";

// Only students can access this page.
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// Get only items posted by the logged-in student.
$stmt = $conn->prepare(
    "SELECT
        i.item_id,
        i.item_name,
        i.description,
        i.location,
        i.item_date,
        i.post_type,
        i.status,
        (
            SELECT image_path
            FROM item_images
            WHERE item_id = i.item_id
            LIMIT 1
        ) AS image_path
     FROM items i
     WHERE i.user_id = ?
     ORDER BY i.created_at DESC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$items = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Posted Items | CampusFind</title>

    <link rel="stylesheet" href="style.css?v=12">

    <!-- Icons (Font Awesome via CDN) -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="cf-home-pro ha-body sp-body">

<?php
// Display-only values for the navbar and sidebar (same rules as index.php)
$navRole = strtolower(trim($_SESSION["role"] ?? ""));
$navName = $_SESSION["name"] ?? "User";
$navDashboard = $navRole === "admin" ? "admin/admin_dashboard.php" : "student_dashboard.php";
$navClaims = $navRole === "admin" ? "admin/admin_claims.php" : "my_claims.php";
?>

<!-- Sidebar toggle (CSS-only menu, the menu button sits in the navbar) -->
<input type="checkbox" id="cf-sidebar-check" class="cf-sidebar-check">

<!-- Sidebar (same menu as the home page) -->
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

        <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>">
            <span class="cf-nav-icon">▦</span>
            Dashboard
        </a>

        <?php if ($navRole === "student"): ?>

            <a href="profile.php">
                <span class="cf-nav-icon">◉</span>
                My Profile
            </a>

            <a href="my_items.php" class="active">
                <span class="cf-nav-icon">▣</span>
                My Posted Items
            </a>

            <a href="saved_items.php">
                <span class="cf-nav-icon">☆</span>
                Saved Items
            </a>

        <?php endif; ?>

        <a href="<?= htmlspecialchars($navClaims, ENT_QUOTES, 'UTF-8') ?>">
            <span class="cf-nav-icon">♧</span>
            <?= $navRole === "admin" ? "Manage Claims" : "My Claims" ?>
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

<!-- Sidebar overlay (click to close) -->
<label for="cf-sidebar-check"
       class="cf-sidebar-overlay"
       aria-label="Close sidebar">
</label>

<div class="cf-page-shell ha-page sp-page">

    <!-- ===================== NAVBAR (same as the home page) ===================== -->
    <header class="ha-nav">
        <div class="ha-container ha-nav-inner">

            <div class="ha-nav-left">
                <label for="cf-sidebar-check" class="ha-menu-btn" aria-label="Open menu">
                    <i class="fa-solid fa-bars-staggered"></i>
                </label>

                <a href="index.php" class="ha-logo">
                    <span class="ha-logo-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                    <span class="ha-logo-text">Campus<b>Find</b></span>
                </a>
            </div>

            <nav class="ha-links" aria-label="Main">
                <a href="index.php">Home</a>
                <a href="items.php">Browse</a>
                <a href="index.php#how-it-works">How it works</a>
                <a href="index.php#recent">Recent</a>
                <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>" class="active">Dashboard</a>
            </nav>

            <div class="ha-actions">
                <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>" class="ha-user" title="<?= htmlspecialchars($navName, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="ha-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($navName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="ha-user-name"><?= htmlspecialchars($navName, ENT_QUOTES, 'UTF-8') ?></span>
                </a>

                <a href="logout.php" class="ha-btn ha-btn-line ha-btn-sm" title="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
                </a>
            </div>

        </div>
    </header>

    <main>

        <!-- ===================== COMPACT HERO BAND ===================== -->
        <section class="sp-hero">
            <div class="ha-container sp-hero-inner">

                <nav class="sp-crumbs ha-fade" aria-label="Breadcrumb">
                    <a href="index.php"><i class="fa-solid fa-house"></i> Home</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="student_dashboard.php">Dashboard</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>My posted items</span>
                </nav>

                <h1 class="ha-fade" style="--d: 0.08s">My Posted <span>Items</span></h1>

                <p class="sp-hero-lead ha-fade" style="--d: 0.16s">
                    View all the Lost and Found items you have posted.
                </p>

            </div>
        </section>

        <div class="ha-container sp-content">

            <!-- ===================== SUMMARY BAR (pulled up over the hero) ===================== -->
            <div class="sp-box sp-summary ha-fade" style="--d: 0.22s">

                <div class="sp-summary-stat">
                    <span class="sp-fact-icon"><i class="fa-solid fa-box-archive"></i></span>
                    <span>
                        <small>Total Posts</small>
                        <strong><?= $items->num_rows ?></strong>
                    </span>
                </div>

                <div class="sp-summary-actions">
                    <a href="student_dashboard.php" class="ha-btn ha-btn-outline ha-btn-sm">
                        <i class="fa-solid fa-arrow-left"></i>
                        Back to Dashboard
                    </a>
                    <a href="report.php" class="ha-btn ha-btn-teal ha-btn-sm">
                        <i class="fa-solid fa-plus"></i>
                        Report an Item
                    </a>
                </div>

            </div>

            <!-- ===================== RESULT MESSAGES ===================== -->
            <?php if (isset($_GET["deleted"])): ?>
                <div class="sp-alert sp-alert-success sp-alert-gap">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Item deleted successfully.</span>
                </div>
            <?php elseif (isset($_GET["updated"])): ?>
                <div class="sp-alert sp-alert-success sp-alert-gap">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Item updated successfully.</span>
                </div>
            <?php elseif (($_GET["error"] ?? "") === "returned"): ?>
                <div class="sp-alert sp-alert-error sp-alert-gap">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>Returned items cannot be edited or deleted.</span>
                </div>
            <?php elseif (isset($_GET["error"])): ?>
                <div class="sp-alert sp-alert-error sp-alert-gap">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>Item not found or the action failed. Please try again.</span>
                </div>
            <?php endif; ?>

            <?php if ($items->num_rows > 0): ?>

                <!-- ===================== MY ITEMS GRID (same cards as the home page) ===================== -->
                <div class="ha-grid sp-grid sp-list">

                    <?php while ($item = $items->fetch_assoc()): ?>

                        <?php
                        // Display only: badge colour and status chip colour
                        $is_lost = $item["post_type"] === "Lost";
                        $status_class = "sp-status-" . strtolower(
                            preg_replace("/[^A-Za-z]/", "", $item["status"] ?? "")
                        );
                        ?>

                        <article class="ha-card">

                            <!-- Photo frame: the full photo is shown (contain) over a blurred copy of itself -->
                            <div class="ha-card-media">

                                <?php if (!empty($item["image_path"])): ?>

                                    <img
                                        src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, 'UTF-8') ?>"
                                        alt=""
                                        class="ha-card-backdrop"
                                        aria-hidden="true"
                                        loading="lazy"
                                    >

                                    <img
                                        src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Item Image"
                                        class="ha-card-photo"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <span class="ha-card-noimg">
                                        <i class="fa-regular fa-image"></i>
                                        <small>No photo</small>
                                    </span>

                                <?php endif; ?>

                                <!-- Lost / Found badge -->
                                <span class="ha-badge <?= $is_lost ? "ha-badge-lost" : "ha-badge-found" ?>">
                                    <i class="fa-solid <?= $is_lost ? "fa-circle-exclamation" : "fa-circle-check" ?>"></i>
                                    <?= htmlspecialchars($item["post_type"], ENT_QUOTES, 'UTF-8') ?>
                                </span>

                                <!-- Status chip (Active, Returned, ...) -->
                                <span class="sp-status <?= htmlspecialchars($status_class, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="sp-status-dot"></span>
                                    <?= htmlspecialchars($item["status"], ENT_QUOTES, 'UTF-8') ?>
                                </span>

                            </div>

                            <div class="ha-card-body">

                                <h3><?= htmlspecialchars($item["item_name"], ENT_QUOTES, 'UTF-8') ?></h3>

                                <p class="ha-card-desc">
                                    <?= htmlspecialchars($item["description"], ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <ul class="ha-card-meta">
                                    <li>
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= htmlspecialchars($item["location"], ENT_QUOTES, 'UTF-8') ?>
                                    </li>
                                    <li>
                                        <i class="fa-regular fa-calendar"></i>
                                        <?= htmlspecialchars($item["item_date"], ENT_QUOTES, 'UTF-8') ?>
                                    </li>
                                </ul>

                                <!-- Card footer: Edit + Delete -->
                                <div class="sp-card-foot sp-card-actions">

                                    <a
                                        href="edit_item.php?id=<?= (int)$item["item_id"] ?>"
                                        class="ha-btn ha-btn-outline ha-btn-sm sp-action"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                        Edit
                                    </a>

                                    <form
                                        action="delete_item.php"
                                        method="POST"
                                        class="sp-action-form"
                                        onsubmit="return confirm('Are you sure you want to delete this item?');"
                                    >
                                        <?= csrf_field() ?>
                                        <input
                                            type="hidden"
                                            name="item_id"
                                            value="<?= (int)$item["item_id"] ?>"
                                        >

                                        <button type="submit" class="sp-action sp-btn-danger">
                                            <i class="fa-solid fa-trash-can"></i>
                                            Delete
                                        </button>
                                    </form>

                                </div>

                            </div>

                        </article>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <!-- Nothing posted yet -->
                <div class="ha-empty sp-empty sp-list">

                    <span class="ha-empty-icon"><i class="fa-solid fa-box-open"></i></span>

                    <h3>No Items Posted Yet</h3>

                    <p>You have not reported any Lost or Found items.</p>

                    <div class="sp-empty-actions">
                        <a href="report.php" class="ha-btn ha-btn-teal ha-btn-sm">
                            <i class="fa-solid fa-plus"></i> Report an Item
                        </a>
                        <a href="items.php" class="ha-btn ha-btn-outline ha-btn-sm">
                            Browse Items
                        </a>
                    </div>

                </div>

            <?php endif; ?>

        </div>

    </main>

    <!-- ===================== FOOTER (same as the home page) ===================== -->
    <footer class="ha-footer sp-footer">
        <div class="ha-container ha-footer-grid">

            <div class="ha-footer-brand">
                <a href="index.php" class="ha-logo ha-logo-dark">
                    <span class="ha-logo-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                    <span class="ha-logo-text">Campus<b>Find</b></span>
                </a>
                <p>The campus lost &amp; found system that connects lost belongings with their owners, quickly and safely.</p>
            </div>

            <div class="ha-footer-col">
                <h4>Explore</h4>
                <a href="items.php">Browse items</a>
                <a href="items.php?post_type=Lost">Lost items</a>
                <a href="items.php?post_type=Found">Found items</a>
                <a href="index.php#how-it-works">How it works</a>
            </div>

            <div class="ha-footer-col">
                <h4>Account</h4>
                <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>">Dashboard</a>
                <a href="<?= htmlspecialchars($navClaims, ENT_QUOTES, 'UTF-8') ?>"><?= $navRole === "admin" ? "Manage claims" : "My claims" ?></a>
                <a href="logout.php">Logout</a>
            </div>

            <div class="ha-footer-col">
                <h4>Report</h4>
                <?php if ($navRole === "student"): ?>
                    <a href="report.php?type=Lost">I lost something</a>
                    <a href="report.php?type=Found">I found something</a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>">Go to dashboard</a>
                <?php endif; ?>
            </div>

        </div>

        <div class="ha-container ha-footer-bottom">
            <span>&copy; <?= date("Y") ?> CampusFind. All rights reserved.</span>
            <span>Campus Lost &amp; Found Management System</span>
        </div>
    </footer>

</div>

</body>
</html>

<?php
$stmt->close();
?>