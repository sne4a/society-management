
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Super Admin Session Protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'super_admin'
) {
    header("Location: ../index.php");
    exit;
}

// Helper function for safe counts
function getCount($conn, $sql) {
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? 0);
}

// Helper function for safe amount
function getAmount($conn, $sql) {
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (float)($row['total'] ?? 0);
}

// Main statistics
$totalSocieties = getCount($conn,
    "SELECT COUNT(*) AS total FROM societies");

$totalAdmins = getCount($conn,
    "SELECT COUNT(*) AS total FROM admins");

$totalResidents = getCount($conn,
    "SELECT COUNT(*) AS total FROM residents");

$totalPayments = getCount($conn,
    "SELECT COUNT(*) AS total FROM payments");

// Payment statistics
$successfulPayments = getCount($conn,
    "SELECT COUNT(*) AS total FROM payments WHERE status='Success'");

$pendingPayments = getCount($conn,
    "SELECT COUNT(*) AS total FROM payments WHERE status='Pending'");

$failedPayments = getCount($conn,
    "SELECT COUNT(*) AS total FROM payments WHERE status='Failed'");

$totalRevenue = getAmount($conn,
    "SELECT SUM(amount) AS total FROM payments WHERE status='Success'");

// Subscription statistics
$activeSubscriptions = getCount($conn,
    "SELECT COUNT(*) AS total FROM subscriptions WHERE status='Active'");

$pendingSubscriptions = getCount($conn,
    "SELECT COUNT(*) AS total FROM subscriptions WHERE status='Pending'");

$expiredSubscriptions = getCount($conn,
    "SELECT COUNT(*) AS total FROM subscriptions WHERE status='Expired'");

// Recent payments
$recentPayments = mysqli_query($conn,
    "SELECT * FROM payments ORDER BY id DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | Society Hub</title>

    <!-- Poppins Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f4f6fb;
            color: #263247;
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
            padding: 25px 18px;
            overflow-y: auto;
        }

        .logo {
            font-size: 23px;
            font-weight: 700;
            margin-bottom: 35px;
            padding-left: 10px;
        }

        .logo i {
            color: #60a5fa;
            margin-right: 8px;
        }

        .sidebar h4 {
            font-size: 11px;
            color: #94a3b8;
            margin: 20px 10px 12px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #cbd5e1;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 6px;
            font-size: 13px;
            transition: 0.3s;
        }

        .sidebar a i {
            margin-right: 12px;
            font-size: 17px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .logout {
            margin-top: 30px;
            border-top: 1px solid #334155;
            padding-top: 15px;
        }

        /* MAIN CONTENT */

        .main {
            margin-left: 250px;
            padding: 25px 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .topbar h2 {
            font-size: 23px;
            font-weight: 600;
        }

        .topbar p {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        .profile {
            background: white;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        /* STAT CARDS */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .card-icon {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            font-size: 20px;
            margin-bottom: 13px;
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

        .purple {
            background: #ede9fe;
            color: #7c3aed;
        }

        .card h3 {
            font-size: 23px;
            margin-bottom: 4px;
        }

        .card p {
            font-size: 12px;
            color: #64748b;
        }

        /* REPORT SECTIONS */

        .report-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .report-box {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .report-box h3 {
            font-size: 16px;
            margin-bottom: 20px;
        }

        .report-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 13px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
        }

        .report-row:last-child {
            border-bottom: none;
        }

        .report-value {
            font-weight: 600;
        }

        .success-text {
            color: #16a34a;
        }

        .pending-text {
            color: #ea580c;
        }

        .failed-text {
            color: #dc2626;
        }

        /* TABLE */

        .table-section {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .table-header h3 {
            font-size: 17px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            text-align: left;
            padding: 14px 12px;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12px;
        }

        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }

        .active-status {
            background: #dcfce7;
            color: #15803d;
        }

        .pending-status {
            background: #ffedd5;
            color: #c2410c;
        }

        .failed-status {
            background: #fee2e2;
            color: #dc2626;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #64748b;
        }

        /* RESPONSIVE */

        @media(max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 768px) {

            .sidebar {
                width: 65px;
                padding: 20px 8px;
            }

            .logo {
                font-size: 0;
            }

            .logo i {
                font-size: 23px;
            }

            .sidebar h4,
            .sidebar a span {
                display: none;
            }

            .sidebar a {
                justify-content: center;
            }

            .sidebar a i {
                margin: 0;
            }

            .main {
                margin-left: 65px;
                padding: 18px;
            }

            .topbar h2 {
                font-size: 18px;
            }

            .report-grid {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width: 480px) {

            .stats {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }
        }

    </style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">
        <i class="bi bi-buildings"></i> Society Hub
    </div>

    <h4>MAIN MENU</h4>

    <a href="dashboard.php">
        <i class="bi bi-grid"></i><span>Dashboard</span>
    </a>

    <a href="Manage.php">
        <i class="bi bi-buildings"></i><span>Manage Societies</span>
    </a>

    <a href="manageadmin.php">
        <i class="bi bi-person-badge"></i><span>Manage Administrators</span>
    </a>

    <a href="resident.php">
        <i class="bi bi-people"></i><span>Residents</span>
    </a>

    <h4>FINANCE & REPORTS</h4>

    <a href="payment.php">
        <i class="bi bi-credit-card"></i><span>Payments</span>
    </a>

    <a href="subscription.php">
        <i class="bi bi-wallet2"></i><span>Subscriptions</span>
    </a>

    <a href="reports.php" class="active">
        <i class="bi bi-bar-chart"></i><span>Reports</span>
    </a>

    <h4>SYSTEM</h4>

    <a href="settings.php">
        <i class="bi bi-gear"></i><span>Settings</span>
    </a>

    <a href="support.php">
        <i class="bi bi-headset"></i><span>Support</span>
    </a>

    <div class="logout">
        <a href="../index.php">
            <i class="bi bi-box-arrow-right"></i><span>Logout</span>
        </a>
    </div>

</div>

<!-- MAIN CONTENT -->

<div class="main">

    <div class="topbar">
        <div>
            <h2>Reports & Analytics</h2>
            <p>Overview of your Society Hub platform performance.</p>
        </div>

        <div class="profile">
            <i class="bi bi-person-circle"></i>
            Super Admin
        </div>
    </div>

    <!-- MAIN STATISTICS -->

    <div class="stats">

        <div class="card">
            <div class="card-icon blue">
                <i class="bi bi-buildings"></i>
            </div>
            <h3><?php echo $totalSocieties; ?></h3>
            <p>Total Societies</p>
        </div>

        <div class="card">
            <div class="card-icon green">
                <i class="bi bi-person-badge"></i>
            </div>
            <h3><?php echo $totalAdmins; ?></h3>
            <p>Total Administrators</p>
        </div>

        <div class="card">
            <div class="card-icon orange">
                <i class="bi bi-people"></i>
            </div>
            <h3><?php echo $totalResidents; ?></h3>
            <p>Total Residents</p>
        </div>

        <div class="card">
            <div class="card-icon purple">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <h3>₹<?php echo number_format($totalRevenue, 2); ?></h3>
            <p>Successful Payment Amount</p>
        </div>

    </div>

    <!-- PAYMENT AND SUBSCRIPTION REPORTS -->

    <div class="report-grid">

        <div class="report-box">

            <h3>
                <i class="bi bi-credit-card"></i>
                Payment Report
            </h3>

            <div class="report-row">
                <span>Total Payment Records</span>
                <span class="report-value">
                    <?php echo $totalPayments; ?>
                </span>
            </div>

            <div class="report-row">
                <span>Successful Payments</span>
                <span class="report-value success-text">
                    <?php echo $successfulPayments; ?>
                </span>
            </div>

            <div class="report-row">
                <span>Pending Payments</span>
                <span class="report-value pending-text">
                    <?php echo $pendingPayments; ?>
                </span>
            </div>

            <div class="report-row">
                <span>Failed Payments</span>
                <span class="report-value failed-text">
                    <?php echo $failedPayments; ?>
                </span>
            </div>

        </div>

        <div class="report-box">

            <h3>
                <i class="bi bi-wallet2"></i>
                Subscription Report
            </h3>

            <div class="report-row">
                <span>Active Subscriptions</span>
                <span class="report-value success-text">
                    <?php echo $activeSubscriptions; ?>
                </span>
            </div>

            <div class="report-row">
                <span>Pending Subscriptions</span>
                <span class="report-value pending-text">
                    <?php echo $pendingSubscriptions; ?>
                </span>
            </div>

            <div class="report-row">
                <span>Expired Subscriptions</span>
                <span class="report-value failed-text">
                    <?php echo $expiredSubscriptions; ?>
                </span>
            </div>

        </div>

    </div>

    <!-- RECENT PAYMENTS -->

    <div class="table-section">

        <div class="table-header">
            <h3>Recent Payment Records</h3>
        </div>

        <div class="table-responsive">

            <table>

                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Society ID</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($recentPayments &&
                    mysqli_num_rows($recentPayments) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($recentPayments)): ?>

                        <?php
                        $status = $row['status'] ?? 'Pending';

                        $statusClass = match($status) {
                            'Success' => 'active-status',
                            'Pending' => 'pending-status',
                            'Failed' => 'failed-status',
                            default => 'pending-status'
                        };
                        ?>

                        <tr>

                            <td>
                                <?php echo (int)$row['id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['society_id']); ?>
                            </td>

                            <td>
                                ₹<?php echo number_format((float)$row['amount'], 2); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['payment_method'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['payment_date'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <span class="status <?php echo $statusClass; ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No payment records available.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
