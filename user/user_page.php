<?php
session_start();
if (!isset($_SESSION['email'])) {
  header("Location: ../index.php");
  exit();
}

// Now safely set $userEmail
$userEmail = $_SESSION['email'];


include '../config/db.php'; 
// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $userEmail);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$badgeQuery = $conn->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE user_email = ? AND status = 'unread'");
$badgeQuery->bind_param("s", $userEmail);
$badgeQuery->execute();
$badgeResult = $badgeQuery->get_result()->fetch_assoc();
$unreadCount = $badgeResult['unread_count'];


$userEmail = $_SESSION['email']; // or however you store current user email

// Count unread messages
$stmt = $conn->prepare("
    SELECT COUNT(*) as unreadCount 
    FROM messages m
    JOIN lost_items l ON m.item_id = l.id
    WHERE l.user_email = ? AND m.is_read = 0
");
$stmt->bind_param("s", $userEmail);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$unreadCountMessages = $row['unreadCount'] ?? 0;


?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>User Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <style>
    /* ===== Base Styles ===== */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body {
      display: flex;
      min-height: 100vh;
      background: linear-gradient(135deg, #ecf0f3, #f9fafc);
      color: #333;
      overflow: hidden;
    }

    /* ===== Sidebar ===== */
    .sidebar {
      width: 260px;
      height: 100vh;
      background: linear-gradient(135deg, #ecf0f3, #f9fafc);
      backdrop-filter: blur(12px);
      box-shadow: 2px 0 12px rgba(0, 0, 0, 0.15);
      color: #fff;
      position: fixed;
      top: 0;
      left: 0;
      padding-top: 25px;
      display: flex;
      flex-direction: column;
      align-items: center;
      transition: all 0.4s ease;
      z-index: 200;
    }

    .sidebar.collapsed {
      width: 80px;
    }

    .sidebar h2 {
      font-size: 1.5rem;
      margin-bottom: 35px;
      text-align: center;
      transition: all 0.3s ease;
      white-space: nowrap;
      color: #000;
      font-family: 'Franklin Gothic Medium', 'Arial Narrow', Arial, sans-serif;
    }

    .sidebar.collapsed h2 {
      opacity: 0;
      transform: translateX(-20px);
    }
    .sidebar .current-user {
      text-align: center;
      margin-bottom: 30px;
      padding: 0 15px;
    }
    .sidebar .current-user p {
      font-size: 1rem;
      margin-bottom: 5px;
      color: #000;
    }
    .sidebar .current-user small {
      font-size: 0.85rem;
      color: #000;
    }
    .sidebar.collapsed .current-user {
      height: 0;
      overflow: hidden;
      margin: 0;
      padding: 0;
    }

    .sidebar a {
      width: 90%;
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 18px;
      color: #000;
      text-decoration: none;
      font-size: 15px;
      border-radius: 8px;
      margin: 5px 0;
      transition: all 0.3s ease;
    }

    .sidebar a:hover {
      background: rgba(255, 255, 255, 0.1);
      transform: translateX(4px);
    }

    .sidebar a.active-link {
      background: linear-gradient(135deg, #16a085, #1abc9c);
      box-shadow: 0 2px 10px rgba(26, 188, 156, 0.5);
      color: #fff;
      font-family: 'Franklin Gothic Medium', 'Arial Narrow', Arial, sans-serif;
    }

    .sidebar a i {
      font-size: 18px;
      width: 25px;
      text-align: center;
      transition: all 0.3s ease;
    }

    .sidebar.collapsed a span {
      display: none;
    }

    /* ===== Toggle Button ===== */
    .toggle-btn {
      position: absolute;
      top: 20px;
      right: -15px;
      background: #1abc9c;
      color: #fff;
      width: 30px;
      height: 30px;
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
      border: 2px solid #fff;
      z-index: 300;
    }

    .toggle-btn:hover {
      background: #16a085;
      transform: rotate(90deg);
    }

    /* ===== Main Content ===== */
    .main-content {
      margin-left: 260px;
      flex: 1;
      padding: 25px;
      transition: all 0.4s ease;
    }

    .sidebar.collapsed ~ .main-content {
      margin-left: 90px;
    }

    iframe {
      width: 100%;
      height: 90vh;
      border: none;
      border-radius: 16px;
      background: #fff;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
      transition: all 0.3s ease;
    }

    /* ===== Responsive ===== */
    @media (max-width: 768px) {
      .sidebar {
        position: fixed;
        transform: translateX(-100%);
      }
      .sidebar.active {
        transform: translateX(0);
      }
      .toggle-btn {
        right: 10px;
        top: 10px;
      }
      .main-content {
        margin-left: 0;
        padding-top: 60px;
      }
    }
  </style>
</head>

<body>
  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="toggle-btn" onclick="toggleSidebar()">
      <i class="fa-solid fa-bars"></i>
    </div>
    <h2><i class="fa-solid fa-user"></i> User Panel</h2>

    <div class="current-user">
    <p>Welcome, <strong><?= htmlspecialchars($user['name'] ?? 'User'); ?></strong></p>
    <small><?= htmlspecialchars($user['email'] ?? $userEmail); ?></small>
  </div>

    <a href="#" data-page="user_dashboard.php" class="active-link">
      <i class="fa-solid fa-gauge"></i> <span>Dashboard</span>
    </a>
    <a href="#" data-page="lost_items/lost_items.php">
      <i class="fa-solid fa-magnifying-glass"></i> <span>My Lost Items</span>
    </a>
    <a href="#" data-page="found_items/found_items.php">
      <i class="fa-solid fa-box"></i> <span>My Found Items</span>
    </a>
    <a href="#" data-page="my_profile.php">
      <i class="fa-solid fa-id-card"></i> <span>My Profile</span>
    </a>

    <a href="#" data-page="messages.php">
  <i class="fa-solid fa-envelope"></i> <span>Messages</span>
  <?php if ($unreadCountMessages > 0): ?>
    <span style="background:red; color:white; border-radius:50%; padding:2px 7px; font-size:12px; margin-left:auto;">
      <?= $unreadCountMessages ?>
    </span>
  <?php endif; ?>
</a>

    <!--<a href="#" data-page="notifications.php">

  <i class="fa-solid fa-bell"></i> 
  <span>Notifications</span>
  <?php if ($unreadCount > 0): ?>
    <span style="background:red; color:white; border-radius:50%; padding:2px 7px; font-size:12px; margin-left:auto;">
      <?= $unreadCount ?>
    </span>
  <?php endif; ?>
</a> -->


    <a href="../logout.php">
      <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
    </a>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <iframe id="dashboardFrame" src="user_dashboard.php"></iframe>
  </div>
  

  <script>
    // Sidebar collapse toggle
    function toggleSidebar() {
      const sidebar = document.getElementById("sidebar");
      sidebar.classList.toggle("collapsed");
    }

    // Load iframe pages
    const links = document.querySelectorAll(".sidebar a[data-page]");
    const frame = document.getElementById("dashboardFrame");

    links.forEach((link) => {
      link.addEventListener("click", (e) => {
        e.preventDefault();
        links.forEach((a) => a.classList.remove("active-link"));
        link.classList.add("active-link");
        frame.src = link.getAttribute("data-page");
      });
    });
  </script>
</body>
</html>
