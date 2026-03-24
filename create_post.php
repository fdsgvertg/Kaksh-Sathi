<?php
session_start();
include 'db_connect.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    die("Error: You must be logged in to access this page.");
}

// Fetch user and check authorization
$user_id = $_SESSION['user_id'];
$user_q = $conn->query("SELECT username, is_authorized FROM users WHERE id=$user_id");
$user = $user_q->fetch_assoc();
if (!$user || $user['is_authorized'] != 1) {
    die("Error: You are not authorized to create posts.");
}

$error = "";
$success = "";

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_FILES['media']['name']) && !empty($_POST['caption'])) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $file_name = basename($_FILES['media']['name']);
        $target_path = $upload_dir . time() . "_" . $file_name;

        if (move_uploaded_file($_FILES['media']['tmp_name'], $target_path)) {
            $caption = $conn->real_escape_string($_POST['caption']);
            $stmt = $conn->prepare("INSERT INTO information_posts (user_id, media_path, caption) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $target_path, $caption);
            if ($stmt->execute()) {
                $success = "Post created successfully!";
            } else {
                $error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Error uploading file.";
        }
    } else {
        $error = "Please select a media file and write a caption.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Post</title>
  <style>
    body { font-family: Arial, sans-serif; background:#fafafa; margin:0; padding:20px; }
    .container { max-width:600px; margin:0 auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 0 10px rgba(0,0,0,0.1); }
    h2 { text-align:center; }
    .message { text-align:center; margin-bottom:10px; color:red; }
    .success { color:green; }
    input, textarea, button { width:100%; margin:5px 0; padding:8px; }
  </style>
</head>
<body>
<div class="container">
  <h2>Create New Post</h2>
  <p>Logged in as: <strong>@<?= htmlspecialchars($user['username']) ?></strong></p>

  <?php if (!empty($error)): ?>
    <div class="message"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="message success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
    <label>Select Image/Video:</label>
    <input type="file" name="media" accept="image/*,video/*" required>
    
    <label>Caption/Description:</label>
    <textarea name="caption" placeholder="Write something about your post..." required></textarea>

    <button type="submit">Create Post</button>
  </form>

  <p style="text-align:center; margin-top:10px;">
    <a href="information.php">← Back to Information Feed</a>
  </p>
</div>
</body>
</html>
