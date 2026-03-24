<?php
include 'db_connect.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect form data
    $name     = $_POST['name'];
    $age      = $_POST['age'];
    $branch   = $_POST['branch'];
    $batch    = $_POST['batch']; // ✅ Added
    $year     = $_POST['year_of_study'];
    $email    = $_POST['email'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Hash password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // ✅ Updated SQL query to include batch
    $sql = "INSERT INTO users (name, age, branch, batch, year_of_study, email, username, password)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sissssss', $name, $age, $branch, $batch, $year, $email, $username, $hashed_password);

    if ($stmt->execute()) {
        // ✅ Start session and redirect to welcome page
        $_SESSION['username'] = $username;
        header("Location: welcome.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
