<?php
$host = getenv("crossover.proxy.rlwy.net");
$user = getenv("root");
$password = getenv("xDgvXIUkfjPSvjLFvPqfuTNTvDnSFGfB");
$database = getenv("railway");
$port = (int) getenv(13253);
$conn = new mysqli($host, $user, $password, $database, $port);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>
