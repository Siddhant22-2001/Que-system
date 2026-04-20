<?php
require_once "db.php";

// Manual Retry
if (isset($_POST['retry_id'])) {
    $retryId = (int)$_POST['retry_id'];
    $stmt = $conn->prepare("UPDATE jobs SET status='pending', attempts=0 WHERE id=? AND status='failed'");
    $stmt->bind_param("i", $retryId);
    $stmt->execute();
    header("Location: dashboard.php");
    exit;
}

$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build Where Clause
$whereClause = "1=1";
$params = [];
$types = "";

if ($type_filter) {
    $whereClause .= " AND type = ?";
    $params[] = $type_filter;
    $types .= "s";
}
if ($status_filter) {
    $whereClause .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$query = "SELECT * FROM jobs WHERE $whereClause ORDER BY id DESC LIMIT 50";
$stmt = $conn->prepare($query);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stats = [
    "total" => $conn->query("SELECT COUNT(*) as c FROM jobs")->fetch_assoc()['c'],
    "completed" => $conn->query("SELECT COUNT(*) as c FROM jobs WHERE status='completed'")->fetch_assoc()['c'],
    "failed" => $conn->query("SELECT COUNT(*) as c FROM jobs WHERE status='failed'")->fetch_assoc()['c'],
    "pending" => $conn->query("SELECT COUNT(*) as c FROM jobs WHERE status='pending'")->fetch_assoc()['c']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Dashboard</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <a href="create_lead.php">Create Lead</a>
        <a href="dashboard.php" class="active">Queue Dashboard</a>
    </nav>
    <div class="container">
        
        <h2>Queue Insights</h2>
        
        <div class="stats-grid">
            <div class="stat-card stat-total">
                <h3>Total Jobs</h3>
                <div class="value"><?= $stats['total'] ?></div>
            </div>
            <div class="stat-card stat-completed">
                <h3>Completed</h3>
                <div class="value"><?= $stats['completed'] ?></div>
            </div>
            <div class="stat-card stat-failed">
                <h3>Failed</h3>
                <div class="value"><?= $stats['failed'] ?></div>
            </div>
            <div class="stat-card stat-pending">
                <h3>Pending</h3>
                <div class="value"><?= $stats['pending'] ?></div>
            </div>
        </div>

        <div class="card">
            <h3>Job Filters</h3>
            <form method="GET" class="filters">
                <div class="form-group">
                    <label>Type</label>
                    <select name="type">
                        <option value="">All Types</option>
                        <option value="email" <?= $type_filter=='email'?'selected':'' ?>>Email</option>
                        <option value="sms" <?= $type_filter=='sms'?'selected':'' ?>>SMS</option>
                        <option value="inapp" <?= $type_filter=='inapp'?'selected':'' ?>>In-App</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $status_filter=='pending'?'selected':'' ?>>Pending</option>
                        <option value="processing" <?= $status_filter=='processing'?'selected':'' ?>>Processing</option>
                        <option value="completed" <?= $status_filter=='completed'?'selected':'' ?>>Completed</option>
                        <option value="failed" <?= $status_filter=='failed'?'selected':'' ?>>Failed</option>
                    </select>
                </div>
                <button type="submit" class="btn">Filter</button>
            </form>

            <div class="table-responsive">
                <table style="margin-top: 1rem;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Attempts</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td>#<?= $job['id'] ?></td>
                        <td style="text-transform: uppercase; font-weight: 500; font-size: 0.9em;"><?= $job['type'] ?></td>
                        <td><span class="badge badge-<?= $job['status'] ?>"><?= $job['status'] ?></span></td>
                        <td><?= ucfirst($job['priority']) ?></td>
                        <td><?= $job['attempts'] ?>/3</td>
                        <td><?= $job['created_at'] ?></td>
                        <td>
                            <?php if ($job['status'] == 'failed'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="retry_id" value="<?= $job['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-warning">Retry</button>
                            </form>
                            <?php else: ?>
                                <span style="color:var(--text-muted)">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($jobs)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted);">No jobs found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>