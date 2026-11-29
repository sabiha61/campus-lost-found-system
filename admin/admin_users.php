<?php
session_start();
require_once "../db.php";
require_once "../includes/csrf.php";

// Only admin can access
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

function h($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

$message = "";
$messageType = "";

// Update or delete student
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Stop fake requests from other websites
    csrf_verify();

    $action = $_POST["action"] ?? "";
    $user_id = filter_var(
        $_POST["user_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        !$user_id ||
        $user_id < 1
    ) {
        $message = "Invalid request.";
        $messageType = "error";

    } elseif ($action === "update") {

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");

        if (
            $name === "" ||
            strlen($name) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100 ||
            $phone === "" ||
            strlen($phone) > 20
        ) {
            $message = "Please enter valid student information.";
            $messageType = "error";

        } else {

            // Check duplicate email
            $check = $conn->prepare(
                "SELECT user_id FROM users
                 WHERE email = ? AND user_id != ?
                 LIMIT 1"
            );

            $check->bind_param("si", $email, $user_id);
            $check->execute();

            $duplicate = $check->get_result()->num_rows > 0;
            $check->close();

            if ($duplicate) {
                $message = "Email already exists.";
                $messageType = "error";

            } else {

                $stmt = $conn->prepare(
                    "UPDATE users
                     SET name = ?, email = ?, phone = ?
                     WHERE user_id = ? AND role = 'student'"
                );

                $stmt->bind_param(
                    "sssi",
                    $name,
                    $email,
                    $phone,
                    $user_id
                );

                try {
                    $stmt->execute();

                    $message = "Student information updated successfully.";
                    $messageType = "success";

                } catch (mysqli_sql_exception $e) {
                    $message = "Could not update student information.";
                    $messageType = "error";
                }

                $stmt->close();
            }
        }

    } elseif ($action === "delete") {

        // Check whether student exists
        $stmt = $conn->prepare(
            "SELECT user_id FROM users
             WHERE user_id = ? AND role = 'student'"
        );

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $exists = $stmt->get_result()->num_rows === 1;
        $stmt->close();

        if (!$exists) {
            $message = "Student not found.";
            $messageType = "error";

        } else {

            // Prevent deletion if important history exists
            $check = $conn->prepare(
                "SELECT
                    (
                        SELECT COUNT(*) FROM items
                        WHERE user_id = ?
                    ) +
                    (
                        SELECT COUNT(*) FROM claims
                        WHERE user_id = ?
                    ) +
                    (
                        SELECT COUNT(*) FROM claim_verifications
                        WHERE verified_by = ?
                    ) +
                    (
                        SELECT COUNT(*) FROM return_records
                        WHERE returned_to_user_id = ?
                        OR returned_by_user_id = ?
                    ) AS total"
            );

            $check->bind_param(
                "iiiii",
                $user_id,
                $user_id,
                $user_id,
                $user_id,
                $user_id
            );

            $check->execute();

            $history = (int) $check
                ->get_result()
                ->fetch_assoc()["total"];

            $check->close();

            if ($history > 0) {
                $message = "Cannot delete this student because item, claim or return history exists.";
                $messageType = "error";

            } else {

                try {
                    $stmt = $conn->prepare(
                        "DELETE FROM users
                         WHERE user_id = ?
                         AND role = 'student'"
                    );

                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();

                    $deleted = $stmt->affected_rows;
                    $stmt->close();

                    if ($deleted > 0) {
                        $message = "Student deleted successfully.";
                        $messageType = "success";
                    } else {
                        $message = "Student not found.";
                        $messageType = "error";
                    }

                } catch (mysqli_sql_exception $e) {
                    $message = "Unable to delete student with linked records.";
                    $messageType = "error";
                }
            }
        }
    } else {
        $message = "Unknown action.";
        $messageType = "error";
    }
}

// Search all students
$search = trim($_GET["search"] ?? "");
$search = substr($search, 0, 100);
$pattern = "%" . $search . "%";

$stmt = $conn->prepare(
    "SELECT user_id, name, student_id, email, phone
     FROM users
     WHERE role = 'student'
     AND (
         name LIKE ?
         OR student_id LIKE ?
         OR email LIKE ?
     )
     ORDER BY user_id DESC"
);

$stmt->bind_param(
    "sss",
    $pattern,
    $pattern,
    $pattern
);

$stmt->execute();

$students = $stmt
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>User Management | CampusFind</title>

    <!-- Main Project CSS -->
    <link rel="stylesheet" href="../style.css">
</head>

<body class="admin-users-body">

<div class="users-page">

    <!-- Page Header -->
    <header class="users-header">

        <div>
            <p class="users-eyebrow">
                CAMPUSFIND ADMIN PANEL
            </p>

            <h1>User Management</h1>

            <p>
                View and manage registered students.
            </p>
        </div>

        <a href="admin_dashboard.php" class="users-back-btn">
            Back to Dashboard
        </a>

    </header>

    <?php if ($message !== ""): ?>

        <div class="users-notice <?= h($messageType) ?>">
            <?= h($message) ?>
        </div>

    <?php endif; ?>

    <!-- Search Section -->
    <section class="users-panel">

        <form method="GET" class="users-search-form">

            <label for="search">
                Search Students
            </label>

            <div class="users-search-row">

                <input
                    type="text"
                    id="search"
                    name="search"
                    placeholder="Search by Name, Student ID or Email"
                    value="<?= h($search) ?>"
                >

                <button type="submit">
                    Search
                </button>

                <a href="admin_users.php">
                    Clear
                </a>

            </div>

        </form>

        <!-- Student Count -->
        <div class="users-results-heading">

            <h2>Registered Students</h2>

            <span>
                <?= count($students) ?> Student(s)
            </span>

        </div>

        <?php if (empty($students)): ?>

            <div class="users-empty">
                No students found.
            </div>

        <?php else: ?>

            <div class="users-list">

                <?php foreach ($students as $student): ?>

                    <div class="users-student-card">

                        <div class="users-student-top">

                            <div>
                                <h3>
                                    <?= h($student["name"]) ?>
                                </h3>

                                <p>
                                    Student ID:
                                    <?= h($student["student_id"]) ?>
                                </p>
                            </div>

                            <span class="users-role-badge">
                                STUDENT
                            </span>

                        </div>

                        <!-- Edit Student Form -->
                        <form method="POST" class="users-student-form">

                            <!-- CSRF token: proves this form came from our own site -->
                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="user_id"
                                value="<?= (int) $student["user_id"] ?>"
                            >

                            <div class="users-fields">

                                <div class="users-field">
                                    <label>Full Name</label>

                                    <input
                                        type="text"
                                        name="name"
                                        maxlength="100"
                                        value="<?= h($student["name"]) ?>"
                                        required
                                    >
                                </div>

                                <div class="users-field">
                                    <label>Email Address</label>

                                    <input
                                        type="email"
                                        name="email"
                                        maxlength="100"
                                        value="<?= h($student["email"]) ?>"
                                        required
                                    >
                                </div>

                                <div class="users-field">
                                    <label>Phone Number</label>

                                    <input
                                        type="tel"
                                        name="phone"
                                        maxlength="20"
                                        value="<?= h($student["phone"]) ?>"
                                        required
                                    >
                                </div>

                            </div>

                            <div class="users-actions">

                                <button
                                    type="submit"
                                    name="action"
                                    value="update"
                                    class="users-save-btn"
                                >
                                    Save Changes
                                </button>

                                <button
                                    type="submit"
                                    name="action"
                                    value="delete"
                                    class="users-delete-btn"
                                    formnovalidate
                                    onclick="return confirm('Are you sure you want to delete this student?');"
                                >
                                    Delete Student
                                </button>

                            </div>

                        </form>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</div>

</body>
</html>
