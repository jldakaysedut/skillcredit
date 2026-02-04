<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

$uid = $_SESSION['user_id'];
$rid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$my_role = $_SESSION['role'] ?? 'user'; // Get the user's role

// Security Check
$req = $pdo->prepare("SELECT * FROM requests WHERE request_id = ?");
$req->execute([$rid]);
$request = $req->fetch();

if (!$request) die("Request not found");

// ALLOW ACCESS IF: You are the Seeker OR Provider OR Staff (Admin/Mod/Support)
$is_participant = ($request['seeker_id'] == $uid || $request['provider_id'] == $uid);
$is_staff = ($my_role == 'admin' || $my_role == 'moderator' || $my_role == 'support');

if (!$is_participant && !$is_staff) {
    die("Access Denied. You are not part of this transaction.");
}

// HANDLE MESSAGE & FILE SEND (Only for Participants)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $is_participant) {
    $msg = trim($_POST['message']);
    $file_path = null;

    // Handle File
    if (!empty($_FILES['attachment']['name'])) {
        $file_path = time() . "_" . basename($_FILES['attachment']['name']);
        // Ensure uploads folder exists
        if (!is_dir("uploads")) mkdir("uploads");
        move_uploaded_file($_FILES['attachment']['tmp_name'], "uploads/" . $file_path);
    }

    if ($msg || $file_path) {
        $sql = "INSERT INTO messages (request_id, sender_id, message, attachment) VALUES (?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([$rid, $uid, $msg, $file_path]);
        // Refresh page to prevent resubmission
        header("Location: chat.php?id=$rid");
        exit();
    }
}

// Fetch History
$msgs = $pdo->prepare("SELECT * FROM messages WHERE request_id = ? ORDER BY sent_at ASC");
$msgs->execute([$rid]);
$history = $msgs->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chat</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="dashboard-container">
    <div class="main-content" style="margin: 0 auto; max-width: 800px;">
        <?php if($my_role == 'moderator'): ?>
            <a href="mod_disputes.php" class="btn btn-primary" style="margin-bottom:20px;">&larr; Back to Disputes</a>
        <?php elseif($my_role == 'admin'): ?>
            <a href="admin_disputes.php" class="btn btn-primary" style="margin-bottom:20px;">&larr; Back to Disputes</a>
        <?php else: ?>
            <a href="my_requests.php" class="btn btn-primary" style="margin-bottom:20px;">&larr; Back to Dashboard</a>
        <?php endif; ?>
        
        <div class="card">
            <div class="header">
                <h3>Chat Room</h3>
                <span class="status-badge"><?php echo strtoupper($request['status']); ?></span>
            </div>
            
            <div class="chat-box" style="height: 400px; overflow-y: auto; background: #f8fafc; padding: 20px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
                <?php foreach($history as $m): ?>
                    <?php $is_me = ($m['sender_id'] == $uid); ?>
                    <div style="display:flex; justify-content: <?php echo $is_me ? 'flex-end' : 'flex-start'; ?>;">
                        <div style="max-width: 70%; margin-bottom: 10px; padding: 10px 15px; border-radius: 15px; background: <?php echo $is_me ? 'var(--primary)' : '#e2e8f0'; ?>; color: <?php echo $is_me ? 'white' : 'black'; ?>;">
                            
                            <?php if($m['message']) echo nl2br(htmlspecialchars($m['message'])); ?>
                            
                            <?php if($m['attachment']): ?>
                                <div style="margin-top: 5px; padding-top: 5px; border-top: 1px solid rgba(0,0,0,0.1);">
                                    📎 <a href="uploads/<?php echo htmlspecialchars($m['attachment']); ?>" target="_blank" style="color:inherit; text-decoration:underline;">View Attachment</a>
                                </div>
                            <?php endif; ?>

                            <div style="font-size: 0.7rem; opacity: 0.6; margin-top: 5px; text-align: right;">
                                <?php echo date("M d, H:i", strtotime($m['sent_at'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if($is_participant): ?>
                <form method="POST" enctype="multipart/form-data">
                    <textarea name="message" rows="3" class="form-control" placeholder="Type your message..."></textarea>
                    <input type="file" name="attachment" class="form-control" style="margin-top:8px;">
                    <button class="btn btn-primary" style="margin-top:10px;">Send</button>
                </form>
            <?php else: ?>
                <div class="alert" style="background: #e0f2fe; color: #0369a1; padding: 15px; border-radius: 10px; text-align: center;">
                    👁️ <b>Read-Only Mode:</b> You are viewing this chat as a Moderator/Admin.
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
    // Auto-scroll to bottom of chat
    var cb = document.querySelector(".chat-box");
    cb.scrollTop = cb.scrollHeight;
</script>

</body>
</html>