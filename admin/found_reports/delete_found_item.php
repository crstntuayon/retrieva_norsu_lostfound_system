<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit();
}

include '../../config/db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $stmt = $conn->prepare("DELETE FROM found_items WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        echo "<script>alert('Found item deleted successfully!'); window.location.href='found_reports.php';</script>";
    } else {
        echo "<script>alert('Error deleting item.'); window.location.href='found_reports.php';</script>";
    }

    $stmt->close();
}
$conn->close();
?>
