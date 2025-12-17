<?php
session_start();
if(!isset($_SESSION['email'])){
    header("Location: ../login.php");
    exit();
}
include '../config/db.php';

// Fetch claims
$claims = $conn->query("
    SELECT c.*, 
           COALESCE(l.item_name, f.item_name) AS item_name,
           COALESCE(l.user_email, f.user_email) AS owner_email
    FROM item_claims c
    LEFT JOIN lost_items l ON c.item_type='Lost' AND c.item_id=l.id
    LEFT JOIN found_items f ON c.item_type='Found' AND c.item_id=f.id
    ORDER BY c.date_requested DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Claims</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root {
    --primary: #0984e3;
    --secondary: #00cec9;
    --success: #2ecc71;
    --danger: #e74c3c;
    --bg: #f8f9fa;
    --card-bg: #fff;
    --shadow: 0 6px 15px rgba(0,0,0,0.1);
}
body {
    font-family: 'Poppins', sans-serif;
    background: var(--bg);
    margin: 0;
    padding: 30px;
    color: #2d3436;
}
h1 {
    text-align: center;
    color: var(--primary);
    margin-bottom: 20px;
}
.container {
    max-width: 1200px;
    margin: auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* Search & Filter */
.controls {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 15px;
}
.controls input, .controls select {
    padding: 8px 12px;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 0.9rem;
}

/* Table */
.table-wrapper {
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: var(--card-bg);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: var(--shadow);
}
thead {
    background: var(--primary);
    color: #fff;
}
thead th {
    padding: 12px 15px;
    text-align: left;
}
tbody td {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    vertical-align: middle;
}
tbody tr:hover {
    background: #f0f4f8;
}
.status {
    padding: 6px 12px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.85rem;
    color: #fff;
    text-align: center;
    display: inline-block;
}
.status.Pending { background: #fdcb6e; }
.status.Approved { background: var(--success); }
.status.Rejected { background: var(--danger); }

/* Buttons */
button {
    padding: 6px 12px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    margin-right: 5px;
    transition: 0.3s;
}
button.Approve { background: var(--success); color: #fff; }
button.Approve:hover { background: #27ae60; }
button.Reject { background: var(--danger); color: #fff; }
button.Reject:hover { background: #c0392b; }

/* Responsive */
@media(max-width: 768px){
    table, thead, tbody, th, td, tr { display: block; }
    thead tr { display: none; }
    tbody tr {
        margin-bottom: 15px;
        background: var(--card-bg);
        box-shadow: var(--shadow);
        border-radius: 12px;
        padding: 15px;
    }
    tbody td {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border: none;
    }
    tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: #555;
    }
    .actions { text-align: right; margin-top: 10px; }
}
</style>
</head>
<body>
<div class="container">
<h1><i class="fa-solid fa-user-shield"></i> Admin - Item Claims</h1>

<!-- Search & Filter -->
<div class="controls">
    <input type="text" id="searchInput" placeholder="Search by item, user, owner...">
    <select id="statusFilter">
        <option value="all">All Status</option>
        <option value="Pending">Pending</option>
        <option value="Approved">Approved</option>
        <option value="Rejected">Rejected</option>
    </select>
</div>

<div class="table-wrapper">
<table id="claimsTable">
<thead>
<tr>
    <th>ID</th>
    <th>Item Name</th>
    <th>Type</th>
    <th>Claimed By</th>
    <th>Owner</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php while($row=$claims->fetch_assoc()): ?>
<tr>
    <td data-label="ID"><?= $row['id'] ?></td>
    <td data-label="Item Name"><?= htmlspecialchars($row['item_name']) ?></td>
    <td data-label="Type"><?= $row['item_type'] ?></td>
    <td data-label="Claimed By"><?= htmlspecialchars($row['user_email']) ?></td>
    <td data-label="Owner"><?= htmlspecialchars($row['owner_email']) ?></td>
    <td data-label="Status"><span class="status <?= $row['status'] ?>"><?= $row['status'] ?></span></td>
    <td data-label="Action" class="actions">
        <?php if($row['status']=='Pending'): ?>
        <form method="post" action="approve_claim.php" style="display:inline-block">
            <input type="hidden" name="claim_id" value="<?= $row['id'] ?>">
            <button name="action" value="Approved" class="Approve"><i class="fa-solid fa-check"></i> Approve</button>
            <button name="action" value="Rejected" class="Reject"><i class="fa-solid fa-xmark"></i> Reject</button>
        </form>
        <?php else: echo $row['status']; endif; ?>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>

<script>
// Search and Filter
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const table = document.getElementById('claimsTable').getElementsByTagName('tbody')[0];

function filterTable() {
    const filterText = searchInput.value.toLowerCase();
    const filterStatus = statusFilter.value;

    Array.from(table.rows).forEach(row => {
        const itemName = row.cells[1].textContent.toLowerCase();
        const itemType = row.cells[2].textContent.toLowerCase();
        const claimedBy = row.cells[3].textContent.toLowerCase();
        const owner = row.cells[4].textContent.toLowerCase();
        const status = row.cells[5].textContent;

        const matchesText = itemName.includes(filterText) || itemType.includes(filterText) ||
                            claimedBy.includes(filterText) || owner.includes(filterText);
        const matchesStatus = (filterStatus === 'all') || (status === filterStatus);

        row.style.display = (matchesText && matchesStatus) ? '' : 'none';
    });
}

searchInput.addEventListener('input', filterTable);
statusFilter.addEventListener('change', filterTable);
</script>
</body>
</html>
