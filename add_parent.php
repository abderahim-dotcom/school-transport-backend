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

$full_name = trim($data['full_name'] ?? '');
$password = $data['password'] ?? '';
$email = trim($data['email'] ?? '');
$children = $data['children'] ?? [];

if (empty($full_name) || empty($password) || empty($email)) {
    echo json_encode(["success" => false, "message" => "All fields required"]);
    exit();
}
if (strlen($password) < 6) {
    echo json_encode(["success" => false, "message" => "Password min 6 chars"]);
    exit();
}
if (empty($children)) {
    echo json_encode(["success" => false, "message" => "At least one child is required"]);
    exit();
}

// ============================================
// 1. إضافة الأب (بدون id_sta)
// ============================================
$hashed = password_hash($password, PASSWORD_BCRYPT);
$stmt = $conn->prepare("INSERT INTO parent (P_full_name, parentpassword, email) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $full_name, $hashed, $email);

if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => $conn->error]);
    exit();
}
$parent_id = $conn->insert_id;
$stmt->close();

// ============================================
// 2. إضافة الأطفال (لكل طفل محطة فقط)
// ✅ المعدل: تم إزالة id_d و id_trip نهائياً
// ============================================
$addedCount = 0;
$failedCount = 0;

foreach ($children as $child) {
    $child_name = trim($child['name'] ?? '');
    $child_class = trim($child['class'] ?? '');
    $station_id = isset($child['station_id']) ? intval($child['station_id']) : null;

    if (empty($child_name) || empty($child_class)) {
        $failedCount++;
        continue;
    }
    
    if (!$station_id) {
        $failedCount++;
        continue;
    }
    
    // ✅ التحقق من وجود المحطة (اختياري)
    $check_stmt = $conn->prepare("SELECT id_sta FROM station WHERE id_sta = ?");
    $check_stmt->bind_param("i", $station_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows == 0) {
        $failedCount++;
        $check_stmt->close();
        continue;
    }
    $check_stmt->close();
    
    // ✅ إضافة الطفل مع id_sta فقط (بدون id_trip و id_d)
    $ins = $conn->prepare("
        INSERT INTO student (S_full_name, Class, id_P, id_sta) 
        VALUES (?, ?, ?, ?)
    ");
    $ins->bind_param("ssii", $child_name, $child_class, $parent_id, $station_id);
    
    if ($ins->execute()) {
        $addedCount++;
    } else {
        $failedCount++;
    }
    $ins->close();
}

echo json_encode([
    "success" => true, 
    "message" => "Parent added successfully. Added $addedCount children" . ($failedCount > 0 ? " ($failedCount failed)" : "")
]);
$conn->close();
?>