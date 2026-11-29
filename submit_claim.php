<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";
require_once "includes/notifications.php";

// Only logged-in students can submit claims
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: items.php");
    exit;
}

csrf_verify();

$user_id = (int) $_SESSION["user_id"];
$item_id = (int) ($_POST["item_id"] ?? 0);
$claim_message = trim($_POST["claim_message"] ?? "");

if ($item_id <= 0 || $claim_message === "" || strlen($claim_message) > 2000) {
    die("Invalid claim information.");
}

// 1. Load item details
$stmt = $conn->prepare("SELECT item_id, user_id, post_type, status, item_name FROM items WHERE item_id = ? LIMIT 1");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) die("Item not found.");
if ($item["post_type"] !== "Found") die("Only found items can be claimed.");
if ($item["status"] !== "Active") die("This item has already been returned.");
if ((int) $item["user_id"] === $user_id) die("You cannot claim your own reported item.");

// 2. Prevent duplicate Pending or Approved claims by the same student
$stmt = $conn->prepare("
    SELECT claim_id FROM claims
    WHERE item_id = ? AND user_id = ? AND claim_status IN ('Pending', 'Approved')
    LIMIT 1
");
$stmt->bind_param("ii", $item_id, $user_id);
$stmt->execute();
$existingClaim = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existingClaim) {
    header("Location: item_details.php?id=" . $item_id . "&claim=duplicate");
    exit;
}

// 3. Insert new claim (MySQL trigger automatically logs this into activity_logs)
$stmt = $conn->prepare("INSERT INTO claims (item_id, user_id, claim_status, claim_message) VALUES (?, ?, 'Pending', ?)");
$stmt->bind_param("iis", $item_id, $user_id, $claim_message);

if ($stmt->execute()) {
    $claim_id = (int) $conn->insert_id;
    $stmt->close();

    // 4. Notify all admin users about the new claim
    $item_name = $item["item_name"] ?? "an item";
    $admins = $conn->query("SELECT user_id FROM users WHERE role = 'admin'");
    if ($admins) {
        while ($admin = $admins->fetch_assoc()) {
            createNotification(
                $conn,
                (int) $admin["user_id"],
                "New claim submitted",
                "A student submitted a claim for \"{$item_name}\".",
                "claim",
                $claim_id
            );
        }
    }

    header("Location: item_details.php?id=" . $item_id . "&claim=success");
    exit;
}

$stmt->close();
die("Claim submission failed. Please try again.");
?>