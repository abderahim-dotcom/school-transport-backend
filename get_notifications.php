<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit();
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
$parent_id = intval($data['parent_id'] ?? 0);

if ($parent_id == 0) {
    echo json_encode(["success" => false, "message" => "parent_id required"]);
    exit();
}

$stmt = $conn->prepare("SELECT * FROM notifications WHERE parent_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $parent_id);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}
$stmt->close();
$conn->close();

echo json_encode(["success" => true, "notifications" => $notifications]);
?>