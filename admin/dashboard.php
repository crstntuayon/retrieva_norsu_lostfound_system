<?php
session_start();
if (!isset($_SESSION['email'])) {
  header("Location: ../index.php");
  exit();
}

include '../config/db.php';

// Basic Stats
$totalUsers = $conn->query("SELECT COUNT(*) AS count FROM users")->fetch_assoc()['count'];
$totalLost = $conn->query("SELECT COUNT(*) AS count FROM lost_items")->fetch_assoc()['count'];
$totalFound = $conn->query("SELECT COUNT(*) AS count FROM found_items")->fetch_assoc()['count'];

// Check if 'claims' table exists to avoid fatal error
$tableCheck = $conn->query("SHOW TABLES LIKE 'claims'");
if ($tableCheck->num_rows > 0) {
  $totalClaims = $conn->query("SELECT COUNT(*) AS count FROM claims")->fetch_assoc()['count'];
} else {
  $totalClaims = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard Overview</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary: #3498db;
      --secondary: #2ecc71;
      --accent: #f39c12;
      --danger: #e74c3c;
      --bg: #f0f2f5;
      --text-dark: #2c3e50;
      --text-light: #7f8c8d;
      --card-bg: rgba(255, 255, 255, 0.75);
      --shadow: 0 4px 15px rgba(0,0,0,0.08);
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #e3f2fd, #f5f7fa);
      margin: 0;
      padding: 30px;
      color: var(--text-dark);
      transition: background 0.3s, color 0.3s;
    }

    h1 {
      font-size: 2rem;
      margin-bottom: 25px;
      display: flex;
      align-items: center;
      gap: 10px;
      justify-content: space-between;
    }

    h1 i {
      color: var(--primary);
    }

    /* Dark mode styles */
    body.dark-mode {
      --bg: #121212;
      --card-bg: rgba(30, 30, 30, 0.85);
      --text-dark: #ecf0f1;
      --text-light: #bdc3c7;
      background: linear-gradient(135deg, #0d1117, #1b1f23);
    }

    .dark-mode table tr:nth-child(even) {
      background: #1f1f1f;
    }
    .dark-mode table tr:hover {
      background: #2c2c2c;
    }
    .dark-mode th {
      background: var(--primary);
    }

    .dashboard-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 25px;
      margin-bottom: 40px;
    }

    .card {
      background: var(--card-bg);
      backdrop-filter: blur(12px);
      border-radius: 20px;
      box-shadow: var(--shadow);
      padding: 25px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: all 0.3s ease;
      border: 1px solid rgba(255,255,255,0.3);
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }

    .card .info h2 {
      font-size: 2.4rem;
      margin: 0;
      font-weight: 600;
      color: var(--text-dark);
    }

    .card .info p {
      margin: 5px 0 0;
      color: var(--text-light);
      font-size: 0.95rem;
    }

    .icon {
      font-size: 2.5rem;
      color: #fff;
      padding: 18px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .blue { background: var(--primary); }
    .green { background: var(--secondary); }
    .orange { background: var(--accent); }
    .red { background: var(--danger); }

    .recent-activity {
      background: var(--card-bg);
      backdrop-filter: blur(10px);
      padding: 25px;
      border-radius: 20px;
      box-shadow: var(--shadow);
      border: 1px solid rgba(255,255,255,0.3);
    }

    .recent-activity h3 {
      font-size: 1.4rem;
      margin-bottom: 20px;
      color: var(--text-dark);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      border-radius: 12px;
      overflow: hidden;
    }

    th, td {
      padding: 14px;
      text-align: left;
      font-size: 0.95rem;
    }

    th {
      background: var(--primary);
      color: #fff;
      font-weight: 500;
    }

    tr:nth-child(even) {
      background: #f9f9f9;
    }

    tr:hover {
      background: #ecf5ff;
    }

    td {
      color: var(--text-dark);
    }

    @media (max-width: 600px) {
      .card {
        flex-direction: column;
        align-items: flex-start;
      }
      .icon {
        margin-top: 15px;
        
      }
    }

   /* Dark mode toggle button */
.dark-mode-toggle {
  background: var(--primary);
  color: white;
  border: none;
  padding: 10px 15px;
  border-radius: 10px;
  font-size: 0.9rem;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 8px;
  transition: background 0.3s;
}

.dark-mode-toggle:hover {
  background: #2980b9;
}

/* Ensure moon/sun icon stays white */
.dark-mode-toggle i {
  color: #fff !important;
}



.activity-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.activity-card {
  background: var(--card-bg);
  backdrop-filter: blur(10px);
  border-radius: 15px;
  padding: 15px 20px;
  box-shadow: var(--shadow);
  transition: all 0.3s ease;
  border-left-width: 4px;
  border-left-style: solid;
}

.activity-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 6px 18px rgba(0,0,0,0.1);
}

.activity-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 10px;
  font-weight: 600;
  color: var(--text-dark);
}

.activity-body p {
  margin: 4px 0;
  color: var(--text-light);
  font-size: 0.95rem;
}

.recent-activity {
  margin-top: 40px;
  background: var(--card-bg);
  border-radius: 16px;
  padding: 25px;
  box-shadow: var(--shadow);
  backdrop-filter: blur(10px);
}

.recent-activity h3 {
  font-size: 1.4rem;
  color: var(--text-dark);
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 20px;
}

.table-container {
  overflow-x: auto;
  
}

.activity-table {
  width: 100%;
  border-collapse: collapse;
  border-radius: 12px;
  overflow: hidden;
  
}

.activity-table th, .activity-table td {
  text-align: left;
  padding: 12px 15px;
  border-bottom: 1px solid rgba(0,0,0,0.05);
  
}

.activity-table th {
  background: #3498db;
  color: #fff;
  font-weight: 600;
  text-transform: uppercase;
  font-size: 0.9rem;
}

.activity-table tr:hover {
  background: rgba(52, 152, 219, 0.07);
  transition: background 0.3s;
}

.item-thumb {
  width: 50px;
  height: 50px;
  border-radius: 8px;
  object-fit: cover;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}

.type-tag {
  padding: 5px 10px;
  border-radius: 8px;
  font-size: 0.85rem;
  font-weight: 500;
  text-transform: capitalize;
  color: #fff;
}
.type-tag.lost { background: #e67e22; }
.type-tag.found { background: #27ae60; }

.status-badge {
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #fff;
}



  </style>
</head>
<body>
  <h1>
    <span><i class="fa-solid fa-gauge"></i> Admin Dashboard</span>
    <button class="dark-mode-toggle" id="darkModeBtn">
      <i class="fa-solid fa-moon"></i> Dark Mode
    </button>
  </h1>

  <div class="dashboard-container">
    <div class="card">
      <div class="info">
        <h2><?= $totalUsers; ?></h2>
        <p>Total Users</p>
      </div>
      <div class="icon blue"><i class="fa-solid fa-users"></i></div>
    </div>

    <div class="card">
      <div class="info">
        <h2><?= $totalLost; ?></h2>
        <p>Lost Items</p>
      </div>
      <div class="icon orange"><i class="fa-solid fa-magnifying-glass"></i></div>
    </div>

    <div class="card">
      <div class="info">
        <h2><?= $totalFound; ?></h2>
        <p>Found Items</p>
      </div>
      <div class="icon green"><i class="fa-solid fa-box"></i></div>
    </div>

    <div class="card">
      <div class="info">
        <h2><?= $totalClaims; ?></h2>
        <p>Pending Claims</p>
      </div>
      <div class="icon red"><i class="fa-solid fa-file-circle-question"></i></div>
    </div>
  </div>

 <div class="recent-activity">
  <h3><i class="fa-solid fa-clock-rotate-left"></i> Recent Activity</h3>

  <?php
  $recent = $conn->query("
    SELECT 'Lost' AS type, item_name, date_reported AS date, user_email, status, image
    FROM lost_items
    UNION
    SELECT 'Found' AS type, item_name, date_reported AS date, user_email, status, image
    FROM found_items
    ORDER BY date DESC
    LIMIT 6
  ");

  if ($recent && $recent->num_rows > 0): ?>
    <div class="table-container">
      <table class="activity-table">
        <thead>
          <tr>
            <th>Image</th>
            <th>Type</th>
            <th>Item Name</th>
            <th>User</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $recent->fetch_assoc()): ?>
            <?php
              $statusColor = match(strtolower($row['status'])) {
                'approved' => '#27ae60',
                'pending' => '#f39c12',
                'rejected' => '#e74c3c',
                default => '#7f8c8d'
              };
              $imgSrc = !empty($row['image'])
                ? '../uploads/'.$row['type'].'_items/'.$row['image']
                : 'https://via.placeholder.com/60x60?text=No+Img';
            ?>
            <tr>
              <td><img src="<?= htmlspecialchars($imgSrc) ?>" alt="Item Image" class="item-thumb"></td>
              <td><span class="type-tag <?= strtolower($row['type']); ?>"><?= htmlspecialchars($row['type']); ?></span></td>
              <td><?= htmlspecialchars($row['item_name']); ?></td>
              <td><?= htmlspecialchars($row['user_email']); ?></td>
              <td><span class="status-badge" style="background: <?= $statusColor ?>;"><?= htmlspecialchars($row['status']); ?></span></td>
              <td><?= htmlspecialchars($row['date']); ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p style="text-align:center; color:var(--text-light); margin-top:15px;">No recent activity found.</p>
  <?php endif; ?>
</div>


  <script>
    const darkModeBtn = document.getElementById("darkModeBtn");
    const body = document.body;

    // Load saved theme
    if (localStorage.getItem("theme") === "dark") {
      body.classList.add("dark-mode");
      darkModeBtn.innerHTML = '<i class="fa-solid fa-sun"></i> Light Mode';
    }

    darkModeBtn.addEventListener("click", () => {
      body.classList.toggle("dark-mode");
      const isDark = body.classList.contains("dark-mode");
      localStorage.setItem("theme", isDark ? "dark" : "light");
      darkModeBtn.innerHTML = isDark
        ? '<i class="fa-solid fa-sun"></i> Light Mode'
        : '<i class="fa-solid fa-moon"></i> Dark Mode';
    });
  </script>
</body>
</html>
