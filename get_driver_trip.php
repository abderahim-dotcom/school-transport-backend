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
$id_d = intval($data['id_d'] ?? $_GET['id_d'] ?? 0);

if ($id_d == 0) {
    echo json_encode(["success" => false, "message" => "id_d required"]);
    exit();
}

// get trips withe they stations
$stmt = $conn->prepare("
    SELECT t.id_trip, t.T_name, t.Starttaim, t.return_time, t.is_active, t.is_return,
           t.go_deactivated_date, t.return_deactivated_date,
           s.id_sta, s.Ord, s.Waiting, s.S_Name as station_name,
           ST_Y(s.S_Location) as lat, ST_X(s.S_Location) as lng
    FROM trip t
    LEFT JOIN station s ON t.id_trip = s.id_trip
    WHERE t.id_d = ?
    ORDER BY t.Starttaim, s.Ord
");
$stmt->bind_param("i", $id_d);
$stmt->execute();
$result = $stmt->get_result();

$trips = [];
while ($row = $result->fetch_assoc()) {
    $id_trip = $row['id_trip'];
    if (!isset($trips[$id_trip])) {
        $trips[$id_trip] = [
            'id_trip'     => $id_trip,
            'T_name'      => $row['T_name'],
            'Starttaim'   => $row['Starttaim'],
            'return_time' => $row['return_time'],
            'is_active'   => (int)$row['is_active'],
            'is_return'   => (int)$row['is_return'],
            'go_deactivated_date'   => $row['go_deactivated_date'],
            'return_deactivated_date' => $row['return_deactivated_date'],
            'stations'    => [],
        ];
    }
    if ($row['id_sta']) {
        $trips[$id_trip]['stations'][] = [
            'id_sta'  => $row['id_sta'],
            'order'   => $row['Ord'],
            'waiting' => $row['Waiting'],
            'name'    => $row['station_name'] ?? 'Station',
            'lat'     => (float)$row['lat'],
            'lng'     => (float)$row['lng'],
        ];
    }
}
$stmt->close();

// get students from stations and trip
$stmt2 = $conn->prepare("
    SELECT DISTINCT 
        s.id_stu, 
        s.S_full_name, 
        s.in_bus, 
        s.id_p, 
        s.id_sta,
        p.email as parent_email, 
        p.P_full_name as parent_name
    FROM student s
    INNER JOIN parent p ON s.id_p = p.id_p
    INNER JOIN station st ON s.id_sta = st.id_sta
    INNER JOIN trip t ON st.id_trip = t.id_trip
    WHERE t.id_d = ?
");
$stmt2->bind_param("i", $id_d);
$stmt2->execute();
$students = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt2->close();

echo json_encode([
    "success"  => true,
    "trips"    => array_values($trips),
    "students" => $students,
]);
$conn->close();
?>