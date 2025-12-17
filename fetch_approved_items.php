<?php
session_start();
if(!isset($_SESSION['email'])) exit();

include '../config/db.php';

$approvedItems = $conn->query("
    SELECT 'Lost' AS type, id, item_name, description, location_lost AS location, date_reported AS date, status
    FROM lost_items WHERE status='Approved'
    UNION
    SELECT 'Found' AS type, id, item_name, description, location_found AS location, date_reported AS date, status
    FROM found_items WHERE status='Approved'
    ORDER BY date DESC
    LIMIT 20
");

$items = [];
if($approvedItems && $approvedItems->num_rows > 0){
    while($row = $approvedItems->fetch_assoc()){
        $items[] = $row;
    }
}

echo json_encode($items);
