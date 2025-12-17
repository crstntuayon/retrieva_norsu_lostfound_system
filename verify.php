<?php
require 'config.php';
$token = $_GET['token'] ?? '';

$stmt = $conn->prepare("UPDATE users SET verified=1, verification_token=NULL WHERE verification_token=?");
$stmt->bind_param("s",$token);
$stmt->execute();

if($stmt->affected_rows>0){
    echo "Email verified! You can now log in.";
} else {
    echo "Invalid token or already verified.";
}
?>
