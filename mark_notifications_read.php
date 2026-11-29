<?php
session_start();
require_once "db.php";
require_once "includes/csrf.php";
require_once "includes/notifications.php";

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "student"
) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: student_dashboard.php");
    exit;
}

csrf_verify();

$user_id = (int) $_SESSION["user_id"];

if (markAllAsRead($conn, $user_id)) {
    header("Location: student_dashboard.php?notification=read");
    exit;
} else {
    header("Location: student_dashboard.php?notification=error");
    exit;
}