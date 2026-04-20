<?php
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/db.php';

class JobHandler {

    public static function handle($job) {
        $payload = json_decode($job['payload'], true);

        switch ($job['type']) {
            case 'email':
                // Simulate email
                sleep(1);
                Logger::log($job['id'], 'success', "Email sent to ".$payload['email']);
                break;

            case 'sms':
                // Rate Limiting: 10 SMS per second
                global $conn;
                $res = $conn->query("
                    SELECT COUNT(*) as c FROM job_logs 
                    WHERE status='success' 
                    AND message LIKE 'SMS sent%'
                    AND created_at >= NOW() - INTERVAL 1 SECOND
                ")->fetch_assoc();

                if ($res['c'] >= 10) {
                    throw new Exception("Rate limit exceeded for SMS.");
                }

                // Simulate SMS
                usleep(100000); // 0.1s
                Logger::log($job['id'], 'success', "SMS sent to ".$payload['phone']);
                break;

            case 'inapp':
                global $conn;
                $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, message, status, sent_at) VALUES (?, ?, ?, 'sent', NOW())");

                $stmt->bind_param("iss", $payload['user_id'], $job['type'], $payload['message']);
                $stmt->execute();

                Logger::log($job['id'], 'success', "In-app notification stored");
                break;

            default:
                throw new Exception("Unknown job type");
        }
    }
}