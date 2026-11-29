<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";

// Already logged in? Admin goes to the dashboard, student goes to the home page.
if (isset($_SESSION["user_id"])) {
    $goTo = ($_SESSION["role"] ?? "") === "admin"
        ? "admin/admin_dashboard.php"
        : "index.php";
    header("Location: " . $goTo);
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Stop fake requests from other websites
    csrf_verify();

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $message = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, name, email, password, role
             FROM users
             WHERE email = ?"
        );

        if ($stmt) {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user["password"])) {

                // New session ID after login (stops session fixation attacks)
                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["name"] = $user["name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                // Redirect according to user role:
                // admin -> admin dashboard, student -> home page
                if ($user["role"] === "admin") {
                    header("Location: admin/admin_dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;

            } else {

                // Same message for wrong email and wrong password,
                // so nobody can find out which emails are registered.
                $message = "Invalid email or password.";
            }

        } else {

            $message = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | CampusFind</title>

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

                <h2>Welcome back</h2>
                <p>Good to see you again. Login to follow your reports and claims.</p>

                <ul class="au-glass-points">
                    <li><i class="fa-solid fa-circle-check"></i> Search every lost &amp; found report</li>
                    <li><i class="fa-solid fa-circle-check"></i> Claims verified by the campus admin</li>
                </ul>

            </div>

        </section>

        <!-- ===================== RIGHT: white panel ===================== -->
        <main class="au-panel">

            <div class="au-panel-head">
                <span class="au-eyebrow">Student &amp; admin login</span>
                <h1>Login to CampusFind</h1>
                <p>Enter your email and password to continue.</p>
            </div>

            <?php if (!empty($message)): ?>

                <div class="au-alert au-alert-error" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                </div>

            <?php endif; ?>

            <form method="POST" action="login.php" class="au-form">

                <!-- CSRF token: proves this form came from our own site -->
                <?= csrf_field() ?>

                <!-- Outlined field: the label sits on the border when focused or filled.
                     placeholder=" " lets CSS know when the field is empty. -->
                <div class="au-field">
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

                <div class="au-field au-field-pass">
                    <i class="fa-solid fa-lock au-field-icon"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder=" "
                        autocomplete="current-password"
                        required
                    >
                    <label for="password">Password</label>
                    <button type="button" class="au-eye" data-target="password" aria-label="Show password">
                        <i class="fa-regular fa-eye au-eye-show"></i>
                        <i class="fa-regular fa-eye-slash au-eye-hide"></i>
                    </button>
                </div>

                <button type="submit" class="au-submit">
                    Login <i class="fa-solid fa-arrow-right"></i>
                </button>

            </form>

            <p class="au-switch">
                Don't have an account?
                <a href="register_selection.php">Create one now</a>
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