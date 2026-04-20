<?php
$conn = new mysqli("localhost", "root", "", "queue_system");

if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}
?>