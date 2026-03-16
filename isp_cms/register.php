<?php
include 'db.php';

$name = $_POST['name'];
$email = $_POST['email'];
$phone = $_POST['phone'];
$password = password_hash($_POST['password'], PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO users (name,email,phone,password) VALUES (?,?,?,?)");
$stmt->bind_param("ssss", $name, $email, $phone, $password);
if($stmt->execute()){
    echo "Registration successful! <a href='index.html'>Login</a>";
} else {
    echo "Error: " . $stmt->error;
}
?>