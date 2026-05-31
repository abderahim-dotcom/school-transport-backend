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

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

$parent_email = $data['parent_email'];
$parent_name  = $data['parent_name'];
$student_name = $data['student_name'];
$station_dist = $data['distance']; 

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

    $mail->setFrom('abdosebaa498@gmail.com', 'School Bus Notification');
    $mail->addAddress($parent_email, $parent_name);

    $mail->Subject = "Bus approaching - $student_name";
    $mail->Body    = "Dear $parent_name,\n\nThe school bus is approaching your child's station.\nDistance remaining: approximately {$station_dist} meters.\n\nPlease make sure $student_name is ready.\n\nBest regards,\nSchool Transportation";

    $mail->send();
    echo json_encode(["success"=>true]);
} catch (Exception $e) {
    echo json_encode(["success"=>false,"message"=>$e->getMessage()]);
}
?>