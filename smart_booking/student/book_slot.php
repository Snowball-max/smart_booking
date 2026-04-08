<?php
session_start();
require_once '../config/db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='student'){
    exit;
}

$student_id = $_SESSION['user_id'];
$slot_id = $_POST['slot_id'];
$teacher_id = $_POST['teacher_id'];

// CHECK IF SLOT ALREADY BOOKED
$check = $conn->prepare("SELECT * FROM bookings WHERE slot_id=? AND status='approved'");
$check->bind_param("i", $slot_id);
$check->execute();
$result = $check->get_result();

if($result->num_rows > 0){
    echo "Slot already booked";
    exit;
}

// INSERT BOOKING
$stmt = $conn->prepare("INSERT INTO bookings (student_id, teacher_id, slot_id, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
$stmt->bind_param("iii", $student_id, $teacher_id, $slot_id);
$stmt->execute();

// GET DATA FOR NOTIFICATION
$student = $conn->query("SELECT full_name FROM users WHERE id=$student_id")->fetch_assoc();
$slot = $conn->query("SELECT slot_time FROM teacher_slots WHERE id=$slot_id")->fetch_assoc();

$student_name = $student['full_name'];
$slot_time = date('d M Y, h:i A', strtotime($slot['slot_time']));

$message = "$student_name booked a slot at $slot_time";

// INSERT NOTIFICATION
$stmt_notif = $conn->prepare("
INSERT INTO notifications (user_id, message, is_read, created_at) 
VALUES (?, ?, 0, NOW())
");
$stmt_notif->bind_param("is", $teacher_id, $message);
$stmt_notif->execute();

echo "Booking successful";
?>