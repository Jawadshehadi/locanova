<?php
// Database connection settings
$servername = "localhost";
$username = "root";       // Default for XAMPP
$password = "";           // Default empty password
$dbname = "local_services_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// Optional: echo "Connected successfully"; // For debugging
?>
