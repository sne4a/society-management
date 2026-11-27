
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Society Admin session protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

$admin_name = $_SESSION['name'] ?? 'Society Admin';

// Get one numeric value from a query
function getReportValue($conn, $sql, $field) {
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return $row[$field] ?? 0;
}

// Resident reports
$totalResidents = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total FROM residents",
    "total"
);

$totalFamilyMembers = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total FROM family_members",
    "total"
);

// Maintenance reports
$totalMaintenance = getReportValue(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS total FROM maintenance",
    "total"
);

$paidMaintenance = getReportValue(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM maintenance WHERE status = 'Paid'",
    "total"
);

$pendingMaintenance = getReportValue(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM maintenance WHERE status IN ('Pending', 'Overdue')",
    "total"
);

// Payment reports
$totalPayments = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total FROM payments",
    "total"
);

$completedPayments = getReportValue(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM payments WHERE status = 'Completed'",
    "total"
);

$pendingPayments = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total
     FROM payments WHERE status = 'Pending'",
    "total"
);

$failedPayments = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total
     FROM payments WHERE status = 'Failed'",
    "total"
);

// Expense reports
$totalExpenses = getReportValue(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS total FROM expenses",
    "total"
);

$totalExpenseRecords = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total FROM expenses",
    "total"
);

// Complaint reports
$totalComplaints = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total FROM complaints",
    "total"
);

$pendingComplaints = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total
     FROM complaints WHERE status = 'Pending'",
    "total"
);

$inProgressComplaints = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total
     FROM complaints WHERE status = 'In Progress'",
    "total"
);

$resolvedComplaints = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total
     FROM complaints WHERE status = 'Resolved'",
    "total"
);

// Events and notices
$totalEvents = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total FROM events",
    "total"
);

$upcomingEvents = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total
     FROM events WHERE status = 'Upcoming'",
    "total"
);

$totalNotices = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total FROM notices",
    "total"
);

$publishedNotices = getReportValue(
    $conn,
    "SELECT COUNT(*) AS total
     FROM notices WHERE status = 'Published'",
    "total"
);

// Format amount
function money($amount) {
    return '₹' . number_format((float)$amount, 2);
}

// Recent maintenance records
$maintenanceResult = mysqli_query(
    $conn,
    "SELECT m.id, m.amount, m.billing_month, m.due_date,
            m.status, r.name, r.flat_number
     FROM maintenance m
     LEFT JOIN residents r ON m.resident_id = r.id
     ORDER BY m.id DESC
     LIMIT 5"
);

// Recent expenses
$expenseResult = mysqli_query(
    $conn,
    "SELECT expense_title, category, amount, expense_date
     FROM expenses
     ORDER BY expense_date DESC, id DESC
     LIMIT 5"
);

// Recent complaints
$complaintResult = mysqli_query(
    $conn,
    "SELECT c.subject, c.status, c.priority, c.complaint_date,
            r.name
     FROM complaints c
     LEFT JOIN residents r ON c.resident_id = r.id
     ORDER BY c.complaint_date DESC
     LIMIT 5"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Society Reports</title>

    <link rel="stylesheet" href="css/society-admin.css">
</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="logo">
            <p>Society Admin Panel</p>
        </div>
 <!-- ADMIN PROFILE -->
    <div class="admin-info">

        <div class="admin-avatar">
            SA
        </div>

        <div>
            <h4>
                <?= htmlspecialchars($admin_name) ?>
            </h4>

            <span>Society Administrator</span>
        </div>

    </div>

        <nav class="sidebar-menu">

            <p class="menu-heading">MAIN MENU</p>

            <a href="dashboard.php" class="menu-link"><span>📊</span> Dashboard</a>
            <a href="society-profile.php" class="menu-link"><span>🏢</span> Society Profile</a>
            <a href="buildings.php" class="menu-link"><span>🏬</span> Buildings & Blocks</a>
            <a href="flats.php" class="menu-link"><span>🏠</span> Manage Flats</a>
            <a href="residents.php" class="menu-link"><span>👥</span> Residents</a>
            <a href="family-members.php" class="menu-link"><span>👨‍👩‍👧</span> Family Members</a>
            <a href="security-guards.php" class="menu-link"><span>🛡️</span> Security Guards</a>
            <a href="maintenance.php" class="menu-link"><span>💰</span> Maintenance</a>
            <a href="payments.php" class="menu-link"><span>💳</span> Payments</a>
            <a href="events.php" class="menu-link"><span>🎉</span> Events</a>
            <a href="notices.php" class="menu-link"><span>📢</span> Notices</a>
            <a href="directory.php" class="menu-link"><span>📞</span> Directory</a>
            <a href="complaints.php" class="menu-link"><span>📝</span> Complaints</a>
            <a href="expenses.php" class="menu-link"><span>📉</span> Expenses</a>
            <a href="records.php" class="menu-link"><span>📁</span> Records</a>
            <a href="reports.php" class="menu-link active"><span>📑</span> Reports</a>
            <a href="permissions.php" class="menu-link"><span>🔐</span> Permissions</a>

            <p class="menu-heading">ACCOUNT</p>

            <a href="logout.php" class="menu-link logout">
                <span>🚪</span> Logout
            </a>

        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <div class="reports-heading">
            <div>
                <h1>Society Reports</h1>
                <p>Overview of society activities, payments and expenses.</p>
            </div>

            <button class="report-print-btn" onclick="window.print()">
                🖨️ Print Report
            </button>
        </div>

        <!-- Resident Summary -->
        <h2 class="report-section-title">Resident Overview</h2>

        <div class="reports-grid">

            <div class="report-card">
                <span class="report-icon">👥</span>
                <h3><?= $totalResidents ?></h3>
                <p>Total Residents</p>
            </div>

            <div class="report-card">
                <span class="report-icon">👨‍👩‍👧</span>
                <h3><?= $totalFamilyMembers ?></h3>
                <p>Family Members</p>
            </div>

            <div class="report-card">
                <span class="report-icon">📁</span>
                <h3><?= $totalResidents + $totalFamilyMembers ?></h3>
                <p>Residents & Family Members</p>
            </div>

        </div>

        <!-- Financial Summary -->
        <h2 class="report-section-title">Financial Overview</h2>

        <div class="reports-grid">

            <div class="report-card">
                <span class="report-icon">💰</span>
                <h3><?= money($totalMaintenance) ?></h3>
                <p>Total Maintenance Billed</p>
            </div>

            <div class="report-card">
                <span class="report-icon">✅</span>
                <h3><?= money($paidMaintenance) ?></h3>
                <p>Maintenance Marked Paid</p>
            </div>

            <div class="report-card">
                <span class="report-icon">⏳</span>
                <h3><?= money($pendingMaintenance) ?></h3>
                <p>Pending / Overdue Maintenance</p>
            </div>

            <div class="report-card">
                <span class="report-icon">💳</span>
                <h3><?= money($completedPayments) ?></h3>
                <p>Completed Payment Transactions</p>
            </div>

            <div class="report-card">
                <span class="report-icon">📉</span>
                <h3><?= money($totalExpenses) ?></h3>
                <p>Total Expenses</p>
            </div>

            <div class="report-card">
                <span class="report-icon">🧾</span>
                <h3><?= $totalExpenseRecords ?></h3>
                <p>Expense Records</p>
            </div>

        </div>

        <!-- Payment Summary -->
        <h2 class="report-section-title">Payment Overview</h2>

        <div class="report-table-card">

            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Payment Detail</th>
                            <th>Count / Amount</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td>Total Transactions</td>
                            <td><?= $totalPayments ?></td>
                        </tr>
                        <tr>
                            <td>Completed Payment Amount</td>
                            <td><?= money($completedPayments) ?></td>
                        </tr>
                        <tr>
                            <td>Pending Transactions</td>
                            <td><?= $pendingPayments ?></td>
                        </tr>
                        <tr>
                            <td>Failed Transactions</td>
                            <td><?= $failedPayments ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- Complaint Summary -->
        <h2 class="report-section-title">Complaint Overview</h2>

        <div class="reports-grid">

            <div class="report-card">
                <span class="report-icon">📝</span>
                <h3><?= $totalComplaints ?></h3>
                <p>Total Complaints</p>
            </div>

            <div class="report-card">
                <span class="report-icon">⏳</span>
                <h3><?= $pendingComplaints ?></h3>
                <p>Pending Complaints</p>
            </div>

            <div class="report-card">
                <span class="report-icon">🔄</span>
                <h3><?= $inProgressComplaints ?></h3>
                <p>In Progress</p>
            </div>

            <div class="report-card">
                <span class="report-icon">✅</span>
                <h3><?= $resolvedComplaints ?></h3>
                <p>Resolved Complaints</p>
            </div>

        </div>

        <!-- Events and Notices -->
        <h2 class="report-section-title">Activities Overview</h2>

        <div class="reports-grid">

            <div class="report-card">
                <span class="report-icon">🎉</span>
                <h3><?= $totalEvents ?></h3>
                <p>Total Events</p>
            </div>

            <div class="report-card">
                <span class="report-icon">📅</span>
                <h3><?= $upcomingEvents ?></h3>
                <p>Upcoming Events</p>
            </div>

            <div class="report-card">
                <span class="report-icon">📢</span>
                <h3><?= $totalNotices ?></h3>
                <p>Total Notices</p>
            </div>

            <div class="report-card">
                <span class="report-icon">📣</span>
                <h3><?= $publishedNotices ?></h3>
                <p>Published Notices</p>
            </div>

        </div>

        <!-- Recent Maintenance -->
        <h2 class="report-section-title">Recent Maintenance Records</h2>

        <div class="report-table-card">
            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Flat</th>
                            <th>Billing Month</th>
                            <th>Amount</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($maintenanceResult && mysqli_num_rows($maintenanceResult) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($maintenanceResult)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($row['flat_number'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($row['billing_month']) ?></td>
                                <td><?= money($row['amount']) ?></td>
                                <td><?= htmlspecialchars($row['due_date']) ?></td>
                                <td><?= htmlspecialchars($row['status']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">No maintenance records found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Expenses -->
        <h2 class="report-section-title">Recent Expenses</h2>

        <div class="report-table-card">
            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Expense</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($expenseResult && mysqli_num_rows($expenseResult) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($expenseResult)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['expense_title']) ?></td>
                                <td><?= htmlspecialchars($row['category']) ?></td>
                                <td><?= money($row['amount']) ?></td>
                                <td><?= htmlspecialchars($row['expense_date']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No expense records found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Complaints -->
        <h2 class="report-section-title">Recent Complaints</h2>

        <div class="report-table-card">
            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Resident</th>
                            <th>Subject</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($complaintResult && mysqli_num_rows($complaintResult) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($complaintResult)): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['name'] ?? 'Unknown') ?></td>
                                <td><?= htmlspecialchars($row['subject']) ?></td>
                                <td><?= htmlspecialchars($row['priority']) ?></td>
                                <td><?= htmlspecialchars($row['status']) ?></td>
                                <td><?= htmlspecialchars($row['complaint_date']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No complaint records found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

</body>
</html>
