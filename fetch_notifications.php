<?php
session_start();
if(!isset($_SESSION['email'])) exit();

include '../config/db.php';
$userEmail = $_SESSION['email'];

$notifications = $conn->query("
    SELECT * FROM notifications
    WHERE user_email='$userEmail'
    ORDER BY created_at DESC
    LIMIT 10
");

$results = [];
if($notifications && $notifications->num_rows > 0){
    while($n = $notifications->fetch_assoc()){
        $results[] = $n;
    }
}

echo json_encode($results);
