<?php
require 'includes/db.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("ACCESS DENIED. Admin Only.");
}

$msg = "";

// 2. HANDLE JUDGMENT
if (isset($_POST['decide'])) {
    $rid = $_POST['req_id'];
    $decision = $_POST['decide']; // 'refund' or 'pay'
    
    // Fetch Request Info
    $req = $pdo->prepare("SELECT * FROM requests WHERE request_id = ?");
    $req->execute([$rid]);
    $data = $req->fetch();

    if ($data) {
        $pdo->beginTransaction();

        if ($decision == 'refund') {
            // REFUND SEEKER
            $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$data['amount'], $data['seeker_id']]);
            $pdo->prepare("UPDATE requests SET status = 'refunded' WHERE request_id = ?")->execute([$rid]);
            $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$data['seeker_id'], $data['amount'], "Dispute Resolved: Refunded for Job #$rid"]);
            $msg = "Decision: Money refunded to Student.";
        } 
        elseif ($decision == 'pay') {
            // PAY PROVIDER
            $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$data['amount'], $data['provider_id']]);
            $pdo->prepare("UPDATE requests SET status = 'completed' WHERE request_id = ?")->execute([$rid]);
            $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$data['provider_id'], $data['amount'], "Dispute Resolved: Paid for Job #$rid"]);
            $msg = "Decision: Money released to Teacher.";
        }
        
        $pdo->commit();
    }
}

// 3. FETCH DISPUTES
$disputes = $pdo->query("
    SELECT requests.*, 
           seeker.username AS seeker_name, 
           provider.username AS provider_name,
           skills.title AS skill_title
    FROM requests 
    JOIN users AS seeker ON requests.seeker_id = seeker.user_id 
    JOIN users AS provider ON requests.provider_id = provider.user_id 
    JOIN skills ON requests.skill_id = skills.skill_id
    WHERE requests.status = 'disputed'
    ORDER BY requests.created_at ASC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dispute Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="brand"><span>⚖️</span> ADMIN COURT</div>
        <ul class="nav-links">
            <li><a href="admin_dashboard.php">Overview</a></li>
            <li><a href="admin_disputes.php" class="active">Disputes (<?php echo count($disputes); ?>)</a></li>
            <li><a href="logout.php" style="color:var(--danger)">Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>Dispute Resolution Center</h3></div>
        
        <?php if($msg) echo "<div class='card' style='background:#dcfce7; color:#166534; margin-bottom:20px;'>$msg</div>"; ?>

        <div class="card">
            <?php if(count($disputes) == 0): ?>
                <p class="text-muted">No active disputes. Peace and order maintained! 🕊️</p>
            <?php else: ?>
                <?php foreach($disputes as $d): ?>
                    <div class="list-item" style="display:block; border-left: 5px solid var(--danger); padding-left: 15px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <div>
                                <h4>Case #<?php echo $d['request_id']; ?>: <?php echo htmlspecialchars($d['skill_title']); ?></h4>
                                <p>
                                    <b>Seeker:</b> <?php echo htmlspecialchars($d['seeker_name']); ?> <br>
                                    <b>Provider:</b> <?php echo htmlspecialchars($d['provider_name']); ?> <br>
                                    <b>Amount Held:</b> <?php echo $d['amount']; ?> Coins
                                </p>
                            </div>
                            <div style="text-align:right;">
                                <span class="status-badge" style="background:var(--danger); color:white">DISPUTED</span>
                                <br><small><?php echo date("M d, Y", strtotime($d['created_at'])); ?></small>
                            </div>
                        </div>

                        <div style="background:#fff1f2; padding:10px; border-radius:10px; margin:10px 0; border:1px solid #fecaca;">
                            <b>🚨 Complaint:</b> "<?php echo htmlspecialchars($d['dispute_reason']); ?>"
                        </div>

                        <div style="display:flex; gap:10px; margin-bottom: 20px;">
                            <?php if($d['proof_file']): ?>
                                <a href="uploads/<?php echo $d['proof_file']; ?>" target="_blank" class="btn btn-primary" style="font-size:0.8rem;">📎 View Proof</a>
                            <?php endif; ?>
                            <a href="chat.php?id=<?php echo $d['request_id']; ?>" target="_blank" class="btn btn-primary" style="font-size:0.8rem;">💬 Read Chat</a>
                        </div>

                        <form method="POST" style="display:flex; gap:10px;">
                            <input type="hidden" name="req_id" value="<?php echo $d['request_id']; ?>">
                            <button name="decide" value="refund" class="btn btn-seeker" onclick="return confirm('Refund to Student?')" style="flex:1;">⬅️ Student Wins (Refund)</button>
                            <button name="decide" value="pay" class="btn btn-provider" onclick="return confirm('Pay Teacher?')" style="flex:1;">➡️ Teacher Wins (Pay)</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>