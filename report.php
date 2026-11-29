<?php
session_start();

// Only logged-in students can report items (admins manage items from the admin panel)
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php");
    exit;
}

require "db.php";
require_once "includes/csrf.php";

$message = "";
$messageType = "";

$selectedType = $_GET["type"] ?? "";
$item_name = "";
$description = "";
$location = "";
$item_date = "";
$category_id = "";

if (!in_array($selectedType, ["Lost", "Found"], true)) {
    $selectedType = "";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Stop fake requests from other websites
    csrf_verify();

    // Get form data
    $item_name = trim($_POST["item_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $item_date = $_POST["item_date"] ?? "";
    $post_type = $_POST["post_type"] ?? "";
    $category_id = (int)($_POST["category_id"] ?? 0);
    $user_id = (int)$_SESSION["user_id"];

    $selectedType = $post_type;

    // Basic validation
    if (
        $item_name === "" ||
        $description === "" ||
        $location === "" ||
        $item_date === "" ||
        !in_array($post_type, ["Lost", "Found"], true) ||
        $category_id <= 0
    ) {
        $message = "Please fill in all fields correctly.";
        $messageType = "error";

    } elseif (strlen($item_name) > 100 || strlen($location) > 150) {
        $message = "Item name or location is too long.";
        $messageType = "error";

    } else {

        // Validate date
        $dateObject = DateTime::createFromFormat("!Y-m-d", $item_date);

        if (!$dateObject || $dateObject->format("Y-m-d") !== $item_date) {
            $message = "Please enter a valid date.";
            $messageType = "error";
        } else {

            // Check category exists
            $categoryCheck = $conn->prepare(
                "SELECT category_id FROM categories WHERE category_id = ?"
            );

            $categoryCheck->bind_param("i", $category_id);
            $categoryCheck->execute();
            $categoryResult = $categoryCheck->get_result();

            if ($categoryResult->num_rows === 0) {

                $message = "Please select a valid category.";
                $messageType = "error";

            } else {

                $imagePath = null;
                $uploadDirectory = "uploads/items";
                $uploadedFilePath = null;

                // Check if an image was selected
                $hasImage = isset($_FILES["item_image"]) &&
                    $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE;

                $uploadValid = true;

                if ($hasImage) {

                    if ($_FILES["item_image"]["error"] !== UPLOAD_ERR_OK) {
                        $message = "Image upload failed. Please try again.";
                        $messageType = "error";
                        $uploadValid = false;

                    } elseif ($_FILES["item_image"]["size"] > 5 * 1024 * 1024) {
                        $message = "Image size must be less than 5 MB.";
                        $messageType = "error";
                        $uploadValid = false;

                    } else {

                        // Verify actual image MIME type
                        $imageInfo = getimagesize($_FILES["item_image"]["tmp_name"]);

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mimeType = $finfo->file($_FILES["item_image"]["tmp_name"]);

                        $allowedTypes = [
                            "image/jpeg" => "jpg",
                            "image/png"  => "png",
                            "image/webp" => "webp"
                        ];

                        if ($imageInfo === false || !isset($allowedTypes[$mimeType])) {
                            $message = "Only JPG, PNG and WEBP images are allowed.";
                            $messageType = "error";
                            $uploadValid = false;

                        } else {

                            // Create upload folder if it does not exist
                            if (!is_dir($uploadDirectory)) {
                                if (!mkdir($uploadDirectory, 0755, true)) {
                                    $message = "Could not create image upload folder.";
                                    $messageType = "error";
                                    $uploadValid = false;
                                }
                            }

                            if ($uploadValid) {

                                // Generate a unique filename
                                $fileName = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mimeType];
                                $imagePath = $uploadDirectory . "/" . $fileName;

                                if (!move_uploaded_file($_FILES["item_image"]["tmp_name"], $imagePath)) {
                                    $message = "Could not save the uploaded image.";
                                    $messageType = "error";
                                    $uploadValid = false;
                                } else {
                                    $uploadedFilePath = $imagePath;
                                }
                            }
                        }
                    }
                }

                if ($uploadValid) {

                    // Start database transaction
                    $conn->begin_transaction();

                    try {

                        // Insert item
                        $stmt = $conn->prepare(
                            "INSERT INTO items
                            (item_name, description, location, item_date,
                             post_type, category_id, user_id, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')"
                        );

                        if (!$stmt) {
                            throw new Exception("Could not prepare item query.");
                        }

                        $stmt->bind_param(
                            "sssssii",
                            $item_name,
                            $description,
                            $location,
                            $item_date,
                            $post_type,
                            $category_id,
                            $user_id
                        );

                        if (!$stmt->execute()) {
                            throw new Exception("Could not save item.");
                        }

                        $item_id = $conn->insert_id;
                        $stmt->close();

                        // Save image path in item_images table
                        if ($imagePath !== null) {

                            $imageStmt = $conn->prepare(
                                "INSERT INTO item_images (item_id, image_path) VALUES (?, ?)"
                            );

                            if (!$imageStmt) {
                                throw new Exception("Could not prepare image query.");
                            }

                            $imageStmt->bind_param("is", $item_id, $imagePath);

                            if (!$imageStmt->execute()) {
                                throw new Exception("Could not save image information.");
                            }

                            $imageStmt->close();
                        }

                        // Commit transaction
                        $conn->commit();

                        $message = "Item report submitted successfully!";
                        $messageType = "success";

                        // Clear form after success
                        $item_name = "";
                        $description = "";
                        $location = "";
                        $item_date = "";
                        $category_id = "";
                        $selectedType = "";

                    } catch (Throwable $e) {

                        $conn->rollback();

                        // Remove uploaded file if database operation fails
                        if ($uploadedFilePath !== null && file_exists($uploadedFilePath)) {
                            unlink($uploadedFilePath);
                        }

                        error_log($e->getMessage());

                        $message = "Could not submit the report. Please try again.";
                        $messageType = "error";
                    }
                }
            }

            $categoryCheck->close();
        }
    }
}

// Get categories
$categories = $conn->query(
    "SELECT category_id, category_name FROM categories ORDER BY category_name"
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report an Item | CampusFind</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=6">
</head>

<body class="rp-body">

<header class="rp-topbar">
    <a href="index.php" class="rp-brand">
        <span class="rp-brand-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
        CampusFind
    </a>
    <a href="index.php" class="rp-back"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
</header>

<main class="rp-shell">

    <!-- Left info panel -->
    <aside class="rp-side">
        <span class="rp-kicker"><span class="rp-dot"></span>New report</span>
        <h1>Report a lost or found item</h1>
        <p>Give clear details so the right person can recognise it quickly.</p>

        <ul class="rp-tips">
            <li><i class="fa-solid fa-tag"></i><div><strong>Be specific</strong><span>Brand, colour, marks or stickers help a lot.</span></div></li>
            <li><i class="fa-solid fa-location-dot"></i><div><strong>Exact place</strong><span>e.g. "Library 2nd floor, near printer".</span></div></li>
            <li><i class="fa-solid fa-wand-magic-sparkles"></i><div><strong>Use AI</strong><span>Fill the form automatically from a photo.</span></div></li>
            <li><i class="fa-solid fa-shield-halved"></i><div><strong>Safe handover</strong><span>Every claim is checked by the campus admin.</span></div></li>
        </ul>
    </aside>

    <!-- Form card -->
    <section class="rp-card">

        <?php if ($message !== ""): ?>
            <div class="rp-alert <?= $messageType === "success" ? "rp-alert-ok" : "rp-alert-err" ?>">
                <i class="fa-solid <?= $messageType === "success" ? "fa-circle-check" : "fa-circle-exclamation" ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="report.php" class="report-form rp-form" enctype="multipart/form-data">

            <!-- CSRF token: proves this form came from our own site -->
            <?= csrf_field() ?>

            <!-- Lost / Found toggle -->
            <div class="rp-field">
                <span class="rp-label">What happened?</span>
                <div class="rp-type">
                    <label class="rp-type-opt rp-type-lost">
                        <input type="radio" name="post_type" value="Lost" required <?= $selectedType === "Lost" ? "checked" : "" ?>>
                        <span><i class="fa-solid fa-circle-question"></i> I lost something</span>
                    </label>
                    <label class="rp-type-opt rp-type-found">
                        <input type="radio" name="post_type" value="Found" <?= $selectedType === "Found" ? "checked" : "" ?>>
                        <span><i class="fa-solid fa-hand-holding-heart"></i> I found something</span>
                    </label>
                </div>
            </div>

            <!-- Photo + AI auto-fill -->
            <div class="rp-field">
                <span class="rp-label">Item photo <em>(optional)</em></span>
                <label for="item_image" class="rp-drop" id="rpDrop">
                    <img id="rpPhotoPreview" alt="Selected photo" style="display:none;">
                    <span class="rp-drop-text" id="rpDropText">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <strong>Click to upload a photo</strong>
                        <small>JPG, PNG or WEBP, up to 5 MB</small>
                    </span>
                </label>
                <input id="item_image" type="file" name="item_image" class="rp-file"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                <div class="rp-ai-row">
                    <button type="button" id="photoFillBtn" class="rp-ai-btn">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Auto-fill from photo
                    </button>
                    <span id="photoFillStatus" class="rp-ai-status"></span>
                </div>
            </div>

            <div class="rp-grid">
                <div class="rp-field">
                    <label for="item_name" class="rp-label">Item name</label>
                    <input id="item_name" type="text" name="item_name" maxlength="100"
                           placeholder="e.g. Black backpack" value="<?= htmlspecialchars($item_name) ?>" required>
                </div>

                <div class="rp-field">
                    <label for="category_id" class="rp-label">Category</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select category</option>
                        <?php if ($categories): ?>
                            <?php while ($category = $categories->fetch_assoc()): ?>
                                <option value="<?= (int)$category["category_id"] ?>"
                                    <?= (string)$category_id === (string)$category["category_id"] ? "selected" : "" ?>>
                                    <?= htmlspecialchars($category["category_name"]) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div class="rp-field">
                <label for="description" class="rp-label">Description</label>
                <textarea id="description" name="description" rows="4"
                          placeholder="Colour, brand, marks, what was inside..." required><?= htmlspecialchars($description) ?></textarea>
            </div>

            <div class="rp-grid">
                <div class="rp-field">
                    <label for="location" class="rp-label">Location</label>
                    <div class="rp-icon-input">
                        <i class="fa-solid fa-location-dot"></i>
                        <input id="location" type="text" name="location" maxlength="150"
                               placeholder="e.g. Library 2nd floor" value="<?= htmlspecialchars($location) ?>" required>
                    </div>
                </div>

                <div class="rp-field">
                    <label for="item_date" class="rp-label">Date lost or found</label>
                    <input id="item_date" type="date" name="item_date" max="<?= date("Y-m-d") ?>"
                           value="<?= htmlspecialchars($item_date) ?>" required>
                </div>
            </div>

            <button type="submit" class="rp-submit">
                <i class="fa-solid fa-paper-plane"></i> Submit report
            </button>

        </form>
    </section>

</main>

<script>
// Show a preview of the selected photo
(function() {
    const fileInput = document.getElementById("item_image");
    const preview = document.getElementById("rpPhotoPreview");
    const text = document.getElementById("rpDropText");

    fileInput.addEventListener("change", () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file) {
            preview.style.display = "none";
            text.style.display = "";
            return;
        }
        preview.src = URL.createObjectURL(file);
        preview.style.display = "block";
        text.style.display = "none";
    });
})();
</script>

<script>
// AI photo auto-fill: reads the photo and fills name, category and description
(function() {
    const form = document.querySelector(".report-form");
    const fileInput = document.getElementById("item_image");
    const btn = document.getElementById("photoFillBtn");
    const status = document.getElementById("photoFillStatus");

    btn.onclick = async () => {
        if (!fileInput.files || !fileInput.files[0]) {
            status.textContent = "Please choose an item photo first.";
            return;
        }

        btn.disabled = true;
        status.textContent = "AI is reading the photo...";

        const fd = new FormData();
        fd.append("image", fileInput.files[0]);

        try {
            const res = await fetch("ai_describe_image.php", { method: "POST", body: fd });
            const data = await res.json();

            if (data.error) {
                status.textContent = "Error: " + data.error;
            } else {
                const nameEl = form.querySelector('[name="item_name"]');
                const catEl = form.querySelector('[name="category_id"]');
                const descEl = form.querySelector('[name="description"]');

                if (nameEl && data.item_name) nameEl.value = data.item_name;
                if (catEl && data.category_id) catEl.value = String(data.category_id);
                if (descEl && data.description) descEl.value = data.description;

                status.textContent = "Done! Review the details and submit.";
            }
        } catch (err) {
            status.textContent = "Connection error. Please try again.";
        } finally {
            btn.disabled = false;
        }
    };
})();
</script>

</body>
</html>