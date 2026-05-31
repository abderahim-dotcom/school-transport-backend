<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$teacherId = isset($data['teacher_id']) ? (int)$data['teacher_id'] : 0;

if ($teacherId == 0 && isset($_POST['teacher_id'])) $teacherId = (int)$_POST['teacher_id'];
if ($teacherId == 0 && isset($_GET['teacher_id'])) $teacherId = (int)$_GET['teacher_id'];

if ($teacherId == 0) {
    echo json_encode(["success" => false, "message" => "teacher_id required"]);
    $conn->close();
    exit();
}

$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT s.id_stu) as count
    FROM class c
    JOIN student s ON c.C = s.Class
    WHERE c.id_tea = ?
");
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

echo json_encode([
    "success" => true,
    "count" => (int)$row['count']
]);

$stmt->close();
$conn->close();
?>