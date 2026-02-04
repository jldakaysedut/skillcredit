<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

$user_id = $_SESSION['user_id'];
$skill_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg = "";

// Fetch Skill
$stmt = $pdo->prepare("SELECT * FROM skills WHERE skill_id = ?");
$stmt->execute([$skill_id]);
$skill = $stmt->fetch();
if (!$skill) die("Skill not found.");

// Fetch User Balance
$ustmt = $pdo->prepare("SELECT coins FROM users WHERE user_id = ?");
$ustmt->execute([$user_id]);
$user = $ustmt->fetch();

// HANDLE TRANSACTION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($user['coins'] < $skill['price']) {
        $msg = "Insufficient funds! You need " . ($skill['price'] - $user['coins']) . " more coins.";
    } else {
        $pdo->beginTransaction();
        try {
            // 1. Deduct from Seeker (Escrow Hold)
            $pdo->prepare("UPDATE users SET coins = coins - ? WHERE user_id = ?")->execute([$skill['price'], $user_id]);
            
            // 2. Create Request (Status: Pending)
            $sql = "INSERT INTO requests (seeker_id, provider_id, skill_id, amount, status) VALUES (?, ?, ?, ?, 'pending')";
            $pdo->prepare($sql)->execute([$user_id, $skill['provider_id'], $skill_id, $skill['price']]);
            $req_id = $pdo->lastInsertId();

            // 3. Log it
            $pdo->prepare("INSERT INTO coin_logs (user_id, amount, description) VALUES (?, ?, ?)")->execute([$user_id, -$skill['price'], "Escrow payment for job #$req_id"]);
            
            // 4. Notify Provider
            $pdo->prepare("INSERT INTO notifications (user_id, type, message, link) VALUES (?, 'order', 'New Job Request!', ?)")->execute([$skill['provider_id'], "my_requests.php"]);

            $pdo->commit();
            header("Location: my_requests.php"); exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = "System Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="justify-content:center; align-items:center;">
    <div class="card" style="width: 400px; text-align: center;">
        <h2>Confirm Order</h2>
        <div style="margin: 20px 0; padding: 15px; background: #f8fafc; border-radius: 10px;">
            <h3><?php echo htmlspecialchars($skill['title']); ?></h3>
            <h1 style="color: var(--primary); margin: 10px 0;"><?php echo $skill['price']; ?> Coins</h1>
            <p class="text-muted">Will be deducted from your wallet.</p>
        </div>
        
        <?php if($msg) echo "<div style='color:var(--danger); margin-bottom:10px;'>$msg</div>"; ?>

        <form method="POST">
            <button class="btn btn-primary" style="width: 100%;">Confirm & Pay</button>
        </form>
        <a href="index.php" style="display:block; margin-top:15px; color: var(--text-light);">Cancel</a>
    </div>
</body>
</html>