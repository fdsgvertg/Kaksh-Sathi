<?php
session_start();
require 'db_connect.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Authorization check (restored from your code)
$authCheck = $conn->prepare("SELECT * FROM teacher_guidance_auth WHERE user_id = ?");
$authCheck->bind_param("i", $user_id);
$authCheck->execute();
$authResult = $authCheck->get_result();

if ($authResult->num_rows === 0) {
  die("Error: You are not authorized to post in teacher Guidance.");
}

// Settings
$uploadDir = __DIR__ . '/uploads/';
$maxImageSize = 5 * 1024 * 1024; // 5 MB
$maxPdfSize   = 10 * 1024 * 1024; // 10 MB
$allowedImageExt = ['jpg','jpeg','png','gif','webp'];
$allowedPdfExt = ['pdf'];

// Ensure upload dir exists
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');

    // Validate description
    if (empty($description)) {
        $errors[] = "Please enter a description for the post.";
    }

    // Prepare paths (NULL if not uploaded)
    $media_path = null;
    $pdf_path = null;

    // Handle image upload (optional)
    if (!empty($_FILES['media']) && $_FILES['media']['error'] !== UPLOAD_ERR_NO_FILE) {
        $img = $_FILES['media'];

        if ($img['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Image upload error (code {$img['error']}).";
        } else {
            if ($img['size'] > $maxImageSize) {
                $errors[] = "Image is too large (max 5 MB).";
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($img['tmp_name']);
                $ext = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowedImageExt)) {
                    $errors[] = "Image extension not allowed. Allowed: " . implode(', ', $allowedImageExt);
                } else {
                    // Simple mime verify for common image types
                    if (!preg_match('#image/(jpeg|png|gif|webp)#', $mime)) {
                        $errors[] = "Uploaded file is not a valid image.";
                    } else {
                        $newName = uniqid('img_', true) . '.' . $ext;
                        $target = $uploadDir . $newName;
                        if (move_uploaded_file($img['tmp_name'], $target)) {
                            // store web path relative to project root
                            $media_path = 'uploads/' . $newName;
                        } else {
                            $errors[] = "Failed to move uploaded image.";
                        }
                    }
                }
            }
        }
    }

    // Handle PDF upload (optional)
    if (!empty($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
        $pdf = $_FILES['pdf'];

        if ($pdf['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "PDF upload error (code {$pdf['error']}).";
        } else {
            if ($pdf['size'] > $maxPdfSize) {
                $errors[] = "PDF is too large (max 10 MB).";
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($pdf['tmp_name']);
                $ext = strtolower(pathinfo($pdf['name'], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowedPdfExt) || $mime !== 'application/pdf') {
                    $errors[] = "Only valid PDF files are allowed.";
                } else {
                    $newName = uniqid('pdf_', true) . '.' . $ext;
                    $target = $uploadDir . $newName;
                    if (move_uploaded_file($pdf['tmp_name'], $target)) {
                        $pdf_path = 'uploads/' . $newName;
                    } else {
                        $errors[] = "Failed to move uploaded PDF.";
                    }
                }
            }
        }
    }

    // If no validation errors, insert post
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO teacher_guidance_posts (user_id, description, media_path, pdf_path, created_at) VALUES (?, ?, ?, ?, NOW())");
        if (!$stmt) {
            $errors[] = "Database prepare error: " . $conn->error;
        } else {
            // Bind values (use NULL for paths that are null)
            $media_param = $media_path ?? null;
            $pdf_param   = $pdf_path ?? null;
            $stmt->bind_param("isss", $user_id, $description, $media_param, $pdf_param);

            if ($stmt->execute()) {
                $success = "Post created successfully.";
                // Optionally redirect to the listing page
                header("Location: teacher_guidance.php");
                exit();
            } else {
                $errors[] = "Failed to save post: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Create teacher Guidance Post</title>
  <style>
    :root{
      --bg:#0f1724;
      --card:#111827;
      --muted:#9ca3af;
      --accent:#06b6d4;
      --glass: rgba(255,255,255,0.03);
    }
    body{font-family:Inter,Segoe UI,Roboto,Arial;margin:0;background:linear-gradient(180deg,#071024 0%, #0b1220 100%);color:#e6eef8;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:30px;}
    .container{width:100%;max-width:820px;}
    .card{background:var(--card);border-radius:12px;padding:20px;box-shadow:0 6px 24px rgba(2,6,23,0.6);}
    h1{margin:0 0 12px 0;font-size:20px;}
    label{display:block;margin:12px 0 6px 0;color:var(--muted);font-size:13px;}
    textarea, input[type="file"], input[type="text"]{width:100%;padding:12px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:var(--glass);color:inherit;font-size:14px;}
    .row{display:flex;gap:12px;flex-wrap:wrap;}
    .col{flex:1;min-width:140px;}
    .btn{display:inline-block;padding:10px 16px;border-radius:10px;background:var(--accent);color:#042028;text-decoration:none;border:none;cursor:pointer;font-weight:600;}
    .meta{font-size:13px;color:var(--muted);margin-top:8px;}
    .alerts{margin:12px 0;}
    .alert{padding:10px;border-radius:8px;margin-bottom:8px;}
    .alert.error{background:rgba(255,0,0,0.08);color:#ffb4b4;}
    .alert.success{background:rgba(0,255,150,0.06);color:#bdf5d6;}
    .small{font-size:13px;color:var(--muted);}
    a.link-back{color:var(--accent);text-decoration:none;margin-right:12px;}
    /* small responsive tweaks */
    @media (max-width:520px){ .row{flex-direction:column;} }
  </style>
</head>
<body>
  <div class="container">
    <div style="display:flex;gap:12px;align-items:center;margin-bottom:14px;">
      <a class="link-back" href="teacher_guidance.php">&larr; Back to Posts</a>
      <div style="flex:1"></div>
      <div class="small">Logged in as user id: <?php echo htmlspecialchars($user_id); ?></div>
    </div>

    <div class="card">
      <h1>Create a new post</h1>

      <?php if (!empty($errors)): ?>
        <div class="alerts">
          <?php foreach ($errors as $e): ?>
            <div class="alert error"><?php echo htmlspecialchars($e); ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="alerts">
          <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" novalidate>
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4" placeholder="Write advice, resources, links, announcements..." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>

        <div class="row" style="margin-top:8px;">
          <div class="col">
            <label for="media">Optional Image (jpg, png, gif) — max 5MB</label>
            <input type="file" id="media" name="media" accept="image/*">
          </div>

          <div class="col">
            <label for="pdf">Optional PDF (will be stored in /uploads/) — max 10MB</label>
            <input type="file" id="pdf" name="pdf" accept="application/pdf">
          </div>
        </div>

        <div style="margin-top:14px;display:flex;gap:10px;align-items:center;">
          <button class="btn" type="submit">Publish Post</button>
          <a href="teacher_guidance.php" style="color:var(--muted);text-decoration:none;">Cancel</a>
        </div>
        <div class="meta" style="margin-top:10px;">
          <strong>Tip:</strong> Attach a PDF for downloadable resources or reference guides.
        </div>
      </form>
    </div>
  </div>
</body>
</html>
