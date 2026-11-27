
<?php
session_start();
require_once dirname(__DIR__) . '/backend/db.php';

// Resident Login Protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'resident'
) {
    header("Location: ../index.php");
    exit;
}

$resident_id = (int)($_SESSION['resident_id'] ?? $_SESSION['user_id']);
$resident_name = $_SESSION['name'] ?? 'Resident';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Fetch completed payments belonging to this resident
$sql = "SELECT
            p.id AS payment_id,
            p.maintenance_id,
            p.amount,
            p.payment_method,
            p.transaction_id,
            p.payment_date,
            p.status,
            p.notes,
            m.billing_month,
            m.due_date,
            m.description
        FROM payments p
        LEFT JOIN maintenance m ON p.maintenance_id = m.id
        WHERE p.resident_id = ?
        AND p.status = 'Completed'
        ORDER BY p.payment_date DESC, p.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();

$receipts = [];
$total_amount = 0;

while ($row = $result->fetch_assoc()) {
    $receipts[] = $row;
    $total_amount += (float)$row['amount'];
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Receipts | Society Hub</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f6fb;
    color: #263238;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #172554;
    color: white;
    padding: 25px 15px;
    overflow-y: auto;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    padding: 0 15px 30px;
}

.sidebar a {
    display: block;
    padding: 13px 15px;
    margin-bottom: 7px;
    color: #dbeafe;
    text-decoration: none;
    border-radius: 7px;
    font-size: 14px;
}

.sidebar a i {
    width: 25px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
    color: white;
}

.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.topbar h2 {
    font-size: 25px;
}

.topbar p {
    color: #64748b;
    margin-top: 6px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    margin-bottom: 25px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.stat-card i {
    font-size: 24px;
    color: #2563eb;
    margin-bottom: 12px;
}

.stat-card h3 {
    font-size: 25px;
    margin-bottom: 5px;
}

.stat-card p {
    color: #64748b;
    font-size: 14px;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 15px 12px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
    font-size: 14px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.status {
    background: #dcfce7;
    color: #166534;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.receipt-btn {
    background: #2563eb;
    color: white;
    border: none;
    padding: 9px 13px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
}

.receipt-btn:hover {
    background: #1d4ed8;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #64748b;
}

@media(max-width: 800px) {
    .sidebar {
        width: 190px;
    }

    .main {
        margin-left: 190px;
        padding: 18px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

@media print {
    .sidebar, .topbar, .stats, .card:not(.receipt-print) {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
    }

    body {
        background: white;
    }

    .receipt-print {
        box-shadow: none;
        border: 1px solid #ddd;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">
        <i class="fas fa-building"></i> Society Hub
    </div>

    <a href="dashboard.php">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="profile.php">
        <i class="fas fa-user"></i> My Profile
    </a>

    <a href="flat-information.php">
        <i class="fas fa-house"></i> My Flat
    </a>

    <a href="family-members.php">
        <i class="fas fa-users"></i> Family Members
    </a>

    <a href="maintenance.php">
        <i class="fas fa-file-invoice"></i> Maintenance
    </a>

    <a href="payments.php">
        <i class="fas fa-credit-card"></i> Payments
    </a>

    <a href="receipts.php" class="active">
        <i class="fas fa-receipt"></i> Receipts
    </a>

    <a href="visitors.php">
        <i class="fas fa-user-check"></i> Visitors
    </a>

    <a href="events.php">
        <i class="fas fa-calendar"></i> Events
    </a>

    <a href="directory.php">
        <i class="fas fa-address-book"></i> Directory
    </a>

    <a href="complaints.php">
        <i class="fas fa-comment"></i> Complaints
    </a>

    <a href="vehicles.php">
        <i class="fas fa-car"></i> Vehicles
    </a>

    <a href="notifications.php">
        <i class="fas fa-bell"></i> Notifications
    </a>

    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h2>My Receipts</h2>
            <p>Welcome, <?php echo e($resident_name); ?>. View your completed payment receipts.</p>
        </div>
    </div>

    <div class="stats">
        <div class="stat-card">
            <i class="fas fa-receipt"></i>
            <h3><?php echo count($receipts); ?></h3>
            <p>Total Receipts</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-indian-rupee-sign"></i>
            <h3>₹<?php echo number_format($total_amount, 2); ?></h3>
            <p>Total Completed Payments</p>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:20px;">Payment Receipt History</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Receipt ID</th>
                        <th>Maintenance Month</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Transaction ID</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($receipts) > 0): ?>

                    <?php foreach ($receipts as $receipt): ?>
                    <tr>
                        <td>RCP-<?php echo (int)$receipt['payment_id']; ?></td>

                        <td><?php echo e($receipt['billing_month'] ?? 'N/A'); ?></td>

                        <td>₹<?php echo number_format((float)$receipt['amount'], 2); ?></td>

                        <td><?php echo e($receipt['payment_method']); ?></td>

                        <td><?php echo e($receipt['transaction_id'] ?: 'N/A'); ?></td>

                        <td><?php echo e($receipt['payment_date']); ?></td>

                        <td><span class="status">Completed</span></td>

                        <td>
                            <button class="receipt-btn"
                                onclick='printReceipt(<?php echo json_encode([
                                    "payment_id" => $receipt["payment_id"],
                                    "maintenance_month" => $receipt["billing_month"] ?? "N/A",
                                    "amount" => $receipt["amount"],
                                    "method" => $receipt["payment_method"],
                                    "transaction_id" => $receipt["transaction_id"] ?? "N/A",
                                    "payment_date" => $receipt["payment_date"],
                                    "resident_name" => $resident_name
                                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                <i class="fas fa-print"></i> Print Receipt
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            <i class="fas fa-receipt fa-2x"></i>
                            <p style="margin-top:12px;">No completed payment receipts found.</p>
                        </td>
                    </tr>

                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<script>
function printReceipt(data) {
    const receiptWindow = window.open('', '_blank', 'width=750,height=650');

    if (!receiptWindow) {
        alert('Please allow pop-ups to print your receipt.');
        return;
    }

    const escapeHTML = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    receiptWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Payment Receipt</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    padding: 35px;
                    color: #263238;
                }
                .receipt {
                    max-width: 600px;
                    margin: auto;
                    border: 1px solid #ddd;
                    padding: 30px;
                }
                h1 { text-align: center; color: #1e3a8a; }
                .subtitle { text-align: center; margin-bottom: 25px; }
                .line {
                    display: flex;
                    justify-content: space-between;
                    gap: 20px;
                    padding: 12px 0;
                    border-bottom: 1px solid #eee;
                }
                .amount {
                    font-size: 22px;
                    font-weight: bold;
                    color: #166534;
                }
                .footer {
                    text-align: center;
                    margin-top: 30px;
                    color: #64748b;
                }
                @media print {
                    button { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="receipt">
                <h1>Society Hub</h1>
                <p class="subtitle">Payment Receipt</p>

                <div class="line">
                    <strong>Receipt Number</strong>
                    <span>RCP-${escapeHTML(data.payment_id)}</span>
                </div>

                <div class="line">
                    <strong>Resident Name</strong>
                    <span>${escapeHTML(data.resident_name)}</span>
                </div>

                <div class="line">
                    <strong>Maintenance Month</strong>
                    <span>${escapeHTML(data.maintenance_month)}</span>
                </div>

                <div class="line">
                    <strong>Payment Date</strong>
                    <span>${escapeHTML(data.payment_date)}</span>
                </div>

                <div class="line">
                    <strong>Payment Method</strong>
                    <span>${escapeHTML(data.method)}</span>
                </div>

                <div class="line">
                    <strong>Transaction ID</strong>
                    <span>${escapeHTML(data.transaction_id || 'N/A')}</span>
                </div>

                <div class="line">
                    <strong>Payment Amount</strong>
                    <span class="amount">₹${Number(data.amount).toFixed(2)}</span>
                </div>

                <div class="line">
                    <strong>Payment Status</strong>
                    <span>Completed</span>
                </div>

                <div class="footer">
                    <p>This receipt reflects a payment recorded as completed in Society Hub.</p>
                    <p>Thank you!</p>
                </div>

                <div style="text-align:center;margin-top:20px;">
                    <button onclick="window.print()">Print Receipt</button>
                </div>
            </div>
        </body>
        </html>
    `);

    receiptWindow.document.close();
}
</script>

</body>
</html>
