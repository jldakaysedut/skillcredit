<?php
require 'includes/db.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'moderator') {
    die("ACCESS DENIED. Moderator Only.");
}

$msg = "";

// 2. HANDLE JUDGMENT
if (isset($_POST['decide'])) {
    $rid = $_POST['req_id'];
    $decision = $_POST['decide'];
    
    $req = $pdo->prepare("SELECT * FROM requests WHERE request_id = ?");
    $req->execute([$rid]);
    $data = $req->fetch();

    if ($data) {
        $pdo->beginTransaction();
        if ($decision == 'refund') {
            $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$data['amount'], $data['seeker_id']]);
            $pdo->prepare("UPDATE requests SET status = 'refunded' WHERE request_id = ?")->execute([$rid]);
            $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$data['seeker_id'], $data['amount'], "Dispute Won: Refunded for Job #$rid"]);
            $msg = "Decision: Student won. Refunded.";
        } elseif ($decision == 'pay') {
            $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$data['amount'], $data['provider_id']]);
            $pdo->prepare("UPDATE requests SET status = 'completed' WHERE request_id = ?")->execute([$rid]);
            $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$data['provider_id'], $data['amount'], "Dispute Won: Paid for Job #$rid"]);
            $msg = "Decision: Teacher won. Paid.";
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
    <title>Dispute Court</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar" style="background: #3f0e40;"> 
        <div class="brand"><span>⚖️</span> MOD COURT</div>
        <ul class="nav-links">
            <li><a href="mod_dashboard.php">Back to Dashboard</a></li>
            <li><a href="mod_disputes.php" class="active">Disputes (<?php echo count($disputes); ?>)</a></li>
            <li><a href="logout.php" style="color:var(--danger)">Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>Dispute Resolution Court</h3></div>
        
        <?php if($msg) echo "<div class='card' style='background:#dcfce7; color:#166534; margin-bottom:20px;'>$msg</div>"; ?>

        <div class="card">
            <?php if(count($disputes) == 0): ?>
                <p class="text-muted">No active disputes. All good! 🕊️</p>
            <?php else: ?>
                <?php foreach($disputes as $d): ?>
                    <div class="list-item" style="display:block; border-left: 5px solid var(--danger); padding-left: 15px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                            <div>
                                <h4>Case #<?php echo $d['request_id']; ?>: <?php echo htmlspecialchars($d['skill_title']); ?></h4>
                                <p class="text-muted">
                                    <b>Student:</b> <?php echo htmlspecialchars($d['seeker_name']); ?> <br>
                                    <b>Teacher:</b> <?php echo htmlspecialchars($d['provider_name']); ?> <br>
                                    <b>Amount:</b> <?php echo $d['amount']; ?> Coins
                                </p>
                            </div>
                            <div style="text-align:right;">
                                <span class="status-badge" style="background:var(--danger); color:white">DISPUTED</span>
                                <br><small><?php echo date("M d, Y", strtotime($d['created_at'])); ?></small>
                            </div>
                        </div>

                        <div style="background:#fff1f2; padding:15px; border-radius:10px; margin:15px 0; border:1px solid #fecaca;">
                            <b>🚨 Complaint:</b> "<?php echo htmlspecialchars($d['dispute_reason']); ?>"
                        </div>

                        <div style="display:flex; gap:10px; margin-bottom: 20px;">
                            <?php if($d['proof_file']): ?>
                                <a href="uploads/<?php echo $d['proof_file']; ?>" target="_blank" class="btn btn-primary" style="font-size:0.8rem;">📎 Check Proof</a>
                            <?php endif; ?>
                            <a href="chat.php?id=<?php echo $d['request_id']; ?>" target="_blank" class="btn btn-primary" style="font-size:0.8rem;">💬 Read Chat</a>
                        </div>

                        <form method="POST" style="display:flex; gap:10px;">
                            <input type="hidden" name="req_id" value="<?php echo $d['request_id']; ?>">
                            <button name="decide" value="refund" class="btn btn-seeker" onclick="return confirm('Refund Student?')" style="flex:1;">⬅️ Student Wins</button>
                            <button name="decide" value="pay" class="btn btn-provider" onclick="return confirm('Pay Teacher?')" style="flex:1;">➡️ Teacher Wins</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>