<?php
session_start();
include 'db_connect.php';

// Fetch mates with user info
$query = "SELECT m.*, u.name AS student_name, u.year_of_study 
          FROM mates m 
          JOIN users u ON m.user_id = u.id 
          ORDER BY m.id DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kaksh Sathi - Mates</title>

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

  <style>
    body {
      font-family: Arial, sans-serif;
      background: #fafafa;
      margin: 0;
      padding: 20px;
    }
    h1 {
      text-align: center;
      color: #262626;
      margin-bottom: 20px;
    }
    .mates-container {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 20px;
    }
    .mate-card {
      background: #fff;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      transition: transform 0.2s ease;
      cursor: pointer;
      width: 100%;
      max-width: 280px;
    }
    .mate-card:hover {
      transform: translateY(-4px);
    }
    .mate-card img {
      width: 100%;
      height: 200px;
      object-fit: cover;
      background: #ddd;
    }
    .info {
      padding: 15px;
    }
    .info p {
      margin: 5px 0;
      color: #333;
    }
    .add-btn {
      display: block;
      text-align: center;
      margin-bottom: 20px;
    }
    .add-btn a {
      text-decoration: none;
      background: #3897f0;
      color: #fff;
      padding: 10px 20px;
      border-radius: 6px;
      font-weight: bold;
    }
    .add-btn a:hover {
      background: #287dc1;
    }

    .home-button img {
      height: 40px;
      margin-bottom: 10px;
    }

    /* Modal styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0; top: 0;
      width: 90%; height: 100%;
      background-color: rgba(0,0,0,0.5);
      justify-content: center;
      align-items: center;
      padding: 20px;
    }
    .modal-content {
      background: #fff;
      padding: 20px;
      border-radius: 10px;
      max-width: 400px;
      width: 100%;
    }
    .close {
      float: right;
      font-size: 20px;
      cursor: pointer;
      color: #666;
    }
    .close:hover { color: #000; }

    @media screen and (max-width: 600px) {
      .mate-card {
        max-width: 100%;
      }
      .modal-content {
        max-width: 95%;
      }
      body {
        padding: 10px;
      }
    }
  </style>
</head>
<body>

<a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>

<h1>Mates</h1>

<div class="add-btn">
  <a href="apply_mate.php">➕ Apply for Mates</a>
</div>

<div class="mates-container">
<?php while($row = $result->fetch_assoc()): 
  $photo = str_replace('\\', '/', $row['photo']); // fix slashes
  if (!file_exists(__DIR__ . '/' . $photo) || empty($photo)) {
    $photo = 'uploads/default.jpg';
  }
?>
  <div class="mate-card" onclick="openModal(
    '<?php echo htmlspecialchars($row['student_name']); ?>',
    '<?php echo htmlspecialchars($row['year_of_study']); ?>',
    '<?php echo $row['distance_km']; ?>',
    '<?php echo $row['rent']; ?>',
    '<?php echo $row['bhk']; ?>',
    '<?php echo htmlspecialchars($photo); ?>'
  )">
    <img src="<?php echo htmlspecialchars($photo); ?>" alt="Mate Photo">
    <div class="info">
      <p><strong><?php echo htmlspecialchars($row['student_name']); ?></strong></p>
      <p>Year: <?php echo htmlspecialchars($row['year_of_study']); ?></p>
    </div>
  </div>
<?php endwhile; ?>
</div>

<!-- Modal -->
<div id="mateModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <img id="modalPhoto" src="" alt="Room Photo" style="width:100%;border-radius:8px;margin-bottom:10px;">
    <p><strong>Name:</strong> <span id="modalName"></span></p>
    <p><strong>Year of Study:</strong> <span id="modalYear"></span></p>
    <p><strong>Distance:</strong> <span id="modalDistance"></span> km</p>
    <p><strong>Rent:</strong> ₹<span id="modalRent"></span></p>
    <p><strong>BHK:</strong> <span id="modalBhk"></span></p>
  </div>
</div>

<script>
function openModal(name, year, distance, rent, bhk, photo) {
  document.getElementById('modalName').innerText = name;
  document.getElementById('modalYear').innerText = year;
  document.getElementById('modalDistance').innerText = distance;
  document.getElementById('modalRent').innerText = rent;
  document.getElementById('modalBhk').innerText = bhk;
  document.getElementById('modalPhoto').src = photo;
  document.getElementById('mateModal').style.display = 'flex';
}
function closeModal() {
  document.getElementById('mateModal').style.display = 'none';
}
window.onclick = function(event) {
  const modal = document.getElementById('mateModal');
  if (event.target === modal) {
    modal.style.display = 'none';
  }
};
</script>

</body>
</html>
