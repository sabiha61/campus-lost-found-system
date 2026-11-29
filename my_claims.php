<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";

// Student login check
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "student") {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

// Fetch student's claims, latest verification note, and existing feedback via correlated subqueries
$sql = "SELECT
            c.claim_id,
            c.item_id,
            c.claim_date,
            c.claim_status,
            c.claim_message,
            i.item_name,
            i.post_type,
            i.status AS item_status,
            cv.verification_note,
            cv.verified_at,
            admin.name AS admin_name,
            (
                SELECT feedback_id
                FROM feedback
                WHERE user_id = c.user_id AND item_id = i.item_id
                LIMIT 1
            ) AS existing_feedback_id
        FROM claims c
        INNER JOIN items i ON c.item_id = i.item_id
        LEFT JOIN claim_verifications cv
            ON cv.verification_id = (
                SELECT MAX(verification_id)
                FROM claim_verifications
                WHERE claim_id = c.claim_id
            )
        LEFT JOIN users admin ON cv.verified_by = admin.user_id
        WHERE c.user_id = ?
        ORDER BY c.claim_date DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Unable to load your claims. Please try again.");
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$navRole = strtolower(trim($_SESSION["role"] ?? ""));
$navName = $_SESSION["name"] ?? "User";
$navDashboard = $navRole === "admin" ? "admin/admin_dashboard.php" : "student_dashboard.php";
$navClaims = $navRole === "admin" ? "admin/admin_claims.php" : "my_claims.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Claims | CampusFind</title>
    <link rel="stylesheet" href="style.css?v=14">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="cf-home-pro ha-body sp-body">

<input type="checkbox" id="cf-sidebar-check" class="cf-sidebar-check">

<aside class="cf-sidebar">
    <div class="cf-sidebar-brand">
        <a href="index.php" class="logo">Campus<span>Find</span></a>
        <label for="cf-sidebar-check" class="cf-sidebar-close" aria-label="Close sidebar">&times;</label>
    </div>

    <p class="cf-home-menu-label">MAIN MENU</p>
    <nav class="cf-sidebar-nav">
        <a href="index.php"><span class="cf-nav-icon">⌂</span> Home</a>
        <a href="items.php"><span class="cf-nav-icon">▤</span> Browse All Items</a>
        <a href="items.php?post_type=Lost"><span class="cf-nav-icon">⌕</span> Lost Items</a>
        <a href="items.php?post_type=Found"><span class="cf-nav-icon">✓</span> Found Items</a>

        <div class="cf-sidebar-divider"></div>
        <p class="cf-home-menu-label">MY ACCOUNT</p>

        <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>"><span class="cf-nav-icon">▦</span> Dashboard</a>
        <?php if ($navRole === "student"): ?>
            <a href="profile.php"><span class="cf-nav-icon">◉</span> My Profile</a>
            <a href="my_items.php"><span class="cf-nav-icon">▣</span> My Posted Items</a>
            <a href="saved_items.php"><span class="cf-nav-icon">☆</span> Saved Items</a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars($navClaims, ENT_QUOTES, 'UTF-8') ?>" class="active">
            <span class="cf-nav-icon">♧</span> <?= $navRole === "admin" ? "Manage Claims" : "My Claims" ?>
        </a>

        <div class="cf-sidebar-divider"></div>
        <a href="logout.php" class="cf-logout-link"><span class="cf-nav-icon">↪</span> Logout</a>
    </nav>

    <div class="cf-sidebar-bottom">CampusFind · Lost &amp; Found</div>
</aside>

<label for="cf-sidebar-check" class="cf-sidebar-overlay" aria-label="Close sidebar"></label>

<div class="cf-page-shell ha-page sp-page">
    <header class="ha-nav">
        <div class="ha-container ha-nav-inner">
            <div class="ha-nav-left">
                <label for="cf-sidebar-check" class="ha-menu-btn" aria-label="Open menu">
                    <i class="fa-solid fa-bars-staggered"></i>
                </label>
                <a href="index.php" class="ha-logo">
                    <span class="ha-logo-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                    <span class="ha-logo-text">Campus<b>Find</b></span>
                </a>
            </div>

            <nav class="ha-links" aria-label="Main">
                <a href="index.php">Home</a>
                <a href="items.php">Browse</a>
                <a href="index.php#how-it-works">How it works</a>
                <a href="index.php#recent">Recent</a>
                <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>" class="active">Dashboard</a>
            </nav>

            <div class="ha-actions">
                <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>" class="ha-user" title="<?= htmlspecialchars($navName, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="ha-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($navName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="ha-user-name"><?= htmlspecialchars($navName, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <a href="logout.php" class="ha-btn ha-btn-line ha-btn-sm" title="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
                </a>
            </div>
        </div>
    </header>

    <main>
        <section class="sp-hero">
            <div class="ha-container sp-hero-inner">
                <nav class="sp-crumbs ha-fade" aria-label="Breadcrumb">
                    <a href="index.php"><i class="fa-solid fa-house"></i> Home</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="student_dashboard.php">Dashboard</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>My claims</span>
                </nav>
                <h1 class="ha-fade" style="--d: 0.08s">My <span>Claims</span></h1>
                <p class="sp-hero-lead ha-fade" style="--d: 0.16s">Track your item claim requests.</p>
            </div>
        </section>

        <div class="ha-container sp-content">
            <div class="sp-box sp-summary ha-fade" style="--d: 0.22s">
                <div class="sp-summary-stat">
                    <span class="sp-fact-icon"><i class="fa-solid fa-hand-holding-heart"></i></span>
                    <span>
                        <small>Total Claims</small>
                        <strong><?= $result->num_rows ?></strong>
                    </span>
                </div>
                <div class="sp-summary-actions">
                    <a href="index.php" class="ha-btn ha-btn-outline ha-btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Back to Home
                    </a>
                    <a href="items.php" class="ha-btn ha-btn-teal ha-btn-sm">
                        <i class="fa-solid fa-magnifying-glass"></i> Browse Found Items
                    </a>
                </div>
            </div>

            <?php
                // Feedback status banner
                $feedbackFlash = $_GET["feedback"] ?? "";
                $feedbackMessages = [
                    "success"   => "Thank you! Your feedback has been submitted.",
                    "duplicate" => "You have already submitted feedback for this item.",
                    "invalid"   => "Feedback could not be submitted. Please try again.",
                    "error"     => "Something went wrong while saving your feedback.",
                ];
            ?>
            <?php if (isset($feedbackMessages[$feedbackFlash])): ?>
                <div class="sp-claim-info <?= $feedbackFlash === 'success' ? 'sp-claim-info-approved' : 'sp-claim-info-pending' ?>" style="margin-bottom:16px;">
                    <i class="fa-solid <?= $feedbackFlash === 'success' ? 'fa-circle-check' : 'fa-circle-info' ?>"></i>
                    <span><?= htmlspecialchars($feedbackMessages[$feedbackFlash], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if ($result->num_rows > 0): ?>
                <div class="sp-claims sp-list">
                    <?php while ($claim = $result->fetch_assoc()): ?>
                        <?php $status = strtolower($claim["claim_status"]); ?>
                        <article class="sp-box sp-claim-card">
                            <div class="sp-claim-top">
                                <div class="sp-claim-title">
                                    <h3><?= htmlspecialchars($claim["item_name"], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <span class="sp-claim-id">Claim ID: #<?= (int)$claim["claim_id"] ?></span>
                                </div>
                                <span class="sp-chip sp-chip-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="sp-chip-dot"></span>
                                    <?= htmlspecialchars($claim["claim_status"], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>

                            <ul class="ha-card-meta sp-claim-meta">
                                <li><i class="fa-solid fa-tag"></i> Item Type: <?= htmlspecialchars($claim["post_type"], ENT_QUOTES, 'UTF-8') ?></li>
                                <li><i class="fa-regular fa-calendar"></i> Claim Date: <?= htmlspecialchars($claim["claim_date"], ENT_QUOTES, 'UTF-8') ?></li>
                                <li><i class="fa-solid fa-circle-info"></i> Item Status: <?= htmlspecialchars($claim["item_status"], ENT_QUOTES, 'UTF-8') ?></li>
                            </ul>

                            <div class="sp-claim-block">
                                <h4><i class="fa-regular fa-message"></i> Your Claim Message</h4>
                                <p><?= nl2br(htmlspecialchars($claim["claim_message"], ENT_QUOTES, 'UTF-8')) ?></p>
                            </div>

                            <?php if (!empty($claim["verification_note"])): ?>
                                <div class="sp-claim-block sp-claim-note">
                                    <h4><i class="fa-solid fa-user-shield"></i> Admin Verification Note</h4>
                                    <p><?= nl2br(htmlspecialchars($claim["verification_note"], ENT_QUOTES, 'UTF-8')) ?></p>
                                    <div class="sp-claim-review">
                                        <?php if (!empty($claim["admin_name"])): ?>
                                            <span><i class="fa-solid fa-user-check"></i> Reviewed by: <?= htmlspecialchars($claim["admin_name"], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($claim["verified_at"])): ?>
                                            <span><i class="fa-regular fa-clock"></i> Reviewed At: <?= htmlspecialchars($claim["verified_at"], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($status === "pending"): ?>
                                <div class="sp-claim-info sp-claim-info-pending">
                                    <i class="fa-solid fa-hourglass-half"></i>
                                    <span>Your claim is waiting for Admin review.</span>
                                </div>
                            <?php elseif ($status === "approved"): ?>
                                <div class="sp-claim-info sp-claim-info-approved">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Your claim has been approved. Please coordinate with the Admin for item handover.</span>
                                </div>

                                <?php if (($claim["item_status"] ?? "") === "Returned"): ?>
                                    <?php if (!empty($claim["existing_feedback_id"])): ?>
                                        <div class="sp-claim-info sp-claim-info-approved" style="margin-top:10px;">
                                            <i class="fa-solid fa-star"></i>
                                            <span>You already left feedback for this returned item.</span>
                                        </div>
                                    <?php else: ?>
                                        <!-- Post-return feedback form -->
                                        <form method="POST" action="submit_feedback.php" style="margin-top:12px;padding:14px;border:1px solid #e5e7eb;border-radius:10px;background:#f9fafb;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="claim_id" value="<?= (int)$claim["claim_id"] ?>">
                                            <p style="margin:0 0 8px;font-weight:600;">How was the return experience?</p>
                                            <select name="rating" required style="width:100%;padding:8px;margin-bottom:8px;border-radius:6px;border:1px solid #d1d5db;">
                                                <option value="">Select a rating</option>
                                                <option value="5">5 - Excellent</option>
                                                <option value="4">4 - Good</option>
                                                <option value="3">3 - Okay</option>
                                                <option value="2">2 - Poor</option>
                                                <option value="1">1 - Very poor</option>
                                            </select>
                                            <textarea name="comment" maxlength="1000" rows="2" placeholder="Optional comment..." style="width:100%;padding:8px;margin-bottom:8px;border-radius:6px;border:1px solid #d1d5db;"></textarea>
                                            <button type="submit" class="ha-btn ha-btn-teal ha-btn-sm">Submit Feedback</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php elseif ($status === "rejected"): ?>
                                <div class="sp-claim-info sp-claim-info-rejected">
                                    <i class="fa-solid fa-circle-xmark"></i>
                                    <span>Your claim has been rejected.</span>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="ha-empty sp-empty sp-list">
                    <span class="ha-empty-icon"><i class="fa-solid fa-hand-holding-heart"></i></span>
                    <h3>No Claims Yet</h3>
                    <p>You have not submitted any claim requests.</p>
                    <div class="sp-empty-actions">
                        <a href="items.php" class="ha-btn ha-btn-teal ha-btn-sm">
                            <i class="fa-solid fa-magnifying-glass"></i> Browse Found Items
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="ha-footer sp-footer">
        <div class="ha-container ha-footer-grid">
            <div class="ha-footer-brand">
                <a href="index.php" class="ha-logo ha-logo-dark">
                    <span class="ha-logo-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                    <span class="ha-logo-text">Campus<b>Find</b></span>
                </a>
                <p>The campus lost &amp; found system that connects lost belongings with their owners, quickly and safely.</p>
            </div>
            <div class="ha-footer-col">
                <h4>Explore</h4>
                <a href="items.php">Browse items</a>
                <a href="items.php?post_type=Lost">Lost items</a>
                <a href="items.php?post_type=Found">Found items</a>
                <a href="index.php#how-it-works">How it works</a>
            </div>
            <div class="ha-footer-col">
                <h4>Account</h4>
                <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>">Dashboard</a>
                <a href="<?= htmlspecialchars($navClaims, ENT_QUOTES, 'UTF-8') ?>"><?= $navRole === "admin" ? "Manage claims" : "My claims" ?></a>
                <a href="logout.php">Logout</a>
            </div>
            <div class="ha-footer-col">
                <h4>Report</h4>
                <?php if ($navRole === "student"): ?>
                    <a href="report.php?type=Lost">I lost something</a>
                    <a href="report.php?type=Found">I found something</a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>">Go to dashboard</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="ha-container ha-footer-bottom">
            <span>&copy; <?= date("Y") ?> CampusFind. All rights reserved.</span>
            <span>Campus Lost &amp; Found Management System</span>
        </div>
    </footer>
</div>

</body>
</html>
<?php $stmt->close(); ?>