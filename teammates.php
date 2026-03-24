<?php
session_start();
require 'db_connect.php'; // make sure this uses mysqli: $conn = new mysqli(...);

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// Handle profile submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = $_POST['name'];
  $skills = $_POST['skills'];
  $bio = $_POST['bio'];
  $contact = $_POST['contact'];

  // Check if user already has a profile
  $check = $conn->prepare("SELECT id FROM teammates WHERE user_id = ?");
  $check->bind_param("i", $user_id);
  $check->execute();
  $check->store_result();

  if ($check->num_rows > 0) {
    $stmt = $conn->prepare("UPDATE teammates SET name=?, skills=?, bio=?, contact=? WHERE user_id=?");
    $stmt->bind_param("ssssi", $name, $skills, $bio, $contact, $user_id);
    $stmt->execute();
    $message = "Profile updated!";
  } else {
    $stmt = $conn->prepare("INSERT INTO teammates (user_id, name, skills, bio, contact) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $name, $skills, $bio, $contact);
    $stmt->execute();
    $message = "Profile created!";
  }
}

// Search filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
if (!empty($search)) {
  $stmt = $conn->prepare("SELECT * FROM teammates WHERE skills LIKE ?");
  $like = "%$search%";
  $stmt->bind_param("s", $like);
} else {
  $stmt = $conn->prepare("SELECT * FROM teammates");
}
$stmt->execute();
$result = $stmt->get_result();
$profiles = $result->fetch_all(MYSQLI_ASSOC);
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
  <title>Teammates</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f7f8fc; margin:0; padding:0; }
    h1 { text-align:center; margin:1.5rem 0; color:#4a4a8c; }
    form { max-width:500px; margin:1rem auto; background:white; padding:1.5rem; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
    input, textarea { width:100%; margin:0.5rem 0; padding:0.7rem; border:1px solid #ccc; border-radius:8px; }
    button { background:#4a4a8c; color:white; padding:0.7rem 1.2rem; border:none; border-radius:8px; cursor:pointer; }
    .message { text-align:center; color:green; }
    .search-bar { max-width:400px; margin:1rem auto; text-align:center; }
    .profiles { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:1rem; max-width:1000px; margin:2rem auto; padding:0 1rem; }
    .card { background:white; border-radius:12px; padding:1rem; box-shadow:0 4px 12px rgba(0,0,0,0.08); transition:transform 0.2s; }
    .card:hover { transform:translateY(-5px); }
    .skills { font-weight:bold; color:#4a4a8c; margin-bottom:0.5rem; }
    .contact { font-size:0.9rem; color:#555; }
  </style>
</head>
<body><a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>
  <h1>Find Your Teammates</h1>
  <?php if ($message) echo "<p class='message'>$message</p>"; ?>

  <form method="POST">
    <h2>Create/Update Your Profile</h2>
    <input type="text" name="name" placeholder="Your Name" required>
    <input type="text" name="skills" placeholder="Skills (comma-separated)" required>
    <textarea name="bio" placeholder="Short Bio"></textarea>
    <input type="text" name="contact" placeholder="Contact Info (email or phone)" required>
    <button type="submit">Save Profile</button>
  </form>

  <div class="search-bar">
    <form method="GET">
      <input type="text" name="search" placeholder="Search by skill..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit">Search</button>
    </form>
  </div>

  <div class="profiles">
    <?php foreach ($profiles as $p): ?>
      <div class="card">
        <h3><?= htmlspecialchars($p['name']) ?></h3>
        <div class="skills"><?= htmlspecialchars($p['skills']) ?></div>
        <p><?= nl2br(htmlspecialchars($p['bio'])) ?></p>
        <div class="contact">📧 <?= htmlspecialchars($p['contact']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</body>
</html>
