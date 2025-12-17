<?php
session_start();
if (isset($_SESSION['success'])) {
    $successMessage = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (!isset($_SESSION['email'])) {
    header("Location: ../login.php");
    exit();
}
include '../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name = $_POST['item_name'];
    $location = $_POST['location'];
    $description = $_POST['description'];
    $location_found = $_POST['location'];
    $date = $_POST['date_reported'];
    $status = 'Pending';
    $email = $_SESSION['email'];

    // Handle image upload
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "../../uploads/found_items/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $image = time() . "_" . basename($_FILES["image"]["name"]);
        $targetFile = $targetDir . $image;
        move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile);
    }

    $stmt = $conn->prepare("INSERT INTO found_items (item_name, location, description, location_found, date_reported, status, user_email, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $item_name, $location, $description, $location_found, $date, $status, $email, $image);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Item added successfully and pending approval!";
        header("Location: found_items.php");
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Found Item</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; transition: 0.3s ease; }

  body {
    font-family: 'Poppins', sans-serif;
    /*background: linear-gradient(135deg, #74b9ff, #a29bfe);*/
    height: 100vh;
   /* display: flex;*/
    align-items: center;
    justify-content: center;
    margin: 0;
    padding: 20px;
  }

  .form-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 18px;
    padding: 35px 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    width: 460px;
    animation: fadeIn 0.6s ease;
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

  label {
    display: block;
    margin-bottom: 6px;
    font-size: 14px;
    font-weight: 500;
    color: #2d3436;
  }

  input, textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #dfe6e9;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 18px;
    outline: none;
    background: #fff;
  }

  textarea {
    resize: none;
    height: 80px;
  }

  input:focus, textarea:focus {
    border-color: #0984e3;
    box-shadow: 0 0 0 3px rgba(9,132,227,0.2);
  }

  input[readonly], input[disabled] {
    background: #f1f2f6;
    color: #636e72;
  }

  button {
    width: 100%;
    padding: 12px;
    background: linear-gradient(135deg, #00b894, #00cec9);
    border: none;
    color: white;
    font-weight: 600;
    font-size: 15px;
    border-radius: 10px;
    cursor: pointer;
    margin-top: 10px;
  }

  button:hover {
    background: linear-gradient(135deg, #55efc4, #81ecec);
    transform: translateY(-2px);
  }

  a {
    display: block;
    text-align: center;
    margin-top: 15px;
    text-decoration: none;
    color: #0984e3;
    font-weight: 500;
  }

  a:hover {
    color: #74b9ff;
    text-decoration: underline;
  }

  .success-message {
    background: #00b894;
    color: white;
    text-align: center;
    padding: 10px 15px;
    border-radius: 10px;
    margin-bottom: 15px;
    font-weight: 500;
    animation: fadeInOut 4s ease forwards;
  }

  @keyframes fadeInOut {
    0% { opacity: 0; transform: translateY(-10px); }
    10%, 80% { opacity: 1; transform: translateY(0); }
    100% { opacity: 0; transform: translateY(-10px); }
  }

  .image-preview {
    display: flex;
  /*  justify-content: center;*/
    margin-bottom: 10px;
  }

  .image-preview img {
    max-width: 100%;
    max-height: 150px;
    border-radius: 10px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.1);
  }
</style>
</head>
<body>

<form method="POST" class="form-card" enctype="multipart/form-data">
  <?php if (isset($successMessage)): ?>
    <div class="success-message"><?= htmlspecialchars($successMessage); ?></div>
  <?php endif; ?>

  <h2><i class="fa-solid fa-box"></i> Add Found Item</h2>

  <label>Item Name</label>
  <input type="text" name="item_name" placeholder="Enter item name" required>

  <label>Location Found</label>
  <input type="text" name="location" placeholder="Enter location found">

  <label>Description</label>
  <textarea name="description" placeholder="Provide a brief description"></textarea>

  <!--<label>Location Found</label>
  <input type="text" name="location_found" placeholder="Enter specific found location" required>-->

  <label>Date Reported</label>
  <input type="date" name="date_reported" required>

 <!-- <label>Status</label>
  <input type="text" value="Pending" disabled>

  <label>User Email</label>
  <input type="email" value="<?= htmlspecialchars($_SESSION['email']); ?>" readonly>-->

  <label>Upload Image</label> 
  <input type="file" name="image" accept="image/*" onchange="previewImage(event)" required>
  <div class="image-preview" id="imagePreview"></div>

  <button type="submit"><i class="fa-solid fa-save"></i> Save Item</button>
  <a href="found_items.php"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
</form>

<script>
function previewImage(event) {
  const preview = document.getElementById('imagePreview');
  preview.innerHTML = '';
  const file = event.target.files[0];
  if (file) {
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    preview.appendChild(img);
  }
}
</script>

</body>
</html>
  