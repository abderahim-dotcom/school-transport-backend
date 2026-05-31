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

// get stations with they trips
$query = "
    SELECT 
        s.id_sta, 
        s.S_Name as name,
        t.T_name as trip_name
    FROM station s
    LEFT JOIN trip t ON s.id_trip = t.id_trip
    WHERE s.S_Name IS NOT NULL AND s.S_Name != ''
    ORDER BY s.S_Name
";

$result = $conn->query($query);

$stations = [];
while ($row = $result->fetch_assoc()) {
    $stations[] = [
        'id_sta' => $row['id_sta'],
        'name'   => $row['name'],
        'trip_name' => $row['trip_name'] ?? ''
    ];
}

echo json_encode(["success" => true, "stations" => $stations]);
$conn->close();
?>