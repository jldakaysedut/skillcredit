<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");
$uid = $_SESSION['user_id'];
$msg = "";

// --- LOGIC: HANDLE ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rid = $_POST['req_id'];
    $action = $_POST['action'];
    
    // Fetch Request details
    $stmt = $pdo->prepare("SELECT * FROM requests WHERE request_id = ?");
    $stmt->execute([$rid]);
    $req = $stmt->fetch();

    if (!$req) die("Request not found.");

    // 1. PROVIDER: Accept Job
    if ($action == 'approve_start') {
        $pdo->prepare("UPDATE requests SET status = 'in_progress' WHERE request_id = ?")->execute([$rid]);
        // Notify Seeker
        $pdo->prepare("INSERT INTO notifications (user_id, type, message, link) VALUES (?, 'system', 'Teacher accepted your request!', 'my_requests.php')")->execute([$req['seeker_id']]);
        $msg = "Job Accepted!";
    }
    
    // 2. PROVIDER: Decline Job (NEW! 🌟)
    elseif ($action == 'decline_job') {
        $pdo->beginTransaction();
        // Set Status to Rejected
        $pdo->prepare("UPDATE requests SET status = 'rejected' WHERE request_id = ?")->execute([$rid]);
        // Refund Seeker
        $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$req['amount'], $req['seeker_id']]);
        // Log Refund
        $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$req['seeker_id'], $req['amount'], "Refund: Job #$rid declined by provider"]);
        $pdo->commit();
        $msg = "Job Declined. Money refunded to student.";
    }

    // 3. SEEKER: Cancel Request (NEW! 🌟)
    elseif ($action == 'cancel_req') {
        $pdo->beginTransaction();
        // Set Status to Cancelled
        $pdo->prepare("UPDATE requests SET status = 'cancelled' WHERE request_id = ?")->execute([$rid]);
        // Refund Seeker
        $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$req['amount'], $req['seeker_id']]);
        // Log Refund
        $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$req['seeker_id'], $req['amount'], "Refund: You cancelled Job #$rid"]);
        $pdo->commit();
        $msg = "Request Cancelled. Money refunded.";
    }

    // 4. PROVIDER: Deliver Work
    elseif ($action == 'deliver_work') {
        if (!empty($_FILES['proof']['name'])) {
            $file = time() . "_" . basename($_FILES['proof']['name']);
            if (!is_dir("uploads")) mkdir("uploads"); 
            move_uploaded_file($_FILES['proof']['tmp_name'], "uploads/" . $file);
            
            $pdo->prepare("UPDATE requests SET status = 'delivered', proof_file = ? WHERE request_id = ?")->execute([$file, $rid]);
            // Notify Seeker
            $pdo->prepare("INSERT INTO notifications (user_id, type, message, link) VALUES (?, 'system', 'Work Delivered! Check it now.', 'my_requests.php')")->execute([$req['seeker_id']]);
            $msg = "Work marked as Delivered!";
        } else {
            $msg = "You must upload a proof file!";
        }
    }

    // 5. SEEKER: Confirm & Release Money
    elseif ($action == 'confirm_complete') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE requests SET status = 'completed', completed_at = NOW() WHERE request_id = ?")->execute([$rid]);
        // Pay Provider
        $pdo->prepare("UPDATE users SET coins = coins + ? WHERE user_id = ?")->execute([$req['amount'], $req['provider_id']]);
        // Logs
        $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$req['provider_id'], $req['amount'], "Payment for Job #$rid"]);
        // Notify Provider
        $pdo->prepare("INSERT INTO notifications (user_id, type, message, link) VALUES (?, 'money', 'You received payment for Job #$rid', 'wallet.php')")->execute([$req['provider_id']]);
        $pdo->commit();
        $msg = "Transaction Complete! Money released.";
    }

    // 6. SEEKER: Dispute
    elseif ($action == 'dispute') {
        $reason = $_POST['reason'];
        $pdo->prepare("UPDATE requests SET status = 'disputed', dispute_reason = ? WHERE request_id = ?")->execute([$reason, $rid]);
        $msg = "Order disputed. Admin will review.";
    }
}

// FETCH DATA
$learning = $pdo->query("SELECT requests.*, skills.title FROM requests JOIN skills ON requests.skill_id = skills.skill_id WHERE seeker_id = $uid ORDER BY request_id DESC")->fetchAll();
$teaching = $pdo->query("SELECT requests.*, skills.title, users.username FROM requests JOIN skills ON requests.skill_id = skills.skill_id JOIN users ON requests.seeker_id = users.user_id WHERE requests.provider_id = $uid ORDER BY request_id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Transactions</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="brand"><span>●</span> SkillCreati</div>
        <ul class="nav-links">
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="my_requests.php" class="active">My Transactions</a></li>
            <li><a href="wallet.php">Wallet</a></li>
             <li><a href="profile.php">My Profile</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>Transaction Manager</h3></div>
        <?php if($msg) echo "<div class='card' style='color:var(--primary); margin-bottom: 20px;'>$msg</div>"; ?>

        <div class="row">
            
            <div class="col">
                <h3 style="color: var(--seeker);">🎓 I am Learning</h3>
                <?php if(count($learning) > 0): ?>
                    <?php foreach($learning as $r): ?>
                        <div class="card" style="border-left: 5px solid var(--seeker); margin-bottom: 15px;">
                            <h4><?php echo htmlspecialchars($r['title']); ?></h4>
                            <span class="status-badge"><?php echo strtoupper($r['status']); ?></span>
                            
                            <div style="margin-top: 10px;">
                                <?php if($r['status'] == 'in_progress' || $r['status'] == 'delivered' || $r['status'] == 'disputed'): ?>
                                    <a href="chat.php?id=<?php echo $r['request_id']; ?>" class="btn btn-primary" style="padding:5px 10px;">Chat</a>
                                <?php endif; ?>
                                
                                <?php if($r['status'] == 'pending'): ?>
                                    <form method="POST" style="margin-top:10px;">
                                        <input type="hidden" name="req_id" value="<?php echo $r['request_id']; ?>">
                                        <button name="action" value="cancel_req" class="btn btn-danger" onclick="return confirm('Cancel request and get refund?')">❌ Cancel Request</button>
                                    </form>
                                <?php endif; ?>

                                <?php if($r['status'] == 'delivered'): ?>
                                    <hr>
                                    <p style="font-size:0.9rem; color:var(--text-light)">Teacher marked this as done.</p>
                                    <a href="uploads/<?php echo $r['proof_file']; ?>" target="_blank" style="color:var(--primary); display:block; margin-bottom:10px;">📎 View Proof of Work</a>
                                    
                                    <form method="POST">
                                        <input type="hidden" name="req_id" value="<?php echo $r['request_id']; ?>">
                                        <button name="action" value="confirm_complete" class="btn btn-seeker">✅ Release Money</button>
                                    </form>
                                    
                                    <form method="POST" style="margin-top:5px;">
                                        <input type="hidden" name="req_id" value="<?php echo $r['request_id']; ?>">
                                        <input type="text" name="reason" placeholder="Reason for dispute..." class="form-control" style="margin-bottom:5px;" required>
                                        <button name="action" value="dispute" class="btn btn-danger">🚨 Dispute</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No active learning requests.</p>
                <?php endif; ?>
            </div>

            <div class="col">
                <h3 style="color: var(--provider);">💼 I am Teaching</h3>
                <?php if(count($teaching) > 0): ?>
                    <?php foreach($teaching as $r): ?>
                        <div class="card" style="border-left: 5px solid var(--provider); margin-bottom: 15px;">
                            <h4><?php echo htmlspecialchars($r['title']); ?></h4>
                            <p class="text-muted">Student: <?php echo htmlspecialchars($r['username']); ?></p>
                            <span class="status-badge"><?php echo strtoupper($r['status']); ?></span>

                            <div style="margin-top: 10px;">
                                <?php if($r['status'] == 'pending'): ?>
                                    <form method="POST" style="display:flex; gap:10px;">
                                        <input type="hidden" name="req_id" value="<?php echo $r['request_id']; ?>">
                                        <button name="action" value="approve_start" class="btn btn-provider">✅ Accept</button>
                                        <button name="action" value="decline_job" class="btn btn-danger">🚫 Decline</button>
                                    </form>

                                <?php elseif($r['status'] == 'in_progress'): ?>
                                    <a href="chat.php?id=<?php echo $r['request_id']; ?>" class="btn btn-primary" style="padding:5px 10px;">Chat</a>
                                    
                                    <form method="POST" enctype="multipart/form-data" style="margin-top:10px; background:#f9f9f9; padding:10px; border-radius:10px;">
                                        <label>Upload Final Work:</label>
                                        <input type="file" name="proof" required>
                                        <input type="hidden" name="req_id" value="<?php echo $r['request_id']; ?>">
                                        <button name="action" value="deliver_work" class="btn btn-provider" style="width:100%; margin-top:5px;">🚀 Deliver</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No incoming jobs yet.</p>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

</body>
</html>