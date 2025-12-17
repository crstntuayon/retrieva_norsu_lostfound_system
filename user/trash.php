<?php
session_start();
if(!isset($_SESSION['email'])){
    header("Location: ../index.php");
    exit();
}
include '../config/db.php';

$userEmail = $_SESSION['email'];

// Handle restore
if(isset($_POST['restore_id'])){
    $restoreId = intval($_POST['restore_id']);
    $stmt = $conn->prepare("
        UPDATE messages m
        JOIN lost_items l ON m.item_id = l.id
        SET m.deleted_at = NULL
        WHERE m.id = ? AND l.user_email = ?
    ");
    $stmt->bind_param("is", $restoreId, $userEmail);
    $stmt->execute();
    header("Location: trash.php");
    exit();
}

// Fetch deleted messages
$stmt = $conn->prepare("
    SELECT m.*, l.item_name
    FROM messages m
    JOIN lost_items l ON m.item_id = l.id
    WHERE l.user_email = ? AND m.deleted_at IS NOT NULL
    ORDER BY m.deleted_at DESC
");
$stmt->bind_param("s", $userEmail);
$stmt->execute();
$result = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Trash</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Poppins', sans-serif; background:#f0f2f5; margin:0; padding:30px; }
.container { max-width:900px; margin:0 auto; }
h2 { font-size:2rem; margin-bottom:25px; display:flex; align-items:center; gap:12px; color:#2c3e50; }
.message-card { background:#fff; border-radius:16px; padding:20px 25px; margin-bottom:20px; box-shadow:0 10px 25px rgba(0,0,0,0.08); transition: transform 0.3s, box-shadow 0.3s; position: relative;}
.message-card:hover { transform: translateY(-3px); box-shadow:0 15px 30px rgba(0,0,0,0.12);}
.message-card h4 { margin:0 0 8px 0; font-size:1.1rem; color:#34495e; display:flex; flex-wrap:wrap; align-items:center; gap:8px;}
.message-meta { display:flex; justify-content:space-between; font-size:0.8rem; color:#888; margin-top:10px; flex-wrap:wrap; gap:5px;}
.restore-btn { position: absolute; top:15px; right:15px; background:#1dd1a1; color:#fff; border:none; border-radius:50%; width:28px; height:28px; font-size:14px; cursor:pointer; transition: background 0.3s;}
.restore-btn:hover { background:#10ac84; }
.messages-list { max-height:600px; overflow-y:auto; padding-right:5px; }
.messages-list::-webkit-scrollbar { width:6px; }
.messages-list::-webkit-scrollbar-thumb { background:#ccc; border-radius:10px; }
.messages-list::-webkit-scrollbar-track { background:transparent; }
</style>
</head>
<body>
<div class="container">
<h2><i class="fa-solid fa-trash"></i> Trash</h2>

<?php if(empty($messages)): ?>
    <p style="color:#555; font-size:1rem;">Trash is empty.</p>
<?php else: ?>
<div class="messages-list">
    <?php foreach($messages as $msg): ?>
    <div class="message-card">
        <h4><?= htmlspecialchars($msg['item_name']); ?> 
            <span class="status-badge status-custom"><?= htmlspecialchars($msg['message_text']); ?></span>
        </h4>
        <div class="message-meta">
            <span><i class="fa-solid fa-calendar"></i> <?= htmlspecialchars($msg['deleted_at']); ?></span>
        </div>
        <form method="POST">
            <input type="hidden" name="restore_id" value="<?= $msg['id']; ?>">
            <button type="submit" class="restore-btn" title="Restore"><i class="fa-solid fa-rotate-left"></i></button>
        </form>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</body>
</html>
