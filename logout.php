<?php
session_start();
// Set user to offline before destroying session
if(isset($_SESSION['user_id'])) {
    require 'includes/db.php';
    $pdo->prepare("UPDATE users SET is_online = 0 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
}
session_destroy();
header("Location: login.php");
?>