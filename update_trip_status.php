<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit();
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$id_trip = intval($data['id_trip'] ?? 0);
$is_active = isset($data['is_active']) ? intval($data['is_active']) : 0;
$is_return = isset($data['is_return']) ? intval($data['is_return']) : 0;
$deactivate = isset($data['deactivate']) ? (bool)$data['deactivate'] : true;  // ✅ إضافة هذا

$today = date('Y-m-d');

if ($id_trip == 0) {
    echo json_encode(["success" => false, "message" => "Invalid trip ID"]);
    exit();
}

if ($deactivate) {
    if ($is_return == 1) {
        $stmt = $conn->prepare("UPDATE trip SET is_active = ?, is_return = ?, return_deactivated_date = ? WHERE id_trip = ?");
        $stmt->bind_param("iisi", $is_active, $is_return, $today, $id_trip);
    } else {
        $stmt = $conn->prepare("UPDATE trip SET is_active = ?, is_return = ?, go_deactivated_date = ? WHERE id_trip = ?");
        $stmt->bind_param("iisi", $is_active, $is_return, $today, $id_trip);
    }
} else {
    $stmt = $conn->prepare("UPDATE trip SET is_active = ?, is_return = ? WHERE id_trip = ?");
    $stmt->bind_param("iii", $is_active, $is_return, $id_trip);
}

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => $stmt->error]);
}
$stmt->close();
$conn->close();
?>