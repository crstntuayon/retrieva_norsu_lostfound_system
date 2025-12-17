<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../../index.php");
    exit();
}

include '../../config/db.php';

// Fetch lost items
$result = $conn->query("
    SELECT id, item_name, description, location_lost, date_reported, status, user_email, image
    FROM lost_items
    ORDER BY date_reported DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lost Items Reports</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: #f0f2f5;
        padding: 20px;
        margin: 0;
    }

    h1 {
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    h1 i {
        color: #e67e22;
    }

    .cards-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    .card {
        background: #fff;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 6px 18px rgba(0,0,0,0.1);
        display: flex;
        flex-direction: column;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 25px rgba(0,0,0,0.15);
    }

    .card img {
        width: 100%;
        height: 180px;
        object-fit: cover;
    }

    .card-content {
        padding: 15px 20px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .card-content h3 {
        margin: 0 0 10px 0;
        color: #e67e22;
        font-size: 1.2rem;
    }

    .card-content p {
        margin: 5px 0;
        color: #555;
        font-size: 0.95rem;
        line-height: 1.3;
    }

    .card-content small {
        color: #888;
        margin-top: auto;
        display: block;
        font-size: 0.85rem;
    }

    .status-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        padding: 5px 12px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: 600;
        color: #fff;
    }

    .status-pending { background: #e67e22; }
    .status-for-claim { background: #3498db; }
    .status-resolved { background: #2ecc71; }

    .actions {
        margin-top: 10px;
    }

    .actions a {
        text-decoration: none;
        font-weight: 600;
        color: #e67e22;
        margin-right: 15px;
        transition: color 0.2s;
    }

    .actions a:hover {
        color: #d35400;
    }

    @media(max-width: 600px){
        .cards-container {
            grid-template-columns: 1fr;
        }
    }
</style>
</head>
<body>
 <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
  <input type="text" id="searchInput" placeholder="🔎 Search..." 
         style="padding: 10px 15px; width: 250px; border: 1px solid #ccc; border-radius: 8px;">

  <select id="filterColumn" style="padding: 10px; border-radius: 8px; border: 1px solid #ccc;">
    <option value="0">Filter by Name</option>
    <option value="1">Description</option>
    <option value="2">Location</option>
    <option value="3">Status</option>
  </select>
</div>
<h1><i class="fa-solid fa-magnifying-glass"></i> Lost Items Reports</h1>

<div class="cards-container">
<?php
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Image path
        $imgPath = !empty($row['image']) ? "../../uploads/lost_items/" . htmlspecialchars($row['image']) : "https://via.placeholder.com/300x180?text=No+Image";

        // Status badge class
        $statusClass = '';
        switch (strtolower($row['status'])) {
            case 'pending': $statusClass = 'status-pending'; break;
            case 'for claim': $statusClass = 'status-for-claim'; break;
            case 'resolved': $statusClass = 'status-resolved'; break;
            default: $statusClass = 'status-pending';
        }

        echo '<div class="card">
                <img src="' . $imgPath . '" alt="' . htmlspecialchars($row['item_name']) . '">
                <div class="status-badge ' . $statusClass . '">' . htmlspecialchars($row['status']) . '</div>
                <div class="card-content">
                    <h3>' . htmlspecialchars($row['item_name']) . '</h3>
                    <p><strong>Description:</strong> ' . htmlspecialchars($row['description']) . '</p>
                    <p><strong>Location:</strong> ' . htmlspecialchars($row['location_lost']) . '</p>
                    <small>Date Reported: ' . htmlspecialchars($row['date_reported']) . '</small>
                    <small>User: ' . htmlspecialchars($row['user_email']) . '</small>
                    <div class="actions">
                        <a href="view_lost_report.php?id=' . $row['id'] . '"><i class="fa-solid fa-eye"></i> View</a>
                        <a href="delete_lost_item.php?id=' . $row['id'] . '" onclick="return confirm(\'Delete this item?\')"><i class="fa-solid fa-trash"></i> Delete</a>
                    </div>
                </div>
            </div>';
    }
} else {
    echo '<p>No lost reports found.</p>';
}
?>
</div>

<script>
    const searchInput = document.getElementById("searchInput");
    const filterColumn = document.getElementById("filterColumn");

    searchInput.addEventListener("keyup", function() {
        const searchValue = this.value.toLowerCase();
        const col = parseInt(filterColumn.value);
        document.querySelectorAll(".card").forEach(card => {
            let text = "";
            switch(col) {
                case 0: text = card.querySelector("h3").textContent; break;
                case 1: text = card.querySelector("p").textContent; break;
                case 2: text = card.querySelectorAll("p")[1].textContent; break;
                case 3: text = card.querySelector(".status-badge").textContent; break;
            }
            card.style.display = text.toLowerCase().includes(searchValue) ? "" : "none";
        });
    });
</script>
</body>
</html>
