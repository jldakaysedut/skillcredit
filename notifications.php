<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

$uid = $_SESSION['user_id'];

// Fetch Notifications
$notifs = $pdo->query("SELECT * FROM notifications WHERE user_id = $uid ORDER BY created_at DESC")->fetchAll();

// Mark all as read when visiting this page
$pdo->query("UPDATE notifications SET is_read = 1 WHERE user_id = $uid");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="brand"><span>●</span> SkillCreati</div>
        <ul class="nav-links">
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="my_requests.php">My Transactions</a></li>
            <li><a href="notifications.php" class="active">Notifications</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>Notifications</h3></div>

        <div class="card">
            <?php if(count($notifs) == 0) echo "<p class='text-muted'>No new notifications.</p>"; ?>

            <?php foreach($notifs as $n): ?>
                <a href="<?php echo $n['link']; ?>" style="display: block; text-decoration: none; color: inherit;">
                    <div class="list-item" style="<?php echo $n['is_read'] ? '' : 'background: #f0f9ff; border-left: 3px solid var(--primary); padding-left: 10px;'; ?>">
                        <div class="user-info">
                            <div style="font-size: 1.5rem;">
                                <?php 
                                    if($n['type'] == 'order') echo '💼';
                                    elseif($n['type'] == 'money') echo '💰';
                                    elseif($n['type'] == 'like') echo '❤️';
                                    else echo '🔔';
                                ?>
                            </div>
                            <div>
                                <b><?php echo htmlspecialchars($n['message']); ?></b>
                                <br><small class="text-muted"><?php echo date("M d, H:i", strtotime($n['created_at'])); ?></small>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        
        <a href="index.php" style="display:block; margin-top:20px;">&larr; Back to Dashboard</a>
    </div>
</div>

</body>
</html>