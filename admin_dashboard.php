<?php
require 'includes/db.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("ACCESS DENIED. Admin Only.");
}

$uid = $_SESSION['user_id'];
$msg = "";
$msg_color = "green";

// --- LOGIC 1: BAN USER ---
if (isset($_POST['ban_user'])) {
    $target_id = $_POST['user_id'];
    $pdo->prepare("UPDATE users SET role = 'banned' WHERE user_id = ?")->execute([$target_id]);
    $msg = "User has been BANNED.";
}

// --- LOGIC 2: MANAGE COINS (God Mode) ---
if (isset($_POST['adjust_coins'])) {
    $target_username = trim($_POST['username']);
    $amount = (float)$_POST['amount'];
    $action = $_POST['type']; 
    $reason = trim($_POST['reason']);

    $stmt = $pdo->prepare("SELECT user_id, coins FROM users WHERE username = ?");
    $stmt->execute([$target_username]);
    $target = $stmt->fetch();

    if ($target) {
        $final_amount = ($action == 'add') ? $amount : -$amount;
        $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$final_amount, $target['user_id']]);

        // Logs
        $user_log = "Admin Adjustment: " . $reason;
        $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$target['user_id'], $final_amount, $user_log]);
        
        $admin_log = "ADMIN adjusted coins for '$target_username' by $final_amount. Reason: $reason";
        $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Coin Adjustment', ?)")->execute([$uid, $admin_log]);

        $msg = "Wallet updated for $target_username.";
    } else {
        $msg = "User not found!";
        $msg_color = "red";
    }
}

// 3. FETCH DATA
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_coins = $pdo->query("SELECT SUM(coins) FROM users")->fetchColumn();
$active_disputes = $pdo->query("SELECT COUNT(*) FROM requests WHERE status = 'disputed'")->fetchColumn();

// Live Logs
$logs = $pdo->query("SELECT activity_logs.*, users.username FROM activity_logs JOIN users ON activity_logs.user_id = users.user_id ORDER BY created_at DESC LIMIT 50")->fetchAll();

// User List
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Command Center</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="brand"><span>●</span> ADMIN PANEL</div>
        <ul class="nav-links">
            <li><a href="admin_dashboard.php" class="active">Overview</a></li>
            
            <li><a href="admin_disputes.php">⚖️ Disputes (<?php echo $active_disputes; ?>)</a></li>
            
            <li><a href="profile.php">My Profile</a></li>
            <li><a href="logout.php" style="color:var(--danger)">Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>System Overview</h3></div>

        <?php if($msg): ?>
            <div class="card" style="background: <?php echo ($msg_color=='red')?'#fee2e2':'#dcfce7'; ?>; color: <?php echo ($msg_color=='red')?'#991b1b':'#166534'; ?>; margin-bottom: 20px;">
                <b><?php echo $msg; ?></b>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col card" style="border-bottom: 4px solid var(--primary);">
                <h3>👥 Users</h3>
                <h1><?php echo $total_users; ?></h1>
            </div>
            <div class="col card" style="border-bottom: 4px solid var(--warning);">
                <h3>💰 Economy</h3>
                <h1><?php echo number_format($total_coins); ?></h1>
                <small>Total Coins Circulating</small>
            </div>
            <div class="col card" style="border-bottom: 4px solid var(--danger);">
                <h3>🚨 Disputes</h3>
                <h1><?php echo $active_disputes; ?></h1>
                <small>Action Needed</small>
            </div>
        </div>

        <div class="card" style="border-left: 5px solid var(--warning); margin-bottom: 30px;">
            <h3>💰 Admin Coin Manager</h3>
            <p class="text-muted">Forcefully add or remove coins from any user.</p>
            
            <form method="POST" style="display: flex; gap: 15px; align-items: flex-end; margin-top: 15px; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1;">
                    <label>Target Username</label>
                    <input type="text" name="username" class="form-control" placeholder="username" required>
                </div>
                <div class="form-group" style="width: 150px;">
                    <label>Amount</label>
                    <input type="number" name="amount" class="form-control" placeholder="0.00" min="1" step="0.01" required>
                </div>
                <div class="form-group" style="width: 150px;">
                    <label>Action</label>
                    <select name="type" class="form-control">
                        <option value="add">➕ Add</option>
                        <option value="deduct">➖ Deduct</option>
                    </select>
                </div>
                <div class="form-group" style="flex: 2;">
                    <label>Reason</label>
                    <input type="text" name="reason" class="form-control" placeholder="Admin adjustment..." required>
                </div>
                <div class="form-group">
                    <button name="adjust_coins" class="btn btn-primary" style="background: var(--warning); color: black; border: none;">Execute</button>
                </div>
            </form>
        </div>

        <div class="row">
            <div class="col card">
                <h3>📜 System Event Log</h3>
                <div style="height: 300px; overflow-y: scroll; background: #f8fafc; padding: 10px; border: 1px solid #e2e8f0;">
                    <?php foreach($logs as $l): ?>
                        <div style="font-size: 0.85rem; padding: 5px 0; border-bottom: 1px solid #eee;">
                            <span style="color: var(--primary);">[<?php echo date("H:i", strtotime($l['created_at'])); ?>]</span>
                            <b><?php echo htmlspecialchars($l['username']); ?></b>: 
                            <?php echo htmlspecialchars($l['action']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col card">
                <h3>👤 User Management</h3>
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #eee;">
                            <th>User</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $u): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 0;">
                                <img src="uploads/<?php echo $u['profile_pic']; ?>" style="width:25px; height:25px; border-radius:50%; vertical-align:middle;">
                                <?php echo htmlspecialchars($u['username']); ?>
                            </td>
                            <td><span class="status-badge"><?php echo $u['role']; ?></span></td>
                            <td style="display:flex; gap:5px;">
                                <a href="profile.php?id=<?php echo $u['user_id']; ?>" class="btn btn-primary" style="padding: 2px 10px; font-size: 0.7rem;">View</a>
                                
                                <?php if($u['role'] != 'admin' && $u['role'] != 'banned'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                                        <button name="ban_user" class="btn btn-danger" style="padding: 2px 10px; font-size: 0.7rem;" onclick="return confirm('Ban this user?')">🚫 Ban</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>