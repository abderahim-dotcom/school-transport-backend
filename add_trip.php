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

$trip_name   = trim($data['trip_name'] ?? '');
$start_time  = trim($data['start_time'] ?? '');
$return_time = isset($data['return_time']) && !empty($data['return_time']) ? trim($data['return_time']) : null;
$driver_id   = isset($data['driver_id']) ? intval($data['driver_id']) : null;
$stations    = $data['stations'] ?? [];

if (empty($trip_name) || empty($start_time)) {
    echo json_encode(["success"=>false,"message"=>"Trip name and start time required"]);
    exit();
}

// ✅ التصحيح: is_active = 0 و is_return = 0
if ($driver_id && $return_time) {
    $stmt = $conn->prepare("INSERT INTO trip (T_name, Starttaim, return_time, id_d, is_active, is_return) VALUES (?,?,?,?, 0, 0)");
    $stmt->bind_param("sssi", $trip_name, $start_time, $return_time, $driver_id);
} elseif ($driver_id) {
    $stmt = $conn->prepare("INSERT INTO trip (T_name, Starttaim, id_d, is_active, is_return) VALUES (?,?,?, 0, 0)");
    $stmt->bind_param("ssi", $trip_name, $start_time, $driver_id);
} elseif ($return_time) {
    $stmt = $conn->prepare("INSERT INTO trip (T_name, Starttaim, return_time, is_active, is_return) VALUES (?,?,?, 0, 0)");
    $stmt->bind_param("sss", $trip_name, $start_time, $return_time);
} else {
    $stmt = $conn->prepare("INSERT INTO trip (T_name, Starttaim, is_active, is_return) VALUES (?,?, 0, 0)");
    $stmt->bind_param("ss", $trip_name, $start_time);
}

if (!$stmt->execute()) { 
    echo json_encode(["success"=>false,"message"=>$conn->error]); 
    exit(); 
}
$trip_id = $conn->insert_id;
$stmt->close();

// إضافة المحطات
foreach ($stations as $station) {
    $station_name = trim($station['name'] ?? '');
    $latitude  = floatval($station['latitude']);
    $longitude = floatval($station['longitude']);
    $order     = intval($station['order']);
    
    $stmt2 = $conn->prepare("INSERT INTO station (Waiting, S_Name, S_Location, Ord, id_trip) VALUES (0, ?, POINT(?,?), ?, ?)");
    $stmt2->bind_param("sddii", $station_name, $longitude, $latitude, $order, $trip_id);
    $stmt2->execute();
    $stmt2->close();
}

echo json_encode(["success"=>true,"message"=>"Trip added"]);
$conn->close();
?>