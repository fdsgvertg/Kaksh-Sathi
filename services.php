<?php
session_start();
include 'db_connect.php';
include 'location_session.php';

// Fetch all food services
$result = $conn->query("SELECT f.*, u.name AS poster 
                        FROM services f
                        JOIN users u ON f.user_id = u.id
                        ORDER BY f.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Food Services</title>

  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f8fafc;
      margin: 0;
      padding: 0;
      color: #333;
      cursor: none;
    }

    /* Centered Home Logo */
    .home-logo {
      position: fixed;
      top: 10px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 10001;
      text-align: center;
    }

    .home-logo img {
      height: 60px;
    }

    h2 {
      text-align: center;
      margin-top: 100px; /* Adjusted to avoid logo overlap */
      font-size: 1.8rem;
      color: #1f2937;
    }

    .add-button {
      display: block;
      margin: 1rem auto;
      background: #10b981;
      color: #fff;
      padding: 0.6rem 1.2rem;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      transition: background 0.3s ease;
      width: fit-content;
    }

    .add-button:hover {
      background: #059669;
    }

    .grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 20px;
      padding: 20px;
    }

    .card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
      width: 260px;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      cursor: pointer;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }

    .card img {
      width: 100%;
      height: 160px;
      object-fit: cover;
    }

    .details {
      padding: 15px;
    }

    .details h3 {
      margin: 0 0 8px;
      font-size: 1.1rem;
      color: #111827;
    }

    .details p {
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

    /* Custom Cursor */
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

    /* Modal */
    .modal {
      position: fixed;
      z-index: 10000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0, 0, 0, 0.6);
      display: none;
      align-items: center;
      justify-content: center;
    }

    .modal-content {
      background-color: #fff;
      padding: 20px 30px;
      border-radius: 12px;
      width: 90%;
      max-width: 500px;
      position: relative;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .modal-content img {
      width: 100%;
      height: 200px;
      object-fit: cover;
      border-radius: 8px;
    }

    .modal-content h3 {
      margin-top: 15px;
      color: #111827;
    }

    .modal-content p {
      margin: 8px 0;
      color: #374151;
    }

    .modal .close {
      position: absolute;
      top: 12px;
      right: 16px;
      font-size: 24px;
      color: #888;
      cursor: pointer;
    }

    .modal .close:hover {
      color: #000;
    }
  </style>
</head>
<body>

<!-- Custom Cursor Script -->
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

<!-- ✅ Centered Logo -->
<a href="welcome.php" class="home-logo">
  <img src="assets/images/logo2.png" alt="Logo">
</a>

<h2>Services</h2>

<?php if (isset($_SESSION['user_id'])):
  $stmt = $conn->prepare("SELECT is_services_admin FROM users WHERE id=?");
  $stmt->bind_param("i", $_SESSION['user_id']);
  $stmt->execute();
  $stmt->bind_result($is_admin);
  $stmt->fetch();
  if ($is_admin): ?>
    <a class="add-button" href="post_services.php">➕ Add Service</a>
<?php endif; endif; ?>

<!-- Cards Grid -->
<div class="grid">
  <?php while ($row = $result->fetch_assoc()): ?>
    <div class="card" onclick="showModal(this)"
         data-name="<?php echo htmlspecialchars($row['name']); ?>"
         data-type="<?php echo htmlspecialchars($row['type']); ?>"
         data-hours="<?php echo htmlspecialchars($row['open_hours']); ?>"
         data-image="<?php echo htmlspecialchars($row['menu_photo']); ?>"
         data-poster="<?php echo htmlspecialchars($row['poster']); ?>">
      <img src="<?php echo htmlspecialchars($row['menu_photo']); ?>" alt="Menu">
      <div class="details">
        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
        <p><strong>Type:</strong> <?php echo htmlspecialchars($row['type']); ?></p>
        <p><strong>Description:</strong> <?php echo htmlspecialchars($row['open_hours']); ?></p>
        <span class="poster">Posted by: <?php echo htmlspecialchars($row['poster']); ?></span>
      </div>
    </div>
  <?php endwhile; ?>
</div>

<!-- Modal -->
<div id="foodModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <img id="modalImage" src="" alt="Menu Image">
    <h3 id="modalName"></h3>
    <p><strong>Type:</strong> <span id="modalType"></span></p>
    <p><strong>Description:</strong> <span id="modalHours"></span></p>
    <p class="poster"><strong>Posted by:</strong> <span id="modalPoster"></span></p>
  </div>
</div>

<!-- Modal Script -->
<script>
  function showModal(el) {
    document.getElementById('modalImage').src = el.dataset.image;
    document.getElementById('modalName').textContent = el.dataset.name;
    document.getElementById('modalType').textContent = el.dataset.type;
    document.getElementById('modalHours').textContent = el.dataset.hours;
    document.getElementById('modalPoster').textContent = el.dataset.poster;
    document.getElementById('foodModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('foodModal').style.display = 'none';
  }
</script>

</body>
</html>
