<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_id = $_SESSION['user_id'];
$apiBase = "http://127.0.0.1:8000/api";

// Get selected breeder pond ID
$from_pond_id = $_GET['from_pond_id'] ?? null;

// Fetch pond name
$from_pond_name = 'Unknown Pond';
if ($from_pond_id) {
    $pondData = json_decode(file_get_contents("$apiBase/ponds/$from_pond_id"), true);
    if (isset($pondData['pond']['name'])) $from_pond_name = $pondData['pond']['name'];
}

// Fetch assigned ponds
$assignedPonds = json_decode(file_get_contents("$apiBase/assignments/worker/$worker_id"), true) ?? [];
$targetPonds = [];
foreach ($assignedPonds as $assign) {
    if ($assign['pond']['id'] != $from_pond_id) $targetPonds[] = $assign['pond'];
}

// Handle Transfer Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to_net_id = $_POST['to_net_id'];
    $quantity  = (int)$_POST['quantity'];

    $payload = [
        'user_id'      => $worker_id,
        'from_pond_id' => $from_pond_id,
        'from_net_id'  => null,
        'to_net_id'    => $to_net_id,
        'quantity'     => $quantity
    ];

    $ch = curl_init("$apiBase/transfer-logs");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $result = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($result['transfer']['id'])) $success = "✅ Transfer successful!";
    else $error = "❌ Transfer failed. Response: " . json_encode($result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Transfer Fingerlings</title>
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
    max-width: 500px;
}

h2 { text-align: center; margin-bottom: 25px; color: #333; }
label { display: block; margin-top: 12px; font-weight: 500; color: #555; }
input, select, button {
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

input:focus, select:focus {
    border-color: #007BFF;
    box-shadow: 0 0 5px rgba(0,123,255,0.3);
    outline: none;
    background-color: #fff;
}

/* Dropdown style */
select {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="gray"><polygon points="0,0 14,0 7,7"/></svg>');
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 12px;
}

/* Button style */
button {
    background-color: #3c8dbc;
    color: #fff;
    border: none;
    cursor: pointer;
    margin-top: 15px;
    font-weight: 500;
    transition: background 0.2s;
}

button:hover {
    background-color: #337ab7;
}

/* Success/Error messages */
.success { color: green; margin-top: 12px; text-align: center; font-weight: 500; }
.error { color: red; margin-top: 12px; text-align: center; font-weight: 500; }

/* Back link */
a { display: block; text-align: center; margin-top: 20px; text-decoration: none; color: #555; transition: color 0.2s; }
a:hover { color: #000; }

</style>
</head>
<body>

<div class="container">
<h2>Transfer Fingerlings</h2>

<?php if(isset($success)) echo "<p class='success'>$success</p>"; ?>
<?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>

<form method="POST">
    <label>From Pond:</label>
    <input type="text" value="<?= htmlspecialchars($from_pond_name) ?>" readonly>
    <input type="hidden" name="from_pond_id" value="<?= $from_pond_id ?>">

    <label>To Pond / Net:</label>
    <select name="to_net_id" required>
        <option value="">-- Select Target Net --</option>
        <?php foreach($targetPonds as $pond): ?>
            <?php
                $nets = json_decode(file_get_contents("$apiBase/nets?pond_id={$pond['id']}"), true)['data'] ?? [];
                foreach($nets as $net):
            ?>
            <option value="<?= $net['id'] ?>">
                <?= htmlspecialchars($pond['name']) ?> / <?= htmlspecialchars($net['identifier']) ?> (Qty: <?= $net['quantity'] ?>)
            </option>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </select>

    <label>Quantity to Transfer:</label>
    <input type="number" name="quantity" min="1" required>

    <button type="submit">Confirm Transfer</button>
</form>

<a href="worker_dashboard.php">← Back to Dashboard</a>
</div>

</body>
</html>
