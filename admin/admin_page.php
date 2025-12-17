<?php
session_start();
if (!isset($_SESSION['email'])) {
  header("Location: ../index.php");
  exit();
}

$adminEmail = $_SESSION['email'];

include '../config/db.php'; 
// Fetch admin details
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $adminEmail);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    * {
      margin: 0; padding: 0;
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

    /* Sidebar */
    .sidebar {
      width: 260px;
      height: 100vh;
      background: linear-gradient(135deg, #ecf0f3, #f9fafc);
      backdrop-filter: blur(12px);
      box-shadow: 2px 0 12px rgba(0,0,0,0.15);
      color: #fff;
      position: fixed;
      top: 0; left: 0;
      padding-top: 25px;
      display: flex;
      flex-direction: column;
      align-items: center;
      transition: all 0.4s ease;
      z-index: 200;
    }
    .sidebar.collapsed { width: 80px; }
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
      opacity: 0; transform: translateX(-20px);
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
      color: #bdc3c7;
      color: #000;
    }
    .sidebar.collapsed .current-user {
      height: 0; overflow: hidden; margin: 0; padding: 0;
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
      background: rgba(255,255,255,0.1);
      transform: translateX(4px);
    }
    .sidebar a.active-link {
      background: linear-gradient(135deg, #2980b9, #3498db);
      box-shadow: 0 2px 10px rgba(52,152,219,0.4);
      color: #fff;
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

    /* Toggle Button */
    .toggle-btn {
      position: absolute;
      top: 20px;
      right: -15px;
      background: #3498db;
      color: #fff;
      width: 30px;
      height: 30px;
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 3px 10px rgba(0,0,0,0.3);
      border: 2px solid #fff;
      z-index: 300;
    }
    .toggle-btn:hover {
      background: #2980b9;
      transform: rotate(90deg);
    }

    /* Main Content */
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
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .sidebar { transform: translateX(-100%); position: fixed; }
      .sidebar.active { transform: translateX(0); }
      .toggle-btn { right: 10px; top: 10px; }
      .main-content { margin-left: 0; padding-top: 60px; }
    }
  </style>
</head>
<body>
 <div class="sidebar" id="sidebar">
  <div class="toggle-btn" onclick="toggleSidebar()">
    <i class="fa-solid fa-bars"></i>
  </div>

  <h2><i class="fa-solid fa-shield-halved"></i> Admin Panel</h2>

  <div class="current-user">
    <p>Welcome, <strong><?= htmlspecialchars($admin['name'] ?? 'Admin'); ?></strong></p>
    <small><?= htmlspecialchars($admin['email'] ?? $adminEmail); ?></small>
  </div>

  <a href="#" data-page="dashboard.php" class="active-link">
    <i class="fa-solid fa-gauge"></i> <span>Dashboard</span>
  </a>

  <a href="#" data-page="lost_reports/lost_reports.php">
    <i class="fa-solid fa-magnifying-glass"></i> <span>Lost Reports</span>
  </a>

  <a href="#" data-page="found_reports/found_reports.php">
    <i class="fa-solid fa-box"></i> <span>Found Reports</span>
  </a>

  <!-- Pending Requests -->
  <a href="#" data-page="pending_requests.php">
    <i class="fa-solid fa-hourglass-half"></i> <span>Pending Requests</span>
  </a>

  <!-- ✅ NEW: Pending Claims -->
  <a href="#" data-page="claims.php">
    <i class="fa-solid fa-clipboard-list"></i> <span>Pending Claims</span>
  </a>

  <a href="#" data-page="manage_users/manage_users.php">
    <i class="fa-solid fa-users"></i> <span>Manage Users</span>
  </a>

  <a href="../logout.php">
    <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
  </a>
</div>

<div class="main-content">
  <iframe id="adminFrame" src="dashboard.php"></iframe>
</div>

  <script>
    function toggleSidebar() {
      document.getElementById("sidebar").classList.toggle("collapsed");
    }

    const links = document.querySelectorAll(".sidebar a[data-page]");
    const frame = document.getElementById("adminFrame");

    links.forEach(link => {
      link.addEventListener("click", e => {
        e.preventDefault();
        links.forEach(a => a.classList.remove("active-link"));
        link.classList.add("active-link");
        frame.src = link.getAttribute("data-page");
      });
    });
  </script>
</body>
</html>
