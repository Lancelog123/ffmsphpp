<?php
session_start();

// ✅ Check user role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_id = $_SESSION['user_id'];
$apiBase = "http://127.0.0.1:8000/api";

// ✅ Use correct pond_id param name
$pond_id = $_GET['pond_id'] ?? null;
$pond_name = 'Unknown Pond';

// 🐟 Fetch Pond Name
if ($pond_id) {
    $pondData = @json_decode(file_get_contents("$apiBase/ponds/$pond_id"), true);
    if (isset($pondData['pond']['name'])) {
        $pond_name = $pondData['pond']['name'];
    }
}

/* ----------------------------------------------------------
   🟣 HANDLE BREEDER STOCKING
---------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['breeder_submit'])) {
    $payload = [
        'user_id'         => $worker_id,
        'pond_id'         => $pond_id,
        'species'         => $_POST['species'] ?? '',
        'male_quantity'   => (int)($_POST['male_count'] ?? 0),
        'female_quantity' => (int)($_POST['female_count'] ?? 0),
        'action_type'     => 'stocking',
        'action_date'     => $_POST['action_date'] ?? date('Y-m-d')
    ];

    // ✅ Send to API
    $ch = curl_init("$apiBase/breederlogs");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $result = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($result['log']['id'])) {
        $success = "✅ Breeder stocked successfully!";
    } else {
        $error = "❌ Failed to stock breeder. Response: " . json_encode($result);
    }
}

/* ----------------------------------------------------------
   📋 FETCH BREEDER STOCKING LOGS
---------------------------------------------------------- */
$logs = [];
$logData = @json_decode(file_get_contents("$apiBase/breederlogs"), true);

// ✅ Check structure — API returns {"data": [...]}
if (isset($logData['data']) && is_array($logData['data'])) {
    foreach ($logData['data'] as $log) {
        if ($log['pond_id'] == $pond_id) {
            $logs[] = $log;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Breeder Stocking Logs</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', Arial, sans-serif;
    background: #f4f4f4;
    display: flex;
    justify-content: center;
    padding: 40px 20px;
}
.container {
    background: #fff;
    padding: 25px 30px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 800px;
}
h2 { text-align: center; margin-bottom: 25px; color: #333; }

label { display: block; margin-top: 12px; font-weight: 500; color: #555; }
input, button {
    width: 100%;
    padding: 10px 12px;
    margin-top: 6px;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 14px;
    box-sizing: border-box;
    transition: all 0.2s;
    font-family: 'Poppins', sans-serif;
}
input:focus {
    border-color: #007BFF;
    box-shadow: 0 0 5px rgba(0,123,255,0.3);
    outline: none;
}
button {
    background-color: #3c8dbc;
    color: #fff;
    border: none;
    cursor: pointer;
    margin-top: 15px;
    font-weight: 500;
    transition: background 0.2s;
}
button:hover { background-color: #337ab7; }

.success { color: green; margin-top: 12px; text-align: center; font-weight: 500; }
.error { color: red; margin-top: 12px; text-align: center; font-weight: 500; }

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
}
th, td {
    border: 1px solid #ccc;
    padding: 10px;
    text-align: center;
    font-size: 14px;
}
th {
    background-color: #3c8dbc;
    color: white;
}
td {
    background-color: #fafafa;
}
a { display: inline-block; margin-top: 15px; text-decoration: none; color: #3c8dbc; font-weight: 500; }
a:hover { text-decoration: underline; }
</style>
</head>
<body>
<div class="container">
    <h2>🐟 Breeder Stocking Logs (<?= htmlspecialchars($pond_name) ?>)</h2>

    <?php if(isset($success)) echo "<p class='success'>$success</p>"; ?>
    <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>

    <!-- 🐟 Stock Breeder Form -->
    <form method="POST">
        <label>Pond:</label>
        <input type="text" value="<?= htmlspecialchars($pond_name) ?>" readonly>
        <input type="hidden" name="pond_id" value="<?= htmlspecialchars($pond_id) ?>">

        <label>Species:</label>
        <input type="text" name="species" required>

        <label>Male Count:</label>
        <input type="number" name="male_count" min="0" required>

        <label>Female Count:</label>
        <input type="number" name="female_count" min="0" required>

        <label>Action Date:</label>
        <input type="date" name="action_date" required>

        <button type="submit" name="breeder_submit">Save Breeder Stocking</button>
    </form>

    <!-- 📋 Breeder Logs Table -->
    <h3 style="margin-top:30px;">Existing Breeder Stockings</h3>
    <?php if (count($logs) > 0): ?>
    <table>
        <tr>
            <th>ID</th>
            <th>Species</th>
            <th>Male</th>
            <th>Female</th>
            <th>Action</th>
            <th>Date</th>
        </tr>
        <?php foreach ($logs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['id']) ?></td>
            <td><?= htmlspecialchars($log['species']) ?></td>
            <td><?= htmlspecialchars($log['male_quantity']) ?></td>
            <td><?= htmlspecialchars($log['female_quantity']) ?></td>
            <td><?= htmlspecialchars($log['action_type']) ?></td>
            <td><?= htmlspecialchars($log['action_date']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
        <p style="text-align:center; color:#777;">No breeder stocking logs found.</p>
    <?php endif; ?>

    <a href="worker_dashboard.php">← Back to Dashboard</a>
</div>
</body>
</html>
