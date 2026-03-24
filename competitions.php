<?php
session_start();
require 'db_connect.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch posts with author
$postsQuery = "SELECT sg.*, u.name FROM competitions_posts sg
               JOIN users u ON sg.user_id = u.id
               ORDER BY sg.created_at DESC";
$postsResult = $conn->query($postsQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<!-- Custom Breezy Cursor -->
<style>
b {
            color: green; 
        }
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
<title>competitions Guidance</title>

<style>
  :root {
    --bg: #f8f4ff;
    --card: #fff;
    --accent: #6b46c1;
    --muted: #6b6b6b;
    --glass: rgba(0,0,0,0.03);
  }

  body {
    margin: 0;
    font-family: Inter, Arial, sans-serif;
    background: var(--bg);
    color: #111;
  }

  header {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    background: rgba(255,255,255,0.9);
    position: sticky;
    top: 0;
    z-index: 10;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  }

  header img {
    height: 40px;
    margin-right: 12px;
  }

  header h1 {
    font-size: 20px;
    margin: 0;
    flex: 1;
  }

  header a.btn {
    background: var(--accent);
    color: #fff;
    padding: 8px 12px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    margin-left: 8px;
  }

  .container {
    max-width: 900px;
    margin: 16px auto;
    padding: 0 12px;
  }

  .grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 12px;
  }

  .card {
    background: var(--card);
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    cursor: pointer;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }

  .card img, .card .pdf-thumb {
    width: 100%;
    aspect-ratio: 3/4;
    object-fit: cover;
    display: block;
  }

  .card .pdf-thumb {
    background: var(--accent);
    display: flex;
    justify-content: center;
    align-items: center;
    color: #fff;
    font-weight: bold;
    font-size: 24px;
  }

  .card .caption {
    padding: 8px;
    font-size: 14px;
    color: #333;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }

  /* Modal */
  .modal-bg {
    position: fixed;
    top: 0; left:0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.6);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 50;
  }

  .modal {
    background: #fff;
    border-radius: 12px;
    max-width: 600px;
    width: 90%;
    max-height: 90%;
    overflow-y: auto;
    padding: 16px;
    position: relative;
  }

  .modal-close {
    position: absolute;
    top: 12px; right: 12px;
    cursor: pointer;
    font-size: 20px;
    font-weight: bold;
  }

  .modal img, .modal .pdf-thumb {
    width: 100%;
    margin-bottom: 12px;
    border-radius: 8px;
  }

  .modal .description {
    margin-bottom: 12px;
  }

  .like-btn {
    cursor: pointer;
    color: var(--accent);
    display: flex;
    align-items: center;
    gap: 4px;
    font-weight: 600;
  }

  .comments {
    margin-top: 12px;
  }

  .comment {
    margin-bottom: 8px;
    border-bottom: 1px solid #eee;
    padding-bottom: 4px;
  }

  .comment strong {
    margin-right: 4px;
  }

  .comment-form {
    display: flex;
    gap: 8px;
    margin-top: 8px;
  }

  .comment-form input {
    flex: 1;
    padding: 6px 8px;
    border-radius: 6px;
    border: 1px solid #ccc;
  }

  .comment-form button {
    padding: 6px 12px;
    border: none;
    background: var(--accent);
    color: #fff;
    border-radius: 6px;
    cursor: pointer;
  }

  @media (max-width: 520px){
    .grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<header>
  <a href="welcome.php" class="home-button">
  <img src="assets/images/logo.png" alt="Logo"> 
</a>
  <h1>competitions</h1>
  <a class="btn" href="post_competitions.php">Create Post</a>
  <a class="btn" href="welcome.php" style="background:#eee;color:#111;">Home</a>
</header>

<div class="container">
  <div class="grid">
    <?php while($post = $postsResult->fetch_assoc()): ?>
      <div class="card" data-id="<?php echo $post['id']; ?>">
        <?php if(!empty($post['media_path']) && file_exists($post['media_path'])): ?>
          <img src="<?php echo htmlspecialchars($post['media_path']); ?>" alt="Post Image">
        <?php elseif(!empty($post['pdf_path']) && file_exists($post['pdf_path'])): ?>
          <div class="pdf-thumb">PDF</div>
        <?php else: ?>
          <div class="pdf-thumb">No Media</div>
        <?php endif; ?>
        <div class="caption"><?php echo htmlspecialchars($post['description']); ?></div>
      </div>
    <?php endwhile; ?>
  </div>
</div>

<!-- Modal -->
<div class="modal-bg" id="modal-bg">
  <div class="modal" id="modal">
    <span class="modal-close" id="modal-close">&times;</span>
    <div id="modal-content">
      <!-- Filled dynamically -->
    </div>
  </div>
</div>

<script>
const modalBg = document.getElementById('modal-bg');
const modal = document.getElementById('modal');
const modalContent = document.getElementById('modal-content');
const modalClose = document.getElementById('modal-close');

document.querySelectorAll('.card').forEach(card => {
  card.addEventListener('click', () => {
    const postId = card.dataset.id;
    fetch('fetch_competitions_post_modal.php?id=' + postId)
      .then(res => res.text())
      .then(html => {
        modalContent.innerHTML = html;
        modalBg.style.display = 'flex';
        bindModalActions();
      });
  });
});

modalClose.addEventListener('click', () => {
  modalBg.style.display = 'none';
});

modalBg.addEventListener('click', (e) => {
  if(e.target === modalBg) modalBg.style.display = 'none';
});

// Bind like/comment buttons inside modal
function bindModalActions() {
  document.querySelectorAll('.like-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const postId = btn.dataset.post;
      fetch('competitions_like_post.php?id=' + postId)
        .then(res => res.json())
        .then(data => {
          if(data.success) btn.querySelector('.count').innerText = data.count;
        });
    });
  });

  document.querySelectorAll('.comment-form').forEach(form => {
    form.addEventListener('submit', e => {
      e.preventDefault();
      const postId = form.dataset.post;
      const input = form.querySelector('input');
      const comment = input.value.trim();
      if(!comment) return;
      fetch('add_competitions_comment.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'post_id='+postId+'&comment='+encodeURIComponent(comment)
      })
      .then(res=>res.json())
      .then(data=>{
        if(data.success){
          const commentsDiv = form.parentElement.querySelector('.comments');
          commentsDiv.innerHTML += `<div class="comment"><strong>${data.user_name}:</strong>${comment}</div>`;
          input.value='';
        }
      });
    });
  });
}
</script>

</body>
</html>
