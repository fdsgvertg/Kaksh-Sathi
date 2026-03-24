<?php
session_start();
include 'db_connect.php';
include 'location_session.php';

// Fetch food services sorted by location (if available)
if (isset($_SESSION['user_location']) && !empty($_SESSION['user_location'])) {
    $user_location = $_SESSION['user_location'];

    $stmt = $conn->prepare("
        SELECT f.*, u.name AS poster 
        FROM food_services f
        JOIN users u ON f.user_id = u.id
        ORDER BY 
            CASE 
                WHEN f.area LIKE CONCAT('%', ?, '%') THEN 1 
                ELSE 2 
            END,
            f.created_at DESC
    ");
    $stmt->bind_param("s", $user_location);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT f.*, u.name AS poster 
        FROM food_services f
        JOIN users u ON f.user_id = u.id
        ORDER BY f.created_at DESC
    ");
}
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

  .home-logo {
    position: fixed;
    top: 10px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 10001;
    text-align: center;
  }

  .home-logo img { height: 60px; }

  h2 {
    text-align: center;
    margin-top: 100px;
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

  .add-button:hover { background: #059669; }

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

  .details { padding: 15px; }

  .details h3 {
    margin: 0 0 8px;
    font-size: 1.1rem;
    color: #111827;
  }

  .details p { margin: 4px 0; font-size: 0.9rem; color: #4b5563; }

  .poster { font-size: 0.85rem; color: #6b7280; margin-top: 6px; display: block; }

  .view-location-btn {
    display: inline-block;
    margin-top: 10px;
    background: #2563eb;
    color: #fff;
    padding: 6px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.9rem;
    transition: background 0.2s ease;
  }

  .view-location-btn:hover { background: #1d4ed8; }

  /* Modal */
  .modal {
    position: fixed;
    z-index: 10000;
    left: 0; top: 0;
    width: 100%; height: 100%;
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

  .modal-content img { width: 100%; height: 200px; object-fit: cover; border-radius: 8px; }
  .modal-content h3 { margin-top: 15px; color: #111827; }
  .modal-content p { margin: 8px 0; color: #374151; }
  .modal .close { position: absolute; top: 12px; right: 16px; font-size: 24px; color: #888; cursor: pointer; }
  .modal .close:hover { color: #000; }
</style>
</head>
<body>

<!-- Centered Logo -->
<a href="welcome.php" class="home-logo">
  <img src="assets/images/logo2.png" alt="Logo">
</a>

<h2>Food Services</h2>

<?php if (isset($_SESSION['user_id'])):
  $stmt = $conn->prepare("SELECT is_food_admin FROM users WHERE id=?");
  $stmt->bind_param("i", $_SESSION['user_id']);
  $stmt->execute();
  $stmt->bind_result($is_admin);
  $stmt->fetch();
  if ($is_admin): ?>
    <a class="add-button" href="post_food.php">➕ Add Food Service</a>
<?php endif; endif; ?>

<!-- Cards Grid -->
<div class="grid">
  <?php while ($row = $result->fetch_assoc()): ?>
    <div class="card" onclick="showModal(this)"
         data-name="<?= htmlspecialchars($row['name']) ?>"
         data-description="<?= htmlspecialchars($row['description']) ?>"
         data-price="<?= htmlspecialchars($row['price']) ?>"
         data-image="<?= htmlspecialchars($row['media_path']) ?>"
         data-poster="<?= htmlspecialchars($row['poster']) ?>"
         data-area="<?= htmlspecialchars($row['area']) ?>"
         data-location="<?= htmlspecialchars($row['location_link']) ?>">
      <img src="<?= htmlspecialchars($row['media_path']) ?>" alt="Menu">
      <div class="details">
        <h3><?= htmlspecialchars($row['name']) ?></h3>
        <p><strong>Price:</strong> ₹<?= htmlspecialchars($row['price']) ?></p>
        <p><?= htmlspecialchars($row['description']) ?></p>
        <span class="poster">Posted by: <?= htmlspecialchars($row['poster']) ?></span>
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
    <p><strong>Price:</strong> <span id="modalPrice"></span></p>
    <p><strong>Description:</strong> <span id="modalDescription"></span></p>
    <p><strong>Area:</strong> <span id="modalArea"></span></p>
    <p class="poster"><strong>Posted by:</strong> <span id="modalPoster"></span></p>
    <div id="modalLocationContainer" style="margin-top: 10px;"></div>
  </div>
</div>

<script>
function showModal(el) {
  document.getElementById('modalImage').src = el.dataset.image;
  document.getElementById('modalName').textContent = el.dataset.name;
  document.getElementById('modalPrice').textContent = el.dataset.price;
  document.getElementById('modalDescription').textContent = el.dataset.description;
  document.getElementById('modalArea').textContent = el.dataset.area;
  document.getElementById('modalPoster').textContent = el.dataset.poster;

  const locationContainer = document.getElementById('modalLocationContainer');
  if (el.dataset.location && el.dataset.location.trim() !== '') {
    locationContainer.innerHTML = `<a href="${el.dataset.location}" target="_blank" class="view-location-btn">📍 View Location on Maps</a>`;
  } else {
    locationContainer.innerHTML = `<p><em>Location not provided</em></p>`;
  }

  document.getElementById('foodModal').style.display = 'flex';
}

function closeModal() {
  document.getElementById('foodModal').style.display = 'none';
}
</script>

</body>
</html>
