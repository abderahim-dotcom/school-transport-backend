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

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!$data) { echo json_encode(["success" => false, "message" => "No data"]); exit(); }

$day_map  = ['Sunday'=>1,'Monday'=>2,'Tuesday'=>3,'Wednesday'=>4,'Thursday'=>5,'Friday'=>6];
$hour_map = ['8:00'=>1,'9:00'=>2,'10:00'=>3,'11:00'=>4,'13:00'=>5,'14:00'=>6,'15:00'=>7];

$id_tea    = intval($data['id_tea']);
$full_name = trim($data['full_name'] ?? '');
$password  = $data['password'] ?? '';
$classes   = $data['classes'] ?? [];

if (empty($full_name)) {
    echo json_encode(["success" => false, "message" => "Full name required"]); exit();
}

if (!empty($password)) {
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("UPDATE teacher SET T_full_name=?, teacherpassword=? WHERE id_tea=?");
    $stmt->bind_param("ssi", $full_name, $hashed, $id_tea);
} else {
    $stmt = $conn->prepare("UPDATE teacher SET T_full_name=? WHERE id_tea=?");
    $stmt->bind_param("si", $full_name, $id_tea);
}
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("DELETE FROM class WHERE id_tea=?");
$stmt->bind_param("i", $id_tea);
$stmt->execute();
$stmt->close();

foreach ($classes as $class) {
    $className = trim($class['class'] ?? '');
    $day_str   = trim($class['day'] ?? '');
    $hour_str  = trim($class['hour'] ?? '');

    $day_num  = $day_map[$day_str] ?? null;
    $hour_num = $hour_map[$hour_str] ?? null;

    if (empty($className) || !$day_num || !$hour_num) continue;

    $stmt2 = $conn->prepare("INSERT IGNORE INTO class (D_c, H_c, C, id_tea) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("iisi", $day_num, $hour_num, $className, $id_tea);
    $stmt2->execute();
    $stmt2->close();
}

echo json_encode(["success" => true, "message" => "Teacher updated successfully"]);
$conn->close();
?>