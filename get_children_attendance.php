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

// جلب أبناء هذا الوالد
$stmt = $conn->prepare("SELECT id_stu, S_full_name, Class FROM student WHERE id_P = ?");
$stmt->bind_param("i", $id_p);
$stmt->execute();
$children_result = $stmt->get_result();

$children = [];
$hour_map = [
    1 => '8:00 - 9:00',
    2 => '9:00 - 10:00',
    3 => '10:00 - 11:00',
    4 => '11:00 - 12:00',
    5 => '12:00 - 13:00',
    6 => '13:00 - 14:00',
    7 => '14:00 - 15:00',
    8 => '15:00 - 16:00'
];

while ($child = $children_result->fetch_assoc()) {
    $id_stu = $child['id_stu'];

   
    $att_stmt = $conn->prepare("
        SELECT date, hour_num
        FROM attendance
        WHERE id_stu = ? AND Absences = 1
        ORDER BY date DESC, hour_num ASC
    ");
    $att_stmt->bind_param("i", $id_stu);
    $att_stmt->execute();
    $att_result = $att_stmt->get_result();

    $absences = [];
    while ($row = $att_result->fetch_assoc()) {
        $hour_num = intval($row['hour_num']);
        $hour_display = isset($hour_map[$hour_num]) ? $hour_map[$hour_num] : "$hour_num:00";
        $absences[] = [
            'date' => (string)$row['date'],  
            'hour' => (string)$hour_display
        ];
    }
    $att_stmt->close();

    $children[] = [
        'id_stu'   => $child['id_stu'],
        'name'     => $child['S_full_name'],
        'class'    => $child['Class'],
        'absences' => $absences,
    ];
}
$stmt->close();
$conn->close();

echo json_encode(["success" => true, "children" => $children]);
?>