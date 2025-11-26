<?php
session_start();

// ✅ Only allow worker access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_id = $_SESSION['user_id'];
$worker_name = $_SESSION['fullname'];
$api_url = "http://127.0.0.1:8000/api/reports";

$reports = [];
$response = @file_get_contents($api_url);

if ($response !== false) {
    $decoded = json_decode($response, true);
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        $reports = $decoded['data'];
    } elseif (is_array($decoded)) {
        $reports = $decoded;
    }
}

// Filter reports for this worker
$myReports = array_filter($reports, function($report) use ($worker_id) {
    return isset($report['worker_id']) && $report['worker_id'] == $worker_id;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Reports - Worker Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: #eef2f7;
        margin: 0;
        padding: 0;
    }
    header {
        background: #007BFF; /* Blue header */
        color: white;
        padding: 15px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 22px;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    /* 🔽 Filter dropdown */
    .filter-container {
        text-align: center;
        margin: 20px 0;
    }
    .filter-container select {
        padding: 10px 15px;
        border-radius: 8px;
        border: 1px solid #ccc;
        font-size: 15px;
        cursor: pointer;
        background: #fff;
        color: #333;
        font-weight: 500;
    }

    .reports-container {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 20px;
        margin: 20px;
    }

    .report-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        width: 320px;
        overflow: hidden;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .report-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }

    .report-image {
        width: 100%;
        height: 180px;
        object-fit: cover;
        background: #dcdcdc;
    }

    .report-info {
        padding: 15px;
    }
    .report-info p {
        margin: 6px 0;
        color: #333;
        font-size: 14px;
    }
    .report-info strong {
        color: #007BFF;
    }

    .status {
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 6px;
        display: inline-block;
        font-size: 13px;
    }
    .Pending { background: #ffb84d; color: #fff; }
    .Reviewed { background: #4da6ff; color: #fff; }
    .Resolved { background: #5cd65c; color: #fff; }

    /* No reports message */
    .no-report {
        text-align: center;
        font-style: italic;
        color: #555;
        margin-top: 30px;
        font-size: 16px;
    }

    /* Responsive */
    @media(max-width:768px) {
        .report-card { width: 90%; }
        .filter-container select { width: 90%; }
    }
</style>
</head>
<body>

<header>
    My Reports
</header>

<!-- 🔽 Filter dropdown -->
<div class="filter-container">
    <label for="statusFilter"><strong>Filter by Status:</strong></label>
    <select id="statusFilter">
        <option value="all">All</option>
        <option value="Pending">Pending</option>
        <option value="Reviewed">Reviewed</option>
        <option value="Resolved">Resolved</option>
    </select>
</div>

<div class="reports-container" id="reportsContainer">
<?php if (!empty($myReports)): ?>
    <?php foreach ($myReports as $report): ?>
        <div class="report-card" data-status="<?php echo htmlspecialchars($report['status']); ?>">
            <?php if (!empty($report['image'])): ?>
                <img src="http://127.0.0.1:8000/storage/<?php echo $report['image']; ?>" 
                     alt="Report Image" class="report-image">
            <?php endif; ?>

            <div class="report-info">
                <p><strong>Pond ID:</strong> <?php echo htmlspecialchars($report['pond_id']); ?></p>
                <p><strong>Reason:</strong> <?php echo htmlspecialchars($report['reason']); ?></p>
                <p><strong>Date Submitted:</strong> 
                    <?php echo date("F j, Y, g:i a", strtotime($report['created_at'])); ?>
                </p>
                <p><strong>Status:</strong> 
                    <span class="status <?php echo htmlspecialchars($report['status']); ?>">
                        <?php echo htmlspecialchars($report['status']); ?>
                    </span>
                </p>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p class="no-report">You have not submitted any reports yet.</p>
<?php endif; ?>
</div>

<script>
// 🔽 Filter logic
document.getElementById('statusFilter').addEventListener('change', function() {
    const selected = this.value;
    document.querySelectorAll('.report-card').forEach(card => {
        const status = card.getAttribute('data-status');
        if (selected === 'all' || status === selected) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
});
</script>

</body>
</html>
