<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) { 
    echo json_encode(["success"=>false,"message"=>"Connection failed"]); 
    exit(); 
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data) {
    $id_stu = isset($_POST['id_stu']) ? intval($_POST['id_stu']) : 0;
    $in_bus = isset($_POST['in_bus']) ? intval($_POST['in_bus']) : 0;
    $driver_id = isset($_POST['driver_id']) ? intval($_POST['driver_id']) : 0;
} else {
    $id_stu = isset($data['id_stu']) ? intval($data['id_stu']) : 0;
    $in_bus = isset($data['in_bus']) ? intval($data['in_bus']) : 0;
    $driver_id = isset($data['driver_id']) ? intval($data['driver_id']) : 0;
}

if ($id_stu == 0) {
    echo json_encode(["success" => false, "message" => "Student ID required"]);
    $conn->close();
    exit();
}

// check if that student have trip to this driver
if ($driver_id > 0) {
    $check = $conn->prepare("
        SELECT s.id_stu 
        FROM student s
        INNER JOIN station st ON s.id_sta = st.id_sta
        INNER JOIN trip t ON st.id_trip = t.id_trip
        WHERE s.id_stu = ? AND t.id_d = ?
    ");
    $check->bind_param("ii", $id_stu, $driver_id);
    $check->execute();
    
    if ($check->get_result()->num_rows == 0) {
        echo json_encode([
            "success" => false, 
            "message" => "Unauthorized: Student not in your trip"
        ]);
        $check->close();
        $conn->close();
        exit();
    }
    $check->close();
}

$stmt = $conn->prepare("UPDATE student SET in_bus = ? WHERE id_stu = ?");
$stmt->bind_param("ii", $in_bus, $id_stu);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Update failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>