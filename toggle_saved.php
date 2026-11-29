<?php
session_start();

// Student login check
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php");
    exit;
}

require "db.php";
require_once "includes/csrf.php"; // NEW

// Only POST requests allowed (NEW: checked before anything else)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: items.php");
    exit;
}

// Stop fake requests from other websites (NEW)
csrf_verify();

$user_id = (int) $_SESSION["user_id"];
$item_id = (int) ($_POST["item_id"] ?? 0);

// Return page (only allow our own pages to prevent open redirect)
$return_to = $_POST["return_to"] ?? "items.php";

if ($return_to === "saved_items.php") {
    $redirect = "saved_items.php";
} elseif (preg_match('/^item_details\.php\?id=[0-9]+$/', $return_to)) {
    $redirect = $return_to;
} else {
    $redirect = "items.php";
}

// Check item ID
if ($item_id <= 0) {
    header("Location: " . $redirect);
    exit;
}

// Check whether item exists
$check = $conn->prepare("SELECT item_id FROM items WHERE item_id = ?");
$check->bind_param("i", $item_id);
$check->execute();
$item = $check->get_result()->fetch_assoc();
$check->close();

if (!$item) {
    header("Location: items.php");
    exit;
}

// Check whether already saved
$checkSaved = $conn->prepare(
    "SELECT saved_id FROM saved_items
     WHERE user_id = ? AND item_id = ?"
);
$checkSaved->bind_param("ii", $user_id, $item_id);
$checkSaved->execute();
$saved = $checkSaved->get_result()->fetch_assoc();
$checkSaved->close();

if ($saved) {
    // Already saved: remove it
    $stmt = $conn->prepare(
        "DELETE FROM saved_items
         WHERE user_id = ? AND item_id = ?"
    );
} else {
    // Not saved yet: save it
    $stmt = $conn->prepare(
        "INSERT INTO saved_items (user_id, item_id)
         VALUES (?, ?)"
    );
}

$stmt->bind_param("ii", $user_id, $item_id);
$stmt->execute();
$stmt->close();

header("Location: " . $redirect);
exit;
?>