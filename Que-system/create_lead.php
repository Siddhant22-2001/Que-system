<?php
require_once "Queue.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = 1;

    $payload = [
        "email" => $_POST['email'] ?? '',
        "phone" => $_POST['phone'] ?? '',
        "user_id" => $user_id,
        "message" => "New Lead Created"
    ];

    $delay = isset($_POST['delay']) ? (int)$_POST['delay'] : 0;

    Queue::push("email", $payload, "high", $delay);
    Queue::push("sms", $payload, "medium", $delay);
    Queue::push("inapp", $payload, "low", $delay);

    $message = "Jobs created successfully" . ($delay > 0 ? " with a $delay second delay!" : "!");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Lead - Job System</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <a href="create_lead.php" class="active">Create Lead</a>
        <a href="dashboard.php">Queue Dashboard</a>
    </nav>
    <div class="container">
        <?php if ($message): ?>
            <div class="alert"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
          
        <div class="card">
            <h2>Create New Lead</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="john@example.com">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" required placeholder="+1234567890">
                </div>
                <div class="form-group">
                    <label>Delay Execution (Seconds)</label>
                    <input type="number" name="delay" min="0" value="0">
                </div>
                <button type="submit" class="btn">Create Lead Tasks</button>
            </form>
        </div>
    </div>
</body>
</html>