<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) { 
    echo json_encode(["success"=>false,"message"=>"Connection failed"]); 
    exit(); 
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
$id_trip = intval($data['id_trip'] ?? 0);

if ($id_trip == 0) {
    echo json_encode(["success"=>false,"message"=>"Invalid trip ID. Raw: $raw"]);
    exit();
}

// ✅ فقط حذف الرحلة (المحطات ستُحذف تلقائياً بفضل CASCADE)
$stmt = $conn->prepare("DELETE FROM trip WHERE id_trip=?");
$stmt->bind_param("i", $id_trip);
if ($stmt->execute()) {
    echo json_encode(["success"=>true,"message"=>"Trip deleted"]);
} else {
    echo json_encode(["success"=>false,"message"=>$stmt->error]);
}
$stmt->close();
$conn->close();
?>