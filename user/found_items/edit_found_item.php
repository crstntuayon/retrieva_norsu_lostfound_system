<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../../index.php");
    exit();
}
include '../../config/db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: found_items.php");
    exit();
}

// Fetch existing data
$stmt = $conn->prepare("SELECT * FROM found_items WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$item = $result->fetch_assoc();

if (!$item) {
    echo "Item not found.";
    exit();
}

// Update on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = $_POST['item_name'];
    $location = $_POST['location_found'];
    $date = $_POST['date_reported'];
    $description = $_POST['description'];
    $status = $item['status']; // keep existing status if not changing

    // Handle image upload
    $imageFileName = $item['image']; // keep old image by default
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['item_image']['tmp_name'];
        $fileName = $_FILES['item_image']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExt = ['jpg','jpeg','png','gif'];

        if (in_array($fileExt, $allowedExt)) {
            $newFileName = uniqid('found_', true) . '.' . $fileExt;
            $uploadDir = '../../uploads/found_items/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            if (move_uploaded_file($fileTmpPath, $uploadDir . $newFileName)) {
                // delete old image
                if (!empty($item['image']) && file_exists($uploadDir . $item['image'])) {
                    unlink($uploadDir . $item['image']);
                }
                $imageFileName = $newFileName;
            } else {
                echo "Error moving uploaded file.";
                exit();
            }
        } else {
            echo "Invalid file type. Only JPG, PNG, GIF allowed.";
            exit();
        }
    }

    // Update database
    $update = $conn->prepare("UPDATE found_items SET item_name=?, location_found=?, date_reported=?, description=?, image=? WHERE id=?");
    $update->bind_param("sssssi", $item_name, $location, $date, $description, $imageFileName, $id);

    if ($update->execute()) {
        $_SESSION['success'] = "Item updated successfully!";
        header("Location: found_items.php");
        exit();
    } else {
        echo "Error updating item: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Found Item</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; transition: all 0.3s ease; }
    body {
      font-family: 'Poppins', sans-serif;
      display: flex; justify-content: center; align-items: center;
      min-height: 100vh; margin: 0; padding: 20px; background: #f4f6f8;
    }
    .card {
      background: #fff; width: 400px; border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 30px 25px;
      animation: fadeIn 0.5s ease;
    }
    @keyframes fadeIn { from {opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }
    h2 { text-align:center; color:#2d3436; font-weight:600; margin-bottom:25px; }
    label { font-weight:500; color:#2f3640; margin-bottom:6px; display:block; }
    input, select, textarea { width:100%; padding:10px 12px; border:1px solid #dfe6e9; border-radius:8px; outline:none; font-size:15px; background:#f9fbfc; margin-bottom:18px; }
    input:focus, select:focus, textarea:focus { border-color:#0984e3; background:#fff; box-shadow:0 0 0 3px rgba(9,132,227,0.2); }
    button { width:100%; padding:12px; border:none; border-radius:8px; font-size:16px; font-weight:500; background: linear-gradient(135deg, #0984e3, #6c5ce7); color:#fff; cursor:pointer; margin-top:10px; }
    button:hover { background: linear-gradient(135deg, #74b9ff, #a29bfe); transform: translateY(-2px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    .cancel-link { display:block; text-align:center; margin-top:15px; color:#636e72; text-decoration:none; font-size:14px; font-weight:500; }
    .cancel-link:hover { color:#0984e3; text-decoration:underline; }
    .form-header { text-align:center; margin-bottom:20px; }
    .form-header p { color:#636e72; font-size:14px; margin:0; }
    .current-image img { width:100%; border-radius:8px; object-fit:cover; margin-bottom:18px; }
    textarea { resize: vertical; min-height: 80px; }
  </style>
</head>
<body>
  <div class="card">
    <div class="form-header">
      <h2>Edit Found Item</h2>
      <p>Update the details below</p>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <label>Item Name:</label>
      <input type="text" name="item_name" value="<?= htmlspecialchars($item['item_name']); ?>" required>

      <label>Location Found:</label>
      <input type="text" name="location_found" value="<?= htmlspecialchars($item['location_found']); ?>" required>

      <label>Date Reported:</label>
      <input type="date" name="date_reported" value="<?= htmlspecialchars($item['date_reported']); ?>" required>

      <label>Description:</label>
      <textarea name="description" placeholder="Enter item description..."><?= htmlspecialchars($item['description']); ?></textarea>

      <label>Current Image:</label>
      <div class="current-image">
        <?php if (!empty($item['image'])): ?>
          <img src="../../uploads/found_items/<?= htmlspecialchars($item['image']); ?>" alt="Item Image">
        <?php else: ?>
          <p style="color:#636e72;font-size:14px;">No image uploaded</p>
        <?php endif; ?>
      </div>

      <label>Change Image:</label>
      <input type="file" name="item_image" accept="image/*">

      <button type="submit">💾 Update Item</button>
      <a href="found_items.php" class="cancel-link">← Back to List</a>
    </form>
  </div>
</body>
</html>
