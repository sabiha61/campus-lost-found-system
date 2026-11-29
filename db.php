<?php
require_once __DIR__ . "/includes/env.php";

$host = env("DB_HOST", "localhost");
$username = env("DB_USER", "root");
$password = env("DB_PASS", "");
$database = env("DB_NAME", "campus_lost_found");

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");