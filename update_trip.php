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
    echo json_encode(["success" => false, "message" => "No data"]);
    exit();
}

$id_trip     = intval($data['id_trip'] ?? 0);
$trip_name   = trim($data['trip_name'] ?? '');
$start_time  = trim($data['start_time'] ?? '');
$return_time = empty($data['return_time']) ? null : trim($data['return_time']);
$driver_id   = isset($data['driver_id']) ? intval($data['driver_id']) : null;
$stations    = $data['stations'] ?? [];

if ($id_trip == 0 || empty($trip_name) || empty($start_time)) {
    echo json_encode(["success" => false, "message" => "Invalid data"]);
    exit();
}

if ($driver_id && $return_time) {
    $stmt = $conn->prepare("UPDATE trip SET T_name = ?, Starttaim = ?, return_time = ?, id_d = ?, is_active = 0, is_return = 0 WHERE id_trip = ?");
    $stmt->bind_param("sssii", $trip_name, $start_time, $return_time, $driver_id, $id_trip);
} elseif ($driver_id) {
    $stmt = $conn->prepare("UPDATE trip SET T_name = ?, Starttaim = ?, return_time = NULL, id_d = ?, is_active = 0, is_return = 0 WHERE id_trip = ?");
    $stmt->bind_param("ssii", $trip_name, $start_time, $driver_id, $id_trip);
} elseif ($return_time) {
    $stmt = $conn->prepare("UPDATE trip SET T_name = ?, Starttaim = ?, return_time = ?, id_d = NULL, is_active = 0, is_return = 0 WHERE id_trip = ?");
    $stmt->bind_param("sssi", $trip_name, $start_time, $return_time, $id_trip);
} else {
    $stmt = $conn->prepare("UPDATE trip SET T_name = ?, Starttaim = ?, return_time = NULL, id_d = NULL, is_active = 0, is_return = 0 WHERE id_trip = ?");
    $stmt->bind_param("ssi", $trip_name, $start_time, $id_trip);
}

if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => $stmt->error]);
    exit();
}
$stmt->close();


$existingStations = [];
$query = "SELECT id_sta, Ord FROM station WHERE id_trip = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id_trip);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $existingStations[$row['id_sta']] = $row['Ord'];
}
$stmt->close();

$newStationIds = [];

foreach ($stations as $station) {
    $station_id = isset($station['id_sta']) ? intval($station['id_sta']) : null;
    $station_name = trim($station['name'] ?? '');
    $latitude  = floatval($station['latitude']);
    $longitude = floatval($station['longitude']);
    $order     = intval($station['order']);

    if ($station_id && isset($existingStations[$station_id])) {
        $updateStmt = $conn->prepare("UPDATE station SET S_Name = ?, S_Location = POINT(?, ?), Ord = ? WHERE id_sta = ?");
        $updateStmt->bind_param("sddii", $station_name, $longitude, $latitude, $order, $station_id);
        $updateStmt->execute();
        $updateStmt->close();
        $newStationIds[] = $station_id;
    } else {
        $insertStmt = $conn->prepare("INSERT INTO station (Waiting, S_Name, S_Location, Ord, id_trip) VALUES (0, ?, POINT(?, ?), ?, ?)");
        $insertStmt->bind_param("sddii", $station_name, $longitude, $latitude, $order, $id_trip);
        $insertStmt->execute();
        $newId = $conn->insert_id;
        $insertStmt->close();
        $newStationIds[] = $newId;
    }
}

$toDelete = array_diff(array_keys($existingStations), $newStationIds);
if (!empty($toDelete)) {
    $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
    $deleteStmt = $conn->prepare("DELETE FROM station WHERE id_sta IN ($placeholders)");
    $types = str_repeat('i', count($toDelete));
    $deleteStmt->bind_param($types, ...$toDelete);
    $deleteStmt->execute();
    $deleteStmt->close();
}

echo json_encode(["success" => true, "message" => "Trip updated successfully"]);
$conn->close();
?>