<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

$id = $_POST['id'];
$status = $_POST['status'];
$feedback = $_POST['feedback'];

// UPDATE BOOKING
$conn->query("UPDATE bookings SET status='$status', feedback='$feedback' WHERE id=$id");

// GET STUDENT ID
$res = $conn->query("SELECT student_id FROM bookings WHERE id=$id");
$student = $res->fetch_assoc()['student_id'];

// NOTIFY STUDENT
$msg = "Your booking has been $status. Feedback: $feedback";

$conn->query("INSERT INTO notifications (user_id, message, is_read, created_at)
VALUES ($student, '$msg', 0, NOW())");

echo json_encode(['msg'=>'Booking updated']);