
<?php
session_start();
require_once "../db.php";
require_once "../includes/csrf.php";
require_once "../includes/notifications.php";

// Admin security check
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Only POST requests allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin_claims.php");
    exit;
}

// CSRF protection
csrf_verify();

$claim_id = (int) ($_POST["claim_id"] ?? 0);
$decision = $_POST["decision"] ?? "";
$verification_note = trim($_POST["verification_note"] ?? "");
$admin_id = (int) $_SESSION["user_id"];

// Validate input
if (
    $claim_id <= 0 ||
    !in_array($decision, ["Approved", "Rejected"], true) ||
    $verification_note === ""
) {
    die("Invalid claim information.");
}

try {
    $conn->begin_transaction();

    // 1. Get claim information and lock the row
    $stmt = $conn->prepare(
        "SELECT c.claim_id, c.item_id, c.user_id, c.claim_status,
                i.status, i.user_id AS item_owner
         FROM claims c
         INNER JOIN items i ON c.item_id = i.item_id
         WHERE c.claim_id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("i", $claim_id);
    $stmt->execute();

    $claim = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$claim) {
        throw new Exception("Claim not found.");
    }

    if ($claim["claim_status"] !== "Pending") {
        throw new Exception("This claim has already been reviewed.");
    }

    if ((int) $claim["item_owner"] === (int) $claim["user_id"]) {
        throw new Exception("A student cannot claim their own item.");
    }

    if ($decision === "Approved" && $claim["status"] !== "Active") {
        throw new Exception("This item is not active and cannot be approved.");
    }

    $item_id = (int) $claim["item_id"];
    $claim_user_id = (int) $claim["user_id"];

    // 2. Update claim status
    $stmt = $conn->prepare(
        "UPDATE claims
         SET claim_status = ?
         WHERE claim_id = ? AND claim_status = 'Pending'"
    );

    $stmt->bind_param("si", $decision, $claim_id);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        throw new Exception("Claim status could not be updated.");
    }

    $stmt->close();

    // 3. Save verification history
    $stmt = $conn->prepare(
        "INSERT INTO claim_verifications
         (claim_id, verified_by, verification_status, verification_note)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "iiss",
        $claim_id,
        $admin_id,
        $decision,
        $verification_note
    );

    $stmt->execute();
    $stmt->close();

    // Store other pending claims
    $otherClaims = [];

    // 4. Approved claim processing
    if ($decision === "Approved") {

        // 4a. Mark item as Returned
        $stmt = $conn->prepare(
            "UPDATE items
             SET status = 'Returned'
             WHERE item_id = ? AND status = 'Active'"
        );

        $stmt->bind_param("i", $item_id);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new Exception("Item could not be marked as returned.");
        }

        $stmt->close();

        // 4b. Save return record
        $returned_to = $claim_user_id;

        $stmt = $conn->prepare(
            "INSERT INTO return_records
             (claim_id, item_id, returned_to_user_id,
              returned_by_user_id, handover_note)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "iiiis",
            $claim_id,
            $item_id,
            $returned_to,
            $admin_id,
            $verification_note
        );

        $stmt->execute();
        $stmt->close();

        // 4c. Find other pending claims and their users
        $stmt = $conn->prepare(
            "SELECT claim_id, user_id
             FROM claims
             WHERE item_id = ?
             AND claim_id != ?
             AND claim_status = 'Pending'
             FOR UPDATE"
        );

        $stmt->bind_param("ii", $item_id, $claim_id);
        $stmt->execute();

        $otherClaims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // 4d. Automatically reject other pending claims
        $autoNote = "Automatically rejected: another claim for this item was approved.";

        $rejectStmt = $conn->prepare(
            "UPDATE claims
             SET claim_status = 'Rejected'
             WHERE claim_id = ? AND claim_status = 'Pending'"
        );

        $noteStmt = $conn->prepare(
            "INSERT INTO claim_verifications
             (claim_id, verified_by, verification_status, verification_note)
             VALUES (?, ?, 'Rejected', ?)"
        );

        foreach ($otherClaims as $other) {

            $other_id = (int) $other["claim_id"];

            $rejectStmt->bind_param("i", $other_id);
            $rejectStmt->execute();

            if ($rejectStmt->affected_rows !== 1) {
                throw new Exception("Another pending claim could not be rejected.");
            }

            $noteStmt->bind_param(
                "iis",
                $other_id,
                $admin_id,
                $autoNote
            );

            $noteStmt->execute();
        }

        $rejectStmt->close();
        $noteStmt->close();
    }

    // 5. Get item name
    $itemNameStmt = $conn->prepare(
        "SELECT item_name FROM items WHERE item_id = ?"
    );

    $itemNameStmt->bind_param("i", $item_id);
    $itemNameStmt->execute();

    $itemRow = $itemNameStmt->get_result()->fetch_assoc();
    $itemNameStmt->close();

    $item_name = $itemRow["item_name"] ?? "the item";

    // 6. Send notifications
    if ($decision === "Approved") {

        // Notify approved student
        createNotification(
            $conn,
            $claim_user_id,
            "Claim Approved!",
            "Your claim for \"{$item_name}\" has been approved. Please collect the item from the admin office."
        );

        // Notify automatically rejected students
        foreach ($otherClaims as $other) {

            createNotification(
                $conn,
                (int) $other["user_id"],
                "Claim Rejected",
                "Your claim for \"{$item_name}\" was automatically rejected because another claim was approved."
            );
        }

    } else {

        // Notify rejected student
        createNotification(
            $conn,
            $claim_user_id,
            "Claim Rejected",
            "Your claim for \"{$item_name}\" was rejected. Reason: {$verification_note}"
        );
    }

    // 7. Commit all changes
    $conn->commit();

    header("Location: admin_claims.php?result=" . strtolower($decision));
    exit;

} catch (Throwable $e) {

    // Rollback all changes if something fails
    $conn->rollback();

    error_log("Claim update error: " . $e->getMessage());

    die("Claim update failed. Please try again.");
}
?>
