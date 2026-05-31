<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$conn = new mysqli("localhost", "root", "", "Pfe");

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

$username = $data['username'];
$password = $data['password'];

$stmt = $conn->prepare("SELECT id_adm, Admin_name, adminpassword FROM admin WHERE Admin_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$r = $stmt->get_result();

if ($r->num_rows > 0) {
    $row = $r->fetch_assoc();
    if (password_verify($password, $row['adminpassword'])) {
        echo json_encode([
            "success" => true, 
            "role" => "admin", 
            "name" => $row['Admin_name'],
            "id" => $row['id_adm']
        ]);
        $stmt->close();
        $conn->close();
        exit();
    }
}
$stmt->close();

$stmt = $conn->prepare("SELECT id_tea, T_full_name, teacherpassword FROM teacher WHERE T_full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$r = $stmt->get_result();

if ($r->num_rows > 0) {
    $row = $r->fetch_assoc();
    if (password_verify($password, $row['teacherpassword'])) {
        echo json_encode([
            "success" => true, 
            "role" => "teacher", 
            "name" => $row['T_full_name'], 
            "id" => $row['id_tea']
        ]);
        $stmt->close();
        $conn->close();
        exit();
    }
}
$stmt->close();

$stmt = $conn->prepare("SELECT id_p, P_full_name, parentpassword FROM parent WHERE P_full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$r = $stmt->get_result();

if ($r->num_rows > 0) {
    $row = $r->fetch_assoc();
    if (password_verify($password, $row['parentpassword'])) {
        echo json_encode([
            "success" => true, 
            "role" => "parent", 
            "name" => $row['P_full_name'], 
            "id" => $row['id_p']
        ]);
        $stmt->close();
        $conn->close();
        exit();
    }
}
$stmt->close();

$stmt = $conn->prepare("SELECT id_d, D_full_name, driverpassword FROM driver WHERE D_full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$r = $stmt->get_result();

if ($r->num_rows > 0) {
    $row = $r->fetch_assoc();
    if (password_verify($password, $row['driverpassword'])) {
        echo json_encode([
            "success" => true, 
            "role" => "driver", 
            "name" => $row['D_full_name'], 
            "id" => $row['id_d']
        ]);
        $stmt->close();
        $conn->close();
        exit();
    }
}
$stmt->close();

echo json_encode(["success" => false, "message" => "Invalid username or password"]);
$conn->close();
?>