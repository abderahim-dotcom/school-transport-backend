<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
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
    echo json_encode(["success" => false, "message" => "No data"]);
    exit();
}

$id_stu = intval($data['id_stu'] ?? 0);
$name   = trim($data['name'] ?? '');
$class  = trim($data['class'] ?? '');
$station_id = intval($data['station_id'] ?? 0);

if ($id_stu == 0 || empty($name) || empty($class) || $station_id == 0) {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit();
}

$checkStation = $conn->prepare("SELECT id_sta FROM station WHERE id_sta = ?");
$checkStation->bind_param("i", $station_id);
$checkStation->execute();
if ($checkStation->get_result()->num_rows == 0) {
    echo json_encode(["success" => false, "message" => "Station not found"]);
    $checkStation->close();
    $conn->close();
    exit();
}
$checkStation->close();

$stmt = $conn->prepare("UPDATE student SET S_full_name = ?, Class = ?, id_sta = ? WHERE id_stu = ?");
$stmt->bind_param("ssii", $name, $class, $station_id, $id_stu);
if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Student updated"]);
} else {
    echo json_encode(["success" => false, "message" => $stmt->error]);
}
$stmt->close();
$conn->close();
?>