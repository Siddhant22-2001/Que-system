<?php
require_once __DIR__ . '/db.php';

class Logger {

    public static function log($job_id, $status, $message) {
        global $conn;

        $stmt = $conn->prepare("INSERT INTO job_logs (job_id, status, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $job_id, $status, $message);
        $stmt->execute();
    }
}