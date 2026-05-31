<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "PFE");
if ($conn->connect_error) { echo json_encode(["success"=>false,"message"=>"Connection failed"]); exit(); }

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!$data) { echo json_encode(["success"=>false,"message"=>"No data"]); exit(); }

$full_name = trim($data['full_name'] ?? '');
$password  = $data['password'] ?? '';

if (empty($full_name) || empty($password)) {
    echo json_encode(["success"=>false,"message"=>"All fields required"]); exit();
}
if (strlen($password) < 6) {
    echo json_encode(["success"=>false,"message"=>"Password min 6 chars"]); exit();
}

$hashed = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO driver (D_full_name, driverpassword, Location) VALUES (?, ?, POINT(0,0))");
$stmt->bind_param("ss", $full_name, $hashed);
if (!$stmt->execute()) {
    echo json_encode(["success"=>false,"message"=>$conn->error]); exit();
}
$stmt->close();

echo json_encode(["success"=>true,"message"=>"Driver added successfully"]);
$conn->close();
?>