<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";
require_once "includes/activity.php";

// Only logged-in students can submit post-return feedback
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_claims.php");
    exit;
}

csrf_verify();

$user_id = (int) $_SESSION["user_id"];
$claim_id = (int) ($_POST["claim_id"] ?? 0);
$rating = (int) ($_POST["rating"] ?? 0);
$comment = trim($_POST["comment"] ?? "");

if ($claim_id <= 0 || $rating < 1 || $rating > 5 || strlen($comment) > 1000) {
    header("Location: my_claims.php?feedback=invalid");
    exit;
}

// Verify the claim is Approved and the item is Returned
$stmt = $conn->prepare("
    SELECT c.claim_id, c.item_id, c.claim_status, i.status AS item_status, i.item_name
    FROM claims c
    INNER JOIN items i ON c.item_id = i.item_id
    WHERE c.claim_id = ? AND c.user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $claim_id, $user_id);
$stmt->execute();
$claim = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$claim || $claim["claim_status"] !== "Approved" || $claim["item_status"] !== "Returned") {
    header("Location: my_claims.php?feedback=invalid");
    exit;
}

$item_id = (int) $claim["item_id"];

// Prevent duplicate feedback for the same item by the same student
$check = $conn->prepare("SELECT feedback_id FROM feedback WHERE user_id = ? AND item_id = ? LIMIT 1");
$check->bind_param("ii", $user_id, $item_id);
$check->execute();
$exists = $check->get_result()->fetch_assoc();
$check->close();

if ($exists) {
    header("Location: my_claims.php?feedback=duplicate");
    exit;
}

// Save feedback into database
$commentParam = $comment === "" ? null : $comment;
$stmt = $conn->prepare("INSERT INTO feedback (user_id, item_id, rating, comment) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $user_id, $item_id, $rating, $commentParam);

if (!$stmt->execute()) {
    $stmt->close();
    header("Location: my_claims.php?feedback=error");
    exit;
}

$feedback_id = (int) $conn->insert_id;
$stmt->close();

// Log feedback submission in activity_logs
$item_name = $claim["item_name"] ?? "an item";
logActivity($conn, $user_id, "Submitted feedback", "feedback", $feedback_id, "Rated item #{$item_id} ({$item_name}) {$rating}/5.");

header("Location: my_claims.php?feedback=success");
exit;
?>