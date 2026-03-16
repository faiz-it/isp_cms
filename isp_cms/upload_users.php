<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){ 
    header("Location: dashboard.php"); exit; 
}

if(isset($_POST['submit'])){
    if($_FILES['csv_file']['size'] > 0){
        $file = fopen($_FILES['csv_file']['tmp_name'], "r");
        $headerSkipped = false;

        while(($row = fgetcsv($file, 1000, ",")) !== FALSE){
            if(!$headerSkipped){ $headerSkipped = true; continue; } // skip header

            $name = $row[0];
            $email = $row[1];
            $phone = $row[2];
            $role = strtolower($row[3]); // agent or customer
            $password = password_hash($row[4], PASSWORD_BCRYPT);

            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (name,email,phone,role,password) VALUES (?,?,?,?,?)");
            $stmt->bind_param("sssss",$name,$email,$phone,$role,$password);
            $stmt->execute();
        }
        fclose($file);
        echo "Users uploaded successfully! <a href='dashboard.php'>Back to Dashboard</a>";
    } else { echo "No file selected."; }
}
?>

<!DOCTYPE html>
<html>
<head><title>Upload Users</title></head>
<body>
<h2>Upload Agents / Customers</h2>
<form method="POST" enctype="multipart/form-data">
<input type="file" name="csv_file" accept=".csv" required><br><br>
<button type="submit" name="submit">Upload CSV</button>
</form>
<p>CSV Format: name,email,phone,role,password</p>
</body>
</html>