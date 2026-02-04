<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");
$uid = $_SESSION['user_id']; $id = (int)$_GET['id']; $act = $_GET['action'];

if ($act == 'like' && $id > 0) {
    $chk = $pdo->prepare("SELECT like_id FROM skill_likes WHERE user_id=? AND skill_id=?");
    $chk->execute([$uid, $id]);
    if($chk->rowCount() == 0) $pdo->prepare("INSERT INTO skill_likes (user_id, skill_id) VALUES (?,?)")->execute([$uid,$id]);
    else $pdo->prepare("DELETE FROM skill_likes WHERE user_id=? AND skill_id=?")->execute([$uid,$id]);
}
if ($act == 'save' && $id > 0) {
    $chk = $pdo->prepare("SELECT save_id FROM saved_skills WHERE user_id=? AND skill_id=?");
    $chk->execute([$uid, $id]);
    if($chk->rowCount() == 0) $pdo->prepare("INSERT INTO saved_skills (user_id, skill_id) VALUES (?,?)")->execute([$uid,$id]);
    else $pdo->prepare("DELETE FROM saved_skills WHERE user_id=? AND skill_id=?")->execute([$uid,$id]);
}
header("Location: index.php");
?>