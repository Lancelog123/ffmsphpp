<?php
session_start();

// Only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$apiBase = "http://127.0.0.1:8000/api/users"; 


if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $ch = curl_init("$apiBase/$id/approve");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    curl_close($ch);
    header("Location: approval.php");
    exit();
}

// --- Reject worker ---
if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $ch = curl_init("$apiBase/$id/reject");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    curl_close($ch);
    header("Location: approval.php");
    exit();
}

// --- Fetch all pending/approved/rejected workers ---
$ch = curl_init("$apiBase/pending"); // API returns array of pending users
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$workers = json_decode($response, true); // directly use the array
if (!is_array($workers)) {
    $workers = []; // fallback if API fails
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Approve Workers</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        /* --- Reset & body --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            display: flex;
            min-height: 100vh;
            background: #f5f5f5;
        }

        /* --- Sidebar --- */
        .sidebar {
            width: 220px;
            background: #fff;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            padding: 20px 10px;
            border-top-right-radius: 20px;
            border-bottom-right-radius: 20px;
        }

        .sidebar a {
            color: #333;
            text-decoration: none;
            margin-bottom: 15px;
            font-weight: 500;
            padding: 10px;
            border-radius: 10px;
            transition: all 0.2s;
        }

        .sidebar a:hover {
            color: #fff;
            background-color: #007BFF;
        }

        .sidebar a.active {
            background-color: #007BFF;
            color: #fff;
        }

        /* --- Main content --- */
        .main-content {
            flex: 1;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center; /* center table horizontally */
        }

        /* --- Table styling --- */
        table {
            border-collapse: collapse;
            width: 100%;
            max-width: 800px;
            background: #fff;
        }

        th, td {
            border: 1px solid #333;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #555;
            color: #fff;
        }

        .approved {
            color: green;
            font-weight: bold;
        }

        .rejected {
            color: red;
            font-weight: bold;
        }

        /* --- Center heading and back link --- */
        h2, .back-link {
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="sidebar">
<a href="analytics.php" >Dashboard</a>
    <a href="pond.php">Create Pond</a>
   
    <a href="admin_supplies.php">Inventory</a>
    <a href="activitylog.php">Activity Log</a>
    <a href="admin_reports.php" >Reports</a>
    <a href="approval.php"class="active">Approval</a>
</div>

    <div class="main-content">
        <h2>Pending Worker Approvals</h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Username</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php if (count($workers) === 0): ?>
                <tr><td colspan="5" style="text-align:center;">⚠️ No pending workers found.</td></tr>
            <?php else: ?>
                <?php foreach ($workers as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['id']) ?></td>
                    <td><?= htmlspecialchars($row['fullname']) ?></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td><?= htmlspecialchars($row['status']) ?></td>
                    <td>
                        <?php if ($row['status'] === 'pending'): ?>
                            <a href="?approve=<?= $row['id'] ?>">✅ Approve</a> | 
                            <a href="?reject=<?= $row['id'] ?>" onclick="return confirm('Reject this worker?')">❌ Reject</a>
                        <?php elseif ($row['status'] === 'approved'): ?>
                            <span class="approved">Approved</span>
                        <?php else: ?>
                            <span class="rejected">Rejected</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>

        <div class="back-link">
            <br>
            <a href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>

</body>
</html>
