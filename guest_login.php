<?php
session_start();
include 'db_connect.php'; // Make sure this connects to student_db

$username = "Guest";
$plainPassword = "Guest";

// Fetch guest user from database
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    // Check if password matches (hashed or plain text)
    if ($user['password'] === $plainPassword || password_verify($plainPassword, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header("Location: welcome.php");
        exit();
    } else {
        echo "❌ Password mismatch: the password stored in the database doesn't match 'guest'.";
    }
} else {
    echo "❌ Username 'guest' was not found in the users table.";
}
?>
