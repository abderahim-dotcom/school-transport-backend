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

$sql = "SELECT t.id_trip, t.T_name, t.Starttaim, t.return_time, d.D_full_name as driver_name,
               s.id_sta, s.Ord, s.S_Name as station_name,  -- ✅ أضف S_Name
               ST_X(s.S_Location) as longitude, ST_Y(s.S_Location) as latitude
        FROM trip t
        LEFT JOIN driver d ON t.id_d = d.id_d
        LEFT JOIN station s ON t.id_trip = s.id_trip
        ORDER BY t.id_trip, s.Ord";

$result = $conn->query($sql);
$trips = [];
while ($row = $result->fetch_assoc()) {
    $id = $row['id_trip'];
    if (!isset($trips[$id])) {
        $trips[$id] = [
            'id_trip' => $id,
            'T_name' => $row['T_name'],
            'Starttaim' => $row['Starttaim'],
            'return_time' => $row['return_time'],
            'driver_name' => $row['driver_name'],
            'stations' => []
        ];
    }
    if ($row['id_sta']) {
        $trips[$id]['stations'][] = [
            'id_sta' => $row['id_sta'],
            'order' => $row['Ord'],
            'name' => $row['station_name'] ?? 'Station',  // ✅ استخدم الاسم الحقيقي
            'latitude' => $row['latitude'],
            'longitude' => $row['longitude']
        ];
    }
}

echo json_encode(["success" => true, "trips" => array_values($trips)]);
$conn->close();
?>