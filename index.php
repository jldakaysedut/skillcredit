<?php
require 'includes/db.php';

// Security & User Data
if (!isset($_SESSION['user_id'])) {
    if (isset($_GET['guest'])) { $user_id = 0; $is_guest = true; } 
    else { header("Location: login.php"); exit(); }
} else {
    $user_id = $_SESSION['user_id'];
    $is_guest = false;
    $user = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $user->execute([$user_id]);
    $user = $user->fetch();
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// FETCH SKILLS + LIKE COUNTS
// Using a subquery to count likes for each skill
$sql = "SELECT skills.*, users.username, users.profile_pic,
        (SELECT COUNT(*) FROM skill_likes WHERE skill_id = skills.skill_id) as like_count
        FROM skills 
        JOIN users ON skills.provider_id = users.user_id 
        WHERE skills.status = 'active'";

if (!$is_guest) $sql .= " AND skills.provider_id != $user_id";
if ($search) $sql .= " AND (title LIKE :s OR description LIKE :s)";
$sql .= " ORDER BY skills.created_at DESC";

$stmt = $pdo->prepare($sql);
if ($search) $stmt->execute(['s' => "%$search%"]);
else $stmt->execute();
$feed = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Fix Action Bar Alignment */
        .action-bar { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-top: 15px; 
            padding-top: 10px; 
            border-top: 1px solid #f1f5f9; 
        }
        .action-btn { display: flex; align-items: center; gap: 5px; cursor: pointer; color: var(--text-main); }
        .action-btn:hover { color: var(--primary); }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="brand"><span>●</span> SkillCreati</div>
        <ul class="nav-links">
    <li><a href="index.php">Dashboard</a></li>
    
    <?php if(!$is_guest): ?>
        <li><a href="my_requests.php">My Transactions</a></li>
        <li><a href="wallet.php">Wallet</a></li>
        <li><a href="profile.php">My Profile</a></li>
        
        <li><a href="contact_support.php">🎧 Contact Support</a></li>
        
        <li><a href="logout.php" style="color: var(--danger);">Logout</a></li>
    <?php endif; ?>
</ul>
        <?php if(!$is_guest): ?>
            <a href="post_skill.php" class="btn-upload">+ Post Skill</a>
        <?php endif; ?>
    </div>

    <div class="main-content">
        <div class="header">
            <form class="search-box" method="GET">
                <input type="text" name="search" placeholder="Search skills..." value="<?php echo htmlspecialchars($search); ?>">
            </form>
            
            <?php if(!$is_guest): ?>
                <div class="header-actions">
                    <a href="notifications.php" class="icon-btn">
                        🔔<div class="badge-dot"></div>
                    </a>
                    <a href="profile.php">
                        <img src="uploads/<?php echo $user['profile_pic']; ?>" class="avatar">
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <h3 style="margin-bottom: 20px;">Explore Skills</h3>
        
        <div class="row">
            <?php foreach($feed as $skill): ?>
                <div class="col card" style="min-width: 300px;">
                    <img src="uploads/<?php echo $skill['image']; ?>" style="width:100%; height:180px; object-fit:cover; border-radius:12px; margin-bottom:10px;">
                    
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:5px;">
                        <img src="uploads/<?php echo $skill['profile_pic']; ?>" class="avatar" style="width:30px; height:30px;">
                        <span style="font-weight:bold; font-size:0.9rem;"><?php echo htmlspecialchars($skill['username']); ?></span>
                    </div>

                    <h4 style="margin: 5px 0;"><?php echo htmlspecialchars($skill['title']); ?></h4>
                    <p class="text-muted" style="font-size:0.9rem; margin-bottom: 10px;">
                        <?php echo substr(htmlspecialchars($skill['description']), 0, 60); ?>...
                    </p>

                    <div class="action-bar">
                        <span style="color: var(--seeker); font-weight:bold;"><?php echo $skill['price']; ?> Coins</span>
                        
                        <div style="display: flex; gap: 15px;">
                            <?php if(!$is_guest): ?>
                                <a href="actions.php?action=like&id=<?php echo $skill['skill_id']; ?>" class="action-btn">
                                    ❤️ <?php echo $skill['like_count']; ?>
                                </a>
                                <a href="view_post.php?id=<?php echo $skill['skill_id']; ?>" class="action-btn">
                                    💬 Comment
                                </a>
                                <a href="request_service.php?id=<?php echo $skill['skill_id']; ?>" class="btn btn-primary" style="padding: 5px 15px; font-size: 0.8rem;">Hire</a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary" style="padding: 5px 15px; font-size: 0.8rem;">Login</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</body>
</html>