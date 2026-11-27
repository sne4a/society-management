
<?php
session_start();
require_once dirname(__DIR__) . '/backend/db.php';

// Resident authentication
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

// Fetch only this resident's payment records
$stmt = $conn->prepare("
    SELECT
        p.id,
        p.maintenance_id,
        p.amount,
        p.payment_method,
        p.transaction_id,
        p.payment_date,
        p.status,
        p.notes,
        m.billing_month
    FROM payments p
    LEFT JOIN maintenance m ON p.maintenance_id = m.id
    WHERE p.resident_id = ?
    ORDER BY p.payment_date DESC, p.id DESC
");

$stmt->bind_param("i", $resident_id);
$stmt->execute();

$result = $stmt->get_result();

$payments = [];
$total_paid = 0;
$completed_count = 0;
$pending_count = 0;
$failed_count = 0;

while ($row = $result->fetch_assoc()) {

    $payments[] = $row;

    if ($row['status'] === 'Completed') {
        $total_paid += (float)$row['amount'];
        $completed_count++;
    } elseif ($row['status'] === 'Pending') {
        $pending_count++;
    } elseif ($row['status'] === 'Failed') {
        $failed_count++;
    }
}

$total_transactions = count($payments);

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payments | Society Hub</title>

<link rel="stylesheet" href="../css/society-admin.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6fb;
    color: #263238;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    background: #172554;
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    padding: 22px 15px;
    overflow-y: auto;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    padding: 10px 15px 25px;
}

.sidebar a {
    display: block;
    color: #dbeafe;
    text-decoration: none;
    padding: 12px 15px;
    margin: 5px 0;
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

/* MAIN CONTENT */

.main-content {
    margin-left: 250px;
    padding: 25px 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
    padding: 18px 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.topbar h2 {
    margin: 0;
    font-size: 22px;
}

.user-info {
    color: #475569;
    font-size: 14px;
}

.page-heading {
    margin-bottom: 22px;
}

.page-heading h1 {
    margin: 0 0 7px;
    font-size: 26px;
}

.page-heading p {
    margin: 0;
    color: #64748b;
}

/* SUMMARY CARDS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 21px;
}

.blue {
    background: #dbeafe;
    color: #2563eb;
}

.green {
    background: #dcfce7;
    color: #16a34a;
}

.orange {
    background: #ffedd5;
    color: #ea580c;
}

.red {
    background: #fee2e2;
    color: #dc2626;
}

.stat-card h3 {
    margin: 0 0 6px;
    font-size: 21px;
}

.stat-card p {
    margin: 0;
    color: #64748b;
    font-size: 13px;
}

/* TABLE */

.content-card {
    background: white;
    padding: 24px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.card-heading {
    margin-bottom: 20px;
}

.card-heading h2 {
    margin: 0;
    font-size: 19px;
}

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status.Completed {
    background: #dcfce7;
    color: #166534;
}

.status.Pending {
    background: #fef3c7;
    color: #92400e;
}

.status.Failed {
    background: #fee2e2;
    color: #991b1b;
}

.view-btn {
    display: inline-block;
    padding: 8px 12px;
    background: #dbeafe;
    color: #1d4ed8;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
}

.view-btn:hover {
    background: #bfdbfe;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #64748b;
}

.empty-state i {
    font-size: 40px;
    color: #94a3b8;
    margin-bottom: 12px;
}

@media(max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 800px) {
    .sidebar {
        width: 210px;
    }

    .main-content {
        margin-left: 210px;
        padding: 15px;
    }
}

@media(max-width: 600px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main-content {
        margin-left: 0;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        flex-wrap: wrap;
        gap: 10px;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->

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
        <i class="fas fa-house"></i> Flat Information
    </a>

    <a href="family-members.php">
        <i class="fas fa-users"></i> Family Members
    </a>

    <a href="maintenance.php">
        <i class="fas fa-file-invoice-dollar"></i> Maintenance
    </a>

    <a href="payments.php" class="active">
        <i class="fas fa-credit-card"></i> Payments
    </a>

    <a href="receipts.php">
        <i class="fas fa-receipt"></i> Receipts
    </a>

    <a href="visitors.php">
        <i class="fas fa-user-shield"></i> Visitors
    </a>

    <a href="events.php">
        <i class="fas fa-calendar-alt"></i> Events
    </a>

    <a href="directory.php">
        <i class="fas fa-address-book"></i> Directory
    </a>

    <a href="complaints.php">
        <i class="fas fa-comment-dots"></i> Complaints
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

<!-- MAIN CONTENT -->

<main class="main-content">

    <div class="topbar">

        <h2>Payments</h2>

        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            Welcome, <?php echo e($resident_name); ?>
        </div>

    </div>

    <div class="page-heading">
        <h1>My Payments</h1>
        <p>View your maintenance payment history and transaction details.</p>
    </div>

    <!-- SUMMARY CARDS -->

    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-receipt"></i>
            </div>
            <div>
                <h3><?php echo $total_transactions; ?></h3>
                <p>Total Transactions</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <h3>₹<?php echo number_format($total_paid, 2); ?></h3>
                <p>Total Completed Payments</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-clock"></i>
            </div>
            <div>
                <h3><?php echo $pending_count; ?></h3>
                <p>Pending Transactions</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fas fa-times-circle"></i>
            </div>
            <div>
                <h3><?php echo $failed_count; ?></h3>
                <p>Failed Transactions</p>
            </div>
        </div>

    </div>

    <!-- PAYMENT HISTORY -->

    <div class="content-card">

        <div class="card-heading">
            <h2>
                <i class="fas fa-history"></i>
                Payment History
            </h2>
        </div>

        <?php if ($total_transactions > 0): ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Payment ID</th>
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

                <?php foreach ($payments as $payment): ?>

                    <tr>

                        <td>#<?php echo (int)$payment['id']; ?></td>

                        <td>
                            <?php echo e($payment['billing_month'] ?: 'Not available'); ?>
                        </td>

                        <td>
                            ₹<?php echo number_format((float)$payment['amount'], 2); ?>
                        </td>

                        <td><?php echo e($payment['payment_method']); ?></td>

                        <td>
                            <?php echo e($payment['transaction_id'] ?: 'Not provided'); ?>
                        </td>

                        <td>
                            <?php echo date('d M Y', strtotime($payment['payment_date'])); ?>
                        </td>

                        <td>
                            <span class="status <?php echo e($payment['status']); ?>">
                                <?php echo e($payment['status']); ?>
                            </span>
                        </td>

                        <td>
                            <a class="view-btn"
                               href="payment.php?maintenance_id=<?php echo (int)$payment['maintenance_id']; ?>">
                                <i class="fas fa-eye"></i> View Bill
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <?php else: ?>

            <div class="empty-state">
                <i class="fas fa-credit-card"></i>
                <h3>No Payment Records Found</h3>
                <p>Your payment transactions will appear here once recorded by your society administrator.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
