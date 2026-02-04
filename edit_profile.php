<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

$uid = $_SESSION['user_id'];
$msg = "";

// HANDLE UPDATE
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $bio = trim($_POST['bio']);
    
    // Handle Image Upload
    if (!empty($_FILES['pic']['name'])) {
        $img = time() . "_" . basename($_FILES['pic']['name']);
        move_uploaded_file($_FILES['pic']['tmp_name'], "uploads/" . $img);
        
        // Update DB with image
        $pdo->prepare("UPDATE users SET profile_pic = ?, bio = ? WHERE user_id = ?")->execute([$img, $bio, $uid]);
        $_SESSION['profile_pic'] = $img; // Update Session
    } else {
        // Update DB without image
        $pdo->prepare("UPDATE users SET bio = ? WHERE user_id = ?")->execute([$bio, $uid]);
    }
    
    header("Location: profile.php"); // Go back to profile
    exit();
}

// Fetch Current Info
$user = $pdo->query("SELECT * FROM users WHERE user_id = $uid")->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="justify-content: center; align-items: center;">

    <div class="card" style="width: 500px;">
        <h2>Edit Profile</h2>
        
        <form method="POST" enctype="multipart/form-data">
            <div style="text-align: center; margin-bottom: 20px;">
                <img src="uploads/<?php echo $user['profile_pic']; ?>" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                <br>
                <label style="cursor: pointer; color: var(--primary); font-size: 0.9rem;">
                    Change Photo <input type="file" name="pic" style="display: none;">
                </label>
            </div>

            <div class="form-group">
                <label>Username (Cannot be changed)</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="opacity: 0.6;">
            </div>

            <div class="form-group">
                <label>Bio</label>
                <textarea name="bio" class="form-control" rows="5"><?php echo htmlspecialchars($user['bio']); ?></textarea>
            </div>

            <button class="btn btn-primary" style="width: 100%;">Save Changes</button>
        </form>
        
        <a href="profile.php" style="display: block; text-align: center; margin-top: 15px;">Cancel</a>
    </div>

</body>
</html>