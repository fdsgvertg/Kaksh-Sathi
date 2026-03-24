<?php
session_start();
include 'db_connect.php';

// Authorization check
if (!isset($_SESSION['user_id'])) {
    die("Error: You must be logged in.");
}
$stmt = $conn->prepare("SELECT is_vehicle_admin FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($is_admin);
$stmt->fetch();
$stmt->close();
if (!$is_admin) {
    die("Error: You are not authorized to post vehicles.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $rent_day = $_POST['rent_day'];
    $rent_month = $_POST['rent_month']; // string
    $contact_info = $_POST['contact_info'];
    $area = $_POST['area']; // ✅ new field
    $photo = '';

    // Handle photo upload
    if (!empty($_FILES['photo']['name'])) {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $photo = $upload_dir . basename($_FILES['photo']['name']);
        move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
    }

    // ✅ Include area in the database insert
    $stmt = $conn->prepare("INSERT INTO vehicles (user_id, photo, title, rent_day, rent_month, contact_info, area) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $_SESSION['user_id'], $photo, $title, $rent_day, $rent_month, $contact_info, $area);

    if($stmt->execute()){
        header("Location: vehicals.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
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
  const cursor = document.createElement('div');
  cursor.className = 'cursor';
  document.body.appendChild(cursor);

  let mouseX = 0, mouseY = 0, posX = 0, posY = 0;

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
  <title>Post Vehicle</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: linear-gradient(135deg, #eef2f3, #cfd9df);
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    h2 {
      margin-top: 40px;
      font-size: 2rem;
      color: #333;
    }
    .form-card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.1);
      padding: 30px;
      width: 90%;
      max-width: 450px;
      margin-top: 20px;
    }
    label {
      font-weight: bold;
      display: block;
      margin: 15px 0 5px;
      color: #444;
    }
    input[type="text"],
    input[type="number"],
    input[type="file"] {
      width: 100%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 1rem;
    }
    button {
      background-color: #3498db;
      color: white;
      border: none;
      padding: 12px 20px;
      font-size: 1rem;
      border-radius: 8px;
      margin-top: 20px;
      cursor: pointer;
      width: 100%;
      transition: background 0.3s ease;
    }
    button:hover {
      background-color: #2980b9;
    }
  </style>
</head>
<body>
<a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>
  <h2>🚗 Post a Rental Vehicle</h2>
  <div class="form-card">
    <form method="POST" enctype="multipart/form-data">
      <label for="title">Vehicle Title:</label>
      <input type="text" name="title" id="title" required>

      <label for="rent_day">Rent/Day (₹):</label>
      <input type="number" step="0.01" name="rent_day" id="rent_day" required>

      <label for="rent_month">Rent/Month (₹):</label>
      <input type="text" name="rent_month" id="rent_month" required>

      <label for="contact_info">Contact Info:</label>
      <input type="text" name="contact_info" id="contact_info" placeholder="Phone or Email" required>

      <!-- ✅ New Area Field -->
      <label for="area">Area / Location:</label>
      <input type="text" name="area" id="area" placeholder="e.g. Ranjhi, Jabalpur" required>

      <label for="photo">Vehicle Photo:</label>
      <input type="file" name="photo" id="photo" accept="image/*" required>

      <button type="submit">➕ Post Vehicle</button>
    </form>
  </div>
</body>
</html>
