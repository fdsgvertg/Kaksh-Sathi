<?php
session_start();
include 'db_connect.php';
include 'location_session.php';

$result = $conn->query("SELECT v.*, u.name AS poster 
                        FROM vehicles v 
                        JOIN users u ON v.user_id = u.id 
                        ORDER BY v.created_at DESC");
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
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Kaksh Sathi - Rental Vehicles</title>
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
      padding: 0;
      background: #f8fafc;
      color: #333;
    }
    h2 {
      text-align: center;
      margin-top: 1.5rem;
      font-size: 1.8rem;
      color: #1f2937;
    }
    .add-button {
      display: block;
      margin: 1rem auto;
      background: #3b82f6;
      color: #fff;
      border: none;
      padding: 0.6rem 1.2rem;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      text-align: center;
      width: fit-content;
      transition: background 0.3s ease;
    }
    .add-button:hover {
      background: #2563eb;
    }
    .vehicle-grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 20px;
      padding: 20px;
    }
    .vehicle-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      width: 260px;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .vehicle-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }
    .vehicle-card img {
      width: 100%;
      height: 160px;
      object-fit: cover;
    }
    .vehicle-card .details {
      padding: 15px;
    }
    .vehicle-card h3 {
      margin: 0 0 8px;
      font-size: 1.1rem;
      color: #111827;
    }
    .vehicle-card p {
      margin: 4px 0;
      font-size: 0.9rem;
      color: #4b5563;
    }
    .poster {
      font-size: 0.85rem;
      color: #6b7280;
      margin-top: 6px;
      display: block;
    }
  </style>
</head>
<body>
<a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>

<h2>Rental Vehicles</h2>

<?php if(isset($_SESSION['user_id'])): 
  $stmt = $conn->prepare("SELECT is_vehicle_admin FROM users WHERE id=?");
  $stmt->bind_param("i", $_SESSION['user_id']);
  $stmt->execute();
  $stmt->bind_result($is_admin);
  $stmt->fetch();
  $stmt->close();
  if($is_admin): ?>
    <a class="add-button" href="post_vehicle.php">➕ Post a Vehicle</a>
<?php endif; endif; ?>

<div class="vehicle-grid">
  <?php while($row = $result->fetch_assoc()): ?>
    <div class="vehicle-card">
      <img src="<?php echo htmlspecialchars($row['photo']); ?>" alt="Vehicle">
      <div class="details">
        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
        <p><strong>Rent/Day:</strong> ₹<?php echo htmlspecialchars($row['rent_day']); ?></p>
        <p><strong>Rent/Month:</strong> ₹<?php echo htmlspecialchars($row['rent_month']); ?></p>
        <p><strong>Contact:</strong> <?php echo htmlspecialchars($row['contact_info']); ?></p>
        <span class="poster">Posted by: <?php echo htmlspecialchars($row['name']); ?></span>
      </div>
    </div>
  <?php endwhile; ?>
</div>

</body>
</html>
