<?php
session_start();
if(!isset($_SESSION['email'])){
    echo json_encode(['success'=>false,'message'=>'Please login first.']);
    exit();
}

include '../config/db.php';

$userEmail = $_SESSION['email'];
$itemId = intval($_POST['item_id']);
$itemType = $_POST['item_type'];

// Check if claim already exists
$stmt = $conn->prepare("SELECT * FROM item_claims WHERE item_id=? AND item_type=? AND user_email=?");
$stmt->bind_param("iss", $itemId, $itemType, $userEmail);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0){
    echo json_encode(['success'=>false,'message'=>'You have already claimed this item.']);
    exit();
}

// Insert claim request
$stmt = $conn->prepare("INSERT INTO item_claims (item_id, item_type, user_email) VALUES (?,?,?)");
$stmt->bind_param("iss", $itemId, $itemType, $userEmail);
if($stmt->execute()){
    echo json_encode(['success'=>true,'message'=>'Claim request sent to admin.']);
} else {
    echo json_encode(['success'=>false,'message'=>'Failed to submit claim.']);
}
?>
