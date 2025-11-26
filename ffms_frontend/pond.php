<?php
session_start();

// Only allow admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Database connection
include "dbconnection.php";

// Fetch approved workers
$workersStmt = $conn->prepare("SELECT id, fullname FROM users WHERE role = 'worker' AND status = 'approved'");
$workersStmt->execute();
$workersList = $workersStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle Add Pond
if (isset($_POST['add_pond'])) {
    $name = $_POST['name'];
    $type = $_POST['type'];
    $category = $_POST['category'];
    $location = $_POST['location'] ?? '';
    $workers = $_POST['workers'] ?? [];

    try {
        $stmt = $conn->prepare("INSERT INTO ponds (name, type, category, location, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$name, $type, $category, $location]);
        $pond_id = $conn->lastInsertId();

        if (!empty($workers)) {
            $assignStmt = $conn->prepare("INSERT INTO assignments (pond_id, user_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
            foreach ($workers as $worker_id) {
                $assignStmt->execute([$pond_id, $worker_id]);
            }
        }

        header("Location: pond.php?success=1");
        exit();
    } catch (PDOException $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}

// Handle Delete Pond
if (isset($_GET['delete'])) {
    $pond_id = (int)$_GET['delete'];
    try {
        $conn->prepare("DELETE FROM assignments WHERE pond_id = ?")->execute([$pond_id]);
        $conn->prepare("DELETE FROM ponds WHERE id = ?")->execute([$pond_id]);
        header("Location: pond.php?deleted=1");
        exit();
    } catch (PDOException $e) {
        $error = "❌ Error deleting: " . $e->getMessage();
    }
}

// Handle Edit Pond
if (isset($_POST['edit_pond'])) {
    $pond_id = $_POST['pond_id'];
    $name = $_POST['name'];
    $type = $_POST['type'];
    $category = $_POST['category'];
    $location = $_POST['location'] ?? '';
    $workers = $_POST['workers'] ?? [];

    try {
        $stmt = $conn->prepare("UPDATE ponds SET name=?, type=?, category=?, location=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$name, $type, $category, $location, $pond_id]);

        $conn->prepare("DELETE FROM assignments WHERE pond_id=?")->execute([$pond_id]);

        if (!empty($workers)) {
            $assignStmt = $conn->prepare("INSERT INTO assignments (pond_id, user_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
            foreach ($workers as $worker_id) {
                $assignStmt->execute([$pond_id, $worker_id]);
            }
        }

        header("Location: pond.php?updated=1");
        exit();
    } catch (PDOException $e) {
        $error = "❌ Error updating: " . $e->getMessage();
    }
}

// Fetch all ponds with assigned workers
$pondsStmt = $conn->prepare("
    SELECT p.*, 
        GROUP_CONCAT(u.fullname SEPARATOR ', ') AS assigned_workers
    FROM ponds p
    LEFT JOIN assignments a ON p.id = a.pond_id
    LEFT JOIN users u ON a.user_id = u.id
    GROUP BY p.id
    ORDER BY p.id ASC
");
$pondsStmt->execute();
$ponds = $pondsStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Pond Management</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
/* --- Reset & Body --- */
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Poppins', sans-serif; display: flex; min-height: 100vh; background: #f5f6fa; color: #333; }

/* --- Sidebar --- */
.sidebar {
    width: 220px;
    background: #fff;
    box-shadow: 2px 0 15px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    padding: 25px 10px;
    border-top-right-radius: 20px;
    border-bottom-right-radius: 20px;
    height: 100vh;
}
.sidebar a {
    color: #333;
    text-decoration: none;
    margin-bottom: 15px;
    font-weight: 500;
    padding: 12px;
    border-radius: 10px;
    transition: all 0.3s;
}
.sidebar a:hover, .sidebar a.active { color: #fff; background-color: #007BFF; }

/* --- Main content --- */
.main-content {
    flex: 1;
    padding: 30px;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.main-content h2 {
    margin-bottom: 20px;
    color: #007BFF;
    font-size: 26px;
}

/* --- Table --- */
table {
    border-collapse: collapse;
    width: 100%;
    max-width: 950px;
    background: #fff;
    border-radius:10px;
    overflow: hidden;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
}
th, td { border: 1px solid #e1e1e1; padding: 12px; text-align: left; }
th { background-color: #007BFF; color: #fff; font-weight: 500; }
tr:nth-child(even){ background: #f9f9f9; }
tr:hover { background: #f1f1f1; }

/* --- Buttons --- */
#toggleFormBtn {
    padding: 10px 20px;
    margin-bottom: 20px;
    cursor: pointer;
    background: #007BFF;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    transition: 0.2s;
}
#toggleFormBtn:hover { background: #0056b3; }
a.editBtn {
    color: #007BFF;
    text-decoration: none;
    font-weight: 500;
}
a.editBtn:hover { text-decoration: underline; }
a { transition: 0.2s; }

/* --- Modal Styles --- */
.modal { display: none; position: fixed; z-index: 999; left:0; top:0; width:100%; height:100%; background: rgba(0,0,0,0.5); }
.modal-content { background:#fff; margin: auto; padding: 25px; border-radius:12px; width:420px; position:relative; box-shadow:0 8px 25px rgba(0,0,0,0.25); }
.modal-content h3 { margin-bottom:20px; color:#007BFF; }
.close { position:absolute; top:10px; right:15px; font-size:28px; font-weight:bold; cursor:pointer; color:#aaa; }
.close:hover { color:#000; }
.modal-content input, .modal-content select, .modal-content button {
    width:100%; margin-bottom:12px; padding:10px; border-radius:6px; border:1px solid #ccc;
}
.modal-content button { background:#28a745; color:#fff; border:none; cursor:pointer; font-weight:500; }
.modal-content button:hover { background:#218838; }

/* --- Messages --- */
.success { color: green; margin-bottom: 10px; font-weight:500; }
.error { color: red; margin-bottom: 10px; font-weight:500; }

/* --- Responsive --- */
@media(max-width:768px){
    .sidebar{ width: 180px; padding:20px 5px; }
    .main-content{ padding:20px 10px; }
    table, th, td{ font-size:13px; }
    .modal-content{ width:90%; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
<a href="analytics.php" >Dashboard</a>
<a href="pond.php"class="active">Create Pond</a>

<a href="admin_supplies.php">Inventory</a>
<a href="activitylog.php">Activity Log</a>
<a href="admin_reports.php" >Reports</a>
<a href="approval.php">Approval</a>
</div>

<!-- Main Content -->
<div class="main-content">
    <h2>Pond Management</h2>

    <!-- Toggle Button -->
    <button id="toggleFormBtn">➕ Add New Pond</button>

    <!-- Table -->
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Type</th>
            <th>Category</th>
            <th>Location</th>
            <th>Created At</th>
            <th>Assigned Workers</th>
            <th>Actions</th>
        </tr>
        <?php foreach($ponds as $pond): ?>
        <tr>
            <td><?= $pond['id'] ?></td>
            <td><?= htmlspecialchars($pond['name']) ?></td>
            <td><?= $pond['type'] ?></td>
            <td><?= $pond['category'] ?></td>
            <td><?= htmlspecialchars($pond['location'] ?? '') ?></td>
            <td><?= $pond['created_at'] ?></td>
            <td><?= $pond['assigned_workers'] ?: "—" ?></td>
            <td>
                <a href="javascript:void(0);" class="editBtn" 
                   data-id="<?= $pond['id'] ?>" 
                   data-name="<?= htmlspecialchars($pond['name']) ?>" 
                   data-type="<?= $pond['type'] ?>" 
                   data-category="<?= $pond['category'] ?>" 
                   data-location="<?= htmlspecialchars($pond['location'] ?? '') ?>"
                   data-workers="<?= $pond['assigned_workers'] ?>"
                >Edit</a> | 
                <a href="?delete=<?= $pond['id'] ?>" onclick="return confirm('Delete this pond?')">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<!-- Add Pond Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <span class="close" id="addClose">&times;</span>
        <h3>Add New Pond</h3>
        <form method="POST">
            <?php if(isset($_GET['success'])) echo "<p class='success'>✅ Pond added successfully!</p>"; ?>
            <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>

            <label>Pond Name:</label>
            <input type="text" name="name" required>

            <label>Type:</label>
            <select name="type" required>
                <option value="">-- Select Type --</option>
                <option value="grow_out">Grow Out</option>
                <option value="fingerlings">Fingerlings</option>
                <option value="breeders">Breeders</option>
            </select>

            <label>Category:</label>
            <select name="category" required>
                <option value="">-- Select Category --</option>
                <option value="mud">Mud</option>
                <option value="concrete">Concrete</option>
            </select>

            <label>Location (Optional):</label>
            <input type="text" name="location">

            <label>Assign Workers:</label>
            <select name="workers[]" multiple>
                <?php foreach($workersList as $worker): ?>
                    <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['fullname']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="add_pond">Add Pond & Assign Workers</button>
        </form>
    </div>
</div>

<!-- Edit Pond Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Edit Pond</h3>
        <form method="POST">
            <input type="hidden" name="pond_id" id="edit_pond_id">

            <label>Pond Name:</label>
            <input type="text" name="name" id="edit_name" required>

            <label>Type:</label>
            <select name="type" id="edit_type" required>
                <option value="">-- Select Type --</option>
                <option value="grow_out">Grow Out</option>
                <option value="fingerlings">Fingerlings</option>
                <option value="breeders">Breeders</option>
            </select>

            <label>Category:</label>
            <select name="category" id="edit_category" required>
                <option value="">-- Select Category --</option>
                <option value="mud">Mud</option>
                <option value="concrete">Concrete</option>
            </select>

            <label>Location:</label>
            <input type="text" name="location" id="edit_location">

            <label>Assign Workers:</label>
            <select name="workers[]" id="edit_workers" multiple>
                <?php foreach($workersList as $worker): ?>
                    <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['fullname']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" name="edit_pond">Update Pond</button>
        </form>
    </div>
</div>

<script>
// Add Pond Modal Logic
const addBtn = document.getElementById('toggleFormBtn');
const addModal = document.getElementById('addModal');
const addClose = document.getElementById('addClose');
addBtn.onclick = () => addModal.style.display = 'block';
addClose.onclick = () => addModal.style.display = 'none';
window.onclick = e => { if(e.target == addModal) addModal.style.display = 'none'; }

// Edit Pond Modal Logic
var editModal = document.getElementById("editModal");
var span = document.getElementsByClassName("close")[1]; // second close button
document.querySelectorAll(".editBtn").forEach(function(btn){
    btn.onclick = function(){
        editModal.style.display = "block";
        document.getElementById("edit_pond_id").value = this.dataset.id;
        document.getElementById("edit_name").value = this.dataset.name;
        document.getElementById("edit_type").value = this.dataset.type;
        document.getElementById("edit_category").value = this.dataset.category;
        document.getElementById("edit_location").value = this.dataset.location;

        var workers = this.dataset.workers ? this.dataset.workers.split(', ') : [];
        var options = document.getElementById("edit_workers").options;
        for (var i=0; i<options.length; i++){
            options[i].selected = workers.includes(options[i].text);
        }
    };
});
span.onclick = function(){ editModal.style.display = "none"; }
window.onclick = function(event){ if(event.target==editModal){ editModal.style.display="none"; } }
</script>
</body>
</html>
