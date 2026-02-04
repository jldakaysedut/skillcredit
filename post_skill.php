<?php
require 'includes/db.php';
if (!isset($_SESSION['user_id'])) header("Location: login.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $img = "skill_default.jpg";
    if (!empty($_FILES['image']['name'])) {
        $img = time()."_".basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], "uploads/".$img);
    }
    $pdo->prepare("INSERT INTO skills (provider_id, title, description, price, category, image) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute([$_SESSION['user_id'], $_POST['title'], $_POST['desc'], $_POST['price'], $_POST['cat'], $img]);
    header("Location: index.php");
}
?>
<!DOCTYPE html><html><head><link rel="stylesheet" href="css/style.css"></head><body>
<div class="container" style="max-width:600px">
    <div class="card">
        <h2>Post New Skill</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="text" name="title" class="form-control" placeholder="Title (e.g. Guitar Lessons)" required>
            <textarea name="desc" class="form-control" rows="5" placeholder="Description" required></textarea>
            <select name="cat" class="form-control">
                <option>Programming</option><option>Music</option><option>Art</option>
            </select>
            <input type="number" name="price" class="form-control" placeholder="Cost in Coins" required>
            <label>Image:</label><input type="file" name="image" class="form-control">
            <button class="btn btn-primary">Publish Skill</button>
            <a href="index.php" class="btn btn-outline">Cancel</a>
        </form>
    </div>
</div></body></html>