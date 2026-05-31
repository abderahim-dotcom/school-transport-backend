<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

$conn = new mysqli("localhost", "root", "", "Pfe");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed"]);
    exit();
}

$sql = "SELECT id_sta, S_name, ST_X(S_Location) as longitude, ST_Y(S_Location) as latitude FROM station";
$result = $conn->query($sql);

$stations = [];
while ($row = $result->fetch_assoc()) {
    $stations[] = $row;
}

echo json_encode(["success" => true, "stations" => $stations]);
$conn->close();
?>