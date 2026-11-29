<?php
session_start();

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Choose Registration | CampusFind</title>

    <link rel="stylesheet" href="style.css">

    <!-- Icons (Font Awesome via CDN) -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="au-body">

<div class="au-page">

    <!-- Back to home (top left of the page) -->
    <a href="index.php" class="au-home">
        <i class="fa-solid fa-arrow-left"></i> Back to home
    </a>

    <div class="au-card">

        <!-- ===================== LEFT: photo window + glass box ===================== -->
        <section class="au-window">

            <div class="au-glass">

                <a href="index.php" class="au-logo">
                    <span class="au-logo-mark"><i class="fa-solid fa-magnifying-glass-location"></i></span>
                    <span class="au-logo-text">Campus<b>Find</b></span>
                </a>

                <h2>Join us</h2>
                <p>One account to report, search and claim lost items on campus.</p>

                <ul class="au-glass-points">
                    <li><i class="fa-solid fa-circle-check"></i> Search every lost &amp; found report</li>
                    <li><i class="fa-solid fa-circle-check"></i> Claims verified by the campus admin</li>
                </ul>

            </div>

        </section>

        <!-- ===================== RIGHT: white panel ===================== -->
        <main class="au-panel">

            <div class="au-panel-head">
                <span class="au-eyebrow">Create an account</span>
                <h1>Choose registration type</h1>
                <p>Select how you want to access CampusFind.</p>
            </div>

            <div class="au-choices">

                <!-- Student: open registration -->
                <a href="register.php" class="au-choice">
                    <span class="au-choice-icon"><i class="fa-solid fa-user-graduate"></i></span>
                    <span class="au-choice-body">
                        <span class="au-choice-title">Student registration</span>
                        <span class="au-choice-text">Create a student account to report lost items, find found items and submit claims.</span>
                        <span class="au-choice-cta">Register as student <i class="fa-solid fa-arrow-right"></i></span>
                    </span>
                </a>

                <!-- Admin: no public sign-up -->
                <div class="au-choice au-choice-locked" aria-disabled="true">
                    <span class="au-choice-icon"><i class="fa-solid fa-user-shield"></i></span>
                    <span class="au-choice-body">
                        <span class="au-choice-title">Admin account</span>
                        <span class="au-choice-text">Admin accounts can only be created through authorized setup.</span>
                        <span class="au-choice-badge"><i class="fa-solid fa-lock"></i> Restricted access</span>
                    </span>
                </div>

            </div>

            <p class="au-switch">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>

        </main>

    </div>

</div>

</body>
</html>