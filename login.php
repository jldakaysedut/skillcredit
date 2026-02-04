<?php
require 'includes/db.php';
$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['profile_pic'] = $user['profile_pic'];

        // Log Activity
        $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, 'Login', 'User Logged In')")->execute([$user['user_id']]);

        // Redirect Logic
        if ($user['role'] == 'admin') header("Location: admin_dashboard.php");
        elseif ($user['role'] == 'moderator') header("Location: mod_dashboard.php");
        elseif ($user['role'] == 'support') header("Location: support_dashboard.php");
        else header("Location: index.php"); // Normal Users
        exit();
    } else {
        $msg = "Invalid Email or Password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login SkillCreati</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="justify-content: center; align-items: center; background: #e2e8f0;">

    <div class="card" style="width: 400px; text-align: center;">
        <h2 style="color: var(--sidebar-bg); margin-bottom: 10px;">Welcome Back</h2>
        <p class="text-muted" style="margin-bottom: 20px;">Login to your dashboard</p>
        
        <?php if($msg): ?><div style="color: var(--danger); margin-bottom: 10px;"><?php echo $msg; ?></div><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <input type="email" name="email" class="form-control" placeholder="Email" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
        </form>
        
        <div style="margin-top: 20px; font-size: 0.9rem;">
            <a href="register.php">Create Account</a> | <a href="index.php?guest=true">Guest Mode</a>
        </div>
    </div>

</body>
</html>