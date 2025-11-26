<?php
session_start();

// --- Only allow admin access ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$api_url = "http://127.0.0.1:8000/api/reports";
$reports = [];
$response = @file_get_contents($api_url);

if ($response !== false) {
    $decoded = json_decode($response, true);
    // Handle both structures: direct array or with "data" key
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        $reports = $decoded['data'];
    } elseif (is_array($decoded)) {
        $reports = $decoded;
    }
}

$statusFilter = $_GET['status'] ?? 'All';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Reports Management</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: #f0f2f5;
        margin: 0;
        padding: 0;
        display: flex;
    }
    .sidebar {
        width: 220px;
        background: #fff;
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding-top: 20px;
        border-top-right-radius: 15px;
        border-bottom-right-radius: 15px;
        box-shadow: 2px 0 15px rgba(0,0,0,0.2);
    }
    .sidebar a {
        color: #333;
        text-decoration: none;
        width: 90%;
        padding: 12px 0;
        text-align: center;
        margin: 4px 0;
        border-radius: 8px;
        font-weight: 500;
        transition: 0.2s;
    }
    .sidebar a:hover, .sidebar a.active { background: #007bff; color: #fff; }

    main {
        margin-left: 220px;
        padding: 20px;
        width: 100%;
        min-height: 100vh;
    }

    header {
        background: #007bff;
        color: white;
        padding: 16px;
        text-align: center;
        font-size: 20px;
        font-weight: 600;
        border-radius: 10px;
        margin-bottom: 20px;
    }

    .filter-section {
        margin-bottom: 20px;
        text-align: center;
    }
    select {
        padding: 8px 12px;
        font-size: 16px;
        border-radius: 6px;
        border: 1px solid #ccc;
    }

    .reports-container {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 20px;
    }
    .report-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        width: 320px;
        overflow: hidden;
        transition: transform 0.2s;
    }
    .report-card:hover { transform: translateY(-5px); }
    .report-image {
        width: 100%;
        height: 180px;
        object-fit: cover;
    }
    .report-details { padding: 15px; }
    .report-details h3 { margin: 0 0 10px; color: #007bff; }
    .report-details p { margin: 5px 0; color: #333; }
    .status {
        font-weight: bold;
        padding: 6px 10px;
        border-radius: 5px;
        display: inline-block;
    }
    .Pending { background: #ffb84d; color: #fff; }
    .Reviewed { background: #4da6ff; color: #fff; }
    .Resolved { background: #5cd65c; color: #fff; }

    .actions {
        margin-top: 10px;
        display: flex;
        justify-content: space-between;
    }
    .actions button {
        padding: 8px 12px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: 500;
        color: white;
        transition: 0.2s;
    }
    .btn-review { background: #007bff; }
    .btn-review:hover { opacity: 0.85; }
    .btn-resolve { background: #28a745; }
    .btn-resolve:hover { opacity: 0.85; }
    .btn-delete { background: #dc3545; }
    .btn-delete:hover { opacity: 0.85; }

    @media(max-width:768px){
        main { margin-left: 0; padding: 10px; }
        .sidebar { width: 100%; height: auto; position: relative; flex-direction: row; justify-content: space-around; border-radius: 0; box-shadow: none; }
        .reports-container { flex-direction: column; align-items: center; }
    }
</style>
</head>
<body>

<div class="sidebar">
<a href="analytics.php">Dashboard</a>
    <a href="pond.php">Create Pond</a>
    
    <a href="admin_supplies.php">Inventory</a>
    <a href="activitylog.php">Activity Log</a>
    <a href="admin_reports.php" class="active">Reports</a>
    <a href="approval.php">Approval</a>
</div>

<main>
<header>Admin - Pond Reports</header>

<div class="filter-section">
    <form method="GET" action="">
        <label for="status">Filter by Status:</label>
        <select name="status" id="status" onchange="this.form.submit()">
            <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All</option>
            <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
            <option value="Reviewed" <?= $statusFilter === 'Reviewed' ? 'selected' : '' ?>>Reviewed</option>
            <option value="Resolved" <?= $statusFilter === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
        </select>
    </form>
</div>

<div class="reports-container">
<?php
if (empty($reports)) {
    echo "<p>No reports available.</p>";
} else {
    foreach ($reports as $report) {
        $id = $report['id'] ?? '';
        $pond_id = $report['pond_id'] ?? 'N/A';
        $worker_id = $report['worker_id'] ?? 'N/A';
        $reason = $report['reason'] ?? 'No reason provided';
        $status = $report['status'] ?? 'Pending';
        $created_at = isset($report['created_at']) ? date('F j, Y, g:i a', strtotime($report['created_at'])) : 'N/A';
        $imageUrl = !empty($report['image']) ? "http://127.0.0.1:8000/storage/" . $report['image'] : '';

        if ($statusFilter !== 'All' && $status !== $statusFilter) continue;

        echo "<div class='report-card'>";
        if ($imageUrl) {
            echo "<img src='{$imageUrl}' class='report-image' alt='Report Image'>";
        }
        echo "
            <div class='report-details'>
                <h3>Pond ID: {$pond_id}</h3>
                <p><strong>Reason:</strong> {$reason}</p>
                <p><strong>Worker ID:</strong> {$worker_id}</p>
                <p><strong>Date:</strong> {$created_at}</p>
                <p class='status {$status}'>Status: {$status}</p>
                <div class='actions'>
                    <button class='btn-review' onclick=\"updateStatus({$id}, 'Reviewed')\">Review</button>
                    <button class='btn-resolve' onclick=\"updateStatus({$id}, 'Resolved')\">Resolve</button>
                    <button class='btn-delete' onclick=\"deleteReport({$id})\">Delete</button>
                </div>
            </div>
        </div>";
    }
}
?>
</div>

<script>
function updateStatus(id, status) {
    if (!id) return alert("Invalid report ID.");
    if (!confirm(`Change report #${id} status to ${status}?`)) return;

    fetch(`http://127.0.0.1:8000/api/reports/${id}`, {
        method: 'PUT',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ status: status })
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        location.reload();
    })
    .catch(err => console.error(err));
}

function deleteReport(id) {
    if (!id) return alert("Invalid report ID.");
    if (!confirm(`Are you sure you want to delete report #${id}?`)) return;

    fetch(`http://127.0.0.1:8000/api/reports/${id}`, { method: 'DELETE' })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        location.reload();
    })
    .catch(err => console.error(err));
}
</script>

</body>
</html>
