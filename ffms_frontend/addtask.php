<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = $_SESSION['fullname'];
$message = "";

// Fetch ponds
$ponds_response = @file_get_contents("http://127.0.0.1:8000/api/ponds");
$ponds = $ponds_response ? json_decode($ponds_response, true)['data'] ?? [] : [];

// Fetch tasks
$tasks_response = @file_get_contents("http://127.0.0.1:8000/api/tasks");
$tasks = $tasks_response ? json_decode($tasks_response, true)['data'] ?? [] : [];

// Handle Add/Edit Task
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $remarks = $_POST['remarks'] ?? '';
    $type = $_POST['type'] ?? '';
    $status = $_POST['status'] ?? 'pending';
    $pond_ids = $_POST['pond_ids'] ?? [];
    $task_id = $_POST['task_id'] ?? null;

    if ($title && $type && count($pond_ids) > 0) {
        $data = [
            'title' => $title,
            'remarks' => $remarks,
            'type' => $type,
            'status' => $status,
            'pond_ids' => array_map('intval', $pond_ids),
            'task_date' => date('Y-m-d'),
        ];

        $url = "http://127.0.0.1:8000/api/tasks";
        $ch = curl_init();

        if ($task_id) {
            // Edit task using PUT
            $url .= "/$task_id";
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } else {
            // Create new task using POST
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            $message = "❌ Error: $error";
        } else {
            $decoded = json_decode($result, true);
            $message = $decoded['message'] ?? "✅ Task saved successfully!";
            // Refresh tasks list
            $tasks_response = @file_get_contents("http://127.0.0.1:8000/api/tasks");
            $tasks = $tasks_response ? json_decode($tasks_response, true)['data'] ?? [] : [];
        }
    } else {
        $message = "⚠ Please fill in all required fields and assign at least one pond!";
    }
}
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Task Management</title>
<style>
body { font-family: Arial; background: #f4f7fa; padding: 20px; }
.container { max-width: 900px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; }
h1 { color: #0077b6; text-align: center; margin-bottom: 20px; }
label { display: block; margin-top: 10px; font-weight: bold; }
input, textarea, select { width: 100%; padding: 8px; margin-top: 5px; border-radius: 5px; border: 1px solid #ccc; }
button { margin-top: 15px; width: 100%; padding: 10px; background: #0077b6; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
button:hover { background: #005f8f; }
.alert { padding: 10px; background: #d4edda; color: #155724; border-radius: 5px; margin-top: 10px; }
table { border-collapse: collapse; width: 100%; margin-top: 20px; }
th, td { border: 1px solid #e1e1e1; padding: 10px; text-align: left; }
th { background-color: #0077b6; color: #fff; }
tr:nth-child(even) { background: #f9f9f9; }
tr:hover { background: #f1f1f1; }
.editBtn { color: #0077b6; cursor: pointer; text-decoration: underline; }
.modal { display: none; position: fixed; z-index: 999; left:0; top:0; width:100%; height:100%; background: rgba(0,0,0,0.5); }
.modal-content { background:#fff; margin: auto; padding: 25px; border-radius:12px; width:450px; position:relative; }
.close { position:absolute; top:10px; right:15px; font-size:28px; font-weight:bold; cursor:pointer; color:#aaa; }
.close:hover { color:#000; }
</style>
</head>
<body>

<div class="container">
    <h1>📝 Task Management</h1>

```
<?php if ($message): ?>
    <div class="alert"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<button id="addBtn">➕ Add New Task</button>

<table>
    <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Type</th>
        <th>Status</th>
        <th>Ponds</th>
        <th>Task Date</th>
        <th>Actions</th>
    </tr>
    <?php foreach($tasks as $task): ?>
    <tr>
        <td><?= $task['id'] ?></td>
        <td><?= htmlspecialchars($task['title']) ?></td>
        <td><?= htmlspecialchars($task['type']) ?></td>
        <td><?= htmlspecialchars($task['status']) ?></td>
        <td>
            <?php
            $task_ponds = $task['ponds'] ?? [];
            $pond_names = array_map(fn($p)=> $p['name'], $task_ponds);
            echo implode(', ', $pond_names);
            ?>
        </td>
        <td><?= htmlspecialchars($task['task_date'] ?? '') ?></td>
        <td>
            <span class="editBtn"
                  data-id="<?= $task['id'] ?>"
                  data-title="<?= htmlspecialchars($task['title'], ENT_QUOTES) ?>"
                  data-type="<?= htmlspecialchars($task['type'], ENT_QUOTES) ?>"
                  data-status="<?= htmlspecialchars($task['status'], ENT_QUOTES) ?>"
                  data-remarks="<?= htmlspecialchars($task['remarks'] ?? '', ENT_QUOTES) ?>"
                  data-ponds='<?= json_encode(array_column($task_ponds, 'id')) ?>'
            >Edit</span>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
```

</div>

<div id="taskModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3 id="modalTitle">Add Task</h3>
        <form method="POST">
            <input type="hidden" name="task_id" id="task_id">
            <label>Title:</label>
            <input type="text" name="title" id="title" required>
            <label>Remarks:</label>
            <textarea name="remarks" id="remarks"></textarea>
            <label>Type:</label>
            <select name="type" id="type" required>
                <option value="feeding">Feeding</option>
                <option value="medication">Medication</option>
                <option value="maintenance">Maintenance</option>
            </select>
            <label>Status:</label>
            <select name="status" id="status">
                <option value="pending">Pending</option>
                <option value="completed">Completed</option>
            </select>
            <label>Assign Ponds:</label>
            <select name="pond_ids[]" id="pond_ids" multiple required>
                <?php foreach ($ponds as $pond): ?>
                    <option value="<?= $pond['id'] ?>"><?= htmlspecialchars($pond['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Save Task</button>
        </form>
    </div>
</div>

<script>
(function(){
    const modal = document.getElementById("taskModal");
    const addBtn = document.getElementById("addBtn");
    const span = document.getElementsByClassName("close")[0];

    addBtn.onclick = () => {
        modal.style.display = "block";
        document.getElementById("modalTitle").innerText = "Add Task";
        document.getElementById("task_id").value = "";
        document.getElementById("title").value = "";
        document.getElementById("remarks").value = "";
        document.getElementById("type").value = "feeding";
        document.getElementById("status").value = "pending";
        Array.from(document.getElementById("pond_ids").options).forEach(o => o.selected = false);
    }

    span.onclick = () => { modal.style.display = "none"; }
    window.onclick = function(event){ if(event.target == modal) modal.style.display = "none"; }

    document.querySelectorAll(".editBtn").forEach(btn => {
        btn.onclick = function() {
            modal.style.display = "block";
            document.getElementById("modalTitle").innerText = "Edit Task";
            document.getElementById("task_id").value = this.dataset.id;
            document.getElementById("title").value = this.dataset.title;
            document.getElementById("remarks").value = this.dataset.remarks;
            document.getElementById("type").value = this.dataset.type;
            document.getElementById("status").value = this.dataset.status;

            const pondIds = JSON.parse(this.dataset.ponds).map(id => Number(id));
            Array.from(document.getElementById("pond_ids").options).forEach(o => {
                o.selected = pondIds.includes(Number(o.value));
            });
        }
    });
})();
</script>

</body>
</html>
