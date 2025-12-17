<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../../index.php");
    exit();
}
include '../../config/db.php';

$email = $_SESSION['email'];

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Ensure item belongs to logged-in user
    $check = $conn->prepare("SELECT * FROM lost_items WHERE id = ? AND user_email = ?");
    $check->bind_param("is", $id, $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM lost_items WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Item deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete item.";
        }
    } else {
        $_SESSION['error'] = "Unauthorized or item not found.";
    }
}

$_SESSION['success'] = "Item deleted successfully!";
header("Location: lost_items.php");
exit();
?>
