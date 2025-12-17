<?php
session_start();
include '../../config/db.php';

$id = $_GET['id'];
$result = $conn->prepare("SELECT * FROM lost_items WHERE id = ?");
$result->bind_param("i", $id);
$result->execute();
$item = $result->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $item_name = $_POST['item_name'];
  $location = $_POST['location_lost'];
  $date = $_POST['date_reported'];
  $description = $_POST['description'];

  $imageName = $item['image']; // default: existing image

  // Check if user uploaded a new image
  if (!empty($_FILES['image']['name'])) {

      $targetDir = "../../uploads/lost_items/";
      $newImageName = time() . "_" . basename($_FILES["image"]["name"]);
      $targetFile = $targetDir . $newImageName;

      $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

      // Allowed formats
      $allowed = ["jpg", "jpeg", "png", "gif"];

      if (in_array($fileType, $allowed)) {
          move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile);
          $imageName = $newImageName;
      }
  }

  $update = $conn->prepare("
      UPDATE lost_items 
      SET item_name=?, location_lost=?, date_reported=?, description=?, image=? 
      WHERE id=?
  ");

  $update->bind_param("sssssi", $item_name, $location, $date, $description, $imageName, $id);
  $update->execute();

  $_SESSION['success'] = "Item updated successfully!";
  header("Location: lost_items.php");
  exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Lost Item</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <script src="https://kit.fontawesome.com/a2e0bf0c60.js" crossorigin="anonymous"></script>

  <style>
    :root {
      --primary: #4f46e5;
      --primary-hover: #4338ca;
      --text-dark: #1f2937;
      --border: #e5e7eb;
    }
    * { margin:0; padding:0; box-sizing:border-box; font-family:"Inter", sans-serif; }
    body {
       font-family: 'Poppins', sans-serif;
      display: flex; justify-content: center; align-items: center;
      min-height: 100vh; margin: 0; padding: 20px; background: #f4f6f8;
    }
    .container {
     background: #fff; width: 400px; border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 30px 25px;
      animation: fadeIn 0.5s ease;
    }
    h2 { text-align:center; margin-bottom:24px; color:var(--text-dark); }
    .form-group { margin-bottom:20px; }
    label { font-weight:500; margin-bottom:6px; display:block; }
    input, textarea, select {
      width:100%; padding:12px; border-radius:10px; border:1px solid var(--border);
    }
    img.preview {
      width:100%; max-height:250px; object-fit:cover;
      border-radius:12px; margin-bottom:10px; border:1px solid #ddd;
    }
    .buttons { display:flex; gap:10px; margin-top:20px; }
    button { flex:1; background:var(--primary); color:#fff; padding:12px;
      border:none; border-radius:10px; cursor:pointer; }
    button:hover { background:var(--primary-hover); }
    .button-cancel {
      flex:1; padding:12px; background:#f3f4f6; border:1px solid var(--border);
      border-radius:10px; text-align:center; text-decoration:none; color:var(--text-dark);
    }
  </style>

</head>
<body>

  <div class="container">
    <h2><i class="fa-solid fa-pen-to-square"></i> Edit Lost Item</h2>

    <form method="POST" enctype="multipart/form-data">

      <div class="form-group">
        <label><i class="fa-solid fa-box"></i> Item Name</label>
        <input type="text" name="item_name" value="<?= htmlspecialchars($item['item_name']) ?>" required>
      </div>

      <div class="form-group">
        <label><i class="fa-solid fa-location-dot"></i> Location Lost</label>
        <input type="text" name="location_lost" value="<?= htmlspecialchars($item['location_lost']) ?>" required>
      </div>

      <div class="form-group">
        <label><i class="fa-solid fa-calendar-days"></i> Date Reported</label>
        <input type="date" name="date_reported" value="<?= htmlspecialchars($item['date_reported']) ?>" required>
      </div>

      <div class="form-group">
        <label><i class="fa-solid fa-align-left"></i> Description</label>
        <textarea name="description" rows="4" required><?= htmlspecialchars($item['description']) ?></textarea>
      </div>

      <!-- Current Image -->
      <div class="form-group">
        <label><i class="fa-solid fa-image"></i> Current Image</label>
        <img src="../../uploads/lost_items/<?= $item['image'] ?>" alt="Current Image" class="preview">
      </div>

      <!-- Choose new image -->
      <div class="form-group">
        <label><i class="fa-solid fa-upload"></i> Change Image (Optional)</label>
        <input type="file" name="image" accept="image/*">
      </div>

      <div class="buttons">
        <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Update</button>
        <a href="lost_items.php" class="button-cancel"><i class="fa-solid fa-xmark"></i> Cancel</a>
      </div>

    </form>
  </div>

</body>
</html>
