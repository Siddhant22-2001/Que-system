<?php
require_once __DIR__ . '/db.php';

class Queue {

    public static function push($type, $payload, $priority = 'medium', $delaySeconds = 0) {
        global $conn;

        $availableAt = null;
        if ($delaySeconds > 0) {
            $availableAt = date('Y-m-d H:i:s', time() + $delaySeconds);
        }

        $stmt = $conn->prepare("INSERT INTO jobs (type, payload, priority, available_at) VALUES (?, ?, ?, ?)");
        $jsonPayload = json_encode($payload);

        $stmt->bind_param("ssss", $type, $jsonPayload, $priority, $availableAt);
        $stmt->execute();
    }

    public static function getNextJob() {
        global $conn;

        $conn->begin_transaction();

        $result = $conn->query("
            SELECT * FROM jobs 
            WHERE status = 'pending' AND (available_at IS NULL OR available_at <= NOW())
            ORDER BY 
                FIELD(priority, 'high','medium','low'),
                id ASC
            LIMIT 1
            FOR UPDATE
        ");

        if (!$result) {
            die("Query failed: " . $conn->error . "\n");
        }

        $job = $result->fetch_assoc();

        if ($job) {
            // Lock job for this worker immediately
            $conn->query("UPDATE jobs SET status='processing', reserved_at=NOW() WHERE id={$job['id']}");
        }

        $conn->commit();

        return $job;
    }

    public static function updateStatus($id, $status, $attempts) {
        global $conn;

        $stmt = $conn->prepare("UPDATE jobs SET status=?, attempts=? WHERE id=?");
        $stmt->bind_param("sii", $status, $attempts, $id);
        $stmt->execute();
    }

    public static function retryWithDelay($id, $attempts, $delaySeconds) {
        global $conn;
        
        $availableAt = date('Y-m-d H:i:s', time() + $delaySeconds);
        $stmt = $conn->prepare("UPDATE jobs SET status='pending', attempts=?, available_at=? WHERE id=?");
        $stmt->bind_param("isi", $attempts, $availableAt, $id);
        $stmt->execute();
    }

    public static function moveToFailed($job, $errorMsg) {
        global $conn;
        
        $stmt = $conn->prepare("INSERT INTO failed_jobs (job_id, payload, error, failed_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iss", $job['id'], $job['payload'], $errorMsg);
        $stmt->execute();
    }

    public static function releaseStuckJobs() {
        global $conn;
        
        // Timeout handling: any job processing for > 60 seconds is reset
        $conn->query("UPDATE jobs SET status='pending' WHERE status='processing' AND reserved_at < NOW() - INTERVAL 60 SECOND");
    }
}