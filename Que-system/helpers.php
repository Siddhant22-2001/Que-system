<?php
require_once __DIR__ . '/db.php';

function retryJob($job, $error) {
    global $conn;

    $attempts = $job['attempts'] + 1;

    if ($attempts >= 3) {

        $stmt = $conn->prepare("
            INSERT INTO failed_jobs (job_id, payload, error)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $job['id'], $job['payload'], $error);
        $stmt->execute();

        $conn->query("UPDATE jobs SET status='failed', attempts=$attempts WHERE id={$job['id']}");

    } else {

        $delay = pow(2, $attempts) * 5;

        $stmt = $conn->prepare("
            UPDATE jobs
            SET status='pending', attempts=?, available_at=DATE_ADD(NOW(), INTERVAL ? SECOND)
            WHERE id=?
        ");
        $stmt->bind_param("iii", $attempts, $delay, $job['id']);
        $stmt->execute();
    }
}

function releaseStuckJobs() {
    global $conn;

    $conn->query("
        UPDATE jobs
        SET status='pending'
        WHERE status='processing'
        AND reserved_at < NOW() - INTERVAL 60 SECOND
    ");
}