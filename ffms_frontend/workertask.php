<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_name = $_SESSION['fullname'];
$worker_id = $_SESSION['user_id'];

// Fetch all ponds
$ponds_response = file_get_contents("http://127.0.0.1:8000/api/ponds");
$ponds = json_decode($ponds_response, true)['data'] ?? [];

// Check if a pond is selected
$selected_pond_id = $_GET['pond_id'] ?? null;
$tasks = [];
$selected_pond_name = '';

if ($selected_pond_id) {
    // Fetch tasks for the selected pond
    $tasks_response = file_get_contents("http://127.0.0.1:8000/api/tasks?pond_id={$selected_pond_id}");
    $tasks = json_decode($tasks_response, true)['data'] ?? [];

    // Get pond name
    foreach ($ponds as $p) {
        if ($p['id'] == $selected_pond_id) {
            $selected_pond_name = $p['name'];
            break;
        }
    }
}

// Handle "Mark as Done"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'])) {
    $task_id = $_POST['task_id'];
    $ch = curl_init("http://127.0.0.1:8000/api/tasks/{$task_id}");
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['status' => 'completed']));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);

    header("Location: ".$_SERVER['PHP_SELF']."?pond_id={$selected_pond_id}");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Worker Pond Tasks</title>
<style>
body { font-family: Arial; background: #f4f7fa; padding: 20px; }
h1, h2 { color: #0077b6; }
.container { max-width: 900px; margin: auto; }
.ponds { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
.pond-card { background: #fff; padding: 15px; border-radius: 10px; cursor: pointer; flex: 1 0 120px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.1); text-decoration: none; color: #0077b6; }
.pond-card:hover { background: #0077b6; color: #fff; }
.task-card { background: #fff; border-radius: 10px; padding: 15px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.task-card h3 { margin: 0 0 8px; color: #0077b6; }
.task-card p { margin: 5px 0; }
.status { font-weight: bold; padding: 3px 8px; border-radius: 6px; }
.status.pending { background: #ffb84d; color: #fff; }
.status.completed { background: #5cd65c; color: #fff; }
button { margin-top: 5px; padding: 5px 10px; border-radius: 5px; background: #0077b6; color: #fff; border: none; cursor: pointer; }
button:hover { background: #005f8f; }
</style>
</head>
<body>
<div class="container">
    <h1>👷 Welcome, <?= htmlspecialchars($worker_name); ?></h1>


    <?php if ($selected_pond_id): ?>
        <h2>Tasks for Pond: <?= htmlspecialchars($selected_pond_name); ?></h2>

        <?php if (empty($tasks)): ?>
            <p>No tasks assigned to this pond yet.</p>
        <?php else: ?>
            <?php foreach ($tasks as $task): ?>
                <div class="task-card">
                    <h3><?= htmlspecialchars($task['title'] ?? 'No Title'); ?></h3>
                    <p><strong>Remarks:</strong> <?= htmlspecialchars($task['remarks'] ?? '-'); ?></p>
                    <p><strong>Type:</strong> <?= htmlspecialchars(ucfirst($task['type'] ?? '-')); ?></p>
                    <p><strong>Status:</strong>
                        <span class="status <?= $task['status'] ?? 'pending'; ?>">
                            <?= ucfirst($task['status'] ?? 'Pending'); ?>
                        </span>
                    </p>
                    <p><strong>Assigned Workers:</strong>
                        <?php
                            $worker_names = array_map(fn($w) => $w['fullname'] ?? '-', $task['workers'] ?? []);
                            echo implode(', ', $worker_names);
                        ?>
                    </p>

                    <?php if (($task['status'] ?? 'pending') !== 'completed'): ?>
                        <form method="POST" style="margin-top:10px;">
                            <input type="hidden" name="task_id" value="<?= $task['id'] ?? 0; ?>">
                            <button type="submit">Mark as Done ✅</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
