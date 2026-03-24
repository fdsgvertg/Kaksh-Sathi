<?php
// Enable error display for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db_connect.php';

$error = "";
$success = "";

// ✅ Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $error = "Error: You must be logged in to apply for mates.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id  = $_SESSION['user_id'];
    $distance = trim($_POST['distance_km'] ?? '');
    $rent     = trim($_POST['rent'] ?? '');
    $bhk      = trim($_POST['bhk'] ?? '');
    $photo    = null;

    // Validate fields
    if (empty($distance) || empty($rent) || empty($bhk) || empty($_FILES['photo']['name'])) {
        $error = "Please fill out all required fields.";
    } else {
        // Upload photo
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $photo = $upload_dir . basename($_FILES['photo']['name']);

        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo)) {
            $error = "Error uploading file.";
        } else {
            // Insert into database
            $stmt = $conn->prepare(
                "INSERT INTO mates (user_id, distance_km, rent, bhk, photo) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("iddds", $user_id, $distance, $rent, $bhk, $photo);

            if ($stmt->execute()) {
                $success = "Mate listing added successfully!";
            } else {
                $error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<!-- Custom Breezy Cursor -->
<style>
  body { cursor: none; }
  .cursor {
    position: fixed;
    top: 0;
    left: 0;
    width: 48px;
    height: 48px;
    background: url('cursor.png') no-repeat center/contain;
    pointer-events: none;
    transform: translate(-50%, -50%);
    z-index: 9999;
  }
  .trail {
    position: fixed;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.3);
    pointer-events: none;
    opacity: 0.7;
    transition: opacity 0.4s ease-out, transform 0.4s ease-out;
    z-index: 9998;
  }
</style>

<script>
document.addEventListener("DOMContentLoaded", () => {
  // Main cursor element
  const cursor = document.createElement('div');
  cursor.className = 'cursor';
  document.body.appendChild(cursor);

  let mouseX = 0, mouseY = 0, posX = 0, posY = 0;

  // Track mouse and create breeze trail
  document.addEventListener('mousemove', e => {
    mouseX = e.clientX;
    mouseY = e.clientY;

    const trail = document.createElement('div');
    trail.className = 'trail';
    trail.style.left = mouseX + 'px';
    trail.style.top = mouseY + 'px';
    document.body.appendChild(trail);

    const driftX = (Math.random() - 0.5) * 20;
    const driftY = (Math.random() - 0.5) * 20;
    setTimeout(() => {
      trail.style.opacity = '0';
      trail.style.transform = `translate(${driftX}px, ${driftY}px) scale(0.5)`;
      setTimeout(() => trail.remove(), 400);
    }, 40);
  });

  // Smooth follow animation
  function animate() {
    posX += (mouseX - posX) * 0.15;
    posY += (mouseY - posY) * 0.15;
    cursor.style.transform = `translate(${posX}px, ${posY}px)`;
    requestAnimationFrame(animate);
  }
  animate();
});
</script>
<!-- End Custom Breezy Cursor -->

  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Apply for Mates</title>
  <style>
    body { font-family: Arial, sans-serif; text-align: center; margin-top: 40px; }
    form { display: inline-block; padding: 20px; border: 1px solid #ccc; border-radius: 10px; }
    input, button { display: block; margin: 10px auto; padding: 8px; width: 80%; }
    button { background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
    button:hover { background-color: #0056b3; }
    .error { color: red; margin-bottom: 15px; }
    .success { color: green; margin-bottom: 15px; }
  </style>
</head>
<body>
<a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>
  <h2>Apply for a Mate</h2>

  <?php if (!empty($error)): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <?php if (isset($_SESSION['user_id'])): ?>
    <form method="POST" enctype="multipart/form-data">
      <input type="number" step="0.1" name="distance_km" placeholder="Distance from University (km)" required>
      <input type="number" name="rent" placeholder="Rent (₹)" required>
      <input type="number" name="bhk" placeholder="BHK" required>
      <input type="file" name="photo" accept="image/*" required>
      <button type="submit">Submit</button>
    </form>
  <?php endif; ?>
</body>
</html>
