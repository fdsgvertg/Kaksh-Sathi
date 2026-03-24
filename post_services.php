<?php
session_start();
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user_id'])) { die("Unauthorized"); }

  $name = $_POST['name'];
  $type = $_POST['type'];
  $open_hours = $_POST['open_hours'];

  // Upload menu photo
  $targetDir = "uploads/";
  if (!is_dir($targetDir)) { mkdir($targetDir); }
  $fileName = time() . "_" . basename($_FILES["menu_photo"]["name"]);
  $targetFile = $targetDir . $fileName;

  if (move_uploaded_file($_FILES["menu_photo"]["tmp_name"], $targetFile)) {
    $stmt = $conn->prepare("INSERT INTO services (user_id, name, type, open_hours, menu_photo) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issss", $_SESSION['user_id'], $name, $type, $open_hours, $targetFile);
    $stmt->execute();
    header("Location: services.php");
    exit();
  } else {
    echo "Error uploading menu photo.";
  }
}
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

  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Add Service</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f8fafc; padding:20px; }
    form { max-width:400px; margin:auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.08);}
    label { font-weight:600; display:block; margin-top:10px; }
    input, select { width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:6px;}
    button { background:#10b981; color:#fff; border:none; padding:10px; margin-top:15px; width:100%; border-radius:6px; cursor:pointer;}
    button:hover { background:#059669; }
  </style>
</head>
<body><a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>
  <h2 style="text-align:center;">Add Service</h2>
  <form action="post_services.php" method="POST" enctype="multipart/form-data">
    <label>Name of Hotel/Tiffin Service</label>
    <input type="text" name="name" required>

    <label>Restaurant Type</label>
    <select name="type" required>
      <option value="">Select</option>
      <option value="Laundry">Press</option>
      <option value="Stationary">Stationary</option>
      <option value="Furniture">Furniture</option>
      <option value="All">All in one</option>
    </select>

    <label>Open Hours</label>
    <input type="text" name="open_hours" placeholder="e.g. 8 AM - 10 PM" required>

    <label>Menu Photo</label>
    <input type="file" name="menu_photo" accept="image/*" required>

    <button type="submit">Submit</button>
  </form>
</body>
</html>
