<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sub = trim($_POST['subject']);
    $msg = trim($_POST['message']);
    
    // Create Ticket
    $pdo->prepare("INSERT INTO tickets (user_id, subject, status) VALUES (?, ?, 'open')")->execute([$_SESSION['user_id'], $sub]);
    $tid = $pdo->lastInsertId();
    
    // Add First Message
    $pdo->prepare("INSERT INTO ticket_replies (ticket_id, sender_id, message) VALUES (?, ?, ?)")->execute([$tid, $_SESSION['user_id'], $msg]);
    
    echo "<script>alert('Ticket Created!'); window.location='index.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Support</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="justify-content:center; align-items:center;">
    <div class="card" style="width: 500px;">
        <h2>Contact Support</h2>
        <form method="POST">
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Message</label>
                <textarea name="message" class="form-control" rows="5" required></textarea>
            </div>
            <button class="btn btn-primary" style="width: 100%;">Submit Ticket</button>
        </form>
        <a href="index.php" style="display:block; margin-top:15px; text-align:center;">Cancel</a>
    </div>
</body>
</html>