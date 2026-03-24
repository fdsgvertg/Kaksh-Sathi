<?php
session_start();
include 'db_connect.php';
include 'location_session.php';

// Determine base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$baseUrl = rtrim($protocol . $host . $scriptDir, '/') . '/';

// Check room authority permission
$showApply = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT room_authority FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stmt->bind_result($room_authority);
    if ($stmt->fetch() && $room_authority == 1) {
        $showApply = true;
    }
    $stmt->close();
}

// Fetch rooms
// Fetch rooms sorted by area (if available)
if (isset($_SESSION['user_location']) && !empty($_SESSION['user_location'])) {
    $user_location = $_SESSION['user_location'];

    // Prioritize rooms in or near the user's area
    $stmt = $conn->prepare("
        SELECT * FROM rooms 
        ORDER BY 
            CASE 
                WHEN area LIKE CONCAT('%', ?, '%') THEN 1 
                ELSE 2 
            END,
            id DESC
    ");
    $stmt->bind_param("s", $user_location);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Default: show all rooms
    $result = $conn->query("SELECT * FROM rooms ORDER BY id DESC");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Kaksh Sathi - Rooms</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, sans-serif; }
    body { background: #f8fafc; color: #333; }
    header {
      padding: 15px 20px;
      background: #fff;
      box-shadow: 0 1px 4px rgba(0,0,0,0.1);
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    header img { height: 40px; }
    header .apply-btn {
      background: #10b981;
      color: #fff;
      padding: 10px 16px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      transition: background 0.3s ease;
    }
    header .apply-btn:hover {
      background: #059669;
    }
    main {
      padding: 57px;
    }
    .search-container {
      margin-bottom: 20px;
    }
    .search-container input[type="search"] {
      width: 100%;
      padding: 12px 20px;
      border-radius: 24px;
      border: 1px solid #ddd;
      font-size: 14px;
      outline: none;
      transition: border-color 0.3s ease;
      box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
    }
    .search-container input[type="search"]:focus {
      border-color: #10b981;
      box-shadow: 0 0 8px rgba(16,185,129,0.4);
    }
    .rooms-list {
      display: flex;
      flex-wrap: wrap;
      gap: 40px;
    }
    .room-card {
      background: #fff;
      border-radius: 17px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      width: 300px;
      overflow: hidden;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .room-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    .room-image {
      width: 100%;
      height: 180px;
      object-fit: cover;
    }
    .room-Info {
      padding: 20px;
    }
    .room-Info p {
      margin-bottom: 8px;
      font-size: 14px;
    }
    .modal {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100vw; height: 100vh;
      background: rgba(0,0,0,0.6);
      justify-content: center;
      align-items: center;
      z-index: 9999;
      padding: 20px;
    }
    .modal-content {
      background: white;
      border-radius: 12px;
      max-width: 460px;
      width: 100%;
      padding: 20px;
      position: relative;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .modal-content img {
      width: 100%;
      border-radius: 12px;
      margin-bottom: 15px;
    }
    .modal-content .Info p {
      margin: 8px 0;
      font-size: 16px;
    }
    .close {
      position: absolute;
      right: 15px;
      top: 10px;
      font-size: 28px;
      font-weight: bold;
      color: #333;
      cursor: pointer;
    }
  </style>
</head>
<body>

<!-- Custom Cursor (Optional) -->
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

<header>
  <a href="welcome.php"><img src="assets/images/logo.png" alt="Logo"></a>
  <?php if ($showApply): ?>
    <a href="apply_room.php" class="apply-btn">➕ Apply for Room</a>
  <?php endif; ?>
</header>

<main>
  <div class="search-container">
    <input type="search" id="searchInput" placeholder="Search by rent, BHK, Info..." />
  </div>

  <div class="rooms-list" id="roomsList">
    <?php while ($row = $result->fetch_assoc()):
      $photo = str_replace('\\', '/', $row['photo']);
      if (empty($photo) || !file_exists(__DIR__ . '/' . $photo)) {
          $photo = 'uploads/default.jpg';
      }
      $photoUrl = $baseUrl . ltrim($photo, '/');
      $cleanInfo = trim(preg_replace('/\s+/', ' ', $row['Info'] ?? ''));
    ?>
      <div class="room-card"
           data-contact="<?= htmlspecialchars($row['contact_info'] ?? '', ENT_QUOTES); ?>"
           data-rent="<?= htmlspecialchars($row['rent'] ?? '', ENT_QUOTES); ?>"
           data-bhk="<?= htmlspecialchars($row['bhk'] ?? '', ENT_QUOTES); ?>"
           data-photo="<?= htmlspecialchars($photoUrl, ENT_QUOTES); ?>"
           data-Info="<?= htmlspecialchars($cleanInfo, ENT_QUOTES); ?>"
      >
        <img src="<?= htmlspecialchars($photoUrl); ?>" class="room-image" alt="Room Image">
        <div class="room-Info">
          <p><strong>Info:</strong> <?= htmlspecialchars($cleanInfo); ?></p>
          <p><strong>Rent:</strong> ₹<?= htmlspecialchars($row['rent'] ?? ''); ?></p>
          <p><strong>BHK:</strong> <?= htmlspecialchars($row['bhk'] ?? ''); ?></p>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</main>

<!-- Modal -->
<div id="roomModal" class="modal" onclick="if(event.target === this) closeModal()">
  <div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <img id="modalPhoto" src="" alt="Room Image">
    <div class="Info">
      <p><strong>Info:</strong> <span id="modalInfo"></span></p>
      <p><strong>Rent:</strong> ₹<span id="modalRent"></span></p>
      <p><strong>BHK:</strong> <span id="modalBhk"></span></p>
      <p><strong>Contact:</strong> <span id="modalContact"></span></p>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.room-card').forEach(card => {
      card.addEventListener('click', () => {
        const contact = card.getAttribute('data-contact') || '(No contact info)';
        const rent = card.getAttribute('data-rent') || '(N/A)';
        const bhk = card.getAttribute('data-bhk') || '(N/A)';
        const photo = card.getAttribute('data-photo') || '';
        const Info = card.getAttribute('data-Info')?.trim() || '(No Info available)';

        openModal(contact, Info, rent, bhk, photo);
      });
    });
  });

  function openModal(contact, Info, rent, bhk, photo) {
    document.getElementById('modalPhoto').src = photo;
    document.getElementById('modalContact').textContent = contact;
    document.getElementById('modalInfo').textContent = Info;
    document.getElementById('modalRent').textContent = rent;
    document.getElementById('modalBhk').textContent = bhk;
    document.getElementById('roomModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('roomModal').style.display = 'none';
  }

  const searchInput = document.getElementById('searchInput');
  searchInput.addEventListener('input', () => {
    const term = searchInput.value.trim().toLowerCase();
    const cards = document.querySelectorAll('.room-card');

    cards.forEach(card => {
      const text = card.innerText.toLowerCase().replace(/\s+/g, ' ');
      card.style.display = text.includes(term) ? 'block' : 'none';
    });
  });
</script>

</body>
</html>
