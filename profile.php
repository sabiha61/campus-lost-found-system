<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";

// Check student login
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$message = "";
$messageType = "";

// Fetch student information
$stmt = $conn->prepare(
    "SELECT user_id, name, student_id, email, phone, password
     FROM users
     WHERE user_id = ? AND role = 'student'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Stop fake requests from other websites
    csrf_verify();

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($name === "" || $email === "" || $phone === "") {
        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email.";
        $messageType = "error";

    } elseif (
        $newPassword !== "" &&
        (
            $currentPassword === "" ||
            !password_verify($currentPassword, $user["password"])
        )
    ) {
        $message = "Current password is incorrect.";
        $messageType = "error";

    } elseif ($newPassword !== "" && strlen($newPassword) < 8) {
        $message = "Password must be at least 8 characters.";
        $messageType = "error";

    } elseif (
        $newPassword !== "" &&
        $newPassword !== $confirmPassword
    ) {
        $message = "New passwords do not match.";
        $messageType = "error";

    } else {

        // Check duplicate email
        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE email = ? AND user_id != ?"
        );

        $check->bind_param("si", $email, $user_id);
        $check->execute();

        $emailExists = $check->get_result()->num_rows > 0;
        $check->close();

        if ($emailExists) {
            $message = "Email already exists.";
            $messageType = "error";

        } else {

            if ($newPassword !== "") {

                $hashedPassword = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                $update = $conn->prepare(
                    "UPDATE users
                     SET name=?, email=?, phone=?, password=?
                     WHERE user_id=? AND role='student'"
                );

                $update->bind_param(
                    "ssssi",
                    $name,
                    $email,
                    $phone,
                    $hashedPassword,
                    $user_id
                );

            } else {

                $update = $conn->prepare(
                    "UPDATE users
                     SET name=?, email=?, phone=?
                     WHERE user_id=? AND role='student'"
                );

                $update->bind_param(
                    "sssi",
                    $name,
                    $email,
                    $phone,
                    $user_id
                );
            }

            if ($update->execute()) {

                // After a password change, give the user a new session ID
                // so any old (possibly stolen) session ID stops working.
                if ($newPassword !== "") {
                    session_regenerate_id(true);
                }

                $_SESSION["name"] = $name;
                $_SESSION["email"] = $email;

                $message = "Profile updated successfully!";
                $messageType = "success";

                // Refresh profile information
                $stmt = $conn->prepare(
                    "SELECT user_id, name, student_id, email, phone, password
                     FROM users
                     WHERE user_id=? AND role='student'"
                );

                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

            } else {
                $message = "Unable to update profile.";
                $messageType = "error";
            }

            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - Campus Lost & Found</title>

    <link rel="stylesheet" href="style.css?v=12">

    <!-- Icons (Font Awesome via CDN) -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="cf-home-pro ha-body sp-body">

<?php
// Display-only values for the navbar and sidebar (same rules as index.php)
$navRole = strtolower(trim($_SESSION["role"] ?? ""));
$navName = $_SESSION["name"] ?? "User";
$navDashboard = $navRole === "admin" ? "admin/admin_dashboard.php" : "student_dashboard.php";
$navClaims = $navRole === "admin" ? "admin/admin_claims.php" : "my_claims.php";
?>

<!-- Sidebar toggle (CSS-only menu, the menu button sits in the navbar) -->
<input type="checkbox" id="cf-sidebar-check" class="cf-sidebar-check">

<!-- Sidebar (same menu as the home page) -->
<aside class="cf-sidebar">

    <div class="cf-sidebar-brand">

        <a href="index.php" class="logo">
            Campus<span>Find</span>
        </a>

        <label for="cf-sidebar-check"
               class="cf-sidebar-close"
               aria-label="Close sidebar">
            &times;
        </label>

    </div>

    <p class="cf-home-menu-label">MAIN MENU</p>

    <nav class="cf-sidebar-nav">

        <a href="index.php">
            <span class="cf-nav-icon">⌂</span>
            Home
        </a>

        <a href="items.php">
            <span class="cf-nav-icon">▤</span>
            Browse All Items
        </a>

        <a href="items.php?post_type=Lost">
            <span class="cf-nav-icon">⌕</span>
            Lost Items
        </a>

        <a href="items.php?post_type=Found">
            <span class="cf-nav-icon">✓</span>
            Found Items
        </a>

        <div class="cf-sidebar-divider"></div>

        <p class="cf-home-menu-label">MY ACCOUNT</p>

        <a href="<?= htmlspecialchars($navDashboard, ENT_QUOTES, 'UTF-8') ?>">
            <span class="cf-nav-icon">▦</span>
            Dashboard
        </a>

        <?php if ($navRole === "student"): ?>

            <a href="profile.php" class="active">
                <span class="cf-nav-icon">◉</span>
                My Profile
            </a>

            <a href="my_items.php">
                <span class="cf-nav-icon">▣</span>
                My Posted Items
            </a>

            <a href="saved_items.php">
                <span class="cf-nav-icon">☆</span>
                Saved Items
            </a>

        <?php endif; ?>

        <a href="<?= htmlspecialchars($navClaims, ENT_QUOTES, 'UTF-8') ?>">
            <span class="cf-nav-icon">♧</span>
            <?= $navRole === "admin" ? "Manage Claims" : "My Claims" ?>
        </a>

        <div class="cf-sidebar-divider"></div>

        <a href="logout.php" class="cf-logout-link">
            <span class="cf-nav-icon">↪</span>
            Logout
        </a>

    </nav>

    <div class="cf-sidebar-bottom">
        CampusFind · Lost & Found
    </div>

</aside>

<!-- Sidebar overlay (click to close) -->
<label for="cf-sidebar-check"
       class="cf-sidebar-overlay"
       aria-label="Close sidebar">
</label>

<div class="cf-page-shell ha-page sp-page">

    <!-- ===================== NAVBAR (same as the home page) ===================== -->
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

        <!-- ===================== COMPACT HERO BAND ===================== -->
        <section class="sp-hero">
            <div class="ha-container sp-hero-inner">

                <nav class="sp-crumbs ha-fade" aria-label="Breadcrumb">
                    <a href="index.php"><i class="fa-solid fa-house"></i> Home</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <a href="student_dashboard.php">Dashboard</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>My profile</span>
                </nav>

                <h1 class="ha-fade" style="--d: 0.08s">My <span>Profile</span></h1>

                <p class="sp-hero-lead ha-fade" style="--d: 0.16s">
                    View and manage your personal information.
                </p>

            </div>
        </section>

        <div class="ha-container sp-content">

            <!-- ===================== SUMMARY BAR: avatar + name ===================== -->
            <div class="sp-box sp-summary ha-fade" style="--d: 0.22s">

                <div class="sp-summary-stat">
                    <span class="ha-avatar sp-profile-avatar">
                        <?= htmlspecialchars(mb_strtoupper(mb_substr($user["name"], 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span>
                        <small>Student</small>
                        <strong class="sp-profile-name">
                            <?= htmlspecialchars($user["name"], ENT_QUOTES, 'UTF-8') ?>
                        </strong>
                    </span>
                </div>

                <div class="sp-summary-actions">
                    <a href="student_dashboard.php" class="ha-btn ha-btn-outline ha-btn-sm">
                        <i class="fa-solid fa-arrow-left"></i>
                        Back to Dashboard
                    </a>
                </div>

            </div>

            <!-- ===================== RESULT MESSAGE ===================== -->
            <?php if ($message !== ""): ?>
                <div class="sp-alert sp-alert-gap sp-alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid <?= $messageType === "success" ? "fa-circle-check" : "fa-circle-exclamation" ?>"></i>
                    <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <div class="sp-profile-layout sp-list">

                <!-- ===================== LEFT: ACCOUNT OVERVIEW ===================== -->
                <aside class="sp-box sp-info">

                    <h3>
                        <i class="fa-solid fa-id-card"></i>
                        Account overview
                    </h3>

                    <ul class="sp-facts">

                        <li>
                            <span class="sp-fact-icon"><i class="fa-solid fa-id-badge"></i></span>
                            <span>
                                <small>Student ID</small>
                                <?= htmlspecialchars($user["student_id"], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </li>

                        <li>
                            <span class="sp-fact-icon"><i class="fa-solid fa-envelope"></i></span>
                            <span>
                                <small>Email Address</small>
                                <?= htmlspecialchars($user["email"], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </li>

                        <li>
                            <span class="sp-fact-icon"><i class="fa-solid fa-phone"></i></span>
                            <span>
                                <small>Phone Number</small>
                                <?= htmlspecialchars($user["phone"], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </li>

                    </ul>

                    <div class="sp-notice">
                        <i class="fa-solid fa-shield-halved"></i>
                        <span>
                            Your Student ID cannot be changed. Use a strong password
                            with at least 8 characters.
                        </span>
                    </div>

                </aside>

                <!-- ===================== RIGHT: EDIT FORM ===================== -->
                <form method="POST" action="profile.php" class="sp-box sp-form">

                    <!-- CSRF token: proves this form came from our own site -->
                    <?= csrf_field() ?>

                    <h3>
                        <i class="fa-solid fa-user-pen"></i>
                        Personal Information
                    </h3>

                    <div class="sp-form-grid">

                        <div class="sp-field">
                            <label for="pf_name">Full Name</label>
                            <span class="sp-input-wrap">
                                <i class="fa-regular fa-user"></i>
                                <input
                                    type="text"
                                    id="pf_name"
                                    name="name"
                                    value="<?= htmlspecialchars($user["name"], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </span>
                        </div>

                        <div class="sp-field">
                            <label for="pf_student_id">Student ID</label>
                            <span class="sp-input-wrap">
                                <i class="fa-solid fa-lock"></i>
                                <input
                                    type="text"
                                    id="pf_student_id"
                                    value="<?= htmlspecialchars($user["student_id"], ENT_QUOTES, 'UTF-8') ?>"
                                    disabled
                                >
                            </span>
                        </div>

                        <div class="sp-field">
                            <label for="pf_email">Email Address</label>
                            <span class="sp-input-wrap">
                                <i class="fa-regular fa-envelope"></i>
                                <input
                                    type="email"
                                    id="pf_email"
                                    name="email"
                                    value="<?= htmlspecialchars($user["email"], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </span>
                        </div>

                        <div class="sp-field">
                            <label for="pf_phone">Phone Number</label>
                            <span class="sp-input-wrap">
                                <i class="fa-solid fa-phone"></i>
                                <input
                                    type="text"
                                    id="pf_phone"
                                    name="phone"
                                    value="<?= htmlspecialchars($user["phone"], ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                            </span>
                        </div>

                    </div>

                    <hr class="sp-form-divider">

                    <h3>
                        <i class="fa-solid fa-key"></i>
                        Change Password
                    </h3>

                    <p class="sp-form-hint">
                        Leave these fields empty if you don't want to change your password.
                    </p>

                    <div class="sp-form-grid">

                        <div class="sp-field sp-field-wide">
                            <label for="pf_current">Current Password</label>
                            <span class="sp-input-wrap">
                                <i class="fa-solid fa-lock"></i>
                                <input
                                    type="password"
                                    id="pf_current"
                                    name="current_password"
                                    placeholder="Enter current password"
                                >
                            </span>
                        </div>

                        <div class="sp-field">
                            <label for="pf_new">New Password</label>
                            <span class="sp-input-wrap">
                                <i class="fa-solid fa-key"></i>
                                <input
                                    type="password"
                                    id="pf_new"
                                    name="new_password"
                                    placeholder="Enter new password"
                                    minlength="8"
                                >
                            </span>
                        </div>

                        <div class="sp-field">
                            <label for="pf_confirm">Confirm New Password</label>
                            <span class="sp-input-wrap">
                                <i class="fa-solid fa-check-double"></i>
                                <input
                                    type="password"
                                    id="pf_confirm"
                                    name="confirm_password"
                                    placeholder="Confirm new password"
                                >
                            </span>
                        </div>

                    </div>

                    <button type="submit" class="ha-btn ha-btn-teal sp-form-btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save Changes
                    </button>

                </form>

            </div>

        </div>

    </main>

    <!-- ===================== FOOTER (same as the home page) ===================== -->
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