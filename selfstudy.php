<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require 'db_connect.php';

$user_id = $_SESSION['user_id'];

// STUDY AUTHORITY CHECK
$study_authority = 0;
$user_check = $conn->prepare("SELECT study_athority FROM users WHERE id = ?");
$user_check->bind_param("i", $user_id);
$user_check->execute();
$user_check->bind_result($study_authority);
$user_check->fetch();
$user_check->close();

// Fetch subjects
$subjects = $conn->query("SELECT * FROM subjects");
$selected_subject = isset($_GET['subject']) ? intval($_GET['subject']) : null;
$modules = [];

if ($selected_subject) {
    $stmt = $conn->prepare("SELECT * FROM modules WHERE subject_id = ?");
    $stmt->bind_param("i", $selected_subject);
    $stmt->execute();
    $modules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1.0" />
  <title>Self Study - Kaksh Sathi</title>
  <link rel="stylesheet" href="selfstudy.css">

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
</head>
<body>
  <a href="welcome.php" class="home-button">
    <img src="assets/images/logo.png" alt="Logo"> 
  </a>
<?php if ($study_authority == 1): ?>
  <a href="add_module.php" class="add-btn">➕ Add Module</a>
<?php endif; ?>

  <header>
    <h1>📚 Self Study</h1>
    <p>Select a subject to view modules and resources</p>
    
    <!-- Show Add Subject only if study_athority = 1 -->
    <?php if ($study_authority == 1): ?>
      <div style="margin-top: 10px;">
        <a href="add_subject.php" style="text-decoration: none; background: #3897f0; color: #fff; padding: 8px 14px; border-radius: 6px;">➕ Add Subject</a>
      </div>
    <?php endif; ?>
  </header>

  <main class="container">
    <form method="get" class="subject-form">
      <label for="subject">Choose Subject:</label>
      <select name="subject" id="subject" onchange="this.form.submit()">
        <option value="">-- Select --</option>
        <?php while ($row = $subjects->fetch_assoc()): ?>
          <option value="<?= $row['id']; ?>" <?= ($selected_subject == $row['id']) ? 'selected' : ''; ?>>
            <?= htmlspecialchars($row['name']); ?>
          </option>
        <?php endwhile; ?>
      </select>
    </form>

    <?php if ($selected_subject && !empty($modules)): ?>
      <div class="modules">
        <?php foreach ($modules as $module): ?>
          <div class="module-card">
            <h3><?= htmlspecialchars($module['module_name']); ?></h3>
            <a href="<?= htmlspecialchars($module['drive_link']); ?>" target="_blank">📥 Open Resource</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php elseif ($selected_subject): ?>
      <p>No modules available for this subject yet.</p>
    <?php endif; ?>
  </main>
</body>
</html>
