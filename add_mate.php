<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $distance = $_POST['distance'];
  $rent = $_POST['rent'];
  $bhk = $_POST['bhk'];
  $user_id = $_SESSION['user_id'];

  // Handle file upload
  $photo = '';
  if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
    $targetDir = "uploads/";
    $fileName = basename($_FILES['photo']['name']);
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
      $photo = $targetFile;
    }
  }

  // Insert into mates table
  $stmt = $conn->prepare("INSERT INTO mates (user_id, photo, distance_km, rent, bhk) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("issds", $user_id, $photo, $distance, $rent, $bhk);
  $stmt->execute();

  header("Location: mates.php");
  exit();
}
?>

<!DOCTYPE html>
<html>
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

  <title>Add Mate</title>
  <style>
    form { max-width: 400px; margin: 20px auto; background: #f9f9f9; padding: 20px; border-radius: 10px; }
    input, button { display: block; width: 100%; margin-bottom: 15px; padding: 10px; }
  </style>
</head>
<body>
  <h2 style="text-align:center;">Add Your Room for Mates</h2>
  <form action="" method="post" enctype="multipart/form-data">
    <label>Distance from University (km):</label>
    <input type="number" step="0.01" name="distance" required>
    <label>Rent (₹):</label>
    <input type="number" step="0.01" name="rent" required>
    <label>BHK:</label>
    <input type="text" name="bhk" required>
    <label>Room Photo:</label>
    <input type="file" name="photo" accept="image/*" required>
    <button type="submit">Submit</button>
  </form>
</body>
</html>
