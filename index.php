<?php
session_start();
require_once "db.php";

$isLoggedIn = isset($_SESSION["user_id"]);
$role = strtolower(trim($_SESSION["role"] ?? ""));
$name = $_SESSION["name"] ?? "User";

function homeEscape($value) {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Statistics shown on the pre-login landing page
$stats = ["total" => 0, "lost" => 0, "found" => 0, "returned" => 0];

$statsQuery = $conn->query(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN post_type = 'Lost' THEN 1 ELSE 0 END), 0) AS lost,
        COALESCE(SUM(CASE WHEN post_type = 'Found' THEN 1 ELSE 0 END), 0) AS found,
        COALESCE(SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END), 0) AS returned
     FROM items"
);

if ($statsQuery) {
    $stats = $statsQuery->fetch_assoc();
}

// Guests see only this landing page; logged-in users continue below
if (!$isLoggedIn):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusFind | Campus Lost &amp; Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body class="ld3-guest-body">
<div class="ld3">

    <!-- Hero -->
    <section class="ld3-hero">
        <div class="ld3-hero-bg"></div>
        <header class="ld3-nav">
            <a href="index.php" class="ld3-logo">
                <span class="ld3-logo-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                Campus<b>Find</b>
            </a>
            <nav class="ld3-nav-links">
                <a href="login.php">Student Login</a>
                <a href="register_selection.php">Register</a>
                <a href="login.php" class="ld3-nav-cta">Admin Login</a>
            </nav>
        </header>
        <div class="ld3-hero-copy">
            <span class="ld3-kicker">University Lost &amp; Found Portal</span>
            <h1>A trusted home for every<br><em>lost item.</em></h1>
            <p class="ld3-lead">CampusFind helps students report, search and reclaim belongings, while campus admins verify each handover with care.</p>
        </div>
    </section>

    <section class="ld3-lower">

        <!-- Student / Admin portal cards -->
        <div class="ld3-dock">
            <article class="ld3-portal student">
                <div class="ld3-portal-top">
                    <span class="ld3-portal-ic"><i class="fa-solid fa-graduation-cap"></i></span>
                    <div>
                        <h2>Student Portal</h2>
                        <p>Report a lost or found item, search live listings, and claim what is yours.</p>
                    </div>
                </div>
                <div class="ld3-actions">
                    <a href="login.php" class="ld3-btn ld3-btn-teal"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
                    <a href="register_selection.php" class="ld3-btn ld3-btn-ghost"><i class="fa-solid fa-user-plus"></i> Create Account</a>
                </div>
            </article>
            <article class="ld3-portal admin">
                <div class="ld3-portal-top">
                    <span class="ld3-portal-ic"><i class="fa-solid fa-user-shield"></i></span>
                    <div>
                        <h2>Admin Portal</h2>
                        <p>Review claims, approve verified handovers, and keep the campus log in order.</p>
                    </div>
                </div>
                <div class="ld3-actions">
                    <a href="login.php" class="ld3-btn ld3-btn-navy"><i class="fa-solid fa-lock"></i> Admin Login</a>
                </div>
            </article>
        </div>

        <!-- Live stats + features -->
        <div class="ld3-panel">
            <div class="ld3-stats">
                <div class="ld3-stat"><strong><?= (int) $stats["total"] ?></strong><span>Total Items</span></div>
                <div class="ld3-stat is-lost"><strong><?= (int) $stats["lost"] ?></strong><span>Lost</span></div>
                <div class="ld3-stat is-found"><strong><?= (int) $stats["found"] ?></strong><span>Found</span></div>
                <div class="ld3-stat is-back"><strong><?= (int) $stats["returned"] ?></strong><span>Returned</span></div>
            </div>
            <div class="ld3-trust">
                <div class="ld3-trust-item">
                    <span class="ld3-trust-ic"><i class="fa-solid fa-brain"></i></span>
                    <div><h3>AI Smart Match</h3><p>Automatically pairs lost and found reports across campus.</p></div>
                </div>
                <div class="ld3-trust-item">
                    <span class="ld3-trust-ic"><i class="fa-solid fa-camera"></i></span>
                    <div><h3>Photo Auto-Fill</h3><p>Upload a photo and let CampusFind draft the item details.</p></div>
                </div>
                <div class="ld3-trust-item">
                    <span class="ld3-trust-ic"><i class="fa-solid fa-handshake"></i></span>
                    <div><h3>Verified Handover</h3><p>Every claim is checked by campus admin before return.</p></div>
                </div>
            </div>
        </div>

        <!-- How it works: 4-step timeline -->
        <section class="ld3-journey" id="how-it-works">
            <div class="ld3-section-head">
                <span class="ld3-eyebrow">The path home</span>
                <h2>How CampusFind works</h2>
                <p>Four short steps from a report to a verified handover on campus.</p>
            </div>
            <div class="ld3-journey-track">
                <div class="ld3-journey-line"></div>
                <article class="ld3-step">
                    <span class="ld3-step-node">01</span>
                    <div class="ld3-step-card">
                        <span class="ld3-step-ic"><i class="fa-solid fa-camera"></i></span>
                        <h3>Report</h3>
                        <p>Snap a photo or describe the item to open a lost or found listing.</p>
                    </div>
                </article>
                <article class="ld3-step">
                    <span class="ld3-step-node">02</span>
                    <div class="ld3-step-card">
                        <span class="ld3-step-ic"><i class="fa-solid fa-brain"></i></span>
                        <h3>AI Match</h3>
                        <p>Smart Match pairs similar lost and found reports across campus.</p>
                    </div>
                </article>
                <article class="ld3-step">
                    <span class="ld3-step-node">03</span>
                    <div class="ld3-step-card">
                        <span class="ld3-step-ic"><i class="fa-solid fa-shield-halved"></i></span>
                        <h3>Verify Claim</h3>
                        <p>Campus admin reviews every claim before an item is released.</p>
                    </div>
                </article>
                <article class="ld3-step">
                    <span class="ld3-step-node">04</span>
                    <div class="ld3-step-card">
                        <span class="ld3-step-ic"><i class="fa-solid fa-handshake"></i></span>
                        <h3>Handover</h3>
                        <p>Meet safely on campus and mark the item as returned to its owner.</p>
                    </div>
                </article>
            </div>
        </section>

        <!-- Lost / Found split band -->
        <section class="ld3-band">
            <div class="ld3-band-grid">
                <article class="ld3-callout lost">
                    <span class="ld3-callout-tag">Lost</span>
                    <h2>Lost something today?</h2>
                    <p>Search live campus listings and start a claim once you find a match.</p>
                    <a href="login.php" class="ld3-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span class="ld3-search-text">Wallet, ID card, phone...</span>
                        <span class="ld3-search-go">Search</span>
                    </a>
                </article>
                <article class="ld3-callout found">
                    <span class="ld3-callout-tag">Found</span>
                    <h2>Found something?</h2>
                    <p>Report it in minutes and help a classmate get their belongings back.</p>
                    <a href="login.php" class="ld3-callout-btn">
                        <i class="fa-solid fa-hand-holding-heart"></i> Report a found item
                    </a>
                </article>
            </div>
            <!-- Common campus spots -->
            <div class="ld3-hotspots">
                <span class="ld3-hotspots-label">Often reported at</span>
                <ul>
                    <li class="ld3-chip"><i class="fa-solid fa-book-open"></i> Library</li>
                    <li class="ld3-chip"><i class="fa-solid fa-utensils"></i> Cafeteria</li>
                    <li class="ld3-chip"><i class="fa-solid fa-flask"></i> Lab Building</li>
                    <li class="ld3-chip"><i class="fa-solid fa-building-columns"></i> Auditorium</li>
                </ul>
            </div>
        </section>
    </section>

    <!-- Footer -->
    <footer class="ld3-footer">
        <div class="ld3-footer-inner">
            <div class="ld3-footer-grid">
                <div class="ld3-footer-brand">
                    <a href="index.php" class="ld3-logo">
                        <span class="ld3-logo-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                        Campus<b>Find</b>
                    </a>
                    <p>A trusted campus portal for reporting, matching, and returning lost belongings with verified handover.</p>
                </div>
                <div class="ld3-footer-col">
                    <h3>Explore</h3>
                    <a href="login.php">Browse listings</a>
                    <a href="#how-it-works">How it works</a>
                </div>
                <div class="ld3-footer-col">
                    <h3>Account</h3>
                    <a href="login.php">Student Login</a>
                    <a href="register_selection.php">Register</a>
                    <a href="login.php">Admin Login</a>
                </div>
                <div class="ld3-footer-col">
                    <h3>Contact</h3>
                    <a href="mailto:help@campusfind.edu">help@campusfind.edu</a>
                    <span>Campus help desk</span>
                </div>
            </div>
            <div class="ld3-footer-bar">
                <span>&copy; <?= date("Y") ?> CampusFind · Campus Lost &amp; Found Management System</span>
            </div>
        </div>
    </footer>

</div>
</body>
</html>
<?php exit; endif; ?>
<?php
// ===== Logged-in home page (runs only after login) =====
$dashboardLink = !$isLoggedIn
    ? "login.php"
    : ($role === "admin" ? "admin/admin_dashboard.php" : "student_dashboard.php");

$claimsLink = !$isLoggedIn
    ? "login.php"
    : ($role === "admin" ? "admin/admin_claims.php" : "my_claims.php");

$reportLink = $role === "student" && $isLoggedIn
    ? "report.php"
    : ($role === "admin" ? "admin/admin_dashboard.php" : "login.php");

// "I Lost" / "I Found" buttons open the report form with the type already selected
$lostLink = $reportLink === "report.php" ? "report.php?type=Lost" : $reportLink;
$foundLink = $reportLink === "report.php" ? "report.php?type=Found" : $reportLink;
// AI helper link (login required)
$whereLink = $reportLink === "report.php" ? "where_lost.php" : $reportLink;

// Categories for the search card dropdown
$categories = [];
$categoryQuery = $conn->query(
    "SELECT category_id, category_name FROM categories ORDER BY category_name"
);
if ($categoryQuery) {
    $categories = $categoryQuery->fetch_all(MYSQLI_ASSOC);
}

// Search and items (home page shows the 6 newest of each type)
$search = $isLoggedIn ? trim($_GET["search"] ?? "") : "";
$searchPattern = "%" . $search . "%";

$lostItems = [];
$foundItems = [];
$queryError = false;

// Same query for Lost and Found; only the post_type changes
$itemSql = "SELECT i.item_id, i.item_name, i.description,
                   i.location, i.item_date, i.status,
                   c.category_name,
                   (
                       SELECT image_path FROM item_images
                       WHERE item_images.item_id = i.item_id
                       ORDER BY image_id DESC LIMIT 1
                   ) AS item_image
            FROM items i
            LEFT JOIN categories c ON i.category_id = c.category_id
            WHERE i.post_type = ?
            AND i.status = 'Active'
            AND (i.item_name LIKE ? OR i.description LIKE ? OR i.location LIKE ?)
            ORDER BY i.created_at DESC
            LIMIT 6";

if ($isLoggedIn) {
    foreach (["Lost", "Found"] as $type) {
        $stmt = $conn->prepare($itemSql);
        if (!$stmt) {
            $queryError = true;
            continue;
        }
        $stmt->bind_param("ssss", $type, $searchPattern, $searchPattern, $searchPattern);
        if ($stmt->execute()) {
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            if ($type === "Lost") {
                $lostItems = $rows;
            } else {
                $foundItems = $rows;
            }
        } else {
            $queryError = true;
        }
        $stmt->close();
    }
}

// Font Awesome icon for each category name (display only)
function categoryIcon($categoryName) {
    $key = strtolower(trim((string) $categoryName));

    $exact = [
        "mobile" => "fa-mobile-screen-button", "phone" => "fa-mobile-screen-button",
        "id card" => "fa-id-card", "book" => "fa-book", "books" => "fa-book",
        "wallet" => "fa-wallet", "calculator" => "fa-calculator",
        "electronics" => "fa-laptop", "laptop" => "fa-laptop",
        "bag" => "fa-bag-shopping", "key" => "fa-key", "keys" => "fa-key",
        "bottle" => "fa-bottle-water", "clothing" => "fa-shirt",
        "jewelry" => "fa-gem", "watch" => "fa-clock", "umbrella" => "fa-umbrella",
        "glasses" => "fa-glasses", "documents" => "fa-file-lines",
        "others" => "fa-box-open", "other" => "fa-box-open"
    ];
    if (isset($exact[$key])) {
        return $exact[$key];
    }

    // Keyword match, e.g. "Mobile Phone" or "Student ID"
    $keywords = [
        "phone" => "fa-mobile-screen-button", "mobile" => "fa-mobile-screen-button",
        "id" => "fa-id-card", "card" => "fa-id-card", "book" => "fa-book",
        "note" => "fa-book", "wallet" => "fa-wallet", "purse" => "fa-wallet",
        "laptop" => "fa-laptop", "electronic" => "fa-laptop", "charger" => "fa-plug",
        "earphone" => "fa-headphones", "headphone" => "fa-headphones",
        "bag" => "fa-bag-shopping", "key" => "fa-key", "bottle" => "fa-bottle-water",
        "cloth" => "fa-shirt", "jewel" => "fa-gem", "watch" => "fa-clock",
        "document" => "fa-file-lines"
    ];
    foreach ($keywords as $word => $icon) {
        if (strpos($key, $word) !== false) {
            return $icon;
        }
    }
    return "fa-box-open";
}

// Prints one item card (used by both Lost and Found tabs)
function renderItemCard($item, $type) {
    $isLost = $type === "Lost";
    $detailsLink = "item_details.php?id=" . (int) $item["item_id"];
    ?>
    <article class="ha-card">
        <!-- Full photo shown over a blurred copy of itself -->
        <a href="<?= homeEscape($detailsLink) ?>" class="ha-card-media">
            <?php if (!empty($item["item_image"])): ?>
                <img src="<?= homeEscape($item["item_image"]) ?>" alt="" class="ha-card-backdrop" aria-hidden="true" loading="lazy">
                <img src="<?= homeEscape($item["item_image"]) ?>" alt="<?= homeEscape($item["item_name"]) ?>" class="ha-card-photo" loading="lazy">
            <?php else: ?>
                <span class="ha-card-noimg">
                    <i class="fa-solid <?= categoryIcon($item["category_name"] ?? "") ?>"></i>
                    <small>No photo</small>
                </span>
            <?php endif; ?>
            <span class="ha-badge <?= $isLost ? "ha-badge-lost" : "ha-badge-found" ?>">
                <i class="fa-solid <?= $isLost ? "fa-circle-exclamation" : "fa-circle-check" ?>"></i>
                <?= $isLost ? "Lost" : "Found" ?>
            </span>
        </a>
        <div class="ha-card-body">
            <span class="ha-card-cat">
                <i class="fa-solid <?= categoryIcon($item["category_name"] ?? "") ?>"></i>
                <?= homeEscape($item["category_name"] ?? "Other") ?>
            </span>
            <h3><a href="<?= homeEscape($detailsLink) ?>"><?= homeEscape($item["item_name"]) ?></a></h3>
            <p class="ha-card-desc"><?= homeEscape($item["description"]) ?></p>
            <ul class="ha-card-meta">
                <li><i class="fa-solid fa-location-dot"></i><?= homeEscape($item["location"]) ?></li>
                <li><i class="fa-regular fa-calendar"></i><?= homeEscape($item["item_date"]) ?></li>
            </ul>
            <a href="<?= homeEscape($detailsLink) ?>" class="ha-card-link">
                View details <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </article>
    <?php
}
// Prints the item cards, or the right empty message
function renderItemList($items, $type, $isLoggedIn, $queryError) {
    if (!$isLoggedIn): ?>
        <div class="ha-empty">
            <span class="ha-empty-icon"><i class="fa-solid fa-lock"></i></span>
            <h3>Login to see <?= $type === "Lost" ? "lost" : "found" ?> reports</h3>
            <p>Item details are only visible to signed-in students.</p>
            <a href="login.php" class="ha-btn ha-btn-teal">
                <i class="fa-solid fa-right-to-bracket"></i> Login
            </a>
        </div>
    <?php elseif ($queryError): ?>
        <div class="ha-empty">
            <span class="ha-empty-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <h3>Unable to load items</h3>
            <p>Please try again later.</p>
        </div>
    <?php elseif (count($items) > 0):
        foreach ($items as $item) {
            renderItemCard($item, $type);
        }
    else: ?>
        <div class="ha-empty">
            <span class="ha-empty-icon"><i class="fa-solid fa-box-open"></i></span>
            <h3>No <?= $type === "Lost" ? "lost" : "found" ?> items yet</h3>
            <p>New reports will appear here.</p>
        </div>
    <?php endif;
}

// First few categories become quick-search chips under the search bar
$chipCategories = array_slice($categories, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusFind | Campus Lost & Found</title>
    <link rel="stylesheet" href="style.css?v=4">
    <!-- Icons (Font Awesome via CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="cf-home-pro ha-body">

<!-- Sidebar toggle (CSS-only menu) -->
<input type="checkbox" id="cf-sidebar-check" class="cf-sidebar-check">

<!-- Sidebar -->
<aside class="cf-sidebar">
    <div class="cf-sidebar-brand">
        <a href="index.php" class="logo">Campus<span>Find</span></a>
        <label for="cf-sidebar-check" class="cf-sidebar-close" aria-label="Close sidebar">&times;</label>
    </div>

    <p class="cf-home-menu-label">MAIN MENU</p>

    <nav class="cf-sidebar-nav">
        <a href="index.php" class="active"><span class="cf-nav-icon">⌂</span> Home</a>
        <a href="items.php"><span class="cf-nav-icon">▤</span> Browse All Items</a>
        <a href="<?= homeEscape($whereLink) ?>"><span class="cf-nav-icon">✦</span> AI Helper</a>
        <a href="#lost-items"><span class="cf-nav-icon">⌕</span> Lost Items</a>
        <a href="#found-items"><span class="cf-nav-icon">✓</span> Found Items</a>

        <div class="cf-sidebar-divider"></div>
        <p class="cf-home-menu-label">MY ACCOUNT</p>

        <a href="<?= homeEscape($dashboardLink) ?>"><span class="cf-nav-icon">▦</span> Dashboard</a>

        <?php if ($role === "student"): ?>
            <a href="profile.php"><span class="cf-nav-icon">◉</span> My Profile</a>
            <a href="my_items.php"><span class="cf-nav-icon">▣</span> My Posted Items</a>
            <a href="saved_items.php"><span class="cf-nav-icon">☆</span> Saved Items</a>
        <?php endif; ?>

        <a href="<?= homeEscape($claimsLink) ?>">
            <span class="cf-nav-icon">♧</span>
            <?= $role === "admin" ? "Manage Claims" : "My Claims" ?>
        </a>

        <div class="cf-sidebar-divider"></div>
        <a href="logout.php" class="cf-logout-link"><span class="cf-nav-icon">↪</span> Logout</a>
    </nav>

    <div class="cf-sidebar-bottom">CampusFind · Lost & Found</div>
</aside>

<!-- Sidebar overlay (click to close) -->
<label for="cf-sidebar-check" class="cf-sidebar-overlay" aria-label="Close sidebar"></label>

<div class="cf-page-shell ha-page">

    <!-- ===================== NAVBAR ===================== -->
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
                <a href="index.php" class="active">Home</a>
                <a href="items.php">Browse</a>
                <a href="#how-it-works">How it works</a>
                <a href="#recent">Recent</a>
                <a href="<?= homeEscape($dashboardLink) ?>">Dashboard</a>
                <a href="<?= homeEscape($whereLink) ?>">AI Helper</a>
            </nav>

            <div class="ha-actions">
                <a href="<?= homeEscape($dashboardLink) ?>" class="ha-user" title="<?= homeEscape($name) ?>">
                    <span class="ha-avatar"><?= homeEscape(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
                    <span class="ha-user-name"><?= homeEscape($name) ?></span>
                </a>
                <a href="logout.php" class="ha-btn ha-btn-line ha-btn-sm" title="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
                </a>
            </div>
        </div>
    </header>
        <main>

        <!-- ===================== HERO ===================== -->
        <section class="ha-hero">
            <div class="ha-hero-inner">
            <span class="ha-kicker ha-fade" style="--d: 0.05s">
                    <span class="ha-kicker-dot"></span>
                    Campus Lost &amp; Found
                </span>

                <h1 class="ha-fade" style="--d: 0.12s">
                    Lost something on campus?
                    <span class="ha-hl">Let's find it.</span>
                </h1>

                <p class="ha-lead ha-fade" style="--d: 0.2s">
                    Search every lost and found report in one place, and claim
                    your item safely through the campus admin.
                </p>

                <!-- Search bar (GET to items.php) -->
                <form method="GET" action="items.php" class="ha-search ha-fade" style="--d: 0.28s" role="search">
                    <label class="ha-search-field ha-search-main">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span class="ha-search-text">
                            <small>What</small>
                            <input type="search" name="search" placeholder="Wallet, ID card, phone..." value="<?= homeEscape($search) ?>">
                        </span>
                    </label>

                    <label class="ha-search-field">
                        <i class="fa-solid fa-filter"></i>
                        <span class="ha-search-text">
                            <small>Type</small>
                            <select name="post_type">
                                <option value="">Lost &amp; Found</option>
                                <option value="Lost">Lost only</option>
                                <option value="Found">Found only</option>
                            </select>
                        </span>
                    </label>

                    <label class="ha-search-field">
                        <i class="fa-solid fa-layer-group"></i>
                        <span class="ha-search-text">
                            <small>Category</small>
                            <select name="category_id">
                                <option value="0">All categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category["category_id"] ?>"><?= homeEscape($category["category_name"]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </span>
                    </label>

                    <button type="submit" class="ha-search-btn">
                        <i class="fa-solid fa-magnifying-glass"></i><span>Search</span>
                    </button>
                </form>

                <?php if (count($chipCategories) > 0): ?>
                    <div class="ha-chips ha-fade" style="--d: 0.36s">
                        <span class="ha-chips-label">Popular:</span>
                        <?php foreach ($chipCategories as $category): ?>
                            <a href="items.php?category_id=<?= (int) $category["category_id"] ?>">
                                <i class="fa-solid <?= categoryIcon($category["category_name"]) ?>"></i>
                                <?= homeEscape($category["category_name"]) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ===================== STATS ===================== -->
        <section class="ha-container ha-stats-wrap">
            <ul class="ha-stats ha-fade" style="--d: 0.42s">
                <li>
                    <span class="ha-stat-icon ha-ic-navy"><i class="fa-solid fa-layer-group"></i></span>
                    <strong><?= (int) $stats["total"] ?></strong><span>Items reported</span>
                </li>
                <li>
                    <span class="ha-stat-icon ha-ic-lost"><i class="fa-solid fa-circle-exclamation"></i></span>
                    <strong class="ha-num-lost"><?= (int) $stats["lost"] ?></strong><span>Lost reports</span>
                </li>
                <li>
                    <span class="ha-stat-icon ha-ic-found"><i class="fa-solid fa-circle-check"></i></span>
                    <strong class="ha-num-found"><?= (int) $stats["found"] ?></strong><span>Found reports</span>
                </li>
                <li>
                    <span class="ha-stat-icon ha-ic-teal"><i class="fa-solid fa-hand-holding-heart"></i></span>
                    <strong class="ha-num-teal"><?= (int) $stats["returned"] ?></strong><span>Returned to owners</span>
                </li>
            </ul>
        </section>

        <!-- ===================== CATEGORIES ===================== -->
        <?php if (count($categories) > 0): ?>
            <section class="ha-section ha-container" id="categories">
                <div class="ha-head">
                    <span class="ha-eyebrow">Browse by category</span>
                    <h2>What are you looking for?</h2>
                    <p>Pick a category to see every matching report on campus.</p>
                </div>
                <div class="ha-cats">
                    <?php foreach ($categories as $category): ?>
                        <a href="items.php?category_id=<?= (int) $category["category_id"] ?>" class="ha-cat">
                            <span class="ha-cat-icon"><i class="fa-solid <?= categoryIcon($category["category_name"]) ?>"></i></span>
                            <span class="ha-cat-name"><?= homeEscape($category["category_name"]) ?></span>
                            <i class="fa-solid fa-arrow-right ha-cat-go"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- ===================== RECENT ITEMS ===================== -->
        <section class="ha-section ha-container ha-tabs-wrap" id="recent">
            <div class="ha-bar">
                <div>
                    <span class="ha-eyebrow">Live on campus</span>
                    <h2>Recently reported</h2>
                </div>
                <!-- CSS-only tabs: links change the URL hash -->
                <nav class="ha-tabs" aria-label="Item type">
                    <a href="#lost-items" class="ha-tab ha-tab-lost"><i class="fa-solid fa-circle-exclamation"></i> Lost</a>
                    <a href="#found-items" class="ha-tab ha-tab-found"><i class="fa-solid fa-circle-check"></i> Found</a>
                </nav>
            </div>

            <div class="ha-panel" id="lost-items">
                <div class="ha-grid">
                    <?php renderItemList($lostItems, "Lost", $isLoggedIn, $queryError); ?>
                </div>
                <div class="ha-more">
                    <a href="items.php?post_type=Lost" class="ha-btn ha-btn-outline">View all lost items <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="ha-panel" id="found-items">
                <div class="ha-grid">
                    <?php renderItemList($foundItems, "Found", $isLoggedIn, $queryError); ?>
                </div>
                <div class="ha-more">
                    <a href="items.php?post_type=Found" class="ha-btn ha-btn-outline">View all found items <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </div>
        </section>

        <!-- ===================== HOW IT WORKS ===================== -->
        <section class="ha-steps-band" id="how-it-works">
            <div class="ha-container">
                <div class="ha-head">
                    <span class="ha-eyebrow">How it works</span>
                    <h2>Three simple steps</h2>
                    <p>From "I lost it" to "I got it back", safely checked by the campus admin.</p>
                </div>
                <ol class="ha-steps">
                    <li class="ha-step">
                        <span class="ha-step-num">1</span>
                        <span class="ha-step-icon"><i class="fa-solid fa-pen-to-square"></i></span>
                        <h3>Report</h3>
                        <p>Post a lost or found item with a photo, place and date.</p>
                    </li>
                    <li class="ha-step">
                        <span class="ha-step-num">2</span>
                        <span class="ha-step-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <h3>Search &amp; claim</h3>
                        <p>Find your item and send a claim explaining why it is yours.</p>
                    </li>
                    <li class="ha-step">
                        <span class="ha-step-num">3</span>
                        <span class="ha-step-icon"><i class="fa-solid fa-shield-halved"></i></span>
                        <h3>Get it back</h3>
                        <p>The admin verifies the claim and arranges a safe handover.</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- ===================== CTA ===================== -->
        <div class="ha-container">
            <section class="ha-cta">
                <div class="ha-cta-copy">
                    <span class="ha-eyebrow ha-eyebrow-light">Be someone's good news</span>
                    <h2>Found something on campus?</h2>
                    <p>Post it in one minute and help a classmate get it back.</p>
                </div>
                <div class="ha-cta-actions">
                    <a href="<?= homeEscape($foundLink) ?>" class="ha-btn ha-btn-white ha-btn-lg"><i class="fa-solid fa-plus"></i> Report found item</a>
                    <a href="<?= homeEscape($lostLink) ?>" class="ha-btn ha-btn-line ha-btn-lg">Report lost item</a>
                </div>
            </section>
        </div>

    </main>

    <!-- ===================== FOOTER ===================== -->
    <footer class="ha-footer">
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
                <a href="#lost-items">Lost items</a>
                <a href="#found-items">Found items</a>
                <a href="#how-it-works">How it works</a>
            </div>

            <div class="ha-footer-col">
                <h4>Account</h4>
                <a href="<?= homeEscape($dashboardLink) ?>">Dashboard</a>
                <a href="<?= homeEscape($claimsLink) ?>"><?= $role === "admin" ? "Manage claims" : "My claims" ?></a>
                <a href="logout.php">Logout</a>
            </div>

            <div class="ha-footer-col">
                <h4>Report</h4>
                <a href="<?= homeEscape($lostLink) ?>">I lost something</a>
                <a href="<?= homeEscape($foundLink) ?>">I found something</a>
            </div>
        </div>

        <div class="ha-container ha-footer-bottom">
            <span>&copy; <?= date("Y") ?> CampusFind. All rights reserved.</span>
            <span>Campus Lost &amp; Found Management System</span>
        </div>
    </footer>

</div>

<?php if (file_exists(__DIR__ . "/includes/ai_widget.php")): ?>
    <?php include __DIR__ . "/includes/ai_widget.php"; ?>
<?php endif; ?>

</body>
</html>