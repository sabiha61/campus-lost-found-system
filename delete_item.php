<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";

// Only logged-in students can delete their own items
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php");
    exit;
}
// Only POST requests are allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_items.php");
    exit;
}
csrf_verify();

$user_id = (int) $_SESSION["user_id"];
$item_id = (int) ($_POST["item_id"] ?? 0);
if ($item_id <= 0) {
    header("Location: my_items.php?error=invalid");
    exit;
}

$imagePaths = [];
$conn->begin_transaction();

try {
    // 1. Check that the item belongs to this student
    $stmt = $conn->prepare("SELECT item_id, status FROM items WHERE item_id = ? AND user_id = ? FOR UPDATE");
    $stmt->bind_param("ii", $item_id, $user_id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) throw new Exception("not_found");
    // Returned items are kept as history
    if ($item["status"] === "Returned") throw new Exception("returned");

    // 2. Remember image paths before deleting rows
    $stmt = $conn->prepare("SELECT image_path FROM item_images WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $imagePaths[] = $row["image_path"];
    }
    $stmt->close();

    // 3. Delete claims on this item
    $stmt = $conn->prepare("DELETE FROM claims WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $stmt->close();

    // 4. Delete the item (images, saved_items, matches are removed by CASCADE)
    $stmt = $conn->prepare("DELETE FROM items WHERE item_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $item_id, $user_id);
    $stmt->execute();
    if ($stmt->affected_rows !== 1) throw new Exception("delete_failed");
    $stmt->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log("Delete item error: " . $e->getMessage());
    $error = in_array($e->getMessage(), ["not_found", "returned"], true) ? $e->getMessage() : "failed";
    header("Location: my_items.php?error=" . $error);
    exit;
}

// 5. Remove image files from the uploads folder
foreach ($imagePaths as $path) {
    $file = __DIR__ . "/uploads/items/" . basename($path);
    if (is_file($file)) {
        unlink($file);
    }
}

header("Location: my_items.php?deleted=1");
exit;
?>