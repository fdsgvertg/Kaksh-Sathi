<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check study authority
$user_id = $_SESSION['user_id'];
$study_authority = 0;
$stmt = $conn->prepare("SELECT study_athority FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($study_authority);
$stmt->fetch();
$stmt->close();

if ($study_authority != 1) {
    echo "<h2>Access Denied: You are not authorized to add modules.</h2>";
    exit();
}

// Fetch subjects for dropdown
$subjects = $conn->query("SELECT * FROM subjects");

// Handle form submission
$success = $error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = intval($_POST['subject_id']);
    $module_name = trim($_POST['module_name']);
    $drive_link = trim($_POST['drive_link']);

    if (empty($subject_id) || empty($module_name) || empty($drive_link)) {
        $error = "All fields are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO modules (subject_id, module_name, drive_link) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $subject_id, $module_name, $drive_link);
        if ($stmt->execute()) {
            $success = "Module added successfully.";
        } else {
            $error = "Something went wrong.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Module - Kaksh Sathi</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #f2f2f2;
      padding: 20px;
    }
    .container {
      max-width: 550px;
      background: white;
      margin: auto;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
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
    label {
      font-weight: bold;
    }
    select, input[type="text"], input[type="url"] {
      padding: 10px;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 15px;
    }
    button {
      background: #007bff;
      color: white;
      padding: 10px;
      font-size: 16px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
    button:hover {
      background: #0056b3;
    }
    .success { color: green; text-align: center; }
    .error { color: red; text-align: center; }
    .back-link {
      display: block;
      text-align: center;
      margin-top: 15px;
      color: #007bff;
      text-decoration: none;
    }
    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

<div class="container">
  <h2>➕ Add Module</h2>

  <?php if ($success): ?>
    <p class="success"><?= htmlspecialchars($success) ?></p>
  <?php endif; ?>
  <?php if ($error): ?>
    <p class="error"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="POST">
    <label for="subject_id">Subject</label>
    <select name="subject_id" id="subject_id" required>
      <option value="">-- Select Subject --</option>
      <?php while($sub = $subjects->fetch_assoc()): ?>
        <option value="<?= $sub['id']; ?>"><?= htmlspecialchars($sub['name']); ?></option>
      <?php endwhile; ?>
    </select>

    <label for="module_name">Module Name</label>
    <input type="text" name="module_name" id="module_name" required placeholder="Enter module title" />

    <label for="drive_link">Google Drive Link</label>
    <input type="url" name="drive_link" id="drive_link" required placeholder="https://drive.google.com/..." />

    <button type="submit">Add Module</button>
  </form>

  <a href="selfstudy.php" class="back-link">← Back to Self Study</a>
</div>

</body>
</html>
