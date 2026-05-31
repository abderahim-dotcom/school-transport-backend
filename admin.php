<?php
$conn = new mysqli("localhost", "root", "", "PFE");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$admin_name = "";
$password = "";

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO admin (Admin_name, adminpassword) VALUES (?, ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $admin_name, $hashed_password);

if ($stmt->execute()) {
    echo "Admin created successfully!";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>