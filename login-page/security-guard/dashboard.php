
<?php
session_start();

  header("Cache-Control: no store, no-cache, mus-revalidate, max-age-0");
    header("Cache-Control: post-check-0, pre-check=0",false);
    header("Pragma: no-cache");
    header("Expires: 0");

require_once dirname(__DIR__) . '/backend/db.php';

// Check database connection
if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("Database connection failed. Please check backend/db.php.");
}

// Check Security Guard Login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'security_guard'
) {
    header("Location: ../index.php");
    exit;
}

// Session user_id must match security_guards.id
$guard_id = (int) $_SESSION['user_id'];

// Helper function for safe output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Fetch logged-in security guard
$stmt = $conn->prepare("
    SELECT
        id,
        guard_code,
        guard_name,
        phone,
        email,
        gate_number,
        shift,
        status
    FROM security_guards
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $guard_id);
$stmt->execute();

$result = $stmt->get_result();
$guard = $result->fetch_assoc();

$stmt->close();

// Check whether guard account exists
if (!$guard) {
    session_destroy();
    exit("Security guard account not found. Please contact your Society Admin.");
}

// Check account status
if ($guard['status'] !== 'Active') {
    session_destroy();
    exit("Your security guard account is inactive. Please contact your Society Admin.");
}

// IMPORTANT: Get guard name from database
$guard_name = $guard['guard_name'];

// Dashboard statistics function
function getCount($conn, $sql) {
    try {
        $result = mysqli_query($conn, $sql);

        if (!$result) {
            return 0;
        }

        $row = mysqli_fetch_assoc($result);
        mysqli_free_result($result);

        return (int)($row['total'] ?? 0);

    } catch (mysqli_sql_exception $e) {
        error_log("Dashboard count error: " . $e->getMessage());
        return 0;
    }
}

// Visitor statistics
$total_visitors = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM visitors"
);

$pending_visitors = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM visitors WHERE status = 'Pending'"
);

$approved_visitors = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM visitors WHERE status = 'Approved'"
);

$checked_in = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM visitors WHERE status = 'Checked In'"
);

$checked_out = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM visitors WHERE status = 'Checked Out'"
);

// Vehicle statistics
$total_vehicles = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM vehicles"
);

// Resident statistics
$total_residents = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM residents WHERE status = 'Active'"
);

// Recent visitors
try {
    $recent_visitors = mysqli_query(
        $conn,
        "SELECT
            v.*,
            r.name AS resident_name,
            r.flat_number
         FROM visitors v
         LEFT JOIN residents r ON v.resident_id = r.id
         ORDER BY v.created_at DESC
         LIMIT 8"
    );

} catch (mysqli_sql_exception $e) {
    error_log("Recent visitors error: " . $e->getMessage());
    $recent_visitors = false;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Security Guard Dashboard | Society Hub</title>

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

/* Sidebar */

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

/* Main content */

.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h2 {
    font-size: 25px;
}

.topbar p {
    color: #64748b;
    margin-top: 7px;
}

.guard-info {
    background: white;
    padding: 12px 18px;
    border-radius: 8px;
    box-shadow: 0 3px 10px rgba(0,0,0,.04);
}

.guard-info i {
    color: #2563eb;
    margin-right: 7px;
}

/* Welcome */

.welcome {
    background: linear-gradient(120deg, #1e40af, #2563eb);
    color: white;
    padding: 30px;
    border-radius: 13px;
    margin-bottom: 25px;
}

.welcome h2 {
    font-size: 25px;
    margin-bottom: 10px;
}

.welcome p {
    font-size: 14px;
    line-height: 1.7;
    color: #dbeafe;
}

/* Statistics */

.section-title {
    margin-bottom: 18px;
    font-size: 19px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.stat-icon {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: #dbeafe;
    color: #2563eb;
    font-size: 20px;
    margin-bottom: 15px;
}

.stat-card h3 {
    font-size: 26px;
    margin-bottom: 5px;
}

.stat-card p {
    color: #64748b;
    font-size: 13px;
}

/* Quick actions */

.quick-actions {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 30px;
}

.action-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    text-decoration: none;
    color: #263238;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    transition: .2s;
}

.action-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 7px 18px rgba(0,0,0,.09);
}

.action-card i {
    font-size: 25px;
    color: #2563eb;
    margin-bottom: 14px;
}

.action-card h3 {
    font-size: 16px;
    margin-bottom: 7px;
}

.action-card p {
    font-size: 13px;
    color: #64748b;
    line-height: 1.5;
}

/* Table */

.table-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.table-card h3 {
    margin-bottom: 20px;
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
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
    font-size: 13px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.pending {
    background: #fef3c7;
    color: #92400e;
}

.approved {
    background: #dbeafe;
    color: #1d4ed8;
}

.checked-in {
    background: #dcfce7;
    color: #166534;
}

.checked-out {
    background: #f1f5f9;
    color: #475569;
}

.cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.view-btn {
    display: inline-block;
    background: #2563eb;
    color: white;
    text-decoration: none;
    padding: 7px 11px;
    border-radius: 5px;
    font-size: 12px;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #64748b;
}

/* Responsive */

@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .quick-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 700px) {
    .sidebar {
        width: 190px;
    }

    .main {
        margin-left: 190px;
        padding: 18px;
    }

    .stats,
    .quick-actions {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<!-- Sidebar -->

<aside class="sidebar">

    <div class="logo">
        <i class="fas fa-building"></i> Society Hub
    </div>

    <a href="dashboard.php" class="active">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="visitors.php">
        <i class="fas fa-user-check"></i> Visitor Management
    </a>

    <a href="vehicles.php">
        <i class="fas fa-car"></i> Vehicle Management
    </a>

    <a href="residents.php">
        <i class="fas fa-users"></i> Residents
    </a>

    <a href="visitor-history.php">
        <i class="fas fa-history"></i> Visitor History
    </a>

    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</aside>

<!-- Main -->

<main class="main">

    <!-- Topbar -->

    <div class="topbar">

        <div>
            <h2>Security Dashboard</h2>
            <p>Manage visitors, vehicles and society entry records.</p>
        </div>

        <div class="guard-info">
            <i class="fas fa-user-shield"></i>
            <?php echo e($guard_name); ?>
        </div>

    </div>

    <!-- Welcome -->

    <div class="welcome">

        <h2>
            Welcome, <?php echo e($guard_name); ?>!
        </h2>

        <p>
            Welcome to the Society Hub Security Panel.
            Monitor visitor entries, check vehicle details and
            help maintain a safe society environment.
        </p>

    </div>

    <!-- Statistics -->

    <h3 class="section-title">Overview</h3>

    <div class="stats">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>

            <h3><?php echo $total_residents; ?></h3>
            <p>Active Residents</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-clock"></i>
            </div>

            <h3><?php echo $pending_visitors; ?></h3>
            <p>Pending Visitors</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-door-open"></i>
            </div>

            <h3><?php echo $checked_in; ?></h3>
            <p>Visitors Currently Inside</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-car"></i>
            </div>

            <h3><?php echo $total_vehicles; ?></h3>
            <p>Registered Vehicles</p>
        </div>

    </div>

    <!-- Additional statistics -->

    <div class="stats">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clipboard-check"></i>
            </div>

            <h3><?php echo $approved_visitors; ?></h3>
            <p>Approved Visitors</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>

            <h3><?php echo $checked_out; ?></h3>
            <p>Visitors Checked Out</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-list"></i>
            </div>

            <h3><?php echo $total_visitors; ?></h3>
            <p>Total Visitor Records</p>
        </div>

    </div>

    <!-- Quick Actions -->

    <h3 class="section-title">Quick Actions</h3>

    <div class="quick-actions">

        <a href="visitors.php" class="action-card">
            <i class="fas fa-user-check"></i>
            <h3>Manage Visitors</h3>
            <p>Review visitor requests and manage entry and exit records.</p>
        </a>

        <a href="vehicles.php" class="action-card">
            <i class="fas fa-car"></i>
            <h3>Manage Vehicles</h3>
            <p>View registered vehicles and their parking details.</p>
        </a>

        <a href="residents.php" class="action-card">
            <i class="fas fa-address-book"></i>
            <h3>Resident Directory</h3>
            <p>Find resident names and flat information.</p>
        </a>

    </div>

    <!-- Recent Visitors -->

    <div class="table-card">

        <h3>
            <i class="fas fa-history"></i>
            Recent Visitor Activity
        </h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Visitor Name</th>
                        <th>Resident</th>
                        <th>Flat Number</th>
                        <th>Purpose</th>
                        <th>Visit Date</th>
                        <th>Visit Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($recent_visitors && mysqli_num_rows($recent_visitors) > 0): ?>

                    <?php while ($visitor = mysqli_fetch_assoc($recent_visitors)): ?>

                        <?php
                        $status_class = strtolower(
                            str_replace(' ', '-', $visitor['status'] ?? '')
                        );
                        ?>

                        <tr>

                            <td><?php echo e($visitor['visitor_name']); ?></td>

                            <td><?php echo e($visitor['resident_name'] ?? 'Not Available'); ?></td>

                            <td><?php echo e($visitor['flat_number'] ?? 'Not Available'); ?></td>

                            <td><?php echo e($visitor['purpose']); ?></td>

                            <td>
                                <?php
                                echo !empty($visitor['visit_date'])
                                    ? e(date('d M Y', strtotime($visitor['visit_date'])))
                                    : 'Not Available';
                                ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($visitor['visit_time'])
                                    ? e(date('h:i A', strtotime($visitor['visit_time'])))
                                    : 'Not Available';
                                ?>
                            </td>

                            <td>
                                <span class="status <?php echo e($status_class); ?>">
                                    <?php echo e($visitor['status']); ?>
                                </span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No visitor records found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

</body>
</html>
