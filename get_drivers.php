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

$stmt = $conn->prepare("SELECT DISTINCT d.id_d, d.D_full_name FROM driver d ORDER BY d.D_full_name");
$stmt->execute();
$result = $stmt->get_result();

$drivers = [];
while ($row = $result->fetch_assoc()) {
    $drivers[] = [
        'id_d' => $row['id_d'],
        'D_full_name' => $row['D_full_name']
    ];
}

echo json_encode(["success" => true, "drivers" => $drivers]);
$conn->close();
?>