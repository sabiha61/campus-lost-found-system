<?php
session_start();
require "db.php";
require_once "includes/csrf.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Stop fake requests from other websites
    csrf_verify();

    $full_name = trim($_POST["full_name"] ?? "");
    $student_id = trim($_POST["student_id"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if (
        $full_name === "" ||
        $student_id === "" ||
        $email === "" ||
        $phone === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {
        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
        $messageType = "error";

    } else {

        $check = $conn->prepare(
            "SELECT user_id FROM users
             WHERE student_id = ? OR email = ?"
        );

        if (!$check) {
            $message = "Database error. Please try again.";
            $messageType = "error";

        } else {

            $check->bind_param("ss", $student_id, $email);
            $check->execute();

            $result = $check->get_result();

            if ($result->num_rows > 0) {

                $message = "Student ID or Email already exists.";
                $messageType = "error";

            } else {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Role is always 'student' here. We never read a role from POST,
                // so nobody can register themselves as admin.
                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (name, student_id, email, phone, password, role)
                    VALUES (?, ?, ?, ?, ?, 'student')"
                );

                if (!$stmt) {
                    $message = "Database error. Check your users table.";
                    $messageType = "error";

                } else {

                    $stmt->bind_param(
                        "sssss",
                        $full_name,
                        $student_id,
                        $email,
                        $phone,
                        $hashed_password
                    );

                    if ($stmt->execute()) {
                        $message = "Registration successful! You can now login.";
                        $messageType = "success";
                    } else {
                        $message = "Registration failed. Please try again.";
                        $messageType = "error";
                    }

                    $stmt->close();
                }
            }

            $check->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration | CampusFind</title>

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

                <h2>Sign Up</h2>
                <p>Join your campus lost &amp; found and help items find their way home.</p>

                <ul class="au-glass-points">
                    <li><i class="fa-solid fa-circle-check"></i> Search every lost &amp; found report</li>
                    <li><i class="fa-solid fa-circle-check"></i> Claims verified by the campus admin</li>
                </ul>

            </div>

        </section>

        <!-- ===================== RIGHT: white panel ===================== -->
        <main class="au-panel">

            <div class="au-panel-head">
                <span class="au-eyebrow">Student registration</span>
                <h1>Let's get started</h1>
                <p>Create your free CampusFind student account.</p>
            </div>

            <?php if ($message !== ""): ?>

                <div class="au-alert au-alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" role="alert">
                    <i class="fa-solid <?= $messageType === "success" ? "fa-circle-check" : "fa-circle-exclamation" ?>"></i>
                    <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if ($messageType === "success"): ?>
                        <a href="login.php" class="au-alert-link">Login now <i class="fa-solid fa-arrow-right"></i></a>
                    <?php endif; ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="register.php" class="au-form au-form-grid">

                <!-- CSRF token: proves this form came from our own site -->
                <?= csrf_field() ?>

                <div class="au-field au-span-2">
                    <i class="fa-regular fa-user au-field-icon"></i>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder=" "
                        autocomplete="name"
                        value="<?= htmlspecialchars($_POST["full_name"] ?? "", ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                    <label for="full_name">Full name</label>
                </div>

                <div class="au-field">
                    <i class="fa-regular fa-id-card au-field-icon"></i>
                    <input
                        type="text"
                        id="student_id"
                        name="student_id"
                        placeholder=" "
                        value="<?= htmlspecialchars($_POST["student_id"] ?? "", ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                    <label for="student_id">Student ID</label>
                </div>

                <div class="au-field">
                    <i class="fa-solid fa-phone au-field-icon"></i>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder=" "
                        autocomplete="tel"
                        value="<?= htmlspecialchars($_POST["phone"] ?? "", ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                    <label for="phone">Phone</label>
                </div>

                <div class="au-field au-span-2">
                    <i class="fa-regular fa-envelope au-field-icon"></i>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder=" "
                        autocomplete="email"
                        value="<?= htmlspecialchars($_POST["email"] ?? "", ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                    <label for="email">Email address</label>
                </div>

                <div class="au-field au-field-pass au-span-2">
                    <i class="fa-solid fa-lock au-field-icon"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder=" "
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <label for="password">Password</label>
                    <button type="button" class="au-eye" data-target="password" aria-label="Show password">
                        <i class="fa-regular fa-eye au-eye-show"></i>
                        <i class="fa-regular fa-eye-slash au-eye-hide"></i>
                    </button>
                </div>

                <div class="au-field au-field-pass au-span-2">
                    <i class="fa-solid fa-lock au-field-icon"></i>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder=" "
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                    <label for="confirm_password">Confirm password</label>
                    <button type="button" class="au-eye" data-target="confirm_password" aria-label="Show password">
                        <i class="fa-regular fa-eye au-eye-show"></i>
                        <i class="fa-regular fa-eye-slash au-eye-hide"></i>
                    </button>
                </div>

                <p class="au-hint au-span-2">
                    Password must be at least 8 characters. Use your real student details.
                </p>

                <button type="submit" class="au-submit au-span-2">
                    Create account <i class="fa-solid fa-arrow-right"></i>
                </button>

            </form>

            <p class="au-switch">
                Already have an account?
                <a href="login.php">Login now</a>
                <span class="au-switch-sep">&middot;</span>
                <a href="register_selection.php" class="au-switch-muted">Registration options</a>
            </p>

        </main>

    </div>

</div>

<!-- Show / hide password: switches the input type between "password" and "text" -->
<script>
document.querySelectorAll(".au-eye").forEach(function (button) {
    button.addEventListener("click", function () {
        var input = document.getElementById(button.dataset.target);
        var show = input.type === "password";

        input.type = show ? "text" : "password";
        button.classList.toggle("is-on", show);
        button.setAttribute("aria-label", show ? "Hide password" : "Show password");
    });
});
</script>

</body>
</html>