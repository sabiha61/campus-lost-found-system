
<?php
session_start();

require_once "../db.php";
require_once "../includes/csrf.php";
require_once "../includes/notifications.php";

// Admin security check
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin_claims.php");
    exit;
}

csrf_verify();

$claim_id = (int)($_POST["claim_id"] ?? 0);
$note = trim($_POST["verification_note"] ?? "");
$admin_id = (int)$_SESSION["user_id"];

if ($claim_id <= 0 || $note === "") {
    header("Location: admin_claims.php?note=error");
    exit;
}

try {
    // Get pending claim and student information
    $stmt = $conn->prepare(
        "SELECT c.user_id, c.claim_status, i.item_name
         FROM claims c
         INNER JOIN items i ON c.item_id = i.item_id
         WHERE c.claim_id = ?"
    );

    $stmt->bind_param("i", $claim_id);
    $stmt->execute();

    $claim = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$claim || $claim["claim_status"] !== "Pending") {
        throw new Exception("Claim is not pending.");
    }

    $student_id = (int)$claim["user_id"];
    $item_name = $claim["item_name"];

    $conn->begin_transaction();

    // Save verification note
    $stmt = $conn->prepare(
        "INSERT INTO claim_verifications
         (claim_id, verified_by, verification_status, verification_note)
         VALUES (?, ?, 'Pending', ?)"
    );

    $stmt->bind_param("iis", $claim_id, $admin_id, $note);
    $stmt->execute();
    $stmt->close();

    // Send notification to student
    $notificationSent = createNotification(
    $conn,
    $student_id,
    "Claim Verification Update",
    "Admin has added a verification note for your claim on \"{$item_name}\". Please check your dashboard.",
    "info",
    $claim_id
);

if (!$notificationSent) {
    throw new Exception("Notification could not be created.");
}

    $conn->commit();

    header("Location: admin_claims.php?note=saved");
    exit;

} catch (Throwable $e) {

    $conn->rollback();

    error_log("Save claim note error: " . $e->getMessage());

    header("Location: admin_claims.php?note=error");
    exit;
}
?>
