<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../index.php");
    exit();
}

include '../config/db.php';

$userEmail = $_SESSION['email'];

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $userEmail);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $password = trim($_POST['password']);
    $profileUpdated = false;

    // Handle profile image upload
    if (!empty($_FILES['profile_image']['name'])) {
        $targetDir = "uploads/profile_pics/";
        if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES["profile_image"]["name"]);
        $targetFile = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $targetFile)) {
                $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE email = ?");
                $stmt->bind_param("ss", $targetFile, $userEmail);
                $stmt->execute();
                $profileUpdated = true;
            } else {
                $_SESSION['error'] = "Failed to upload image.";
            }
        } else {
            $_SESSION['error'] = "Only JPG, PNG, GIF files are allowed.";
        }
    }

    // Update name
    if (!empty($name)) {
        $stmt = $conn->prepare("UPDATE users SET name = ? WHERE email = ?");
        $stmt->bind_param("ss", $name, $userEmail);
        $stmt->execute();
        $profileUpdated = true;
    }

    // Update password
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashedPassword, $userEmail);
        $stmt->execute();
        $profileUpdated = true;
    }

    if ($profileUpdated) {
        $_SESSION['success'] = "Profile updated successfully!";
        header("Location: my_profile.php");
        exit();
    }
}

// Reload user info to reflect updates
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $userEmail);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  body {
    font-family: "Poppins", sans-serif;
    background: #f5f7fa;
    padding: 30px;
  }

  .profile-container {
    max-width: 600px;
    margin: auto;
    display: inline-block;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    padding: 30px;
  }

  h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #1abc9c;
  }

  .profile-img {
    display: flex;
    justify-content: center;
    margin-bottom: 20px;
  }

  .profile-img img {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #1abc9c;
    transition: 0.3s ease; /* optional smooth transition */
  }

  .form-group {
    margin-bottom: 20px;
  }

  label {
    font-weight: 600;
    color: #555;
    display: block;
    margin-bottom: 8px;
  }

  input[type="text"],
  input[type="password"],
  input[type="file"] {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 15px;
  }

  button {
    width: 100%;
    padding: 12px;
    background: #1abc9c;
    border: none;
    color: #fff;
    font-size: 16px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
  }

  button:hover {
    background: #16a085;
  }

  /* Success message styles */
  .success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 15px;
    opacity: 1;
    transition: opacity 1s ease;
  }
  .success.fade-out {
    opacity: 0;
  }

  .info {
    text-align: center;
    margin-top: 20px;
    font-size: 0.9rem;
    color: #777;
  }

.profile-img img {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #1abc9c;
    transition: transform 0.3s ease, opacity 0.3s ease;
}

.profile-img img.scaled {
    transform: scale(1.1);
}
#imagePreview {
    display: flex;
    /*justify-content: center;*/
    gap: 10px;          /* spacing if multiple images later */
    margin-top: 10px;
    flex-wrap: wrap;     /* allows multiple images in one row */
}

#imagePreview img {
    max-width: 100%;
    max-height: 150px;
    border-radius: 10px;
    object-fit: cover;
    
    box-shadow: 0 3px 8px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, opacity 0.3s ease;
}

#imagePreview img.scaled {
    transform: scale(1.1);
}

</style>
</head>
<body>
  <div class="profile-container">
    <h2><i class="fa-solid fa-id-card"></i> My Profile</h2>

    <?php if (isset($_SESSION['success'])): ?>
      <div class="success" id="success-msg"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <div class="profile-img">
    <img id="profile-preview" src="<?= !empty($user['profile_image']) ? htmlspecialchars($user['profile_image']) : 'assets/default-profile.png'; ?>" alt="Profile Picture">
</div>

<form method="POST" enctype="multipart/form-data">
    <div class="form-group">
        <label>Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']); ?>" required>
    </div>

    <div class="form-group">
        <label>Email (cannot be changed)</label>
        <input type="text" value="<?= htmlspecialchars($user['email']); ?>" readonly>
    </div>

    <div class="form-group">
        <label>Change Password</label>
        <input type="password" name="password" placeholder="Enter new password (optional)">
    </div>

    <div class="form-group">
        <label>Profile Picture</label>
        <input type="file" name="profile_image" accept="image/*" onchange="previewImage(event)">
        <div id="imagePreview"></div>
    </div>

    <button type="submit"><i class="fa-solid fa-save"></i> Update Profile</button>
</form>

<script>
// Preview image immediately when chosen
function previewImage(event) {
    const preview = document.getElementById('imagePreview');
    const profileImg = document.getElementById('profile-preview');
    preview.innerHTML = '';

    const file = event.target.files[0];
    if (file) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.style.width = "120px";
        img.style.height = "120px";
        img.style.borderRadius = "10px";
        img.style.objectFit = "cover";
        img.style.border = "2px solid #1abc9c";
        img.style.marginTop = "10px";

        preview.appendChild(img);

        // Also update main profile picture
        profileImg.src = img.src;
    }
}

// Fade out success message
const msg = document.getElementById('success-msg');
if(msg){
    setTimeout(() => {
        msg.classList.add('fade-out');
        setTimeout(() => msg.remove(), 1000);
    }, 3000);
}
</script>

</body>
</html>
