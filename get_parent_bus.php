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
$id_p = intval($data['id_p'] ?? $_GET['id_p'] ?? 0);
if ($id_p == 0) {
    echo json_encode(["success" => false, "message" => "id_p required"]);
    exit();
}
$parent_sta_id = null;
// link the student by driver by the staion
$children = [];
$global_is_active = false;
$global_is_return = false;
$global_trip_id = null;
$global_stations = [];

$stmt = $conn->prepare("
    SELECT 
        s.id_stu, 
        s.S_full_name, 
        s.in_bus,
        s.id_sta,
        st.id_trip as trip_id,
        t.id_d as driver_id,
        t.is_active,
        t.is_return,
        d.D_full_name as driver_name,
        ST_Y(d.Location) as driver_lat,
        ST_X(d.Location) as driver_lng
    FROM student s
    LEFT JOIN station st ON s.id_sta = st.id_sta
    LEFT JOIN trip t ON st.id_trip = t.id_trip
    LEFT JOIN driver d ON t.id_d = d.id_d
    WHERE s.id_P = ?
");
$stmt->bind_param("i", $id_p);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $trip_id = $row['trip_id'];
    $stations = [];
    $is_active_local = false;
    $is_return_local = false;
    $trip_id_local = null;

    // search about the trip from the staion
    if ($trip_id) {
        $trip_stmt = $conn->prepare("
            SELECT id_trip, is_active, is_return
            FROM trip
            WHERE id_trip = ? AND is_active = 1
            LIMIT 1
        ");
        $trip_stmt->bind_param("i", $trip_id);
        $trip_stmt->execute();
        $trip_row = $trip_stmt->get_result()->fetch_assoc();
        
        if ($trip_row) {
            $trip_id_local = $trip_row['id_trip'];
            $is_active_local = true;
            $is_return_local = $trip_row['is_return'] == 1;
            
            // get the staions of this trip
            $s_stmt = $conn->prepare("
                SELECT id_sta, Ord, S_name,
                       ST_Y(S_Location) as lat,
                       ST_X(S_Location) as lng
                FROM station
                WHERE id_trip = ?
                ORDER BY Ord
            ");
            $s_stmt->bind_param("i", $trip_id_local);
            $s_stmt->execute();
            $s_res = $s_stmt->get_result();
            while ($s_row = $s_res->fetch_assoc()) {
                $stations[] = [
                    'id_sta' => $s_row['id_sta'],
                    'order'  => $s_row['Ord'],
                    'name'   => $s_row['S_name'],
                    'lat'    => floatval($s_row['lat']),
                    'lng'    => floatval($s_row['lng']),
                ];
            }
            $s_stmt->close();
        }
        $trip_stmt->close();
    }

    // driver location
    $driver_lat = $row['driver_lat'] ? floatval($row['driver_lat']) : null;
    $driver_lng = $row['driver_lng'] ? floatval($row['driver_lng']) : null;
    if ($driver_lat == 0 && $driver_lng == 0) { 
        $driver_lat = null; 
        $driver_lng = null; 
    }

    // the staion of the parent from the student
    if ($parent_sta_id === null && $row['id_sta'] != null) {
        $parent_sta_id = $row['id_sta'];
    }

    $children[] = [
        'id_stu'      => $row['id_stu'],
        'name'        => $row['S_full_name'],
        'in_bus'      => $row['in_bus'] == 1,
        'driver_id'   => $row['driver_id'],
        'driver_name' => $row['driver_name'],
        'driver_lat'  => $driver_lat,
        'driver_lng'  => $driver_lng,
        'stations'    => $stations,
        'is_active'   => $is_active_local,
        'is_return'   => $is_return_local,
        'id_sta'      => $row['id_sta'],  
    ];
    if ($global_trip_id === null && $trip_id_local !== null) {
        $global_trip_id = $trip_id_local;
        $global_is_active = $is_active_local;
        $global_is_return = $is_return_local;
        $global_stations = $stations;
    }
}
$stmt->close();

$conn->close();

echo json_encode([
    "success"       => true,
    "children"      => $children,
    "parent_sta_id" => $parent_sta_id,
    "trip_id"       => $global_trip_id,
    "is_active"     => $global_is_active,
    "is_return"     => $global_is_return,
]);
?>