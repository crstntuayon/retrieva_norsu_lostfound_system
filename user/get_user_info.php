<?php
header('Content-Type: application/json');
include '../config/db.php'; // adjust path if needed

if (!isset($_GET['email'])) {
    echo json_encode(['success' => false, 'message' => 'No email provided']);
    exit;
}

$email = $_GET['email'];

// Fetch user info from your users table
$stmt = $conn->prepare("SELECT name, email, department, avatar FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0){
    $user = $result->fetch_assoc();
    echo json_encode(['success' => true, 'user' => $user]);
} else {
    echo json_encode(['success' => false, 'message' => 'User not found']);
}
