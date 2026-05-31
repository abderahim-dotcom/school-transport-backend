<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) { echo json_encode(["success"=>false,"message"=>"Connection failed"]); exit(); }

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!$data) { echo json_encode(["success"=>false,"message"=>"No data"]); exit(); }

$teacher_id = intval($data['teacher_id']);
$day_num    = intval($data['day_num']);   // 1=Sunday ... 5=Thursday
$hour_num   = intval($data['hour_num']); // 1=8:00 ... 8=15:00
$date       = trim($data['date']);       // YYYY-MM-DD

// البحث عن القسم
$stmt = $conn->prepare("SELECT C FROM class WHERE id_tea=? AND D_c=? AND H_c=?");
$stmt->bind_param("iii", $teacher_id, $day_num, $hour_num);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(["success"=>false,"message"=>"No class found for this slot"]);
    exit();
}
$class_name = $result->fetch_assoc()['C'];
$stmt->close();

// get all studnts with they absence if it existe
$stmt2 = $conn->prepare("
    SELECT s.id_stu, s.S_full_name,
           a.Absences
    FROM student s
    LEFT JOIN attendance a ON s.id_stu = a.id_stu AND a.date = ?
    WHERE s.Class = ?
");
$stmt2->bind_param("ss", $date, $class_name);
$stmt2->execute();
$result2 = $stmt2->get_result();

$students = [];
while ($row = $result2->fetch_assoc()) {
    $students[] = [
        'id_stu'    => $row['id_stu'],
        'S_full_name' => $row['S_full_name'],
        'Absences'  => $row['Absences'], // null=لم يسجل بعد, 0=غائب, 1=حاضر
    ];
}
$stmt2->close();

echo json_encode([
    "success"  => true,
    "class"    => $class_name,
    "date"     => $date,
    "students" => $students,
]);
$conn->close();
?>