<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_login();

if ($_SESSION['user']['role'] !== 'user') {
    http_response_code(403);
    exit('403 Forbidden');
}

// =====================
// AJAX POST HANDLER
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $user_id       = $_SESSION['user']['id'];
    $user_email    = $_SESSION['user']['email'];
    $item_name     = trim($_POST['item_name'] ?? '');
    $description   = trim($_POST['description'] ?? '');
    $location_lost = trim($_POST['location'] ?? '');
    $date_reported = $_POST['date_reported'] ?? '';
    $status        = 'Pending';
    $image         = null;

    // Handle uploaded image
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $imageName = time() . '_' . basename($_FILES['image']['name']);
        $targetPath = __DIR__ . '/../../uploads/lost_items/' . $imageName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $image = $imageName;
        }
    }

    // Insert into database
    $stmt = $conn->prepare("
        INSERT INTO lost_reports
        (user_id, user_email, item_name, description, location_lost, date_reported, status, image)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "isssssss",
        $user_id,
        $user_email,
        $item_name,
        $description,
        $location_lost,
        $date_reported,
        $status,
        $image
    );

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Lost report added successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Lost Item</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #e3f2fd, #f4f4f9);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
}

.form-container {
    background: rgba(255, 255, 255, 0.9);
    border-radius: 20px;
    padding: 40px;
    width: 400px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    transition: transform 0.3s ease;
}
.form-container:hover { transform: scale(1.01); }

.icon-header { text-align: center; font-size: 40px; color: #1abc9c; margin-bottom: 10px; }
h2 { text-align: center; color: #2c3e50; margin-bottom: 25px; font-weight: 600; }

label { display: block; color: #34495e; font-weight: 500; margin-bottom: 6px; }
input[type="text"], input[type="date"], textarea, input[type="file"] {
    width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 10px; font-size: 14px; outline: none; transition: all 0.2s ease;
}
input:focus, textarea:focus { border-color: #1abc9c; box-shadow: 0 0 6px rgba(26, 188, 156, 0.3); }
textarea { resize: vertical; }

button {
    width: 100%; background: #1abc9c; color: white; padding: 12px; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; margin-top: 10px; transition: all 0.3s ease;
}
button:hover { background: #16a085; transform: translateY(-2px); }

.cancel-btn { display: block; text-align: center; margin-top: 12px; color: #555; text-decoration: none; font-size: 14px; transition: color 0.3s ease; }
.cancel-btn:hover { color: #1abc9c; }

.image-preview { display: flex; justify-content: center; margin-bottom: 10px; }
#imagePreview img { max-width: 100%; max-height: 150px; border-radius: 10px; box-shadow: 0 3px 8px rgba(0,0,0,0.1); margin-top: 10px; }

.message { padding: 12px; border-radius: 10px; text-align: center; margin-bottom: 15px; }
.message.success { background: #00b894; color: #fff; }
.message.error { background: #d63031; color: #fff; }
</style>
</head>
<body>
<div class="form-container">
    <div class="icon-header"><i class="fa-solid fa-box-open"></i></div>
    <h2>Add Lost Item</h2>

    <div id="formMessage"></div>

    <form id="addLostForm" enctype="multipart/form-data">
        <label><i class="fa-solid fa-tag"></i> Item Name</label>
        <input type="text" name="item_name" placeholder="Enter item name" required>

        <label><i class="fa-solid fa-file-lines"></i> Description</label>
        <textarea name="description" rows="3" placeholder="Provide a brief description..." required></textarea>

        <label><i class="fa-solid fa-location-dot"></i> Location Lost</label>
        <input type="text" name="location" placeholder="Enter location lost" required>

        <label><i class="fa-solid fa-calendar-day"></i> Date Reported</label>
        <input type="date" name="date_reported" required>

        <label><i class="fa-solid fa-image"></i> Upload Image</label>
        <input type="file" name="image" accept="image/*" onchange="previewImage(event)">
        <div id="imagePreview" class="image-preview"></div>

        <button type="submit"><i class="fa-solid fa-save"></i> Save Item</button>
        <a href="javascript:void(0)" class="cancel-btn" onclick="loadPage('/user/lost_reports/lost_reports.php')"><i class="fa-solid fa-arrow-left"></i> Cancel</a>
    </form>
</div>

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

document.getElementById('addLostForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const messageDiv = document.getElementById('formMessage');
    messageDiv.innerHTML = '';

    fetch('/user/lost_reports/add_lost_report.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            messageDiv.innerHTML = `<div class="message success">${data.message}</div>`;
            setTimeout(() => loadPage('/user/lost_reports/lost_reports.php'), 1000);
        } else {
            messageDiv.innerHTML = `<div class="message error">${data.message}</div>`;
        }
    })
    .catch(() => {
        messageDiv.innerHTML = `<div class="message error">Network error. Please try again.</div>`;
    });
});
</script>
</body>
</html>
