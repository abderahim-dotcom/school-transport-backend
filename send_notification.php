<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit();
}

$parent_id = 0;
$child_name = '';
$title = '';
$message = '';
$type = 'info';

$raw = file_get_contents("php://input");
if (!empty($raw)) {
    $data = json_decode($raw, true);
    if (is_array($data)) {
        $parent_id = intval($data['parent_id'] ?? 0);
        $child_name = $data['child_name'] ?? '';
        $title = $data['title'] ?? '';
        $message = $data['message'] ?? '';
        $type = $data['type'] ?? 'info';
    }
}

if ($parent_id == 0 && isset($_POST['parent_id'])) {
    $parent_id = intval($_POST['parent_id']);
    $child_name = $_POST['child_name'] ?? '';
    $title = $_POST['title'] ?? '';
    $message = $_POST['message'] ?? '';
    $type = $_POST['type'] ?? 'info';
}

if ($parent_id == 0 && isset($_GET['parent_id'])) {
    $parent_id = intval($_GET['parent_id']);
    $child_name = $_GET['child_name'] ?? '';
    $title = $_GET['title'] ?? '';
    $message = $_GET['message'] ?? '';
    $type = $_GET['type'] ?? 'info';
}

if ($parent_id == 0) {
    echo json_encode(["success" => false, "message" => "parent_id required"]);
    $conn->close();
    exit();
}

$child_name = $conn->real_escape_string($child_name);
$title = $conn->real_escape_string($title);
$message = $conn->real_escape_string($message);
$type = $conn->real_escape_string($type);

$stmt = $conn->prepare("INSERT INTO notifications (parent_id, child_name, title, message, type) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("issss", $parent_id, $child_name, $title, $message, $type);
$success = $stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(["success" => $success]);
?>