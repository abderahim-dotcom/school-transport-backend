<?php
// لا تضع أي مسافات أو أسطر قبل <?php

ini_set('display_errors', 0);
error_reporting(0);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!$data || !isset($data['id_stu'])) {
    echo json_encode(["success" => false, "message" => "Missing student ID"]);
    exit();
}

$id_stu = intval($data['id_stu']);

if ($id_stu <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid student ID"]);
    exit();
}

$conn = new mysqli("localhost", "root", "", "Pfe");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

// 1. حذف سجلات الغياب
$stmt = $conn->prepare("DELETE FROM attendance WHERE id_stu = ?");
$stmt->bind_param("i", $id_stu);
$stmt->execute();
$stmt->close();

// 2. حذف الطالب
$stmt = $conn->prepare("DELETE FROM student WHERE id_stu = ?");
$stmt->bind_param("i", $id_stu);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Student deleted successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Delete failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>