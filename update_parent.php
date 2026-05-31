<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!$data) {
    echo json_encode(["success" => false, "message" => "No data received"]);
    exit();
}

$id_p = intval($data['id_p'] ?? 0);
$full_name = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$new_children = $data['new_children'] ?? [];

if ($id_p == 0 || empty($full_name) || empty($email)) {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit();
}

if (!empty($password)) {
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("UPDATE parent SET P_full_name = ?, email = ?, parentpassword = ? WHERE id_p = ?");
    $stmt->bind_param("sssi", $full_name, $email, $hashed, $id_p);
} else {
    $stmt = $conn->prepare("UPDATE parent SET P_full_name = ?, email = ? WHERE id_p = ?");
    $stmt->bind_param("ssi", $full_name, $email, $id_p);
}

if (!$stmt->execute()) {
    echo json_encode(["success" => false, "message" => "Update failed: " . $stmt->error]);
    $stmt->close();
    $conn->close();
    exit();
}
$stmt->close();

$addedCount = 0;
foreach ($new_children as $child) {
    $child_name = trim($child['name'] ?? '');
    $child_class = trim($child['class'] ?? '');
    $station_id = isset($child['station_id']) ? intval($child['station_id']) : null;

    if (empty($child_name) || empty($child_class)) {
        continue;
    }
    
    if (!$station_id) {
        continue;
    }
    
    $check_stmt = $conn->prepare("SELECT id_sta FROM station WHERE id_sta = ?");
    $check_stmt->bind_param("i", $station_id);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows == 0) {
        $check_stmt->close();
        continue;
    }
    $check_stmt->close();
    
    $ins = $conn->prepare("
        INSERT INTO student (S_full_name, Class, id_P, id_sta) 
        VALUES (?, ?, ?, ?)
    ");
    $ins->bind_param("ssii", $child_name, $child_class, $id_p, $station_id);
    
    if ($ins->execute()) {
        $addedCount++;
    }
    $ins->close();
}

echo json_encode([
    "success" => true, 
    "message" => "Parent updated successfully. Added $addedCount new children."
]);
$conn->close();
?>