<?php
require 'includes/db.php';

// 1. Identify User
if (isset($_GET['id'])) {
    $target_id = (int)$_GET['id'];
} elseif (isset($_SESSION['user_id'])) {
    $target_id = $_SESSION['user_id'];
} else {
    header("Location: login.php"); exit();
}

$me_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$is_me = ($target_id == $me_id);
$my_role = $_SESSION['role'] ?? 'user';

// 2. SMART DASHBOARD LINK (Logic Fix)
$dashboard_link = 'index.php'; 
if ($my_role == 'admin') $dashboard_link = 'admin_dashboard.php';
elseif ($my_role == 'moderator') $dashboard_link = 'mod_dashboard.php';
elseif ($my_role == 'support') $dashboard_link = 'support_dashboard.php';

// 3. Fetch User & Skills
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$target_id]);
$profile = $stmt->fetch();
if (!$profile) die("User not found");

$skills = $pdo->prepare("SELECT * FROM skills WHERE provider_id = ?");
$skills->execute([$target_id]);
$my_skills = $skills->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="brand"><span>●</span> SkillCreati</div>
        <ul class="nav-links">
            <li><a href="<?php echo $dashboard_link; ?>">Dashboard</a></li>
            
            <?php if($my_role == 'user'): ?>
                <li><a href="my_requests.php">My Transactions</a></li>
                <li><a href="wallet.php">Wallet</a></li>
            <?php endif; ?>
            
            <li><a href="profile.php" class="active">My Profile</a></li>
            <li><a href="logout.php" style="color:var(--danger)">Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>User Profile</h3></div>

        <div class="card" style="display: flex; gap: 30px; align-items: flex-start;">
            <img src="uploads/<?php echo !empty($profile['profile_pic']) ? $profile['profile_pic'] : 'default.jpg'; ?>" 
                 style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid #f1f5f9;">
            
            <div style="flex: 1;">
                <h1><?php echo htmlspecialchars($profile['username']); ?></h1>
                <p class="text-muted"><?php echo ucfirst($profile['role']); ?></p>
                
                <div style="margin-top: 20px;">
                    <?php if($is_me): ?>
                        <a href="edit_profile.php" class="btn btn-primary" style="display:inline-block;">✏️ Edit Profile</a>
                    <?php else: ?>
                        <?php if($my_role == 'user'): ?>
                            <button class="btn btn-provider">💬 Message</button>
                        <?php else: ?>
                            <button class="btn btn-primary" disabled>Staff View</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <hr style="margin: 20px 0; border: 0; border-top: 1px solid #eee;">
                <h4>About</h4>
                <p><?php echo $profile['bio'] ? nl2br(htmlspecialchars($profile['bio'])) : "No bio yet."; ?></p>
            </div>
        </div>

        <h3 style="margin-top: 30px;">Posted Skills</h3>
        <div class="row">
            <?php foreach($my_skills as $s): ?>
                <div class="col card">
                    <img src="uploads/<?php echo $s['image']; ?>" style="width:100%; height:180px; object-fit:cover; border-radius:10px; margin-bottom:10px;">
                    <h3><?php echo htmlspecialchars($s['title']); ?></h3>
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span class="text-success"><?php echo $s['price']; ?> Coins</span>
                        <a href="view_post.php?id=<?php echo $s['skill_id']; ?>" class="btn btn-primary" style="font-size:0.8rem;">View</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</body>
</html>