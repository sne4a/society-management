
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

// Fetch subscriptions
$sql = "SELECT * FROM subscriptions ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

// Subscription statistics
$totalQuery = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM subscriptions");

$activeQuery = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM subscriptions WHERE status='Active'");

$pendingQuery = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM subscriptions WHERE status='Pending'");

$expiredQuery = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM subscriptions WHERE status='Expired'");

$total = $totalQuery ? mysqli_fetch_assoc($totalQuery)['total'] : 0;
$active = $activeQuery ? mysqli_fetch_assoc($activeQuery)['total'] : 0;
$pending = $pendingQuery ? mysqli_fetch_assoc($pendingQuery)['total'] : 0;
$expired = $expiredQuery ? mysqli_fetch_assoc($expiredQuery)['total'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Subscriptions | Society Hub</title>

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

        .card .card-icon {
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

        .red {
            background: #fee2e2;
            color: #dc2626;
        }

        .card h3 {
            font-size: 24px;
            margin-bottom: 4px;
        }

        .card p {
            font-size: 12px;
            color: #64748b;
        }

        /* TABLE SECTION */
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
            margin-bottom: 20px;
            gap: 12px;
        }

        .table-header h3 {
            font-size: 17px;
            font-weight: 600;
        }

        .search-box {
            padding: 9px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            outline: none;
            font-size: 12px;
            width: 230px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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

        tr:hover {
            background: #f8fafc;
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

        .expired-status,
        .cancelled-status {
            background: #fee2e2;
            color: #dc2626;
        }

        .view-btn {
            text-decoration: none;
            background: #eff6ff;
            color: #2563eb;
            padding: 6px 11px;
            border-radius: 6px;
            font-size: 11px;
        }

        .view-btn:hover {
            background: #2563eb;
            color: white;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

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

            .topbar {
                align-items: flex-start;
                gap: 12px;
                flex-direction: column;
            }

            .table-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .search-box {
                width: 100%;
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

    <a href="subscription.php" class="active">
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

<!-- MAIN CONTENT -->
<div class="main">

    <div class="topbar">
        <div>
            <h2>Subscription Management</h2>
            <p>Manage society subscription plans and validity.</p>
        </div>

        <div class="profile">
            <i class="bi bi-person-circle"></i>
            Super Admin
        </div>
    </div>

    <!-- STATISTICS -->
    <div class="stats">

        <div class="card">
            <div class="card-icon blue">
                <i class="bi bi-wallet2"></i>
            </div>
            <h3><?php echo $total; ?></h3>
            <p>Total Subscriptions</p>
        </div>

        <div class="card">
            <div class="card-icon green">
                <i class="bi bi-check-circle"></i>
            </div>
            <h3><?php echo $active; ?></h3>
            <p>Active Subscriptions</p>
        </div>

        <div class="card">
            <div class="card-icon orange">
                <i class="bi bi-clock-history"></i>
            </div>
            <h3><?php echo $pending; ?></h3>
            <p>Pending Subscriptions</p>
        </div>

        <div class="card">
            <div class="card-icon red">
                <i class="bi bi-x-circle"></i>
            </div>
            <h3><?php echo $expired; ?></h3>
            <p>Expired Subscriptions</p>
        </div>

    </div>

    <!-- SUBSCRIPTION TABLE -->
    <div class="table-section">

        <div class="table-header">
            <h3>All Subscriptions</h3>

            <input
                type="text"
                id="searchInput"
                class="search-box"
                placeholder="Search subscriptions..."
            >
        </div>

        <div class="table-responsive">

            <table id="subscriptionTable">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Society ID</th>
                        <th>Plan Name</th>
                        <th>Amount</th>
                        <th>Billing Cycle</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <?php
                        $status = $row['status'] ?? 'Pending';

                        $statusClass = match($status) {
                            'Active' => 'active-status',
                            'Pending' => 'pending-status',
                            'Expired' => 'expired-status',
                            'Cancelled' => 'cancelled-status',
                            default => 'pending-status'
                        };
                        ?>

                        <tr>
                            <td><?php echo (int)$row['id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($row['society_id']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['plan_name']); ?>
                            </td>

                            <td>
                                ₹<?php echo number_format((float)$row['amount'], 2); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['billing_cycle']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['start_date']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['end_date']); ?>
                            </td>

                            <td>
                                <span class="status <?php echo $statusClass; ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    href="viewsubscription.php?id=<?php echo (int)$row['id']; ?>"
                                    class="view-btn"
                                >
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            No subscriptions found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

</div>

<!-- SEARCH SCRIPT -->
<script>
document.getElementById("searchInput").addEventListener("keyup", function () {

    let searchValue = this.value.toLowerCase();

    let rows = document.querySelectorAll("#subscriptionTable tbody tr");

    rows.forEach(function (row) {

        let rowText = row.innerText.toLowerCase();

        row.style.display = rowText.includes(searchValue) ? "" : "none";

    });

});
</script>

</body>
</html>
