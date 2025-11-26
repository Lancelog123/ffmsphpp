<?php
session_start();

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['worker', 'admin'])) {
    header("Location: login.php");
    exit();
}

include "dbconnection.php";

// --- Filters ---
$filterCategory = $_GET['filter'] ?? 'all';
$filterMonth = $_GET['month'] ?? '';
$filterYear = $_GET['year'] ?? '';
$filterWorker = $_GET['worker'] ?? '';

// --- Fetch workers for dropdown ---
$workerStmt = $conn->prepare("SELECT id, fullname FROM users WHERE role = 'worker'");
$workerStmt->execute();
$workers = $workerStmt->fetchAll(PDO::FETCH_ASSOC);

// --- STOCKING LOGS ---
$stockingQuery = "
    SELECT s.id, p.name AS pond_name, s.species, s.quantity AS qty, s.action_date AS date,
           u.fullname AS worker_name, 'Stocking' AS category
    FROM stocking_logs s
    JOIN ponds p ON s.pond_id = p.id
    LEFT JOIN users u ON s.user_id = u.id
    WHERE 1=1
";
if ($filterMonth) $stockingQuery .= " AND MONTH(s.action_date) = :month";
if ($filterYear) $stockingQuery .= " AND YEAR(s.action_date) = :year";
if ($filterWorker) $stockingQuery .= " AND s.user_id = :worker";

$stockingStmt = $conn->prepare($stockingQuery);
if ($filterMonth) $stockingStmt->bindValue(':month', $filterMonth);
if ($filterYear) $stockingStmt->bindValue(':year', $filterYear);
if ($filterWorker) $stockingStmt->bindValue(':worker', $filterWorker);
$stockingStmt->execute();
$stockings = $stockingStmt->fetchAll(PDO::FETCH_ASSOC);

// --- HARVEST LOGS ---
$harvestQuery = "
    SELECT h.id, p.name AS pond_name, h.species, h.fish_qty AS qty, h.created_at AS date,
           u.fullname AS worker_name, 'Harvest' AS category
    FROM harvest_logs h
    JOIN ponds p ON h.pond_id = p.id
    LEFT JOIN users u ON h.user_id = u.id
    WHERE 1=1
";
if ($filterMonth) $harvestQuery .= " AND MONTH(h.created_at) = :month";
if ($filterYear) $harvestQuery .= " AND YEAR(h.created_at) = :year";
if ($filterWorker) $harvestQuery .= " AND h.user_id = :worker";

$harvestStmt = $conn->prepare($harvestQuery);
if ($filterMonth) $harvestStmt->bindValue(':month', $filterMonth);
if ($filterYear) $harvestStmt->bindValue(':year', $filterYear);
if ($filterWorker) $harvestStmt->bindValue(':worker', $filterWorker);
$harvestStmt->execute();
$harvests = $harvestStmt->fetchAll(PDO::FETCH_ASSOC);

// --- TRANSFER LOGS ---
$transferQuery = "
    SELECT t.id, p.name AS pond_name, 'N/A' AS species, t.quantity AS qty, t.created_at AS date,
           u.fullname AS worker_name, 'Transfer' AS category
    FROM transfer_logs t
    JOIN ponds p ON t.from_pond_id = p.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE 1=1
";
if ($filterMonth) $transferQuery .= " AND MONTH(t.created_at) = :month";
if ($filterYear) $transferQuery .= " AND YEAR(t.created_at) = :year";
if ($filterWorker) $transferQuery .= " AND t.user_id = :worker";

$transferStmt = $conn->prepare($transferQuery);
if ($filterMonth) $transferStmt->bindValue(':month', $filterMonth);
if ($filterYear) $transferStmt->bindValue(':year', $filterYear);
if ($filterWorker) $transferStmt->bindValue(':worker', $filterWorker);
$transferStmt->execute();
$transfers = $transferStmt->fetchAll(PDO::FETCH_ASSOC);

// --- Combine all logs ---
$allLogs = array_merge($stockings, $harvests, $transfers);

// --- Filter category ---
if ($filterCategory !== 'all') {
    $allLogs = array_filter($allLogs, fn($log) => strtolower($log['category']) === strtolower($filterCategory));
}

// --- Sort by date descending ---
usort($allLogs, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Activity Log | FFMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #f5f5f5; margin:0; padding:0; display:flex; }
.sidebar {
    width:220px; background:#fff; color:#333; height:100vh; position:fixed;
    top:0; left:0; display:flex; flex-direction:column; align-items:center;
    padding-top:20px; border-top-right-radius:15px; border-bottom-right-radius:15px;
    box-shadow:2px 0 15px rgba(0,0,0,0.2);
}
.sidebar a {
    color:#333; text-decoration:none; width:90%; padding:12px 0; text-align:center;
    margin:4px 0; border-radius:8px; font-weight:bold; transition:0.2s;
}
.sidebar a:hover, .sidebar a.active { background:#007BFF; color:#fff; }
main { margin-left:220px; padding:20px; width:100%; }
header { background:#007BFF; color:#fff; padding:16px; text-align:center; font-size:20px; font-weight:bold; border-radius:10px; margin-bottom:20px; }
.filter-form { margin-bottom:10px; text-align:center; }
.filter-form select, .filter-form button { padding:8px 12px; font-size:14px; border-radius:5px; border:1px solid #ccc; margin:0 5px; }
.export-form { text-align:center; margin-bottom:20px; }
.export-form button {
    background:#28a745; color:white; border:none; padding:10px 16px;
    border-radius:5px; font-weight:600; cursor:pointer; transition:0.2s;
}
.export-form button:hover { background:#218838; }
table { width:100%; max-width:1000px; margin:auto; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.1); }
th, td { padding:12px 10px; text-align:left; border-bottom:1px solid #ddd; }
th { background-color:#007BFF; color:#fff; font-weight:500; }
tr:hover { background-color:#f1faff; transition:0.2s; }
.category-stock { color:#007BFF; font-weight:600; }
.category-harvest { color:#28a745; font-weight:600; }
.category-transfer { color:#ff9800; font-weight:600; }
.no-record { text-align:center; font-style:italic; color:#555; }
</style>
</head>
<body>
<div class="sidebar">
<a href="analytics.php" >Dashboard</a>
    <a href="pond.php">Create Pond</a>
  
    <a href="admin_supplies.php">Inventory</a>
    <a href="activitylog.php"class="active">Activity Log</a>
    <a href="admin_reports.php" >Reports</a>
    <a href="approval.php">Approval</a>
</div>

<main>
<header>Fish Farm Activity Log</header>

<form class="filter-form" method="GET">
    <label>Filter:</label>
    <select name="filter">
        <option value="all" <?= $filterCategory==='all'?'selected':'' ?>>All</option>
        <option value="stocking" <?= $filterCategory==='stocking'?'selected':'' ?>>Stocking</option>
        <option value="harvest" <?= $filterCategory==='harvest'?'selected':'' ?>>Harvest</option>
        <option value="transfer" <?= $filterCategory==='transfer'?'selected':'' ?>>Transfer</option>
    </select>
    <select name="month">
        <option value="">All Months</option>
        <?php for ($m=1; $m<=12; $m++): ?>
            <option value="<?= $m ?>" <?= $filterMonth==$m?'selected':'' ?>><?= date("F", mktime(0,0,0,$m,1)) ?></option>
        <?php endfor; ?>
    </select>
    <select name="year">
        <option value="">All Years</option>
        <?php for ($y=date('Y'); $y>=2020; $y--): ?>
            <option value="<?= $y ?>" <?= $filterYear==$y?'selected':'' ?>><?= $y ?></option>
        <?php endfor; ?>
    </select>
    <select name="worker">
        <option value="">All Workers</option>
        <?php foreach ($workers as $w): ?>
            <option value="<?= $w['id'] ?>" <?= $filterWorker==$w['id']?'selected':'' ?>><?= htmlspecialchars($w['fullname']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Apply</button>
</form>

<!-- ✅ Excel Export Button -->
<form class="export-form" action="export_logs.php" method="GET">
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filterCategory) ?>">
    <input type="hidden" name="month" value="<?= htmlspecialchars($filterMonth) ?>">
    <input type="hidden" name="year" value="<?= htmlspecialchars($filterYear) ?>">
    <input type="hidden" name="worker" value="<?= htmlspecialchars($filterWorker) ?>">
    <button type="submit">Export</button>
</form>

<table>
<tr>
    <th>ID</th><th>Pond</th><th>Species</th><th>Quantity</th><th>Date</th><th>Worker</th><th>Category</th>
</tr>
<?php if($allLogs): ?>
    <?php foreach ($allLogs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['id']) ?></td>
            <td><?= htmlspecialchars($log['pond_name']) ?></td>
            <td><?= htmlspecialchars($log['species']) ?></td>
            <td><?= htmlspecialchars($log['qty']) ?></td>
            <td><?= htmlspecialchars($log['date']) ?></td>
            <td><?= htmlspecialchars($log['worker_name'] ?? 'N/A') ?></td>
            <td class="category-<?= strtolower($log['category']) ?>"><?= htmlspecialchars($log['category']) ?></td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="7" class="no-record">No records found.</td></tr>
<?php endif; ?>
</table>
</main>
</body>
</html>
