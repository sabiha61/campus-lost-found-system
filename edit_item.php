<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";

// Only students can edit their own items.
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$item_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Stop fake requests from other websites
    csrf_verify();

    $item_id = filter_input(INPUT_POST, "item_id", FILTER_VALIDATE_INT);
}

if (!$item_id || $item_id <= 0) {
    header("Location: my_items.php?error=invalid");
    exit;
}

$message = "";
$messageType = "";

// Load the item only if it belongs to this student (ownership check).
function getOwnItem($conn, $item_id, $user_id) {
    $stmt = $conn->prepare(
        "SELECT * FROM items
         WHERE item_id = ? AND user_id = ?
         LIMIT 1"
    );

    $stmt->bind_param("ii", $item_id, $user_id);
    $stmt->execute();

    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $item;
}

// Stop if the item is missing or not editable.
// Only Active items can be edited; Returned items are closed history.
function checkEditable($item) {
    if (!$item) {
        header("Location: my_items.php?error=not_found");
        exit;
    }
    if ($item["status"] !== "Active") {
        header("Location: my_items.php?error=returned");
        exit;
    }
}

$item = getOwnItem($conn, $item_id, $user_id);
checkEditable($item);

// Get current image.
$imageStmt = $conn->prepare(
    "SELECT image_id, image_path
     FROM item_images
     WHERE item_id = ?
     ORDER BY image_id DESC
     LIMIT 1"
);

$imageStmt->bind_param("i", $item_id);
$imageStmt->execute();
$currentImage = $imageStmt->get_result()->fetch_assoc();
$imageStmt->close();

// Get categories.
$categories = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name"
);

if (!$categories) {
    die("Could not load categories.");
}

// Form values.
$item_name = $item["item_name"];
$description = $item["description"];
$location = $item["location"];
$item_date = $item["item_date"];
$post_type = $item["post_type"];
$category_id = (int) $item["category_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $item_name = trim($_POST["item_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $item_date = $_POST["item_date"] ?? "";
    $post_type = $_POST["post_type"] ?? "";
    $category_id = (int)($_POST["category_id"] ?? 0);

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

        $dateObject = DateTime::createFromFormat("!Y-m-d", $item_date);

        if (!$dateObject || $dateObject->format("Y-m-d") !== $item_date) {
            $message = "Please enter a valid date.";
            $messageType = "error";

        } else {

            // Verify category.
            $categoryCheck = $conn->prepare(
                "SELECT category_id FROM categories WHERE category_id = ?"
            );

            $categoryCheck->bind_param("i", $category_id);
            $categoryCheck->execute();
            $categoryExists = $categoryCheck->get_result()->num_rows > 0;
            $categoryCheck->close();

            if (!$categoryExists) {
                $message = "Please select a valid category.";
                $messageType = "error";

            } else {

                $uploadValid = true;
                $newImagePath = null;
                $oldImagePath = $currentImage["image_path"] ?? null;

                $hasImage = isset($_FILES["item_image"]) &&
                    $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE;

                // Validate optional new image.
                if ($hasImage) {

                    if ($_FILES["item_image"]["error"] !== UPLOAD_ERR_OK) {
                        $message = "Image upload failed.";
                        $messageType = "error";
                        $uploadValid = false;

                    } elseif ($_FILES["item_image"]["size"] > 5 * 1024 * 1024) {
                        $message = "Image size must be less than 5 MB.";
                        $messageType = "error";
                        $uploadValid = false;

                    } else {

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
                        }
                    }
                }

                if ($uploadValid) {

                    $conn->begin_transaction();

                    try {

                        // Re-check ownership and status inside transaction.
                        $lockStmt = $conn->prepare(
                            "SELECT item_id FROM items
                             WHERE item_id = ? AND user_id = ?
                             AND status = 'Active'
                             FOR UPDATE"
                        );

                        $lockStmt->bind_param("ii", $item_id, $user_id);
                        $lockStmt->execute();

                        if ($lockStmt->get_result()->num_rows !== 1) {
                            throw new Exception("Item is no longer editable.");
                        }

                        $lockStmt->close();

                        // Save new image file if one was selected.
                        if ($hasImage) {

                            $uploadDirectory = "uploads/items";

                            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
                                throw new Exception("Could not create upload folder.");
                            }

                            $fileName = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mimeType];
                            $newImagePath = $uploadDirectory . "/" . $fileName;

                            if (!move_uploaded_file($_FILES["item_image"]["tmp_name"], $newImagePath)) {
                                throw new Exception("Could not save uploaded image.");
                            }
                        }

                        // Update item details.
                        $updateStmt = $conn->prepare(
                            "UPDATE items
                             SET item_name = ?,
                                 description = ?,
                                 location = ?,
                                 item_date = ?,
                                 post_type = ?,
                                 category_id = ?
                             WHERE item_id = ? AND user_id = ?
                             AND status = 'Active'"
                        );

                        $updateStmt->bind_param(
                            "sssssiii",
                            $item_name,
                            $description,
                            $location,
                            $item_date,
                            $post_type,
                            $category_id,
                            $item_id,
                            $user_id
                        );

                        if (!$updateStmt->execute()) {
                            throw new Exception("Could not update item.");
                        }

                        $updateStmt->close();

                        // Save new image path.
                        if ($newImagePath !== null) {

                            if ($currentImage) {

                                $imageUpdate = $conn->prepare(
                                    "UPDATE item_images
                                     SET image_path = ?
                                     WHERE image_id = ? AND item_id = ?"
                                );

                                $imageUpdate->bind_param("sii", $newImagePath, $currentImage["image_id"], $item_id);

                                if (!$imageUpdate->execute()) {
                                    throw new Exception("Could not update image information.");
                                }

                                $imageUpdate->close();

                            } else {

                                $imageInsert = $conn->prepare(
                                    "INSERT INTO item_images (item_id, image_path) VALUES (?, ?)"
                                );

                                $imageInsert->bind_param("is", $item_id, $newImagePath);

                                if (!$imageInsert->execute()) {
                                    throw new Exception("Could not save image information.");
                                }

                                $imageInsert->close();
                            }
                        }

                        $conn->commit();

                        // Remove old image file only after a successful commit.
                        // basename() keeps the delete inside uploads/items.
                        if ($newImagePath !== null && $oldImagePath !== null) {
                            $oldFile = __DIR__ . "/uploads/items/" . basename($oldImagePath);
                            if (is_file($oldFile)) {
                                unlink($oldFile);
                            }
                        }

                        header("Location: my_items.php?updated=1");
                        exit;

                    } catch (Throwable $e) {

                        $conn->rollback();

                        // Remove the new file if the database update failed
                        if ($newImagePath !== null && is_file($newImagePath)) {
                            unlink($newImagePath);
                        }

                        error_log($e->getMessage());

                        $message = "Could not update item. Please try again.";
                        $messageType = "error";
                    }
                }
            }
        }
    }
}

// Reload latest item details after an unsuccessful submission.
$item = getOwnItem($conn, $item_id, $user_id);
checkEditable($item);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Item | CampusFind</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="edit-item-container">

    <div class="edit-item-card">

        <h1>Edit Your Item</h1>
        <p class="edit-item-subtitle">Update the information of your posted item.</p>

        <?php if ($message !== ""): ?>
            <div class="edit-item-message <?= $messageType === "success" ? "success" : "error" ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit_item.php" enctype="multipart/form-data">

            <!-- CSRF token: proves this form came from our own site -->
            <?= csrf_field() ?>

            <input type="hidden" name="item_id" value="<?= (int)$item_id ?>">

            <label for="item_name">Item Name</label>
            <input type="text" id="item_name" name="item_name" maxlength="100"
                   value="<?= htmlspecialchars($item_name, ENT_QUOTES, 'UTF-8') ?>" required>

            <label for="post_type">Report Type</label>
            <select id="post_type" name="post_type" required>
                <option value="Lost" <?= $post_type === "Lost" ? "selected" : "" ?>>Lost</option>
                <option value="Found" <?= $post_type === "Found" ? "selected" : "" ?>>Found</option>
            </select>

            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required>
                <option value="">Select category</option>
                <?php while ($category = $categories->fetch_assoc()): ?>
                    <option value="<?= (int)$category["category_id"] ?>"
                        <?= $category_id === (int)$category["category_id"] ? "selected" : "" ?>>
                        <?= htmlspecialchars($category["category_name"], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="description">Description</label>
            <textarea id="description" name="description" required><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>

            <label for="location">Location</label>
            <input type="text" id="location" name="location" maxlength="150"
                   value="<?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?>" required>

            <label for="item_date">Date Lost or Found</label>
            <input type="date" id="item_date" name="item_date"
                   value="<?= htmlspecialchars($item_date, ENT_QUOTES, 'UTF-8') ?>" required>

            <label>Current Item Image</label>

            <?php if (!empty($currentImage["image_path"])): ?>
                <img src="<?= htmlspecialchars($currentImage["image_path"], ENT_QUOTES, 'UTF-8') ?>"
                     alt="Current item image" class="edit-item-current-image">
            <?php else: ?>
                <p class="edit-item-no-image">No image uploaded.</p>
            <?php endif; ?>

            <label for="item_image">Upload New Image (Optional)</label>
            <input type="file" id="item_image" name="item_image"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

            <p class="edit-item-help">
                JPG, PNG or WEBP. Maximum size 5 MB. Leave empty to keep the current image.
            </p>

            <div class="edit-item-buttons">
                <button type="submit" class="edit-item-update">Update Item</button>
                <a href="my_items.php" class="edit-item-cancel">Cancel</a>
            </div>

        </form>

    </div>

</div>

</body>
</html>