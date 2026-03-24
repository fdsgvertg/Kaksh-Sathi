<?php
session_start();
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['user_id'])) { die("Unauthorized"); }

  $name = $_POST['name']; // ✅ New field
  $description = $_POST['description'];
  $price = $_POST['price'];
  $area = $_POST['area'];
  $location_link = $_POST['location_link'];

  // Upload menu photo
  $targetDir = "uploads/";
  if (!is_dir($targetDir)) { mkdir($targetDir); }
  $fileName = time() . "_" . basename($_FILES["menu_photo"]["name"]);
  $targetFile = $targetDir . $fileName;

  if (move_uploaded_file($_FILES["menu_photo"]["tmp_name"], $targetFile)) {
    // ✅ Insert with new columns
    $stmt = $conn->prepare("INSERT INTO food_services (user_id, name, media_path, description, price, area, location_link) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param("isssdss", $_SESSION['user_id'], $name, $targetFile, $description, $price, $area, $location_link);
    $stmt->execute();

    header("Location: food.php");
    exit();
  } else {
    echo "Error uploading menu photo.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Add Food Service</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f8fafc; padding:20px; }
    form { max-width:400px; margin:auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.08);}
    label { font-weight:600; display:block; margin-top:10px; }
    input, textarea { width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:6px;}
    button { background:#10b981; color:#fff; border:none; padding:10px; margin-top:15px; width:100%; border-radius:6px; cursor:pointer;}
    button:hover { background:#059669; }
  </style>
</head>
<body>
<a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>

  <h2 style="text-align:center;">Add Food Service</h2>
  <form action="post_food.php" method="POST" enctype="multipart/form-data">

    <!-- ✅ New Name input -->
    <label>Name of Hotel / Tiffin Service</label>
    <input type="text" name="name" placeholder="e.g. Anand Bhojnalaya" required>

    <label>Description</label>
    <textarea name="description" placeholder="Brief about your food service" required></textarea>

    <label>Price (₹)</label>
    <input type="number" step="0.01" name="price" placeholder="e.g. 150" required>

    <label>Area</label>
    <input type="text" name="area" placeholder="e.g. Ranjhi, Jabalpur" required>

    <label>Google Maps Location Link</label>
    <input type="url" name="location_link" placeholder="https://maps.google.com/..." required>

    <label>Menu Photo</label>
    <input type="file" name="menu_photo" accept="image/*" required>

    <button type="submit">Submit</button>
  </form>
</body>
</html>
