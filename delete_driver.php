<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed"]);
    exit();
}

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);
$id_d = intval($data['id_d']);

// حذف السائق
$stmt = $conn->prepare("DELETE FROM driver WHERE id_d=?");
$stmt->bind_param("i", $id_d);
$stmt->execute();
$stmt->close();

echo json_encode(["success" => true, "message" => "Driver deleted"]);
$conn->close();
?>