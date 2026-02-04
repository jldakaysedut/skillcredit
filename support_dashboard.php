<?php
require 'includes/db.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'support') {
    die("ACCESS DENIED. Support Only.");
}

// 2. Fetch Stats
// Total "Solved" (Closed)
$solved_count = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'closed'")->fetchColumn();
// Total "Pending" (Open or Answered)
$pending_count = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status != 'closed'")->fetchColumn();

// 3. Fetch Open Tickets (The Inbox)
// Note: We JOIN to get the 'agent_name' so we can see who is handling it
$tickets = $pdo->query("
    SELECT tickets.*, creator.username, agent.username AS agent_name 
    FROM tickets 
    JOIN users AS creator ON tickets.user_id = creator.user_id 
    LEFT JOIN users AS agent ON tickets.assigned_to = agent.user_id
    WHERE status != 'closed' 
    ORDER BY created_at ASC
")->fetchAll();

// 4. Fetch "Fellow Logs" (Recent Support Activity)
$logs = $pdo->query("
    SELECT ticket_replies.*, users.username, tickets.subject 
    FROM ticket_replies 
    JOIN users ON ticket_replies.sender_id = users.user_id 
    JOIN tickets ON ticket_replies.ticket_id = tickets.ticket_id 
    WHERE users.role = 'support' 
    ORDER BY ticket_replies.created_at DESC 
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Support Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar" style="background: #064e3b;"> 
        <div class="brand"><span>🎧</span> HELP DESK</div>
        <ul class="nav-links">
            <li><a href="support_dashboard.php" class="active">Inbox (<?php echo count($tickets); ?>)</a></li>
            <li><a href="logout.php" style="color:var(--danger)">Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header"><h3>Support Command Center</h3></div>

        <div class="row">
            <div class="col card" style="border-left: 5px solid var(--success);">
                <h3>✅ Total Solved</h3>
                <h1><?php echo $solved_count; ?></h1>
                <small>Lifetime Closed Tickets</small>
            </div>
            <div class="col card" style="border-left: 5px solid var(--warning);">
                <h3>⏳ Pending Issues</h3>
                <h1><?php echo $pending_count; ?></h1>
                <small>Requires Attention</small>
            </div>
        </div>

        <div class="row">
            <div class="col" style="flex: 2;">
                <div class="card">
                    <h3>📥 Active Ticket Inbox</h3>
                    <?php if(count($tickets) == 0) echo "<p class='text-muted' style='margin-top:10px;'>No pending tickets. Good job!</p>"; ?>
                    
                    <?php foreach($tickets as $t): ?>
                        <div class="list-item">
                            <div class="user-info">
                                <div style="background: #e2e8f0; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    👤
                                </div>
                                <div>
                                    <b><?php echo htmlspecialchars($t['subject']); ?></b>
                                    <br><small class="text-muted">From: <?php echo htmlspecialchars($t['username']); ?></small>
                                </div>
                            </div>
                            
                            <div>
                                <?php if(!empty($t['agent_name'])): ?>
                                    <span class="status-badge" style="background: #3b82f6; color: white;">👤 <?php echo htmlspecialchars($t['agent_name']); ?></span>
                                <?php else: ?>
                                    <span class="status-badge" style="background: var(--warning); color: black;">OPEN</span>
                                <?php endif; ?>
                                
                                <a href="view_ticket.php?id=<?php echo $t['ticket_id']; ?>" class="btn btn-primary" style="margin-left: 10px; padding: 5px 15px; font-size: 0.8rem;">Reply</a>
                            </div>
                            </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col" style="flex: 1;">
                <div class="card" style="background: #f8fafc;">
                    <h3>📜 Fellow Agent Logs</h3>
                    <small class="text-muted">Recent team activity</small>
                    <hr style="margin: 10px 0; border:0; border-top:1px solid #ddd;">
                    
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach($logs as $l): ?>
                            <div style="font-size: 0.85rem; padding: 10px 0; border-bottom: 1px solid #eee;">
                                <span style="color: #064e3b; font-weight: bold;">
                                    <?php echo htmlspecialchars($l['username']); ?>
                                </span> 
                                replied to 
                                <b>#<?php echo $l['ticket_id']; ?></b>
                                <br>
                                <span class="text-muted" style="font-size: 0.75rem;">
                                    "<?php echo substr(htmlspecialchars($l['message']), 0, 40); ?>..."
                                </span>
                                <br>
                                <span style="font-size: 0.7rem; color: #999;">
                                    <?php echo date("M d, H:i", strtotime($l['created_at'])); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if(count($logs) == 0) echo "<p class='text-muted'>No recent activity.</p>"; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>