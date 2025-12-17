<?php
session_start();
if (!isset($_SESSION['email'])) {
  header("Location: ../index.php");
  exit();
}

include '../../config/db.php';

// Fetch all users
$result = $conn->query("SELECT id, name, email, role, date_created FROM users ORDER BY date_created DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body { 
        font-family: "Poppins", sans-serif; 
        background: #f5f6fa; 
        padding: 20px; 
    }
    h1 { 
        color: #2c3e50; 
        font-size: 1.6rem; 
        margin-bottom: 20px; 
    }
    table { 
        width: 100%; 
        border-collapse: collapse; 
        background: #fff; 
        border-radius: 12px; 
        overflow: hidden; 
        box-shadow: 0 4px 10px rgba(0,0,0,0.08); }
    th, td { padding: 12px 15px; border-bottom: 1px solid #ecf0f1; text-align: left; font-size: 0.95rem; }
    th { background: #2980b9; color: #fff; }
    tr:hover { background: #eaf4ff; }
    .actions a { text-decoration: none; color: #2980b9; margin-right: 10px; font-weight: 600; }
    .actions a:hover { text-decoration: underline; }
  </style>
</head>
<body>
    <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <input type="text" id="searchInput" placeholder="🔎 Search..." 
         style="padding: 10px 15px; width: 250px; border: 1px solid #ccc; border-radius: 8px;">

  <select id="filterColumn" style="padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
    <option value="0">Filter by Name</option>
    <option value="1">Description</option>
    <option value="2">Location</option>
  </select>
</div>

  <h1><i class="fa-solid fa-users"></i> Manage Users</h1>

  <table>
    <thead>
      <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Date Registered</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php
      if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
          echo "<tr>
                  <td>" . htmlspecialchars($row['name']) . "</td>
                  <td>" . htmlspecialchars($row['email']) . "</td>
                  <td>" . htmlspecialchars(ucfirst($row['role'])) . "</td>
                  <td>" . htmlspecialchars($row['date_created']) . "</td>
                  <td class='actions'>
                    <a href='delete_user.php?id=" . $row['id'] . "' onclick='return confirm(\"Delete this user?\")'>Delete</a>
                  </td>
                </tr>";
        }
      } else {
        echo "<tr><td colspan='5'>No users found.</td></tr>";
      }
      ?>
    </tbody>
  </table>
  <script>
document.getElementById("searchInput").addEventListener("keyup", function() {
  const searchValue = this.value.toLowerCase();
  const filterCol = parseInt(document.getElementById("filterColumn").value);
  const rows = document.querySelectorAll("tbody tr");

  rows.forEach(row => {
    const cell = row.getElementsByTagName("td")[filterCol];
    if (cell && cell.textContent.toLowerCase().includes(searchValue)) {
      row.style.display = "";
    } else {
      row.style.display = "none";
    }
  });
});
</script>

</body>
</html>
