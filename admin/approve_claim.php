<?php
session_start();
if(!isset($_SESSION['email'])){
    header("Location: ../login.php");
    exit();
}
include '../config/db.php';

if($_SERVER['REQUEST_METHOD']=='POST'){
    $claimId = intval($_POST['claim_id']);
    $action = $_POST['action']=='Approved'?'Approved':'Rejected';

    $stmt = $conn->prepare("UPDATE item_claims SET status=? WHERE id=?");
    $stmt->bind_param("si", $action, $claimId);
    $stmt->execute();

    header("Location: claims.php");
}
?>
