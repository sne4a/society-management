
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

// Fetch maintenance bills belonging only to logged-in resident
$stmt = $conn->prepare("
    SELECT
        m.id,
        m.amount,
        m.billing_month,
        m.due_date,
        m.status,
        m.description,
        COALESCE(p.paid_amount, 0) AS paid_amount,
        GREATEST(m.amount - COALESCE(p.paid_amount, 0), 0) AS balance
    FROM maintenance m
    LEFT JOIN (
        SELECT maintenance_id, SUM(amount) AS paid_amount
        FROM payments
        WHERE status = 'Completed'
        GROUP BY maintenance_id
    ) p ON p.maintenance_id = m.id
    WHERE m.resident_id = ?
    ORDER BY m.due_date DESC, m.id DESC
");

$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();

$bills = [];

$total_bills = 0;
$total_amount = 0;
$total_paid = 0;
$total_pending = 0;
$pending_count = 0;
$paid_count = 0;
$overdue_count = 0;

while ($row = $result->fetch_assoc()) {

    $row['amount'] = (float)$row['amount'];
    $row['paid_amount'] = (float)$row['paid_amount'];
    $row['balance'] = (float)$row['balance'];

    // Display overdue status based on due date and remaining balance
    if ($row['balance'] > 0 && $row['due_date'] < date('Y-m-d')) {
        $row['display_status'] = 'Overdue';
    } elseif ($row['balance'] <= 0) {
        $row['display_status'] = 'Paid';
    } else {
        $row['display_status'] = 'Pending';
    }

    $total_bills++;
    $total_amount += $row['amount'];
    $total_paid += $row['paid_amount'];
    $total_pending += $row['balance'];

    if ($row['display_status'] === 'Paid') {
        $paid_count++;
    } elseif ($row['display_status'] === 'Overdue') {
        $overdue_count++;
    } else {
        $pending_count++;
    }

    $bills[] = $row;
}

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Maintenance | Society Hub</title>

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
    color: #64748b;
    margin: 0;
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
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    display: flex;
    align-items: center;
    gap: 15px;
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

/* TABLE CARD */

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
    border-collapse: collapse;
    min-width: 850px;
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
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-block;
}

.status.Paid {
    background: #dcfce7;
    color: #166534;
}

.status.Pending {
    background: #fef3c7;
    color: #92400e;
}

.status.Overdue {
    background: #fee2e2;
    color: #991b1b;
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

.pay-btn {
    display: inline-block;
    background: #2563eb;
    color: white;
    padding: 8px 13px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 12px;
}

.pay-btn:hover {
    background: #1d4ed8;
}

.paid-text {
    color: #16a34a;
    font-weight: 600;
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

    <a href="maintenance.php" class="active">
        <i class="fas fa-file-invoice-dollar"></i> Maintenance
    </a>

    <a href="payment.php">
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

        <h2>Maintenance</h2>

        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            Welcome, <?php echo e($resident_name); ?>
        </div>

    </div>

    <div class="page-heading">
        <h1>My Maintenance</h1>
        <p>View your monthly maintenance bills and payment status.</p>
    </div>

    <!-- SUMMARY CARDS -->

    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-file-invoice"></i>
            </div>

            <div>
                <h3><?php echo $total_bills; ?></h3>
                <p>Total Bills</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>

            <div>
                <h3>₹<?php echo number_format($total_paid, 2); ?></h3>
                <p>Total Paid</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-clock"></i>
            </div>

            <div>
                <h3>₹<?php echo number_format($total_pending, 2); ?></h3>
                <p>Outstanding Amount</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fas fa-exclamation-circle"></i>
            </div>

            <div>
                <h3><?php echo $overdue_count; ?></h3>
                <p>Overdue Bills</p>
            </div>
        </div>

    </div>

    <!-- MAINTENANCE TABLE -->

    <div class="content-card">

        <div class="card-heading">
            <h2>
                <i class="fas fa-list"></i>
                Maintenance Bill History
            </h2>
        </div>

        <?php if ($total_bills > 0): ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Billing Month</th>
                        <th>Amount</th>
                        <th>Paid Amount</th>
                        <th>Balance</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($bills as $bill): ?>

                    <tr>

                        <td>#<?php echo (int)$bill['id']; ?></td>

                        <td><?php echo e($bill['billing_month']); ?></td>

                        <td>₹<?php echo number_format($bill['amount'], 2); ?></td>

                        <td>₹<?php echo number_format($bill['paid_amount'], 2); ?></td>

                        <td>
                            <strong>
                                ₹<?php echo number_format($bill['balance'], 2); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo date('d M Y', strtotime($bill['due_date'])); ?>
                        </td>

                        <td>
                            <span class="status <?php echo e($bill['display_status']); ?>">
                                <?php echo e($bill['display_status']); ?>
                            </span>
                        </td>

                        <td>

                            <?php if ($bill['balance'] > 0): ?>

                                <a href="payment.php?maintenance_id=<?php echo (int)$bill['id']; ?>"
                                   class="pay-btn">
                                    <i class="fas fa-credit-card"></i> View Payment
                                </a>

                            <?php else: ?>

                                <span class="paid-text">
                                    <i class="fas fa-check-circle"></i> Paid
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <?php else: ?>

            <div class="empty-state">
                <i class="fas fa-file-invoice-dollar"></i>
                <h3>No Maintenance Bills Found</h3>
                <p>Your society administrator has not added any maintenance bills yet.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
