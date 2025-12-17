<?php
$servername = "db";       // use Docker service name
$username   = "root";     // match docker-compose.yml
$password   = "rootpassword";  // match docker-compose.yml
$database   = "lost_and_found"; // or your database name

$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
