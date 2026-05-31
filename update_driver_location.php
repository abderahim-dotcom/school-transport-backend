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

// request get or post from id_d
$id_d = 0;
$lat = 0;
$lng = 0;

// first try to read get
if (isset($_GET['id_d']) && isset($_GET['lat']) && isset($_GET['lng'])) {
    $id_d = intval($_GET['id_d']);
    $lat = floatval($_GET['lat']);
    $lng = floatval($_GET['lng']);
} else {
    // try to read post
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);
    if ($data) {
        $id_d = isset($data['id_d']) ? intval($data['id_d']) : 0;
        $lat = isset($data['lat']) ? floatval($data['lat']) : 0;
        $lng = isset($data['lng']) ? floatval($data['lng']) : 0;
    }
}


if ($id_d <= 0) {
    echo json_encode(["success"=>false,"message"=>"Invalid or missing driver ID"]);
    exit();
}

$stmt = $conn->prepare("UPDATE driver SET Location = POINT(?, ?) WHERE id_d = ?");
$stmt->bind_param("ddi", $lng, $lat, $id_d);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(["success"=>true, "message"=>"Location updated successfully"]);
} else {
    echo json_encode(["success"=>true, "message"=>"No changes made (location may be the same)"]);
}

$stmt->close();
$conn->close();
?>