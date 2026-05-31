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

// link the student by driver and the trip by staion
$query = "
    SELECT 
        p.id_p, 
        p.P_full_name, 
        p.email,
        st.id_stu, 
        st.S_full_name as student_name, 
        st.Class,
        st.id_sta as student_station_id,
        sta.S_name as student_station_name,
        t.T_name as trip_name,
        d.D_full_name as driver_name,
        t.id_trip,
        t.id_d as driver_id
    FROM parent p
    LEFT JOIN student st ON p.id_p = st.id_P
    LEFT JOIN station sta ON st.id_sta = sta.id_sta
    LEFT JOIN trip t ON sta.id_trip = t.id_trip      -- ✅ عبر المحطة
    LEFT JOIN driver d ON t.id_d = d.id_d            -- ✅ عبر الرحلة
    ORDER BY p.id_p, st.id_stu
";

$result = $conn->query($query);

$parents = [];
while ($row = $result->fetch_assoc()) {
    $id_p = $row['id_p'];
    
    if (!isset($parents[$id_p])) {
        $parents[$id_p] = [
            'id_p' => $id_p,
            'P_full_name' => $row['P_full_name'],
            'email' => $row['email'],
            'children' => []
        ];
    }
    
    if ($row['id_stu']) {
        $parents[$id_p]['children'][] = [
            'id_stu'       => (int) $row['id_stu'],
            'name'         => $row['student_name'],
            'class'        => $row['Class'],
            'station_id'   => $row['student_station_id'],
            'station_name' => $row['student_station_name'],
            'trip_name'    => $row['trip_name'],
            'driver_name'  => $row['driver_name'],
            'driver_id'    => $row['driver_id']
        ];
    }
}

echo json_encode(["success" => true, "parents" => array_values($parents)]);
$conn->close();
?>