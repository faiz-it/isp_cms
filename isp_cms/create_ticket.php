<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: index.html"); exit; }

if($_SERVER['REQUEST_METHOD']=='POST'){
    $subject = $_POST['subject'];
    $description = $_POST['description'];
    $priority = $_POST['priority'];
    $category = $_POST['category'];
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO tickets (user_id,category_id,subject,description,priority) VALUES (?,?,?,?,?)");
    $stmt->bind_param("iisss", $user_id, $category, $subject, $description, $priority);
    if($stmt->execute()){ echo "Ticket created! <a href='dashboard.php'>Back</a>"; }
}
$categories = $conn->query("SELECT * FROM categories");
?>
<!DOCTYPE html>
<html>
<head><title>Create Ticket</title></head>
<body>
<h2>Create Ticket</h2>
<form method="POST">
<select name="category">
<?php while($cat = $categories->fetch_assoc()){ ?>
    <option value="<?= $cat['category_id'] ?>"><?= $cat['name'] ?></option>
<?php } ?>
</select><br>
<input type="text" name="subject" placeholder="Subject" required><br>
<textarea name="description" placeholder="Description" required></textarea><br>
<select name="priority">
    <option>low</option><option>medium</option><option>high</option><option>urgent</option>
</select><br>
<button type="submit">Submit Ticket</button>
</form>
</body>
</html>
