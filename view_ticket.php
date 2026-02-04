<?php
require 'includes/db.php';

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$tid = (int)$_GET['id'];
$uid = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'user';

// 2. Smart Back Link
$back_link = 'index.php';
if ($role == 'admin') $back_link = 'admin_dashboard.php';
elseif ($role == 'support') $back_link = 'support_dashboard.php';

// 3. Fetch Ticket + Agent Name (NEW QUERY)
// We join 'users' twice: once for the creator, once for the assigned agent
$sql = "SELECT tickets.*, 
               creator.username AS creator_name, 
               agent.username AS agent_name 
        FROM tickets 
        LEFT JOIN users AS creator ON tickets.user_id = creator.user_id 
        LEFT JOIN users AS agent ON tickets.assigned_to = agent.user_id 
        WHERE ticket_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$tid]);
$ticket = $stmt->fetch();

if (!$ticket) die("Ticket not found.");

// 4. Access Control
if ($ticket['user_id'] != $uid && $role != 'support' && $role != 'admin') {
    die("Access Denied");
}

// 5. HANDLE REPLY & LOCKING LOGIC 🔒
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $msg = trim($_POST['message']);
    
    if ($role == 'support') {
        // A. Block if locked by someone else
        if (!empty($ticket['assigned_to']) && $ticket['assigned_to'] != $uid) {
            echo "<script>alert('❌ Locked! Agent " . htmlspecialchars($ticket['agent_name']) . " is handling this.'); window.location.reload();</script>";
            exit();
        }

        // B. Claim if unassigned
        if (empty($ticket['assigned_to'])) {
            $pdo->prepare("UPDATE tickets SET assigned_to = ? WHERE ticket_id = ?")->execute([$uid, $tid]);
        }
    }

    if(!empty($msg)) {
        $pdo->prepare("INSERT INTO ticket_replies (ticket_id, sender_id, message) VALUES (?, ?, ?)")->execute([$tid, $uid, $msg]);
        
        // Update Status
        if ($role == 'support') {
            $pdo->prepare("UPDATE tickets SET status = 'answered' WHERE ticket_id = ?")->execute([$tid]);
        } else {
            $pdo->prepare("UPDATE tickets SET status = 'open' WHERE ticket_id = ?")->execute([$tid]);
        }
        
        // Handle Close
        if (isset($_POST['close_ticket'])) {
            $pdo->prepare("UPDATE tickets SET status = 'closed' WHERE ticket_id = ?")->execute([$tid]);
        }
        
        header("Refresh:0");
        exit();
    }
}

// 6. Fetch History
$replies = $pdo->prepare("SELECT ticket_replies.*, users.username, users.role FROM ticket_replies JOIN users ON ticket_replies.sender_id = users.user_id WHERE ticket_id = ? ORDER BY created_at ASC");
$replies->execute([$tid]);
$msgs = $replies->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?php echo $tid; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="main-content" style="margin: 0 auto; max-width: 800px; padding-top: 20px;">
        
        <a href="<?php echo $back_link; ?>" class="btn btn-primary" style="margin-bottom: 20px; display:inline-block;">&larr; Back</a>

        <div class="header" style="justify-content: space-between;">
            <h3>#<?php echo $tid; ?>: <?php echo htmlspecialchars($ticket['subject']); ?></h3>
            
            <?php if($ticket['status'] == 'closed'): ?>
                <span class="status-badge" style="background: #ef4444; color: white;">CLOSED</span>
            <?php elseif(!empty($ticket['agent_name'])): ?>
                <span class="status-badge" style="background: #3b82f6; color: white;">
                    👤 Handled by <?php echo htmlspecialchars($ticket['agent_name']); ?>
                </span>
            <?php else: ?>
                <span class="status-badge" style="background: #f59e0b; color: black;">OPEN</span>
            <?php endif; ?>
        </div>

        <div class="card">
            <div style="height: 400px; overflow-y: scroll; padding: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 20px;">
                <?php foreach($msgs as $m): ?>
                    <?php $is_me = ($m['sender_id'] == $uid); ?>
                    <?php $is_staff = ($m['role'] == 'support' || $m['role'] == 'admin'); ?>
                    
                    <div style="display: flex; flex-direction: column; align-items: <?php echo $is_me ? 'flex-end' : 'flex-start'; ?>; margin-bottom: 15px;">
                        <span style="font-size: 0.8rem; color: #888; margin-bottom: 2px;">
                            <?php echo $is_staff ? '🎧 ' : ''; ?><?php echo htmlspecialchars($m['username']); ?>
                        </span>
                        <div style="max-width: 70%; padding: 10px 15px; border-radius: 15px; 
                                    background: <?php echo $is_me ? 'var(--primary)' : ($is_staff ? '#064e3b' : '#e2e8f0'); ?>; 
                                    color: <?php echo ($is_me || $is_staff) ? 'white' : 'black'; ?>;">
                            <?php echo nl2br(htmlspecialchars($m['message'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php 
                $is_locked = false;
                // If I am support, and ticket is assigned, and NOT to me -> LOCKED
                if ($role == 'support' && !empty($ticket['assigned_to']) && $ticket['assigned_to'] != $uid) {
                    $is_locked = true;
                }
            ?>

            <?php if($ticket['status'] != 'closed' && !$is_locked): ?>
                <form method="POST">
                    <textarea name="message" class="form-control" placeholder="Write a reply..." required></textarea>
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button class="btn btn-primary">Send Reply</button>
                        <?php if($role == 'support'): ?>
                            <button name="close_ticket" class="btn btn-danger">Close Ticket</button>
                        <?php endif; ?>
                    </div>
                </form>
            
            <?php elseif($is_locked): ?>
                <div class="alert" style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 10px;">
                    🚫 <b>Locked:</b> Agent <?php echo htmlspecialchars($ticket['agent_name']); ?> is handling this ticket.
                </div>
            
            <?php else: ?>
                <div class="alert" style="background: #e5e7eb; color: #374151; padding: 15px; border-radius: 10px;">
                    This ticket is closed.
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</div>

<script>
    var chatBox = document.querySelector('div[style*="overflow-y: scroll"]');
    chatBox.scrollTop = chatBox.scrollHeight;
</script>

</body>
</html>