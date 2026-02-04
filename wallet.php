<?php
require 'includes/db.php';
$uid = $_SESSION['user_id'];
$logs = $pdo->query("SELECT * FROM coin_logs WHERE user_id=$uid ORDER BY log_id DESC")->fetchAll();
$user = $pdo->query("SELECT coins FROM users WHERE user_id=$uid")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Wallet</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-light); border-bottom: 2px solid #eee; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .amount-pos { color: var(--seeker); font-weight: bold; }
        .amount-neg { color: var(--danger); font-weight: bold; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="brand"><span>●</span> SkillCreati</div>
        <ul class="nav-links">
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="my_requests.php">My Transactions</a></li>
            <li><a href="wallet.php" class="active">Wallet</a></li>
             <li><a href="profile.php">My Profile</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>Wallet History</h3></div>

        <div class="row">
            <div class="col card" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: white;">
                <h3>Current Balance</h3>
                <h1 style="font-size: 3rem;"><?php echo number_format($user['coins'], 2); ?></h1>
                <small>Coins Available</small>
            </div>
        </div>

        <div class="card">
            <h3>Transaction Log</h3>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($logs as $l): ?>
                        <tr>
                            <td><?php echo date("M d, Y", strtotime($l['transaction_date'])); ?></td>
                            <td><?php echo htmlspecialchars($l['description']); ?></td>
                            <td class="<?php echo ($l['amount'] >= 0) ? 'amount-pos' : 'amount-neg'; ?>">
                                <?php echo ($l['amount'] > 0) ? '+' : ''; ?><?php echo number_format($l['amount'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>