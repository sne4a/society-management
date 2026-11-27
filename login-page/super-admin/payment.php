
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

// Fetch Payments
$sql = "SELECT * FROM payments ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

// Total Payments
$totalQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM payments");
$totalPayments = mysqli_fetch_assoc($totalQuery)['total'];

// Successful Payments
$successQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM payments WHERE status='Success'"
);
$successfulPayments = mysqli_fetch_assoc($successQuery)['total'];

// Pending Payments
$pendingQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM payments WHERE status='Pending'"
);
$pendingPayments = mysqli_fetch_assoc($pendingQuery)['total'];

// Total Revenue
$revenueQuery = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS revenue
     FROM payments WHERE status='Success'"
);
$totalRevenue = mysqli_fetch_assoc($revenueQuery)['revenue'];
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Payment Management - Society Hub</title>

<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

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

/* ================= SIDEBAR ================= */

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

/* ================= MAIN CONTENT ================= */

.main {
    margin-left: 250px;
    padding: 25px 30px;
}

/* ================= TOPBAR ================= */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h2 {
    font-size: 23px;
    font-weight: 600;
}

.topbar p {
    color: #64748b;
    font-size: 12px;
    margin-top: 4px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 12px;
}

.profile-icon {
    background: #dbeafe;
    color: #2563eb;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.profile h4 {
    font-size: 13px;
}

.profile span {
    font-size: 11px;
    color: #64748b;
}

/* ================= STATISTICS ================= */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.stat-icon {
    width: 42px;
    height: 42px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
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

.purple {
    background: #f3e8ff;
    color: #9333ea;
}

.stat-card h3 {
    font-size: 24px;
    font-weight: 600;
}

.stat-card p {
    font-size: 12px;
    color: #64748b;
}

/* ================= PAYMENT TABLE ================= */

.panel {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 15px;
}

.panel-header h3 {
    font-size: 16px;
    font-weight: 600;
}

.search-box {
    padding: 9px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    outline: none;
    font-size: 12px;
    width: 210px;
}

.search-box:focus {
    border-color: #2563eb;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

th {
    background: #f8fafc;
    color: #64748b;
    font-size: 11px;
    padding: 12px 10px;
    font-weight: 600;
}

td {
    padding: 14px 10px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12px;
    color: #475569;
}

/* ================= STATUS ================= */

.status {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
}

.success-status {
    background: #dcfce7;
    color: #15803d;
}

.pending-status {
    background: #fef3c7;
    color: #b45309;
}

.failed-status {
    background: #fee2e2;
    color: #b91c1c;
}

/* ================= ACTION BUTTON ================= */

.view-btn {
    text-decoration: none;
    padding: 6px 10px;
    border-radius: 5px;
    font-size: 11px;
    background: #dbeafe;
    color: #2563eb;
}

/* ================= RESPONSIVE ================= */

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
}

@media(max-width: 480px) {

    .stats {
        grid-template-columns: 1fr;
    }

    .panel-header {
        flex-wrap: wrap;
    }

    .search-box {
        width: 100%;
    }
}

</style>
</head>

<body>

<!-- ================= SIDEBAR ================= -->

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

    <a href="payment.php" class="active">
        <i class="bi bi-credit-card"></i><span>Payments</span>
    </a>

    <a href="subscription.php">
        <i class="bi bi-wallet2"></i><span>Subscriptions</span>
    </a>

    <a href="reports.php">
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

<!-- ================= MAIN CONTENT ================= -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>
            <h2>Payment Management</h2>
            <p>Monitor and manage society payment transactions.</p>
        </div>

        <div class="profile">

            <div class="profile-icon">
                <i class="bi bi-person-fill"></i>
            </div>

            <div>
                <h4>Super Admin</h4>
                <span>System Administrator</span>
            </div>

        </div>

    </div>

    <!-- STATISTICS -->

    <div class="stats">

        <div class="stat-card">

            <div class="stat-top">
                <p>Total Payments</p>
                <div class="stat-icon blue">
                    <i class="bi bi-credit-card"></i>
                </div>
            </div>

            <h3><?php echo $totalPayments; ?></h3>
            <p>All payment transactions</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <p>Successful Payments</p>
                <div class="stat-icon green">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>

            <h3><?php echo $successfulPayments; ?></h3>
            <p>Completed transactions</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <p>Pending Payments</p>
                <div class="stat-icon orange">
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>

            <h3><?php echo $pendingPayments; ?></h3>
            <p>Awaiting confirmation</p>

        </div>

        <div class="stat-card">

            <div class="stat-top">
                <p>Total Revenue</p>
                <div class="stat-icon purple">
                    <i class="bi bi-currency-rupee"></i>
                </div>
            </div>

            <h3>₹<?php echo number_format((float)$totalRevenue, 2); ?></h3>
            <p>From successful payments</p>

        </div>

    </div>

    <!-- PAYMENT TABLE -->

    <div class="panel">

        <div class="panel-header">

            <h3>Payment Transactions</h3>

            <input
                type="text"
                id="searchInput"
                class="search-box"
                placeholder="Search payments..."
            >

        </div>

        <div class="table-wrapper">

            <table id="paymentTable">

                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Society ID</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Transaction ID</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && mysqli_num_rows($result) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                        <?php
                        $status = $row['status'] ?? 'Pending';

                        $statusClass = match($status) {
                            'Success' => 'success-status',
                            'Failed' => 'failed-status',
                            default => 'pending-status'
                        };
                        ?>

                        <tr>

                            <td><?php echo (int)$row['id']; ?></td>

                            <td><?php echo htmlspecialchars($row['society_id'] ?? ''); ?></td>

                            <td>₹<?php echo number_format((float)$row['amount'], 2); ?></td>

                            <td><?php echo htmlspecialchars($row['payment_method'] ?? ''); ?></td>

                            <td><?php echo htmlspecialchars($row['transaction_id'] ?? ''); ?></td>

                            <td><?php echo htmlspecialchars($row['payment_date'] ?? ''); ?></td>

                            <td>
                                <span class="status <?php echo $statusClass; ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </td>

                            <td>
                                <a href="viewpayment.php?id=<?php echo (int)$row['id']; ?>"
                                   class="view-btn">
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="8" style="text-align:center;">
                            No payment records found.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- ================= SEARCH FUNCTION ================= -->

<script>

document.getElementById("searchInput").addEventListener("keyup", function() {

    let searchValue = this.value.toLowerCase();

    let rows = document.querySelectorAll("#paymentTable tbody tr");

    rows.forEach(function(row) {

        let rowText = row.innerText.toLowerCase();

        row.style.display =
            rowText.includes(searchValue) ? "" : "none";

    });

});

</script>

</body>
</html>
