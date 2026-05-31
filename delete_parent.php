<?php
// لا تضع أي مسافات أو أسطر قبل <?php

ini_set('display_errors', 0); // إخفاء الأخطاء من الإخراج
error_reporting(0);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// قراءة البيانات
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data || !isset($data['id_p'])) {
    echo json_encode(["success" => false, "message" => "Missing parent ID"]);
    exit();
}

$id_p = intval($data['id_p']);

if ($id_p <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid parent ID"]);
    exit();
}

// الاتصال بقاعدة البيانات
$conn = new mysqli("localhost", "root", "", "Pfe");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

// 1. حذف سجلات الغياب الخاصة بأبناء هذا الأب
$stmt = $conn->prepare("DELETE FROM attendance WHERE id_stu IN (SELECT id_stu FROM student WHERE id_P = ?)");
$stmt->bind_param("i", $id_p);
$stmt->execute();
$stmt->close();

// 2. حذف الأبناء
$stmt = $conn->prepare("DELETE FROM student WHERE id_P = ?");
$stmt->bind_param("i", $id_p);
$stmt->execute();
$stmt->close();

// 3. حذف الأب
$stmt = $conn->prepare("DELETE FROM parent WHERE id_p = ?");
$stmt->bind_param("i", $id_p);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Parent deleted successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Delete failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>