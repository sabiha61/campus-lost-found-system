
<?php
session_start();

require_once "../db.php";
require_once "../includes/csrf.php";

// Admin security check
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Safe HTML output
function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Fetch all claims
$sql = "SELECT
            c.claim_id,
            c.item_id,
            c.user_id,
            c.claim_date,
            c.claim_status,
            c.claim_message,
            i.item_name,
            i.post_type,
            u.name AS student_name,
            u.student_id,
            u.email,
            u.phone
        FROM claims c
        INNER JOIN items i ON c.item_id = i.item_id
        INNER JOIN users u ON c.user_id = u.user_id
        ORDER BY c.claim_date DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load claims. Please check your database.");
}

$allowedStatus = ["pending", "approved", "rejected"];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Claims | CampusFind Admin</title>

    <link rel="stylesheet" href="../style.css">
</head>

<body>

<div class="admin-claims-container">

    <!-- Header -->
    <div class="claims-header">

        <div>
            <h1>Claim Management</h1>
            <p>Review and manage student claim requests.</p>
        </div>

        <a href="admin_dashboard.php" class="claims-back-btn">
            Back to Dashboard
        </a>

    </div>

    <!-- Result Messages -->

    <?php if (isset($_GET["result"])): ?>

        <?php if ($_GET["result"] === "approved"): ?>

            <div class="claim-result success">
                Claim approved and item marked as returned.
                Other pending claims on this item were rejected automatically.
            </div>

        <?php elseif ($_GET["result"] === "rejected"): ?>

            <div class="claim-result success">
                Claim rejected successfully!
            </div>

        <?php else: ?>

            <div class="claim-result error">
                The claim could not be updated. Please check the claim status.
            </div>

        <?php endif; ?>

    <?php endif; ?>

    <!-- Note Save Messages -->

    <?php if (($_GET["note"] ?? "") === "saved"): ?>

        <div class="claim-result success">
            Verification note saved successfully. Claim is still Pending.
        </div>

    <?php elseif (($_GET["note"] ?? "") === "error"): ?>

        <div class="claim-result error">
            Verification note could not be saved. Please try again.
        </div>

    <?php endif; ?>

    <!-- Total Claims -->

    <div class="claims-summary">
        <h3>Total Claim Requests: <?= (int)$result->num_rows ?></h3>
    </div>

    <?php if ($result->num_rows > 0): ?>

        <div class="claims-list">

            <?php while ($claim = $result->fetch_assoc()): ?>

                <?php
                $claimId = (int)$claim["claim_id"];

                $statusLower = strtolower($claim["claim_status"] ?? "");

                $statusClass = in_array(
                    $statusLower,
                    $allowedStatus,
                    true
                ) ? $statusLower : "pending";

                // Fetch saved verification notes
                $noteStmt = $conn->prepare(
                    "SELECT
                        cv.verification_note,
                        cv.verification_status,
                        u.name AS admin_name
                     FROM claim_verifications cv
                     LEFT JOIN users u
                        ON cv.verified_by = u.user_id
                     WHERE cv.claim_id = ?"
                );

                if (!$noteStmt) {
                    die("Unable to load verification history.");
                }

                $noteStmt->bind_param("i", $claimId);
                $noteStmt->execute();

                $savedNotes = $noteStmt->get_result();
                ?>

                <!-- Claim Card -->

                <div class="claim-card">

                    <div class="claim-card-header">

                        <div>
                            <h2><?= e($claim["item_name"]) ?></h2>

                            <span class="claim-id">
                                Claim ID: #<?= $claimId ?>
                            </span>
                        </div>

                        <span class="claim-status <?= $statusClass ?>">
                            <?= e($claim["claim_status"]) ?>
                        </span>

                    </div>

                    <!-- Student Details -->

                    <div class="claim-details">

                        <p>
                            <strong>Student Name:</strong>
                            <?= e($claim["student_name"]) ?>
                        </p>

                        <p>
                            <strong>Student ID:</strong>
                            <?= e($claim["student_id"]) ?>
                        </p>

                        <p>
                            <strong>Email:</strong>
                            <?= e($claim["email"]) ?>
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            <?= e($claim["phone"]) ?>
                        </p>

                        <p>
                            <strong>Item Type:</strong>
                            <?= e($claim["post_type"]) ?>
                        </p>

                        <p>
                            <strong>Claim Date:</strong>
                            <?= e($claim["claim_date"]) ?>
                        </p>

                    </div>

                    <!-- Student Message -->

                    <div class="claim-message-box">

                        <h3>Student's Claim Message</h3>

                        <p>
                            <?= nl2br(e($claim["claim_message"])) ?>
                        </p>

                    </div>

                    <!-- Verification History -->

                    <?php if ($savedNotes->num_rows > 0): ?>

                        <div class="claim-message-box">

                            <h3>Verification History</h3>

                            <?php while ($note = $savedNotes->fetch_assoc()): ?>

                                <div class="verification-note-item">

                                    <p>
                                        <strong>
                                            <?= e($note["verification_status"]) ?>
                                        </strong>
                                    </p>

                                    <p>
                                        <?= nl2br(e($note["verification_note"])) ?>
                                    </p>

                                    <small>
                                        Admin:
                                        <?= e($note["admin_name"] ?? "Admin") ?>
                                    </small>

                                </div>

                            <?php endwhile; ?>

                        </div>

                    <?php endif; ?>

                    <?php $noteStmt->close(); ?>

                    <!-- Pending Claim Actions -->

                    <?php if ($claim["claim_status"] === "Pending"): ?>

                        <!-- Save Note Form -->

                        <form
                            method="POST"
                            action="save_claim_note.php"
                            class="claim-action-form"
                        >

                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="claim_id"
                                value="<?= $claimId ?>"
                            >

                            <label for="verification_note_<?= $claimId ?>">
                                Verification Note
                            </label>

                            <textarea
                                id="verification_note_<?= $claimId ?>"
                                name="verification_note"
                                placeholder="Write your verification note..."
                                required
                            ></textarea>

                            <button
                                type="submit"
                                class="approve-btn"
                            >
                                Save Note
                            </button>

                        </form>

                        <!-- Approve / Reject Form -->

                        <form
                            method="POST"
                            action="update_claim.php"
                            class="claim-action-form"
                        >

                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="claim_id"
                                value="<?= $claimId ?>"
                            >

                            <label for="decision_note_<?= $claimId ?>">
                                Final Verification Note
                            </label>

                            <textarea
                                id="decision_note_<?= $claimId ?>"
                                name="verification_note"
                                placeholder="Write final verification reason..."
                                required
                            ></textarea>

                            <div class="claim-action-buttons">

                                <button
                                    type="submit"
                                    name="decision"
                                    value="Approved"
                                    class="approve-btn"
                                    onclick="return confirm('Approve this claim?');"
                                >
                                    Approve Claim
                                </button>

                                <button
                                    type="submit"
                                    name="decision"
                                    value="Rejected"
                                    class="reject-btn"
                                    onclick="return confirm('Reject this claim?');"
                                >
                                    Reject Claim
                                </button>

                            </div>

                        </form>

                    <?php else: ?>

                        <p class="claim-completed">
                            This claim has already been reviewed.
                        </p>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="no-claims">

            <h2>No Claim Requests Found</h2>

            <p>
                There are currently no student claim requests.
            </p>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
