<?php
session_start();
if (isset($_SESSION['success'])) {
    $successMessage = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (!isset($_SESSION['email'])) {
  header("Location: ../../index.php");
  exit();
}
include '../../config/db.php';
$email = $_SESSION['email'];

// Fetch all found items by current user
$stmt = $conn->prepare("SELECT * FROM found_items WHERE user_email = ? ORDER BY id DESC");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Found Items</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; transition: 0.3s ease; }

    body {
      font-family: 'Poppins', sans-serif;
     
      margin: 0;
      padding: 40px 20px;
    }

    .container {
      max-width: 1000px;
      margin: auto;
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
      padding: 30px;
      animation: fadeIn 0.4s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    h2 {
      text-align: center;
      color: #2d3436;
      font-weight: 600;
      margin-bottom: 25px;
    }

    .add-btn {
      display: inline-block;
      background: linear-gradient(135deg, #00b894, #00cec9);
      color: #fff;
      padding: 10px 18px;
      text-decoration: none;
      border-radius: 8px;
      font-weight: 500;
      font-size: 15px;
      margin-bottom: 20px;
    }

    .add-btn:hover {
      background: linear-gradient(135deg, #55efc4, #81ecec);
      transform: translateY(-2px);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
      overflow: hidden;
      border-radius: 10px;
    }

    th, td {
      padding: 14px 12px;
      text-align: center;
    }

    th {
      background: #2d3436;
      color: #fff;
      text-transform: uppercase;
      font-size: 13px;
      letter-spacing: 0.5px;
    }

    tr:nth-child(even) { background: #f8f9fa; }
    tr:hover { background: #f1f2f6; }

    td {
      font-size: 14px;
      color: #2f3640;
    }

    .status {
      padding: 5px 10px;
      border-radius: 20px;
      font-weight: 500;
      color: #000;
      font-size: 13px;
    }

    .status.Pending { background: #fdcb6e; color: #2d3436; }
    .status.Claimed { background: #00b894; }

    .action-btn {
      display: inline-block;
      padding: 6px 12px;
      border-radius: 6px;
      color: #fff;
      font-size: 13px;
      text-decoration: none;
      font-weight: 500;
    }

    .edit-btn { background: #0984e3; }
    .edit-btn:hover { background: #74b9ff; }

    .delete-btn { background: #d63031; }
    .delete-btn:hover { background: #ff7675; }

    .no-items {
      text-align: center;
      color: #636e72;
      font-size: 15px;
      padding: 20px 0;
    }
    .success-message {
  background: #00b894;
  color: #fff;
  padding: 12px 16px;
  border-radius: 10px;
  margin-bottom: 20px;
  text-align: center;
  font-weight: 500;
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
  animation: fadeInOut 4s ease forwards;
}

@keyframes fadeInOut {
  0% { opacity: 0; transform: translateY(-10px); }
  10%, 80% { opacity: 1; transform: translateY(0); }
  100% { opacity: 0; transform: translateY(-10px); }
}

  </style>
</head>
<body>
  <div class="container">
    <?php if (isset($successMessage)): ?>
  <div class="success-message"><?= htmlspecialchars($successMessage); ?></div>
<?php endif; ?>

    <h2>📦 My Found Items</h2>
    <a href="add_found_item.php" class="add-btn">+ Add Found Item</a>

    <?php if ($result->num_rows > 0): ?>
      <table>
        <tr>
          <th>ID</th>
          <th>Item Name</th>
          <th>Location Found</th>
          <th>Date Reported</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id']; ?></td>
            <td><?= htmlspecialchars($row['item_name']); ?></td>
            <td><?= htmlspecialchars($row['location_found']); ?></td>
            <td><?= htmlspecialchars($row['date_reported']); ?></td>
            <td><span class="status <?= htmlspecialchars($row['status']); ?>"><?= htmlspecialchars($row['status']); ?></span></td>
            <td>
              <a href="edit_found_item.php?id=<?= $row['id']; ?>" class="action-btn edit-btn">Edit</a>
              <a href="delete_found_item.php?id=<?= $row['id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this item?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </table>
    <?php else: ?>
      <p class="no-items">No found items reported yet.</p>
    <?php endif; ?>
  </div>
</body>
</html>
