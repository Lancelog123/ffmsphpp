<?php
session_start();

// --- Only allow worker access ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_id = $_SESSION['user_id'];
$apiBase = "http://127.0.0.1:8000/api"; // Laravel API base

// --- Helper for API GET ---
function apiGet($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $resp = curl_exec($ch);
    curl_close($ch);
    return json_decode($resp, true);
}

// Fetch assigned ponds
$assignedPonds = apiGet("$apiBase/assignments/worker/$worker_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Worker Dashboard | FFMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    margin:0;
    padding:0;
    background:#eef2f7;
}

/* --- Header --- */
header {
    background:#007BFF;
    color:#fff;
    padding:20px;
    text-align:center;
    font-size:24px;
    font-weight:600;
    box-shadow:0 2px 6px rgba(0,0,0,0.1);
}

/* --- Container --- */
.container {
    max-width:1200px;
    margin:20px auto;
    padding:0 20px;
}

/* --- Top Buttons --- */
.top-buttons {
    display:flex;
    gap:15px;
    justify-content:center;
    flex-wrap:wrap;
    margin-bottom:20px;
}
.top-buttons a {
    padding:12px 18px;
    text-decoration:none;
    color:#fff;
    border-radius:8px;
    font-weight:500;
    transition:0.3s;
}
.supply-btn { background:#9C27B0; }
.report-btn { background:#FF9800; }
.add-btn { background:#4CAF50; }
.transfer-btn { background:#2196F3; }
.harvest-btn { background:#FF5722; }
.top-buttons a:hover { opacity:0.85; transform:translateY(-2px); }

/* --- Table --- */
table {
    width:100%;
    border-collapse:collapse;
    background:#fff;
    border-radius:10px;
    overflow:hidden;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
}
th, td {
    padding:12px 15px;
    text-align:left;
}
th {
    background:#007BFF;
    color:#fff;
    font-weight:500;
}
tr:nth-child(even) { background:#f9f9f9; }
tr:hover { background:#f1faff; }

/* --- Action Buttons in Table --- */
td a {
    padding:6px 10px;
    border-radius:5px;
    font-size:13px;
    text-decoration:none;
    color:#fff;
    margin-right:5px;
    display:inline-block;
    transition:0.2s;
}
td a.add-btn { background:#4CAF50; }
td a.transfer-btn { background:#2196F3; }
td a.harvest-btn { background:#FF9800; }
td a:hover { opacity:0.85; transform:translateY(-1px); }

/* --- No Record --- */
.no-record {
    text-align:center;
    font-style:italic;
    color:#555;
    margin-top:30px;
    font-size:16px;
}

/* --- Page Title --- */
p.page-title {
    text-align:center;
    color:#333;
    font-weight:500;
    margin-bottom:15px;
    font-size:18px;
}

/* --- Responsive --- */
@media(max-width:768px) {
    th, td { font-size:14px; padding:10px; }
    .top-buttons { flex-direction:column; gap:10px; }
}
</style>
</head>
<body>

<header>Worker Dashboard</header>

<div class="container">
<div class="top-buttons">
    <a href="worker_supplies.php" class="supply-btn">Supply Request</a>
    <a href="submitreport.php" class="add-btn">Submit Report</a>
    <a href="workerreports.php" class="report-btn" style="background:#fff; color:#FF9800; border:2px solid #FF9800;">View My Reports</a>
</div>


    <p class="page-title">Here are the ponds assigned to you:</p>

    <?php if (!empty($assignedPonds) && !isset($assignedPonds['message'])): ?>
    <table>
        <tr>
            <th>Pond ID</th>
            <th>Name</th>
            <th>Type</th>
            <th>Category</th>
            <th>Location</th>
            <th>Assigned At</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($assignedPonds as $assign): ?>
        <?php $pond = $assign['pond']; ?>
        <tr>
            <td><?= $pond['id'] ?></td>
            <td><?= htmlspecialchars($pond['name']) ?></td>
            <td><?= htmlspecialchars(ucfirst($pond['type'])) ?></td>
            <td><?= htmlspecialchars(ucfirst($pond['category'] ?? 'N/A')) ?></td>
            <td><?= htmlspecialchars($pond['location'] ?? '') ?></td>
            <td><?= date("M d, Y", strtotime($assign['created_at'])) ?></td>
            <td>
                <?php if (strtolower($pond['type']) === 'grow_out'): ?>
                    <a href="growout_stocking.php?pond_id=<?= $pond['id'] ?>" class="add-btn">Add Fish</a>
                <?php elseif (strtolower($pond['type']) === 'breeders'): ?>
                    <a href="addbreeder.php?pond_id=<?= $pond['id'] ?>" class="add-btn">Add breeder</a>
                    <a href="transfer.php?from_pond_id=<?= $pond['id'] ?>" class="transfer-btn">Transfer Fingerlings</a>
                <?php else: ?>
                    <a href="add_stocking.php?pond_id=<?= $pond['id'] ?>" class="add-btn">Add Fish</a>

                <?php endif; ?>
                <a href="workertask.php?pond_id=<?= $pond['id'] ?>" class="add-btn" style="background:#FF5722;">View Tasks</a>

                <a href="waterparam.php?pond_id=<?= $pond['id'] ?>" class="add-btn" 
                style="background:#0A8F08;">Water Quality</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p class="no-record">No ponds are assigned to you yet. Please contact your admin.</p>
    <?php endif; ?>
</div>

</body>
</html>
