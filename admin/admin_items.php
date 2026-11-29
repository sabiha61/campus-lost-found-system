<?php
session_start();
require_once "../db.php";
require_once "../includes/csrf.php";

// Admin authentication
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

$adminId = (int) $_SESSION["user_id"];

function itemEsc($value) {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Messages
$message = "";
$messageType = "";

// Allowed item statuses
$allowedStatuses = [
    "Active",
    "Returned"
];

$allowedTypes = [
    "Lost",
    "Found"
];

$categories = [];

$categoryQuery = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

if ($categoryQuery) {
    while ($category = $categoryQuery->fetch_assoc()) {
        $categories[] = $category;
    }
}

$validCategoryIds = array_map(
    "intval",
    array_column($categories, "category_id")
);


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Stop fake requests from other websites
    csrf_verify();

    $action = $_POST["action"] ?? "";
    $itemId = filter_var(
        $_POST["item_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$itemId || $itemId <= 0) {

        $message = "Invalid item ID.";
        $messageType = "error";

    } elseif ($action === "update") {

       
        $itemName = trim($_POST["item_name"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $location = trim($_POST["location"] ?? "");

        $itemDate = trim($_POST["item_date"] ?? "");
        $postType = $_POST["post_type"] ?? "";
        $status = $_POST["status"] ?? "";

        $categoryId = filter_var(
            $_POST["category_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $dateObject = DateTime::createFromFormat(
            "!Y-m-d",
            $itemDate
        );

        $validDate = $dateObject &&
            $dateObject->format("Y-m-d") === $itemDate;

        if (
            $itemName === "" ||
            $description === "" ||
            $location === "" ||
            $itemDate === ""
        ) {

            $message = "Please fill in all required fields.";
            $messageType = "error";

        } elseif (
            mb_strlen($itemName) > 100 ||
            mb_strlen($location) > 150
        ) {

            $message = "Item name or location is too long.";
            $messageType = "error";

        } elseif (!$validDate) {

            $message = "Please enter a valid item date.";
            $messageType = "error";

        } elseif (!in_array($postType, $allowedTypes, true)) {

            $message = "Invalid post type.";
            $messageType = "error";

        } elseif (!in_array($status, $allowedStatuses, true)) {

            $message = "Invalid item status.";
            $messageType = "error";

        } elseif (
            !$categoryId ||
            !in_array($categoryId, $validCategoryIds, true)
        ) {

            $message = "Please select a valid category.";
            $messageType = "error";

        } else {

            // Check if item is already returned
            $checkStmt = $conn->prepare(
                "SELECT status
                 FROM items
                 WHERE item_id = ?
                 LIMIT 1"
            );

            $checkStmt->bind_param("i", $itemId);
            $checkStmt->execute();

            $existingItem = $checkStmt
                ->get_result()
                ->fetch_assoc();

            $checkStmt->close();

            if (!$existingItem) {

                $message = "Item not found.";
                $messageType = "error";

            } else {

                // Don't reopen items with a return record
                $returnStmt = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM return_records
                     WHERE item_id = ?"
                );

                $returnStmt->bind_param("i", $itemId);
                $returnStmt->execute();

                $returnCount = (int) $returnStmt
                    ->get_result()
                    ->fetch_assoc()["total"];

                $returnStmt->close();

                if (
                    $returnCount > 0 &&
                    $status !== "Returned"
                ) {

                    $message = "This item has a return record. It must remain Returned.";
                    $messageType = "error";

                } else {

                    $stmt = $conn->prepare(
                        "UPDATE items
                         SET item_name = ?,
                             description = ?,
                             location = ?,
                             item_date = ?,
                             post_type = ?,
                             status = ?,
                             category_id = ?
                         WHERE item_id = ?"
                    );

                    $stmt->bind_param(
                        "ssssssii",
                        $itemName,
                        $description,
                        $location,
                        $itemDate,
                        $postType,
                        $status,
                        $categoryId,
                        $itemId
                    );

                    try {

                        if ($stmt->execute()) {

                            $message = "Item updated successfully!";
                            $messageType = "success";

                        } else {

                            $message = "Unable to update item.";
                            $messageType = "error";
                        }

                    } catch (mysqli_sql_exception $e) {

                        $message = "Database error while updating the item.";
                        $messageType = "error";
                    }

                    $stmt->close();
                }
            }
        }

    } elseif ($action === "delete") {

       
        $checkSql = "
            SELECT
                (
                    SELECT COUNT(*)
                    FROM claims
                    WHERE item_id = ?
                ) AS claims_count,

                (
                    SELECT COUNT(*)
                    FROM return_records
                    WHERE item_id = ?
                ) AS returns_count,

                (
                    SELECT COUNT(*)
                    FROM item_matches
                    WHERE lost_item_id = ?
                       OR found_item_id = ?
                ) AS matches_count,

                (
                    SELECT COUNT(*)
                    FROM feedback
                    WHERE item_id = ?
                ) AS feedback_count
        ";

        $checkStmt = $conn->prepare($checkSql);

        $checkStmt->bind_param(
            "iiiii",
            $itemId,
            $itemId,
            $itemId,
            $itemId,
            $itemId
        );

        $checkStmt->execute();

        $related = $checkStmt
            ->get_result()
            ->fetch_assoc();

        $checkStmt->close();

        $hasRelatedRecords =
            (int) $related["claims_count"] > 0 ||
            (int) $related["returns_count"] > 0 ||
            (int) $related["matches_count"] > 0 ||
            (int) $related["feedback_count"] > 0;

        if ($hasRelatedRecords) {

            $message = "Cannot delete this item because it has related claims, returns, matches or feedback.";
            $messageType = "error";

        } else {

            // Remember image file paths before the rows are deleted
            $imagePaths = [];

            $imageStmt = $conn->prepare(
                "SELECT image_path FROM item_images WHERE item_id = ?"
            );
            $imageStmt->bind_param("i", $itemId);
            $imageStmt->execute();
            $imageResult = $imageStmt->get_result();

            while ($row = $imageResult->fetch_assoc()) {
                $imagePaths[] = $row["image_path"];
            }

            $imageStmt->close();

            $conn->begin_transaction();

            try {

                // item_images and saved_items rows are removed by ON DELETE CASCADE
                $deleteStmt = $conn->prepare(
                    "DELETE FROM items
                     WHERE item_id = ?"
                );

                $deleteStmt->bind_param("i", $itemId);
                $deleteStmt->execute();
                $deleted = $deleteStmt->affected_rows;
                $deleteStmt->close();

                $conn->commit();

                if ($deleted > 0) {

                    // Database is clean, now remove the image files.
                    // basename() keeps the delete inside uploads/items.
                    foreach ($imagePaths as $path) {
                        $file = __DIR__ . "/../uploads/items/" . basename($path);
                        if (is_file($file)) {
                            unlink($file);
                        }
                    }

                    $message = "Item deleted successfully!";
                    $messageType = "success";

                } else {
                    $message = "Item not found.";
                    $messageType = "error";
                }

            } catch (mysqli_sql_exception $e) {

                $conn->rollback();

                $message = "Unable to delete. This item may have related records.";
                $messageType = "error";
            }
        }

    } else {

        $message = "Unknown action.";
        $messageType = "error";
    }
}

$stats = [
    "total" => 0,
    "lost" => 0,
    "found" => 0,
    "active" => 0,
    "returned" => 0
];

$statsQuery = $conn->query(
    "SELECT
        COUNT(*) AS total,

        COALESCE(
            SUM(post_type='Lost'), 0
        ) AS lost,

        COALESCE(
            SUM(post_type='Found'), 0
        ) AS found,

        COALESCE(
            SUM(status='Active'), 0
        ) AS active,

        COALESCE(
            SUM(status='Returned'), 0
        ) AS returned

     FROM items"
);

if ($statsQuery) {
    $stats = $statsQuery->fetch_assoc();
}


$search = trim($_GET["search"] ?? "");
$typeFilter = $_GET["type"] ?? "";
$statusFilter = $_GET["status"] ?? "";
$categoryFilter = (int) ($_GET["category"] ?? 0);

if (!in_array($typeFilter, ["", "Lost", "Found"], true)) {
    $typeFilter = "";
}

if (!in_array(
    $statusFilter,
    ["", "Active", "Returned"],
    true
)) {
    $statusFilter = "";
}

if (
    $categoryFilter > 0 &&
    !in_array($categoryFilter, $validCategoryIds, true)
) {
    $categoryFilter = 0;
}

// Main item query
$sql = "
    SELECT
        i.item_id,
        i.item_name,
        i.description,
        i.location,
        i.item_date,
        i.post_type,
        i.status,
        i.category_id,
        i.created_at,

        c.category_name,

        u.name AS posted_by,
        u.student_id,

        (
            SELECT image_path
            FROM item_images
            WHERE item_id = i.item_id
            ORDER BY image_id DESC
            LIMIT 1
        ) AS item_image,

        (
            SELECT COUNT(*)
            FROM claims
            WHERE item_id = i.item_id
        ) AS claim_count

    FROM items i

    LEFT JOIN categories c
        ON i.category_id = c.category_id

    LEFT JOIN users u
        ON i.user_id = u.user_id

    WHERE 1 = 1
";

$params = [];
$types = "";

if ($search !== "") {

    $sql .= "
        AND (
            i.item_name LIKE ?
            OR i.description LIKE ?
            OR i.location LIKE ?
            OR u.name LIKE ?
        )
    ";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;

    $types .= "ssss";
}

if ($typeFilter !== "") {

    $sql .= " AND i.post_type = ?";

    $params[] = $typeFilter;
    $types .= "s";
}

if ($statusFilter !== "") {

    $sql .= " AND i.status = ?";

    $params[] = $statusFilter;
    $types .= "s";
}

if ($categoryFilter > 0) {

    $sql .= " AND i.category_id = ?";

    $params[] = $categoryFilter;
    $types .= "i";
}

$sql .= " ORDER BY i.created_at DESC, i.item_id DESC";

$stmt = $conn->prepare($sql);

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt->close();

$totalResults = count($items);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Items | CampusFind Admin</title>

    <link rel="stylesheet" href="../style.css">
</head>

<body class="admin-items-body">

<div class="ai-layout">

    <!-- SIDEBAR -->

    <aside class="ai-sidebar">

        <div class="ai-brand">

            <div class="ai-brand-icon">C</div>

            <div>
                <h2>Campus<span>Find</span></h2>
                <p>ADMIN PANEL</p>
            </div>

        </div>

        <div class="ai-nav-title">
            MAIN MENU
        </div>

        <nav class="ai-navigation">

            <a href="admin_dashboard.php">
                <span>▦</span>
                Dashboard
            </a>

            <a href="admin_users.php">
                <span>♙</span>
                Manage Users
            </a>

            <a href="admin_items.php" class="active">
                <span>▣</span>
                Manage Items
            </a>

            <a href="admin_claims.php">
                <span>▤</span>
                Manage Claims
            </a>

            <a href="../index.php">
                <span>⌂</span>
                View Website
            </a>

        </nav>

        <div class="ai-sidebar-bottom">

            <p>CampusFind Administration</p>

            <a href="../logout.php">
                ↪ Logout
            </a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="ai-main">

        <!-- PAGE HEADER -->

        <header class="ai-topbar">

            <div>

                <span class="ai-eyebrow">
                    CAMPUSFIND ADMIN PANEL
                </span>

                <h1>Item Management</h1>

                <p>
                    View, search, edit and manage
                    all lost and found reports.
                </p>

            </div>

            <a
                href="admin_dashboard.php"
                class="ai-back-button"
            >
                ← Dashboard
            </a>

        </header>


        <!-- WELCOME BANNER -->

        <section class="ai-hero-banner">

            <div>

                <span class="ai-banner-label">
                    MANAGEMENT CENTER
                </span>

                <h2>
                    Keep Campus Reports
                    Organized
                </h2>

                <p>
                    Review item information, update report
                    details and manage item status
                    in one place.
                </p>

            </div>

            <div class="ai-banner-icon">
                ▣
            </div>

        </section>


        <!-- STATISTICS CARDS -->

        <section class="ai-stats-grid">

            <div class="ai-stat-card">

                <div class="ai-stat-icon">▦</div>

                <span>Total Items</span>

                <h3><?= (int) $stats["total"] ?></h3>

                <p>All item reports</p>

            </div>

            <div class="ai-stat-card">

                <div class="ai-stat-icon">⌕</div>

                <span>Lost Items</span>

                <h3><?= (int) $stats["lost"] ?></h3>

                <p>Lost reports</p>

            </div>

            <div class="ai-stat-card">

                <div class="ai-stat-icon">✓</div>

                <span>Found Items</span>

                <h3><?= (int) $stats["found"] ?></h3>

                <p>Found reports</p>

            </div>

            <div class="ai-stat-card">

                <div class="ai-stat-icon">◷</div>

                <span>Active Items</span>

                <h3><?= (int) $stats["active"] ?></h3>

                <p>Currently active</p>

            </div>

            <div class="ai-stat-card">

                <div class="ai-stat-icon">↩</div>

                <span>Returned Items</span>

                <h3><?= (int) $stats["returned"] ?></h3>

                <p>Marked returned</p>

            </div>

        </section>


        <!-- ALERT MESSAGE -->

        <?php if ($message !== ""): ?>

            <div class="ai-alert <?= itemEsc($messageType) ?>">

                <?= itemEsc($message) ?>

            </div>

        <?php endif; ?>


        <!-- SEARCH + FILTER -->

        <section class="ai-filter-panel">

            <div class="ai-panel-heading">

                <div>
                    <h2>Find Item Reports</h2>
                    <p>
                        Search and filter campus item records
                    </p>
                </div>

                <span class="ai-result-pill">
                    <?= $totalResults ?> Results
                </span>

            </div>

            <form
                method="GET"
                action="admin_items.php"
                class="ai-filter-form"
            >

                <div class="ai-search-field">

                    <label for="ai-search">
                        Search Items
                    </label>

                    <input
                        type="search"
                        id="ai-search"
                        name="search"
                        placeholder="Item name, location or student..."
                        value="<?= itemEsc($search) ?>"
                    >

                </div>

                <div>

                    <label for="ai-type">
                        Post Type
                    </label>

                    <select name="type" id="ai-type">

                        <option value="">
                            All Types
                        </option>

                        <option
                            value="Lost"
                            <?= $typeFilter === "Lost" ? "selected" : "" ?>
                        >
                            Lost
                        </option>

                        <option
                            value="Found"
                            <?= $typeFilter === "Found" ? "selected" : "" ?>
                        >
                            Found
                        </option>

                    </select>

                </div>

                <div>

                    <label for="ai-status">
                        Status
                    </label>

                    <select name="status" id="ai-status">

                        <option value="">
                            All Status
                        </option>

                        <option
                            value="Active"
                            <?= $statusFilter === "Active" ? "selected" : "" ?>
                        >
                            Active
                        </option>

                        <option
                            value="Returned"
                            <?= $statusFilter === "Returned" ? "selected" : "" ?>
                        >
                            Returned
                        </option>

                    </select>

                </div>

                <div>

                    <label for="ai-category">
                        Category
                    </label>

                    <select
                        name="category"
                        id="ai-category"
                    >

                        <option value="0">
                            All Categories
                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int) $category["category_id"] ?>"
                                <?= $categoryFilter === (int) $category["category_id"]
                                    ? "selected" : "" ?>
                            >
                                <?= itemEsc($category["category_name"]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="ai-filter-actions">

                    <button type="submit">
                        Search
                    </button>

                    <a href="admin_items.php">
                        Reset
                    </a>

                </div>

            </form>

        </section>


        <!-- ITEM LIST -->

        <section class="ai-list-section">

            <div class="ai-list-heading">

                <div>
                    <h2>All Item Reports</h2>
                    <p>
                        Expand a report to edit
                        its details and status.
                    </p>
                </div>

            </div>


            <?php if (empty($items)): ?>

                <div class="ai-empty">

                    <div class="ai-empty-icon">⌕</div>

                    <h3>No Items Found</h3>

                    <p>
                        No records match your current
                        search or filter settings.
                    </p>

                    <a href="admin_items.php">
                        Show All Items
                    </a>

                </div>

            <?php else: ?>

                <div class="ai-items-list">

                    <?php foreach ($items as $item): ?>

                        <?php
                        $itemId = (int) $item["item_id"];

                        $isReturned = ($item["status"] ?? "") === "Returned";
                        ?>

                        <article class="ai-item-card">

                            <!-- ITEM SUMMARY -->

                            <div class="ai-item-summary">

                                <div class="ai-item-image">

                                    <?php if (!empty($item["item_image"])): ?>

                                        <img
                                            src="../<?= itemEsc($item["item_image"]) ?>"
                                            alt="<?= itemEsc($item["item_name"]) ?>"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <span>▣</span>

                                    <?php endif; ?>

                                </div>


                                <div class="ai-item-overview">

                                    <div class="ai-item-badges">

                                        <span class="ai-type-badge
                                            <?= itemEsc(strtolower($item["post_type"] ?? "")) ?>">
                                            <?= itemEsc($item["post_type"]) ?>
                                        </span>

                                        <span class="ai-status-badge
                                            <?= $isReturned ? "returned" : "active" ?>">
                                            <?= itemEsc($item["status"]) ?>
                                        </span>

                                    </div>

                                    <h3>
                                        <?= itemEsc($item["item_name"]) ?>
                                    </h3>

                                    <p>
                                        <?= itemEsc($item["description"]) ?>
                                    </p>

                                    <div class="ai-item-meta">

                                        <span>
                                            📍 <?= itemEsc($item["location"]) ?>
                                        </span>

                                        <span>
                                            📅 <?= itemEsc($item["item_date"]) ?>
                                        </span>

                                        <span>
                                            Category:
                                            <?= itemEsc($item["category_name"] ?? "Uncategorized") ?>
                                        </span>

                                    </div>

                                </div>


                                <div class="ai-item-right">

                                    <span class="ai-item-id">
                                        #<?= $itemId ?>
                                    </span>

                                    <p>
                                        <?= (int) $item["claim_count"] ?>
                                        Claims
                                    </p>

                                    <a
                                        href="../item_details.php?id=<?= $itemId ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="ai-view-link"
                                    >
                                        View Details ↗
                                    </a>

                                </div>

                            </div>


                            <!-- STUDENT INFORMATION -->

                            <div class="ai-item-owner">

                                <span>
                                    <strong>Posted By:</strong>

                                    <?= itemEsc(
                                        $item["posted_by"] ?? "Unknown User"
                                    ) ?>
                                </span>

                                <span>
                                    <strong>Student ID:</strong>

                                    <?= itemEsc(
                                        $item["student_id"] ?? "N/A"
                                    ) ?>
                                </span>

                                <span>
                                    <strong>Created:</strong>

                                    <?= itemEsc($item["created_at"]) ?>
                                </span>

                            </div>


                            <!-- EDIT PANEL -->

                            <details class="ai-edit-panel">

                                <summary>
                                    <span>✎ Edit Item Information</span>
                                    <span class="ai-expand-icon">⌄</span>
                                </summary>

                                <div class="ai-edit-content">

                                    <form
                                        method="POST"
                                        action="admin_items.php"
                                        class="ai-edit-form"
                                    >

                                        <!-- CSRF token: proves this form came from our own site -->
                                        <?= csrf_field() ?>

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update"
                                        >

                                        <input
                                            type="hidden"
                                            name="item_id"
                                            value="<?= $itemId ?>"
                                        >

                                        <div class="ai-edit-grid">

                                            <div class="ai-form-group">

                                                <label>
                                                    Item Name *
                                                </label>

                                                <input
                                                    type="text"
                                                    name="item_name"
                                                    maxlength="100"
                                                    value="<?= itemEsc($item["item_name"]) ?>"
                                                    required
                                                >

                                            </div>

                                            <div class="ai-form-group">

                                                <label>
                                                    Category *
                                                </label>

                                                <select
                                                    name="category_id"
                                                    required
                                                >

                                                    <?php foreach ($categories as $category): ?>

                                                        <option
                                                            value="<?= (int) $category["category_id"] ?>"
                                                            <?= (int) $item["category_id"] ===
                                                                (int) $category["category_id"]
                                                                ? "selected" : "" ?>
                                                        >
                                                            <?= itemEsc($category["category_name"]) ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                            </div>

                                            <div class="ai-form-group">

                                                <label>
                                                    Post Type *
                                                </label>

                                                <select
                                                    name="post_type"
                                                    required
                                                >

                                                    <option
                                                        value="Lost"
                                                        <?= $item["post_type"] === "Lost"
                                                            ? "selected" : "" ?>
                                                    >
                                                        Lost
                                                    </option>

                                                    <option
                                                        value="Found"
                                                        <?= $item["post_type"] === "Found"
                                                            ? "selected" : "" ?>
                                                    >
                                                        Found
                                                    </option>

                                                </select>

                                            </div>

                                            <div class="ai-form-group">

                                                <label>
                                                    Status *
                                                </label>

                                                <select
                                                    name="status"
                                                    required
                                                >

                                                    <option
                                                        value="Active"
                                                        <?= !$isReturned ? "selected" : "" ?>
                                                    >
                                                        Active
                                                    </option>

                                                    <option
                                                        value="Returned"
                                                        <?= $isReturned ? "selected" : "" ?>
                                                    >
                                                        Returned
                                                    </option>

                                                </select>

                                            </div>

                                            <div class="ai-form-group">

                                                <label>
                                                    Location *
                                                </label>

                                                <input
                                                    type="text"
                                                    name="location"
                                                    maxlength="150"
                                                    value="<?= itemEsc($item["location"]) ?>"
                                                    required
                                                >

                                            </div>

                                            <div class="ai-form-group">

                                                <label>
                                                    Item Date *
                                                </label>

                                                <input
                                                    type="date"
                                                    name="item_date"
                                                    value="<?= itemEsc($item["item_date"]) ?>"
                                                    required
                                                >

                                            </div>

                                            <div class="ai-form-group ai-full-width">

                                                <label>
                                                    Description *
                                                </label>

                                                <textarea
                                                    name="description"
                                                    rows="4"
                                                    required
                                                ><?= itemEsc($item["description"]) ?></textarea>

                                            </div>

                                        </div>

                                        <div class="ai-edit-actions">

                                            <button
                                                type="submit"
                                                class="ai-save-button"
                                            >
                                                ✓ Save Changes
                                            </button>

                                        </div>

                                    </form>


                                    <!-- DELETE FORM -->

                                    <div class="ai-delete-section">

                                        <div>

                                            <strong>
                                                Delete This Item
                                            </strong>

                                            <p>
                                                Deletion is permanent.
                                                Items with claims,
                                                returns, matches or
                                                feedback cannot be deleted.
                                            </p>

                                        </div>

                                        <form
                                            method="POST"
                                            action="admin_items.php"
                                            onsubmit="return confirm('Are you sure you want to permanently delete this item?');"
                                        >

                                            <!-- CSRF token: proves this form came from our own site -->
                                            <?= csrf_field() ?>

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="item_id"
                                                value="<?= $itemId ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="ai-delete-button"
                                            >
                                                Delete Item
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </details>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <!-- FOOTER -->

        <footer class="ai-footer">

            <p>
                &copy; <?= date("Y") ?>
                CampusFind
            </p>

            <p>
                Admin Item Management
            </p>

        </footer>

    </main>

</div>

</body>
</html>
