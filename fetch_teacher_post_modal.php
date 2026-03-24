<?php
session_start();
require 'db_connect.php';

if(!isset($_GET['id'])) exit;

$post_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Fetch post + user
$postQuery = "SELECT sg.*, u.name FROM teacher_guidance_posts sg
              JOIN users u ON sg.user_id = u.id
              WHERE sg.id=?";
$stmt = $conn->prepare($postQuery);
$stmt->bind_param("i",$post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
if(!$post) exit;

// Likes
$likesQuery = $conn->prepare("SELECT COUNT(*) as cnt FROM teacher_guidance_likes WHERE post_id=?");
$likesQuery->bind_param("i",$post_id);
$likesQuery->execute();
$likesCount = $likesQuery->get_result()->fetch_assoc()['cnt'];

// Check if current user liked
$userLike = $conn->prepare("SELECT * FROM teacher_guidance_likes WHERE post_id=? AND user_id=?");
$userLike->bind_param("ii",$post_id,$user_id);
$userLike->execute();
$liked = $userLike->get_result()->num_rows>0;

// Comments
$commentsQuery = $conn->prepare("SELECT c.comment, u.name FROM teacher_guidance_comments c JOIN users u ON c.user_id=u.id WHERE c.post_id=? ORDER BY c.created_at ASC");
$commentsQuery->bind_param("i",$post_id);
$commentsQuery->execute();
$comments = $commentsQuery->get_result();
?>

<?php if(!empty($post['media_path']) && file_exists($post['media_path'])): ?>
<img src="<?php echo htmlspecialchars($post['media_path']); ?>" alt="Post Image">
<?php elseif(!empty($post['pdf_path']) && file_exists($post['pdf_path'])): ?>
<div class="pdf-thumb"><a href="<?php echo $post['pdf_path']; ?>" target="_blank" style="color:#fff;text-decoration:none;">PDF</a></div>
<?php endif; ?>

<h3><?php echo htmlspecialchars($post['description']); ?></h3>
<p><small>Posted by <?php echo htmlspecialchars($post['name']); ?> on <?php echo $post['created_at']; ?></small></p>

<div class="like-btn" data-post="<?php echo $post_id; ?>">
  ❤️ Like <span class="count"><?php echo $likesCount; ?></span>
</div>

<div class="comments">
  <?php while($c=$comments->fetch_assoc()): ?>
    <div class="comment"><strong><?php echo htmlspecialchars($c['name']); ?>:</strong> <?php echo htmlspecialchars($c['comment']); ?></div>
  <?php endwhile; ?>
</div>

<form class="comment-form" data-post="<?php echo $post_id; ?>">
  <input type="text" placeholder="Add a comment...">
  <button type="submit">Send</button>
</form>
