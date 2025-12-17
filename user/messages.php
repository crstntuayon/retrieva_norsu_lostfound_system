<?php
session_start();
if(!isset($_SESSION['email'])){
    header("Location: ../index.php");
    exit();
}
include '../config/db.php';

$userEmail = $_SESSION['email'];

// Handle delete request
if(isset($_POST['delete_id'])){
    $deleteId = intval($_POST['delete_id']);
    
    // Delete message if it belongs to user's lost or found items
    $stmt = $conn->prepare("
        DELETE m FROM messages m
        LEFT JOIN lost_items l ON m.item_id = l.id
        LEFT JOIN found_items f ON m.item_id = f.id
        WHERE m.id = ? AND (l.user_email = ? OR f.user_email = ?)
    ");
    $stmt->bind_param("iss", $deleteId, $userEmail, $userEmail);
    $stmt->execute();
    header("Location: messages.php");
    exit();
}

// Fetch all messages for this user (lost and found items)
$stmt = $conn->prepare("
    SELECT m.*, 
           COALESCE(l.item_name, f.item_name) AS item_name,
           COALESCE(l.id, f.id) AS item_id,
           CASE WHEN l.id IS NOT NULL THEN 'Lost' ELSE 'Found' END AS item_type
    FROM messages m
    LEFT JOIN lost_items l ON m.item_id = l.id
    LEFT JOIN found_items f ON m.item_id = f.id
    WHERE (l.user_email = ? OR f.user_email = ?)
    ORDER BY m.created_at DESC
");
$stmt->bind_param("ss", $userEmail, $userEmail);
$stmt->execute();
$result = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);

// Mark all messages as read
$conn->query("
    UPDATE messages m
    LEFT JOIN lost_items l ON m.item_id = l.id
    LEFT JOIN found_items f ON m.item_id = f.id
    SET m.is_read = 1
    WHERE (l.user_email = '$userEmail' OR f.user_email = '$userEmail') AND m.is_read = 0
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Messages</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Poppins', sans-serif; background:#f0f2f5; margin:0; padding:30px; }
.container { max-width:900px; margin:0 auto; }

h2 { font-size:2rem; margin-bottom:25px; display:flex; align-items:center; gap:12px; color:#2c3e50; }

.message-card {
    background:#fff; border-radius:16px; padding:20px 25px; margin-bottom:20px; 
    box-shadow:0 10px 25px rgba(0,0,0,0.08); transition: transform 0.3s, box-shadow 0.3s;
    position: relative;
}
.message-card:hover { transform: translateY(-3px); box-shadow:0 15px 30px rgba(0,0,0,0.12); }

.message-card h4 { margin:0 0 8px 0; font-size:1.1rem; color:#34495e; display:flex; flex-wrap:wrap; align-items:center; gap:8px; }

.status-badge { display:inline-block; padding:5px 12px; border-radius:12px; color:#fff; font-weight:600; font-size:0.8rem; white-space:nowrap; }
.status-ready { background:#ff9f43; }
.status-approved { background:#1dd1a1; }
.status-rejected { background:#ee5253; }
.status-custom { background:#555; }

.message-meta { display:flex; justify-content:space-between; font-size:0.8rem; color:#888; margin-top:10px; flex-wrap:wrap; gap:5px; }

.delete-btn {
    position: absolute;
    top:15px; right:15px;
    background:#ee5253;
    color:#fff;
    border:none;
    border-radius:50%;
    width:28px;
    height:28px;
    font-size:14px;
    cursor:pointer;
    transition: background 0.3s;
}
.delete-btn:hover { background:#c0392b; }

.messages-list { max-height:600px; overflow-y:auto; padding-right:5px; }
.messages-list::-webkit-scrollbar { width:6px; }
.messages-list::-webkit-scrollbar-thumb { background:#ccc; border-radius:10px; }
.messages-list::-webkit-scrollbar-track { background:transparent; }
</style>
</head>
<body>
<div class="container">
<h2><i class="fa-solid fa-envelope"></i> My Messages</h2>

<?php if(empty($messages)): ?>
    <p style="color:#555; font-size:1rem;">You have no messages yet.</p>
<?php else: ?>
<div class="messages-list">
    <?php foreach($messages as $msg): ?>
    <?php
        $text = strtolower($msg['message_text']);
        if (strpos($text, 'ready to claim') !== false) $badgeClass = 'status-ready';
        elseif (strpos($text, 'approved') !== false) $badgeClass = 'status-approved';
        elseif (strpos($text, 'rejected') !== false) $badgeClass = 'status-rejected';
        else $badgeClass = 'status-custom';
        $author = 'Admin';
    ?>
    <div class="message-card">
        <h4>
            <?= htmlspecialchars($msg['item_name']); ?> 
            <span class="status-badge <?= $badgeClass; ?>"><?= htmlspecialchars($msg['message_text']); ?></span>
        </h4>
        <div class="message-meta">
            <span><i class="fa-solid fa-user"></i> <?= htmlspecialchars($author); ?></span>
            <span><i class="fa-solid fa-calendar"></i> <?= htmlspecialchars($msg['created_at']); ?></span>
        </div>
        <!-- Delete button -->
        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this message?');">
            <input type="hidden" name="delete_id" value="<?= $msg['id']; ?>">
            <button type="submit" class="delete-btn" title="Delete"><i class="fa-solid fa-trash"></i></button>
        </form>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
</div>
</body>
</html>
