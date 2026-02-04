<?php
require 'includes/db.php';

// 1. Validate ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php"); exit();
}
$sid = (int)$_GET['id'];

// 2. Determine Role & Dashboard Link
$my_role = $_SESSION['role'] ?? 'user';
$dashboard_link = 'index.php'; // Default
if ($my_role == 'admin') $dashboard_link = 'admin_dashboard.php';
elseif ($my_role == 'moderator') $dashboard_link = 'mod_dashboard.php';
elseif ($my_role == 'support') $dashboard_link = 'support_dashboard.php';

// 3. Fetch Post
$stmt = $pdo->prepare("SELECT skills.*, users.username, users.profile_pic FROM skills JOIN users ON skills.provider_id=users.user_id WHERE skill_id = ?");
$stmt->execute([$sid]);
$post = $stmt->fetch();

if (!$post) {
    echo "<h1>Skill not found!</h1><a href='$dashboard_link'>Back</a>";
    exit();
}

// 4. Handle Comment
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_SESSION['user_id'])){
    $pdo->prepare("INSERT INTO skill_comments (user_id, skill_id, comment_text) VALUES (?,?,?)")
        ->execute([$_SESSION['user_id'], $sid, $_POST['comm']]);
    header("Refresh:0");
}

$comms = $pdo->query("SELECT skill_comments.*, users.username, users.profile_pic FROM skill_comments JOIN users ON skill_comments.user_id=users.user_id WHERE skill_id=$sid ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($post['title']); ?></title>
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
            <?php endif; ?>
        </ul>
    </div>

    <div class="main-content">
        <a href="<?php echo $dashboard_link; ?>" class="btn btn-primary" style="margin-bottom: 20px; display:inline-block;">&larr; Back to Dashboard</a>
        
        <div class="row">
            <div class="col" style="flex: 2;">
                <div class="card">
                    <img src="uploads/<?php echo $post['image']; ?>" style="width:100%; height: 300px; object-fit: cover; border-radius: 10px; margin-bottom: 20px;">
                    
                    <h1><?php echo htmlspecialchars($post['title']); ?></h1>
                    
                    <div style="display:flex; align-items:center; gap:10px; margin: 10px 0;">
                        <img src="uploads/<?php echo $post['profile_pic']; ?>" style="width:30px; height:30px; border-radius:50%;">
                        <span class="text-muted">By <?php echo htmlspecialchars($post['username']); ?></span>
                        <span class="status-badge status-active"><?php echo $post['price']; ?> Coins</span>
                    </div>
                    
                    <hr style="margin: 20px 0; border:0; border-top:1px solid #eee;">
                    <p style="line-height: 1.6;"><?php echo nl2br(htmlspecialchars($post['description'])); ?></p>
                    
                    <div style="margin-top: 30px;">
                        <?php if($my_role == 'user'): ?>
                            <a href="request_service.php?id=<?php echo $post['skill_id']; ?>" class="btn btn-primary" style="width:100%; text-align:center; display:block;">Hire Now</a>
                        <?php else: ?>
                            <button disabled class="btn btn-primary" style="width:100%; opacity:0.5; cursor:not-allowed;">Staff Mode (Cannot Hire)</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col" style="flex: 1;">
                <div class="card">
                    <h3>Comments</h3>
                    <div style="max-height: 400px; overflow-y: auto; margin-bottom: 20px;">
                        <?php foreach($comms as $c): ?>
                            <div style="border-bottom:1px solid #eee; padding: 10px 0;">
                                <div style="display:flex; align-items:center; gap:10px; margin-bottom:5px;">
                                    <img src="uploads/<?php echo $c['profile_pic']; ?>" style="width:25px; height:25px; border-radius:50%;">
                                    <b><?php echo htmlspecialchars($c['username']); ?></b>
                                </div>
                                <p style="font-size: 0.9rem; color: #555;"><?php echo htmlspecialchars($c['comment_text']); ?></p>
                            </div>
                        <?php endforeach; ?>
                        <?php if(count($comms) == 0) echo "<p class='text-muted'>No comments yet.</p>"; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>