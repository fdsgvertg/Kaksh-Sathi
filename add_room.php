<?php
session_start();
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $distance = $_POST['distance'];
    $rent = $_POST['rent'];
    $bhk = $_POST['bhk'];
    $contact = $_POST['contact'];
    $info = $_POST['info'];

    // Handle photo upload or use manual path
    $photoPath = trim($_POST['photo']); // Default manual path if no upload
    if (!empty($_FILES['photo_upload']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_name = basename($_FILES["photo_upload"]["name"]);
        $target_file = $target_dir . $file_name;

        // Save file and update photo path
        if (move_uploaded_file($_FILES["photo_upload"]["tmp_name"], $target_file)) {
            $photoPath = $target_file;
        }
    }

    // Prepare and insert into DB
    $stmt = $conn->prepare("INSERT INTO rooms (photo, distance_km, rent, bhk, contact_info, info) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sddsss", $photoPath, $distance, $rent, $bhk, $contact, $info);
    $stmt->execute();

    $success = true;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Room - Kaksh Sathi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f9fafb;
            padding: 40px;
            color: #333;
        }
        form {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            max-width: 500px;
            margin: auto;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        label {
            font-weight: 600;
            margin-top: 15px;
            display: block;
        }
        input, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-top: 5px;
        }
        button {
            margin-top: 20px;
            background: #10b981;
            color: white;
            border: none;
            padding: 12px 18px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background: #059669;
        }
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 12px 16px;
            border-radius: 8px;
            max-width: 500px;
            margin: 20px auto;
            text-align: center;
        }
    </style>
</head>
<body>

<?php if (!empty($success)): ?>
    <div class="success">
        ✅ Room added successfully! <a href="rooms.php">View Rooms</a>
    </div>
<?php endif; ?>

<h2 style="text-align:center; margin-bottom: 20px;">➕ Add a Room</h2>

<form method="POST" enctype="multipart/form-data">
    <label>Photo Path (optional):</label>
    <input type="text" name="photo" placeholder="uploads/room1.jpg">

    <label>Upload Photo (preferred):</label>
    <input type="file" name="photo_upload" accept="image/*">

    <label>Distance (km):</label>
    <input type="number" step="0.01" name="distance" required>

    <label>Rent (₹):</label>
    <input type="number" step="0.01" name="rent" required>

    <label>BHK:</label>
    <input type="text" name="bhk" placeholder="e.g. 1 BHK" required>

    <label>Contact Info:</label>
    <input type="text" name="contact" required>

    <label>Additional Info:</label>
    <textarea name="info" placeholder="Describe the room, location, amenities..." rows="4" required></textarea>

    <button type="submit">Add Room</button>
</form>

</body>
</html>
