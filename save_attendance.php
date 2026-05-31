<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$conn = new mysqli("localhost", "root", "", "Pfe");
if ($conn->connect_error) { echo json_encode(["success"=>false,"message"=>"Connection failed"]); exit(); }

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!$data) { echo json_encode(["success"=>false,"message"=>"No data"]); exit(); }

$date       = trim($data['date'] ?? '');
$hour_num   = intval($data['hour_num']); 
$attendance = $data['attendance'] ?? [];

$hour_names = [1=>'8:00',2=>'9:00',3=>'10:00',4=>'11:00',5=>'12:00',6=>'13:00',7=>'14:00',8=>'15:00'];
$hour_display = $hour_names[$hour_num] ?? "$hour_num:00";

if (empty($date)) { echo json_encode(["success"=>false,"message"=>"Date required"]); exit(); }

$emails_sent = 0;

foreach ($attendance as $record) {
    $id_stu  = intval($record['id_stu']);
    $present = $record['present'];
    $absences_val = $present ? 0 : 1;

    $stmt = $conn->prepare("
        INSERT INTO attendance (date, hour_num, Absences, id_stu)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE Absences = ?
    ");
    $stmt->bind_param("siiii", $date, $hour_num, $absences_val, $id_stu, $absences_val);
    $stmt->execute();
    $stmt->close();

    // send a email only in the absence 
    if (!$present) {
        $info = $conn->prepare("
            SELECT s.S_full_name as student_name,
                   p.email as parent_email,
                   p.P_full_name as parent_name
            FROM student s
            JOIN parent p ON s.id_P = p.id_p
            WHERE s.id_stu = ?
        ");
        $info->bind_param("i", $id_stu);
        $info->execute();
        $info_result = $info->get_result();

        if ($info_result->num_rows > 0) {
            $row          = $info_result->fetch_assoc();
            $parent_email = $row['parent_email'];
            $student_name = $row['student_name'];
            $parent_name  = $row['parent_name'];

            if (!empty($parent_email)) {
                try {
                    $mail = new PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'abdosebaa498@gmail.com';
                    $mail->Password   = 'yozu xwcp oynp yksx';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    $mail->CharSet    = 'UTF-8';

                    $mail->setFrom('abdosebaa498@gmail.com', 'School Notification');
                    $mail->addAddress($parent_email, $parent_name);
                    $mail->Subject = "Absence - $student_name";
                    $mail->Body    = "Dear $parent_name,\n\nYour child $student_name was absent on $date at $hour_display.\n\nBest regards,\nSchool Administration";
                    $mail->send();
                    $emails_sent++;
                } catch (Exception $e) {}
            }
        }
        $info->close();
    }
}

echo json_encode(["success"=>true,"message"=>"Attendance saved","emails_sent"=>$emails_sent]);
$conn->close();
?>