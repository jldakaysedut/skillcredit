<?php
require 'includes/db.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'moderator') {
    die("ACCESS DENIED. Moderator Only.");
}

$uid = $_SESSION['user_id'];
$msg = "";
$msg_color = "green";

// --- LOGIC 1: DELETE SKILL (Content Moderation) ---
if (isset($_POST['delete_skill'])) {
    $sid = $_POST['skill_id'];
    $pdo->prepare("DELETE FROM skills WHERE skill_id = ?")->execute([$sid]);
    
    // Log it
    $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Content Removed', 'Deleted Skill ID: $sid')")->execute([$uid]);
    
    $msg = "Content removed successfully.";
}

// --- LOGIC 2: MANAGE COINS (Refunds & Penalties) ---
if (isset($_POST['adjust_coins'])) {
    $target_username = trim($_POST['username']);
    $amount = (float)$_POST['amount'];
    $action = $_POST['type']; // 'add' or 'deduct'
    $reason = trim($_POST['reason']);

    // Find User
    $stmt = $pdo->prepare("SELECT user_id, coins FROM users WHERE username = ?");
    $stmt->execute([$target_username]);
    $target = $stmt->fetch();

    if ($target) {
        // Calculate New Balance
        $final_amount = ($action == 'add') ? $amount : -$amount;
        
        // Update User Wallet
        $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$final_amount, $target['user_id']]);

        // Log for User (Wallet History)
        $user_log = "Moderator Adjustment: " . $reason;
        $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")
            ->execute([$target['user_id'], $final_amount, $user_log]);

        // Log for System (Audit)
        $admin_log = "Adjusted coins for user '$target_username' by $final_amount. Reason: $reason";
        $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Coin Adjustment', ?)")
            ->execute([$uid, $admin_log]);

        $msg = "Successfully updated wallet for $target_username.";
    } else {
        $msg = "User '$target_username' not found!";
        $msg_color = "red";
    }
}

// FETCH SKILLS (Newest First)
$skills = $pdo->query("SELECT skills.*, users.username FROM skills JOIN users ON skills.provider_id = users.user_id ORDER BY created_at DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Moderator Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar" style="background: #3f0e40;"> 
        <div class="brand"><span>🛡️</span> MODERATOR</div>
        <ul class="nav-links">
            <li><a href="mod_dashboard.php" class="active">Content Queue</a></li>
            
            <li><a href="mod_disputes.php">⚖️ Dispute Court</a></li>
            
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="logout.php" style="color:var(--danger)">Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>Moderation Command Center</h3></div>
        
        <?php if($msg): ?>
            <div class="card" style="background: <?php echo ($msg_color=='red')?'#fee2e2':'#dcfce7'; ?>; color: <?php echo ($msg_color=='red')?'#991b1b':'#166534'; ?>; margin-bottom: 20px;">
                <b><?php echo $msg; ?></b>
            </div>
        <?php endif; ?>

        <div class="card" style="border-left: 5px solid var(--warning); margin-bottom: 30px;">
            <h3>💰 User Coin Manager</h3>
            <p class="text-muted">Use this to process refunds manually or fix wallet errors.</p>
            
            <form method="POST" style="display: flex; gap: 15px; align-items: flex-end; margin-top: 15px; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 150px;">
                    <label>Target Username</label>
                    <input type="text" name="username" class="form-control" placeholder="e.g. TestSeeker" required>
                </div>
                
                <div class="form-group" style="width: 150px;">
                    <label>Amount</label>
                    <input type="number" name="amount" class="form-control" placeholder="0.00" min="1" step="0.01" required>
                </div>

                <div class="form-group" style="width: 150px;">
                    <label>Action</label>
                    <select name="type" class="form-control">
                        <option value="add">➕ Add / Refund</option>
                        <option value="deduct">➖ Deduct / Fine</option>
                    </select>
                </div>

                <div class="form-group" style="flex: 2; min-width: 200px;">
                    <label>Reason (Visible to User)</label>
                    <input type="text" name="reason" class="form-control" placeholder="e.g. Refund for Job #123" required>
                </div>

                <div class="form-group">
                    <button name="adjust_coins" class="btn btn-primary" style="background: var(--warning); color: black; border: none;">Execute</button>
                </div>
            </form>
        </div>

        <h3>Review Content Queue</h3>
        <div class="row">
            <?php foreach($skills as $s): ?>
                <div class="col card">
                    <div style="display:flex; justify-content:space-between;">
                        <h4><?php echo htmlspecialchars($s['title']); ?></h4>
                        <span class="status-badge"><?php echo $s['category']; ?></span>
                    </div>
                    <p class="text-muted">By: <a href="profile.php?id=<?php echo $s['provider_id']; ?>"><?php echo $s['username']; ?></a></p>
                    <hr style="margin: 10px 0; border:0; border-top:1px solid #eee;">
                    <p><?php echo substr(htmlspecialchars($s['description']), 0, 100); ?>...</p>
                    
                    <div style="margin-top: 15px; display: flex; gap: 10px;">
                        <a href="view_post.php?id=<?php echo $s['skill_id']; ?>" class="btn btn-primary" style="font-size: 0.8rem;">🔍 Inspect</a>
                        
                        <form method="POST">
                            <input type="hidden" name="skill_id" value="<?php echo $s['skill_id']; ?>">
                            <button name="delete_skill" class="btn btn-danger" style="font-size: 0.8rem;" onclick="return confirm('Delete this?')">🗑️ Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</body>
</html>