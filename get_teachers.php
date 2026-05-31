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

$day_names  = [1=>'Sunday', 2=>'Monday', 3=>'Tuesday', 4=>'Wednesday', 5=>'Thursday', 6=>'Friday'];
$hour_names = [1=>'8:00', 2=>'9:00', 3=>'10:00', 4=>'11:00', 5=>'12:00', 6=>'13:00', 7=>'14:00', 8=>'15:00'];

$stmt = $conn->prepare("SELECT t.id_tea, t.T_full_name, c.D_c, c.H_c, c.C FROM teacher t LEFT JOIN class c ON t.id_tea = c.id_tea ORDER BY t.id_tea");
$stmt->execute();
$result = $stmt->get_result();

$teachers = [];
while ($row = $result->fetch_assoc()) {
    $id = $row['id_tea'];
    if (!isset($teachers[$id])) {
        $teachers[$id] = [
            'id_tea'       => $id,
            'T_full_name'  => $row['T_full_name'],
            'classes'      => []
        ];
    }
    if ($row['D_c']) {
        $teachers[$id]['classes'][] = [
            'class' => $row['C'],
            'day'   => $day_names[$row['D_c']] ?? $row['D_c'],
            'hour'  => $hour_names[$row['H_c']] ?? $row['H_c'],
        ];
    }
}

echo json_encode(["success" => true, "teachers" => array_values($teachers)]);
$conn->close();
?>