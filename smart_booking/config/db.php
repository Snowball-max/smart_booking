<?php
$host = 'localhost';
$db   = 'smart_booking';
$user = 'root';
$pass = '';  // XAMPP default
$charset = 'utf8mb4';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset($charset);
?>