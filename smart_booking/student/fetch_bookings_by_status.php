<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if(!isset($_SESSION['user_id']) || $_SESSION['role']!='student'){
    echo json_encode([]);
    exit;
}

$student_id = $_SESSION['user_id'];
$status = $_POST['status'] ?? '';

if(!$status) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT b.subject, u.full_name as teacher_name, ts.slot_time, b.status, b.feedback
    FROM bookings b
    JOIN teacher_slots ts ON b.slot_id = ts.id
    JOIN users u ON b.teacher_id = u.id
    WHERE b.student_id=? AND b.status=?
    ORDER BY ts.slot_time DESC
");
$stmt->bind_param("is", $student_id, $status);
$stmt->execute();
$result = $stmt->get_result();

$bookings = [];
while($row = $result->fetch_assoc()){
    $bookings[] = $row;
}

echo json_encode($bookings);