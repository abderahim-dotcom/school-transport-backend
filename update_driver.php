<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) { echo json_encode(["success"=>false,"message"=>"Connection failed"]); exit(); }

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!$data) { echo json_encode(["success"=>false,"message"=>"No data"]); exit(); }

$id_d      = intval($data['id_d']);
$full_name = trim($data['full_name'] ?? '');
$password  = $data['password'] ?? '';

if (empty($full_name)) {
    echo json_encode(["success"=>false,"message"=>"Full name required"]); exit();
}

if (!empty($password)) {
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("UPDATE driver SET D_full_name=?, driverpassword=? WHERE id_d=?");
    $stmt->bind_param("ssi", $full_name, $hashed, $id_d);
} else {
    $stmt = $conn->prepare("UPDATE driver SET D_full_name=? WHERE id_d=?");
    $stmt->bind_param("si", $full_name, $id_d);
}
$stmt->execute();
$stmt->close();

echo json_encode(["success"=>true,"message"=>"Driver updated"]);
$conn->close();
?>