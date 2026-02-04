<?php
// includes/db.php
$host = 'localhost';
$dbname = 'skillcreati_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    session_start();

    // AUTO-UPDATE ONLINE STATUS
    if (isset($_SESSION['user_id'])) {
        // Update 'is_online' to 1 whenever the user loads a page
        $stmt = $pdo->prepare("UPDATE users SET is_online = 1 WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }

} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>