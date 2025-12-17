<?php
session_start();
if (!isset($_SESSION['email'])) {
  header("Location: ../index.php");
  exit();
}

include '../config/db.php';

$userEmail = $_SESSION['email'];

$result = $conn->prepare("SELECT * FROM notifications WHERE user_email = ? ORDER BY created_at DESC");
$result->bind_param("s", $userEmail);
$result->execute();
$notifications = $result->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notifications</title>
<style>
  body {
    font-family: "Poppins", sans-serif;
    background: #f5f7fa;
    padding: 20px;
  }
  .notification {
    background: #fff;
    border-radius: 10px;
    padding: 15px 20px;
    margin-bottom: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    transition: 0.3s;
  }
  .notification:hover {
    transform: scale(1.01);
  }
  .unread {
    border-left: 5px solid #1abc9c;
  }
  .read {
    border-left: 5px solid #bdc3c7;
    opacity: 0.7;
  }
  .time {
    color: #888;
    font-size: 0.85rem;
  }
</style>
</head>
<body>
  <h2>Your Notifications</h2>

  <?php if ($notifications->num_rows > 0): ?>
    <?php while ($n = $notifications->fetch_assoc()): ?>
      <div class="notification <?= $n['status'] ?>">
        <p><?= htmlspecialchars($n['message']) ?></p>
        <small class="time"><?= date("M d, Y h:i A", strtotime($n['created_at'])) ?></small>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p>No notifications yet.</p>
  <?php endif; ?>
</body>
</html>
