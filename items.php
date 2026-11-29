<?php
session_start();

// Login check
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require "db.php";
require_once "includes/csrf.php";

$user_id = (int) $_SESSION["user_id"];
$role = $_SESSION["role"] ?? "";

// Search and filter
$search = trim($_GET["search"] ?? "");
$post_type = $_GET["post_type"] ?? "";
$category_id = (int) ($_GET["category_id"] ?? 0);

if (!in_array($post_type, ["Lost", "Found"], true)) {
    $post_type = "";
}

// Get saved item IDs for logged-in student
$saved_item_ids = [];

if ($role === "student") {
    $savedStmt = $conn->prepare(
        "SELECT item_id FROM saved_items WHERE user_id = ?"
    );

    $savedStmt->bind_param("i", $user_id);
    $savedStmt->execute();

    $savedResult = $savedStmt->get_result();

    while ($row = $savedResult->fetch_assoc()) {
        $saved_item_ids[] = (int) $row["item_id"];
    }

    $savedStmt->close();
}

// Main item query
$sql = "SELECT items.*, categories.category_name,
        (
            SELECT image_path
            FROM item_images
            WHERE item_images.item_id = items.item_id
            ORDER BY image_id DESC
            LIMIT 1
        ) AS item_image
        FROM items
        LEFT JOIN categories
        ON items.category_id = categories.category_id
        WHERE items.status = 'Active'";

$params = [];
$types = "";

if ($search !== "") {
    $sql .= " AND (
        items.item_name LIKE ?
        OR items.description LIKE ?
        OR items.location LIKE ?
    )";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

    $types .= "sss";
}

if ($post_type !== "") {
    $sql .= " AND items.post_type = ?";

    $params[] = $post_type;
    $types .= "s";
}

if ($category_id > 0) {
    $sql .= " AND items.category_id = ?";

    $params[] = $category_id;
    $types .= "i";
}

$sql .= " ORDER BY items.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query error.");
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$items = $stmt->get_result();

// Get categories
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lost & Found Items | CampusFind</title>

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

        <a href="items.php" class="active">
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

            <a href="my_items.php">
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
                <a href="items.php" class="active">Browse</a>
                <a href="index.php#how-it-works">How it works</a>
                <a href="index.php#recent">Recent</a>
                <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>">Dashboard</a>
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
                    <span>Browse items</span>
                </nav>

                <h1 class="ha-fade" style="--d: 0.08s">Lost &amp; Found <span>Items</span></h1>

                <p class="sp-hero-lead ha-fade" style="--d: 0.16s">
                    Search every active report on campus. Filter by type or category to find a match faster.
                </p>

            </div>
        </section>

        <div class="ha-container sp-content">

            <!-- ===================== SEARCH AND FILTER (pill bar like the home page) ===================== -->
            <form method="GET"
                  action="items.php"
                  class="ha-search sp-filter ha-fade"
                  style="--d: 0.22s"
                  role="search">

                <label class="ha-search-field ha-search-main">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span class="ha-search-text">
                        <small>What</small>
                        <input
                            type="search"
                            name="search"
                            placeholder="Search item name or description..."
                            value="<?= htmlspecialchars(
                                $search,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                    </span>
                </label>

                <label class="ha-search-field">
                    <i class="fa-solid fa-filter"></i>
                    <span class="ha-search-text">
                        <small>Type</small>
                        <select name="post_type">

                            <option value="">All Items</option>

                            <option value="Lost"
                                <?= $post_type === "Lost" ? "selected" : "" ?>>
                                Lost
                            </option>

                            <option value="Found"
                                <?= $post_type === "Found" ? "selected" : "" ?>>
                                Found
                            </option>

                        </select>
                    </span>
                </label>

                <label class="ha-search-field">
                    <i class="fa-solid fa-layer-group"></i>
                    <span class="ha-search-text">
                        <small>Category</small>
                        <select name="category_id">

                            <option value="0">All Categories</option>

                            <?php if ($categories): ?>

                                <?php while (
                                    $category = $categories->fetch_assoc()
                                ): ?>

                                    <option
                                        value="<?= (int) $category["category_id"] ?>"
                                        <?= $category_id ===
                                            (int) $category["category_id"]
                                            ? "selected"
                                            : "" ?>
                                    >
                                        <?= htmlspecialchars(
                                            $category["category_name"],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>

                                <?php endwhile; ?>

                            <?php endif; ?>

                        </select>
                    </span>
                </label>

                <button type="submit" class="ha-search-btn">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Search</span>
                </button>

            </form>

            <!-- ===================== RESULTS HEADER ===================== -->
            <div class="sp-results-bar">

                <div>
                    <h2>
                        <?= (int) $items->num_rows ?>
                        <?= $items->num_rows === 1 ? "item" : "items" ?> found
                    </h2>

                    <p>
                        <?php if ($search !== ""): ?>
                            Results for "<strong><?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?></strong>"
                        <?php else: ?>
                            Showing all active reports, newest first
                        <?php endif; ?>

                        <?php if ($post_type !== ""): ?>
                            <span class="sp-tag"><?= htmlspecialchars($post_type, ENT_QUOTES, 'UTF-8') ?> only</span>
                        <?php endif; ?>
                    </p>
                </div>

                <?php if ($search !== "" || $post_type !== "" || $category_id > 0): ?>
                    <a href="items.php" class="ha-btn ha-btn-outline ha-btn-sm">
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset filters
                    </a>
                <?php endif; ?>

            </div>

            <!-- ===================== ITEMS GRID (same cards as the home page) ===================== -->
            <div class="ha-grid sp-grid">

                <?php if ($items->num_rows > 0): ?>

                    <?php while (
                        $item = $items->fetch_assoc()
                    ): ?>

                        <?php
                        $item_id = (int) $item["item_id"];

                        $is_saved = in_array(
                            $item_id,
                            $saved_item_ids,
                            true
                        );

                        // Display only: card colour and link
                        $is_lost = $item["post_type"] === "Lost";
                        $details_link = "item_details.php?id=" . $item_id;
                        ?>

                        <article class="ha-card">

                            <!-- Photo frame: the full photo is shown (contain) over a blurred copy of itself -->
                            <a href="<?= $details_link ?>" class="ha-card-media">

                                <?php if (!empty($item["item_image"])): ?>

                                    <img
                                        src="<?= htmlspecialchars($item["item_image"], ENT_QUOTES, 'UTF-8') ?>"
                                        alt=""
                                        class="ha-card-backdrop"
                                        aria-hidden="true"
                                        loading="lazy"
                                    >

                                    <img
                                        src="<?= htmlspecialchars($item["item_image"], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($item["item_name"] ?? "Item", ENT_QUOTES, 'UTF-8') ?>"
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
                                    <?= htmlspecialchars($item["post_type"] ?? "", ENT_QUOTES, 'UTF-8') ?>
                                </span>

                            </a>

                            <div class="ha-card-body">

                                <span class="ha-card-cat">
                                    <i class="fa-solid fa-tag"></i>
                                    <?= htmlspecialchars($item["category_name"] ?? "N/A", ENT_QUOTES, 'UTF-8') ?>
                                </span>

                                <h3>
                                    <a href="<?= $details_link ?>">
                                        <?= htmlspecialchars($item["item_name"] ?? "", ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h3>

                                <p class="ha-card-desc">
                                    <?= htmlspecialchars($item["description"] ?? "", ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <ul class="ha-card-meta">
                                    <li>
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= htmlspecialchars($item["location"] ?? "N/A", ENT_QUOTES, 'UTF-8') ?>
                                    </li>
                                    <li>
                                        <i class="fa-regular fa-calendar"></i>
                                        <?= htmlspecialchars($item["item_date"] ?? "N/A", ENT_QUOTES, 'UTF-8') ?>
                                    </li>
                                </ul>

                                <!-- Card footer: View details + Save / Unsave -->
                                <div class="sp-card-foot">

                                    <a href="<?= $details_link ?>" class="ha-card-link">
                                        View details <i class="fa-solid fa-arrow-right"></i>
                                    </a>

                                    <?php if ($role === "student"): ?>

                                        <form action="toggle_saved.php" method="POST" class="sp-save-form">

                                            <?= csrf_field() ?>

                                            <input type="hidden" name="item_id" value="<?= $item_id ?>">
                                            <input type="hidden" name="return_to" value="items.php">

                                            <button
                                                type="submit"
                                                class="sp-save <?= $is_saved ? "is-saved" : "" ?>"
                                                title="<?= $is_saved ? "Unsave Item" : "Save Item" ?>"
                                            >
                                                <i class="<?= $is_saved ? "fa-solid" : "fa-regular" ?> fa-bookmark"></i>
                                                <span><?= $is_saved ? "Saved" : "Save" ?></span>
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <!-- Nothing matched the search -->
                    <div class="ha-empty sp-empty">

                        <span class="ha-empty-icon"><i class="fa-solid fa-magnifying-glass"></i></span>

                        <h3>No Items Found</h3>

                        <p>Try changing your search or filters.</p>

                        <div class="sp-empty-actions">
                            <a href="items.php" class="ha-btn ha-btn-teal ha-btn-sm">
                                <i class="fa-solid fa-rotate-left"></i> Reset filters
                            </a>
                            <a href="index.php" class="ha-btn ha-btn-outline ha-btn-sm">
                                Back to Home
                            </a>
                        </div>

                    </div>

                <?php endif; ?>

            </div>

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