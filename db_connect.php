<?php
// Database connection settings
$servername = "localhost";  // XAMPP runs MySQL locally
$username   = "root";       // Default MySQL username in XAMPP
$password   = "";           // Default is blank (no password)
$dbname     = "student_db"; // Replace with your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    // Optional: Uncomment this line to see a success message when testing
    // echo "Connected successfully";
}
?>
