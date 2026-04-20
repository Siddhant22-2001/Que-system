<?php
require_once __DIR__ . '/Queue.php';
require_once __DIR__ . '/JobHandler.php';
require_once __DIR__ . '/Logger.php';

echo "Worker started...\n";

while (true) {
    // 3. Job timeout handling
    Queue::releaseStuckJobs();

    $job = Queue::getNextJob();

    if ($job) {
        echo "Processing Job ID: {$job['id']} of type {$job['type']}\n";

        try {
            JobHandler::handle($job);

            Queue::updateStatus($job['id'], 'completed', $job['attempts']);
            Logger::log($job['id'], 'completed', "Job completed");
            echo "Job ID {$job['id']} Completed successfully\n";

        } catch (Exception $e) {

            $attempts = $job['attempts'] + 1;

            if ($attempts >= 3) {
                // 4. Move failed jobs to failed_jobs table
                Queue::updateStatus($job['id'], 'failed', $attempts);
                Queue::moveToFailed($job, $e->getMessage());
                
                Logger::log($job['id'], 'failed', $e->getMessage());
                echo "Job ID {$job['id']} Failed permanently: " . $e->getMessage() . "\n";
            } else {
                // 6. Retry with backoff strategy (exponential 5, 10, 20... secs)
                $backoffDelay = pow(2, $attempts) * 5; 
                Queue::retryWithDelay($job['id'], $attempts, $backoffDelay);
                
                Logger::log($job['id'], 'error', $e->getMessage() . " - Retry $attempts (delayed {$backoffDelay}s)");
                echo "Job ID {$job['id']} Failed temporarily, retrying in {$backoffDelay}s... (" . $e->getMessage() . ")\n";
            }
        }

    } else {
        // memory protection
        if (memory_get_usage() > 100000000) {
            exit("Memory limit reached. Restarting sequence needed.");
        }
        sleep(2); // wait if no jobs
    }
}