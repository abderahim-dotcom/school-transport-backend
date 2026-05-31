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

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "No data received"]);
    exit();
}

$id_tea = intval($data['id_tea']);

// حذف الحصص أولاً
$stmt = $conn->prepare("DELETE FROM class WHERE id_tea = ?");
$stmt->bind_param("i", $id_tea);
$stmt->execute();
$stmt->close();

// حذف الأستاذ
$stmt = $conn->prepare("DELETE FROM teacher WHERE id_tea = ?");
$stmt->bind_param("i", $id_tea);
if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => $conn->error]);
    exit();
}
$stmt->close();

echo json_encode(["success" => true, "message" => "Teacher deleted successfully"]);
$conn->close();
?>