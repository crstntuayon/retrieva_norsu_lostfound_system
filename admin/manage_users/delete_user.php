<?php
session_start();

// Ensure admin is logged in
if (!isset($_SESSION['email'])) {
    header("Location: ../../index.php");
    exit();
}

// Correct path to db.php
include '../../config/db.php';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("User ID not provided.");
}

$userId = intval($_GET['id']); // Sanitize input

// Prepare delete statement
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $userId);

// Execute and check result
if ($stmt->execute()) {
    $stmt->close();
    // Redirect back to manage users page with success message
    header("Location: manage_users.php?status=deleted");
    exit();
} else {
    echo "Error deleting user: " . $stmt->error;
    $stmt->close();
}
?>
