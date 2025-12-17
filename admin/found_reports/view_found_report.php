<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../../index.php");
    exit();
}

include '../../config/db.php';

// Get the found item ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid item ID.");
}

$itemId = intval($_GET['id']);

// Fetch the found item
$stmt = $conn->prepare("SELECT * FROM found_items WHERE id = ?");
$stmt->bind_param("i", $itemId);
$stmt->execute();
$result = $stmt->get_result();
$item = $result->fetch_assoc();

if (!$item) {
    die("Found item not found.");
}

// Initialize message variables
$messageSaved = false;
$errorMessage = '';
$messageText = '';
$newStatus = '';

// Handle admin message submission or status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['status_action'])) {
        $action = $_POST['status_action'];
        switch($action) {
            case 'ready':
                $messageText = "Your found item '{$item['item_name']}' is ready to claim.";
                $newStatus = "Ready to Claim";
                break;
            case 'approved':
                $messageText = "Your found item '{$item['item_name']}' has been approved.";
                $newStatus = "Approved";
                break;
            case 'rejected':
                $messageText = "Your found item '{$item['item_name']}' has been rejected.";
                $newStatus = "Rejected";
                break;
        }
    } elseif (isset($_POST['message'])) {
        $messageText = trim($_POST['message']);
    }

    if (!empty($messageText)) {

        // Update found_items status if predefined button clicked
        if (!empty($newStatus)) {
            $stmt = $conn->prepare("UPDATE found_items SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $newStatus, $itemId);
            $stmt->execute();
        }

        // Insert message into DB for user panel
        $stmt = $conn->prepare("INSERT INTO messages (item_id, message_text) VALUES (?, ?)");
        $stmt->bind_param("is", $itemId, $messageText);

        if ($stmt->execute()) {
            $messageSaved = true;
        } else {
            $errorMessage = "Failed to save message: " . $conn->error;
        }
    } else {
        $errorMessage = "Message cannot be empty.";
    }
}

// Fetch previous messages
$messagesResult = $conn->query("SELECT * FROM messages WHERE item_id = $itemId ORDER BY created_at DESC");
$messages = $messagesResult->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Found Item</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* --- Same styling as your lost item view --- */
body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg,#f5f7fa,#c3cfe2); display:flex; justify-content:center; padding:20px; }
.card { background:#fff; border-radius:16px; padding:30px 25px; width:100%; max-width:650px; box-shadow:0 15px 30px rgba(0,0,0,0.1);}
.card h2 { color:#ff6b6b; margin-bottom:20px; display:flex; align-items:center; gap:10px;}
.card img { width:100%; max-height:250px; object-fit:cover; border-radius:12px; margin-bottom:20px;}
.card p, .card small { margin-bottom:10px; color:#555; }
.message-form { margin-top:25px; display:flex; flex-direction:column; gap:12px;}
textarea { padding:12px; border-radius:10px; border:1px solid #ddd; font-size:1rem; resize:vertical;}
button.send-btn, button.status-btn { padding:12px; border:none; background:#1dd1a1; color:#fff; font-weight:600; border-radius:10px; cursor:pointer; transition:all 0.3s ease;}
button.send-btn:hover { background:#10ac84; }
button.status-btn:hover { background:#0fb07c; }
.alert { font-weight:600; margin-top:10px;}
.alert-success { color:#1dd1a1;}
.alert-error { color:#ee5253;}
.back-btn { display:inline-block; margin-top:20px; padding:12px 20px; background:#ff6b6b; color:#fff; border-radius:10px; text-decoration:none; font-weight:600;}
.back-btn:hover { background:#ee5253; }
.messages-list { margin-top:20px; max-height:250px; overflow-y:auto; border-top:1px solid #ddd; padding-top:15px;}
.messages-list div { margin-bottom:12px; background:#f1f1f1; padding:10px 12px; border-radius:10px;}
.messages-list small { color:#888;}
.status-buttons { display:flex; gap:12px; margin-top:15px; flex-wrap:wrap;}
</style>
</head>
<body>
<div class="card">
<h2><i class="fa-solid fa-magnifying-glass"></i> <?= htmlspecialchars($item['item_name']); ?></h2>

<?php if(!empty($item['image'])): ?>
<img src="../../uploads/found_items/<?= htmlspecialchars($item['image']); ?>" alt="<?= htmlspecialchars($item['item_name']); ?>">
<?php endif; ?>

<p><strong>Description:</strong> <?= htmlspecialchars($item['description']); ?></p>
<p><strong>Location:</strong> <?= htmlspecialchars($item['location_found']); ?></p>
<small><strong>Date Reported:</strong> <?= htmlspecialchars($item['date_reported']); ?></small>
<small><strong>Reported by:</strong> <?= htmlspecialchars($item['user_email']); ?></small>

<!-- Predefined Status Buttons -->
<form method="POST" class="status-buttons">
<button type="submit" name="status_action" value="ready" class="status-btn"><i class="fa-solid fa-hourglass-start"></i> Ready to Claim</button>
<button type="submit" name="status_action" value="approved" class="status-btn"><i class="fa-solid fa-check"></i> Approved</button>
<button type="submit" name="status_action" value="rejected" class="status-btn"><i class="fa-solid fa-xmark"></i> Rejected</button>
</form>

<!-- Custom message -->
<form class="message-form" method="POST">
<label for="message"><strong>Send Custom Message:</strong></label>
<textarea name="message" rows="3" placeholder="Type your message here..."></textarea>
<button type="submit" class="send-btn"><i class="fa-solid fa-paper-plane"></i> Send Message</button>
</form>

<?php if($messageSaved): ?>
<p class="alert alert-success"><i class="fa-solid fa-circle-check"></i> Message saved successfully!</p>
<?php elseif($errorMessage): ?>
<p class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($errorMessage); ?></p>
<?php endif; ?>

<?php if(!empty($messages)): ?>
<div class="messages-list">
<h3>Previous Messages</h3>
<?php foreach($messages as $msg): ?>
<div>
<?= htmlspecialchars($msg['message_text']); ?>
<small><?= htmlspecialchars($msg['created_at']); ?></small>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<a href="../found_reports/found_reports.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Found Items</a>
</div>
</body>
</html>
