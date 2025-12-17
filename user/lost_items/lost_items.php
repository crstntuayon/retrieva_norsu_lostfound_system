<?php


session_start();
if (isset($_SESSION['success'])) {
    $successMessage = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $errorMessage = $_SESSION['error'];
    unset($_SESSION['error']);
}
include '../../config/db.php';

$userEmail = $_SESSION['email'];

// FETCH ITEMS
$result = $conn->prepare("SELECT * FROM lost_items WHERE user_email = ? ORDER BY date_reported DESC");
$result->bind_param("s", $userEmail);
$result->execute();
$items = $result->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Lost Items</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; transition: 0.3s ease; }

  body { 
    font-family: "Poppins", sans-serif; 
    
    margin: 0; 
    padding: 40px 20px; 
  }

  .container {
    max-width: 1000px;
    margin: auto;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(8px);
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    animation: fadeIn 0.5s ease;
  }

  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(15px); }
    to { opacity: 1; transform: translateY(0); }
  }

  h2 {
    text-align: center;
    color: #2d3436;
    margin-bottom: 25px;
    font-weight: 600;
  }

  .add-btn { 
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #00b894, #00cec9);
    color: #fff; 
    padding: 10px 18px; 
    border: none; 
    border-radius: 10px; 
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    margin-bottom: 20px;
    transition: 0.3s;
  }

  .add-btn:hover { 
    background: linear-gradient(135deg, #55efc4, #81ecec);
    transform: translateY(-2px);
  }

  table { 
    width: 100%; 
    border-collapse: collapse; 
    background: #fff; 
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
  }

  th, td { 
    padding: 14px 12px; 
    text-align: center;
    font-size: 14px;
  }

  th { 
    background: #2d3436;
    color: #fff;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  tr:nth-child(even) { background: #f8f9fa; }

  tr:hover { background: #f1f2f6; }

  .status {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    color: #000;
  }

  .status.Pending { background: #fdcb6e; color: #2d3436; }
  .status.Found { background: #00b894; }
  .status.Processing { background: #0984e3; }

  .actions {
    display: flex;
    justify-content: center;
    gap: 10px;
  }

  .action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 35px;
    height: 35px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    color: #fff;
    font-size: 15px;
    transition: 0.3s;
  }

  .edit-btn { background: #0984e3; }
  .edit-btn:hover { background: #74b9ff; transform: scale(1.05); }

  .delete-btn { background: #d63031; }
  .delete-btn:hover { background: #ff7675; transform: scale(1.05); }

  .no-items {
    text-align: center;
    color: #636e72;
    padding: 20px;
    font-size: 15px;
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
<?php if (isset($errorMessage)): ?>
  <div class="error-message"><?= htmlspecialchars($errorMessage); ?></div>
<?php endif; ?>
    <h2><i class="fa-solid fa-magnifying-glass"></i> My Lost Items</h2>
    <a href="add_lost_item.php" class="add-btn"><i class="fa-solid fa-plus"></i> Add Lost Item</a>

    <?php if ($items->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Item Name</th>
          <th>Location</th>
          <th>Date Reported</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $items->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['id']) ?></td>
          <td><?= htmlspecialchars($row['item_name']) ?></td>
          <td><?= htmlspecialchars($row['location_lost']) ?></td>
          <td><?= htmlspecialchars($row['date_reported']) ?></td>
          <td><span class="status <?= htmlspecialchars($row['status']); ?>"><?= htmlspecialchars($row['status']); ?></span></td>
          <td class="actions">
            <button class="action-btn edit-btn" onclick="window.location='edit_lost_item.php?id=<?= $row['id'] ?>'" title="Edit">
              <i class="fa-solid fa-pen"></i>
            </button>
            <button class="action-btn delete-btn" onclick="if(confirm('Are you sure you want to delete this item?')) window.location='delete_lost_item.php?id=<?= $row['id'] ?>'" title="Delete">
              <i class="fa-solid fa-trash"></i>
            </button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p class="no-items">No lost items reported yet.</p>
    <?php endif; ?>
  </div>
</body>
</html>
