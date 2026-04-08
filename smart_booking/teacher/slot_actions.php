<?php
session_start();
require_once '../config/db.php';

$teacher_id = $_SESSION['user_id'];
$action = $_POST['action'];

header('Content-Type: application/json');

if($action == 'create'){
    $time = $_POST['slot_time'];

    $check = $conn->query("SELECT * FROM teacher_slots WHERE teacher_id=$teacher_id AND slot_time='$time'");
    if($check->num_rows > 0){
        echo json_encode(['msg'=>'Slot already exists']);
        exit;
    }

    $conn->query("INSERT INTO teacher_slots (teacher_id, slot_time, status) VALUES ($teacher_id,'$time','available')");

    // NOTIFY STUDENTS
    $conn->query("
    INSERT INTO notifications (user_id, message, is_read, created_at)
    SELECT id, 'New consultation slot available', 0, NOW()
    FROM users WHERE role='student'
    ");

    echo json_encode(['msg'=>'Slot created']);
}

if($action == 'delete'){
    $id = $_POST['id'];
    $conn->query("DELETE FROM teacher_slots WHERE id=$id AND teacher_id=$teacher_id");
    echo json_encode(['msg'=>'Deleted']);
}

if($action == 'edit'){
    $id = $_POST['id'];
    $time = $_POST['slot_time'];

    $conn->query("UPDATE teacher_slots SET slot_time='$time' WHERE id=$id AND teacher_id=$teacher_id");
    echo json_encode(['msg'=>'Updated']);
}