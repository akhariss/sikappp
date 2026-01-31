<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'sikd1879_sikap');
define('DB_USER', 'root');
define('DB_PASS', '');

function getDBConnection() {
    // Always create a new connection instead of reusing static one to avoid closed connection issues
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

// Function to redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Function to sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
