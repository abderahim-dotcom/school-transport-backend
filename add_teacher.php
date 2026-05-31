<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "PFE");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed"]);
    exit();
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "No data received"]);
    exit();
}

// ========== Day/Hour mapping ==========
$day_map = [
    'Sunday' => 1, 'Monday' => 2, 'Tuesday' => 3,
    'Wednesday' => 4, 'Thursday' => 5, 'Friday' => 6
];
$hour_map = [
    '8' => 1, '9' => 2, '10' => 3, '11' => 4,
     '13' => 5, '14' => 6, '15' => 7
];

$full_name = trim($data['full_name'] ?? '');
$password  = $data['password'] ?? '';
$classes   = $data['classes'] ?? [];

if (empty($full_name) || empty($password)) {
    echo json_encode(["success" => false, "message" => "All fields are required"]);
    exit();
}
if (strlen($password) < 6) {
    echo json_encode(["success" => false, "message" => "Password must be at least 6 characters"]);
    exit();
}

$hashed_password = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare("INSERT INTO teacher (T_full_name, teacherpassword) VALUES (?, ?)");
$stmt->bind_param("ss", $full_name, $hashed_password);
if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => "Error adding teacher"]);
    exit();
    
}
$teacher_id = $conn->insert_id;
$stmt->close();

foreach ($classes as $class) {
    $className = trim($class['class'] ?? '');
    $day_str   = trim($class['day'] ?? '');
    $hour_str  = strval($class['hour'] ?? '');

    $day_num  = $day_map[$day_str] ?? null;
    $hour_num = $hour_map[$hour_str] ?? null;

    if (empty($className) || !$day_num || !$hour_num) continue;

    $stmt2 = $conn->prepare("INSERT INTO class (D_c, H_c, C, id_tea) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("iisi", $day_num, $hour_num, $className, $teacher_id);
    $stmt2->execute();
    $stmt2->close();
}

echo json_encode(["success" => true, "message" => "Teacher added successfully"]);
$conn->close();
?>