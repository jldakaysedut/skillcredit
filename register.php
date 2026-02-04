<?php
require 'includes/db.php';
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = trim($_POST['username']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $role = $_POST['role']; // User selects: 'Learning' or 'Teaching' mostly

    // Check if exists
    $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? OR username = ?");
    $check->execute([$email, $user]);

    if ($check->rowCount() > 0) {
        $msg = "Username or Email already taken.";
    } else {
        $hashed = password_hash($pass, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, email, password, role, coins) VALUES (?, ?, ?, 'user', 50)";
        if ($pdo->prepare($sql)->execute([$user, $email, $hashed])) {
            header("Location: login.php?success=1");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Join SkillCreati</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="justify-content: center; align-items: center; background: #e2e8f0;">

    <div class="card" style="width: 400px; text-align: center;">
        <h2 style="color: var(--sidebar-bg); margin-bottom: 20px;">Create Account</h2>
        
        <?php if($msg): ?><div style="color: var(--danger); margin-bottom: 10px;"><?php echo $msg; ?></div><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <input type="text" name="username" class="form-control" placeholder="Choose Username" required>
            </div>
            <div class="form-group">
                <input type="email" name="email" class="form-control" placeholder="Email Address" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Sign Up</button>
        </form>
        
        <p style="margin-top: 20px; font-size: 0.9rem;">
            Already have an account? <a href="login.php" style="color: var(--primary); font-weight: bold;">Login</a>
        </p>
    </div>

</body>
</html>