<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check study_athority
$user_id = $_SESSION['user_id'];
$study_authority = 0;

$stmt = $conn->prepare("SELECT study_athority FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($study_authority);
$stmt->fetch();
$stmt->close();

if ($study_authority != 1) {
    echo "<h2>Access Denied: You are not authorized to add subjects.</h2>";
    exit();
}

// Handle form submission
$success = $error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_name = trim($_POST['subject_name']);

    if (empty($subject_name)) {
        $error = "Subject name cannot be empty.";
    } else {
        // Check if subject already exists
        $check = $conn->prepare("SELECT id FROM subjects WHERE name = ?");
        $check->bind_param("s", $subject_name);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $error = "Subject already exists.";
        } else {
            $insert = $conn->prepare("INSERT INTO subjects (name) VALUES (?)");
            $insert->bind_param("s", $subject_name);
            if ($insert->execute()) {
                $success = "Subject added successfully!";
            } else {
                $error = "Something went wrong. Try again.";
            }
            $insert->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add Subject - Kaksh Sathi</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f4f4f4;
      margin: 0; padding: 40px 20px;
    }
    .container {
      max-width: 500px;
      background: white;
      margin: auto;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 12px rgba(0,0,0,0.1);
    }
    h2 {
      text-align: center;
      color: #333;
    }
    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
      margin-top: 20px;
    }
    input[type="text"] {
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 16px;
    }
    button {
      background: #28a745;
      color: white;
      padding: 10px;
      font-size: 16px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
    button:hover {
      background: #218838;
    }
    .message {
      text-align: center;
      margin-top: 10px;
      color: green;
    }
    .error {
      text-align: center;
      margin-top: 10px;
      color: red;
    }
    .back-link {
      display: block;
      text-align: center;
      margin-top: 20px;
      text-decoration: none;
      color: #007bff;
    }
    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

<div class="container">
  <h2>➕ Add New Subject</h2>

  <?php if ($success): ?>
    <p class="message"><?= htmlspecialchars($success) ?></p>
  <?php endif; ?>
  <?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="POST">
    <input type="text" name="subject_name" placeholder="Enter Subject Name" required />
    <button type="submit">Add Subject</button>
  </form>

  <a href="selfstudy.php" class="back-link">← Back to Self Study</a>
</div>

</body>
</html>
