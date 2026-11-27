
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Security Guard Authentication
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'security_guard'
) {
    header("Location: ../index.php");
    exit;
}

$guard_id = (int)$_SESSION['user_id'];
$guard_name = $_SESSION['name'] ?? 'Security Guard';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

// CSRF token
if (empty($_SESSION['vehicle_log_csrf'])) {
    $_SESSION['vehicle_log_csrf'] = bin2hex(random_bytes(32));
}

// Handle vehicle entry/exit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['vehicle_log_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $vehicle_id = (int)($_POST['vehicle_id'] ?? 0);
        $movement_type = $_POST['movement_type'] ?? '';
        $remarks = trim($_POST['remarks'] ?? '');

        if (
            $vehicle_id <= 0 ||
            !in_array($movement_type, ['Entry', 'Exit'], true)
        ) {
            $error = "Invalid vehicle movement details.";
        } else {

            // Check vehicle exists
            $check = $conn->prepare(
                "SELECT id FROM vehicles WHERE id = ?"
            );

            $check->bind_param("i", $vehicle_id);
            $check->execute();

            $vehicle_exists = $check->get_result()->num_rows > 0;
            $check->close();

            if (!$vehicle_exists) {
                $error = "Vehicle not found.";
            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO vehicle_logs
                    (vehicle_id, guard_id, movement_type, remarks)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "iiss",
                    $vehicle_id,
                    $guard_id,
                    $movement_type,
                    $remarks
                );

                if ($stmt->execute()) {
                    $message = "Vehicle " .
                        strtolower($movement_type) .
                        " recorded successfully.";
                } else {
                    $error = "Unable to save vehicle movement.";
                }

                $stmt->close();
            }
        }
    }
}

// Statistics
function getCount($conn, $sql) {
    $result = $conn->query($sql);

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();

    return (int)($row['total'] ?? 0);
}

$total_vehicles = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM vehicles"
);

$total_two_wheelers = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM vehicles
     WHERE vehicle_type = 'Two Wheeler'"
);

$total_four_wheelers = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM vehicles
     WHERE vehicle_type = 'Four Wheeler'"
);

$total_entries_today = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM vehicle_logs
     WHERE movement_type = 'Entry'
     AND DATE(movement_time) = CURDATE()"
);

$total_exits_today = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM vehicle_logs
     WHERE movement_type = 'Exit'
     AND DATE(movement_time) = CURDATE()"
);

// Search and filters
$search = trim($_GET['search'] ?? '');
$type_filter = $_GET['type'] ?? 'All';

$allowed_types = [
    'All',
    'Two Wheeler',
    'Four Wheeler',
    'Other'
];

if (!in_array($type_filter, $allowed_types, true)) {
    $type_filter = 'All';
}

// Fetch vehicles
$sql = "
    SELECT
        v.*,
        r.name AS resident_name,
        r.phone AS resident_phone,
        r.flat_number
    FROM vehicles v
    LEFT JOIN residents r ON v.resident_id = r.id
    WHERE 1 = 1
";

$params = [];
$types = '';

if ($type_filter !== 'All') {
    $sql .= " AND v.vehicle_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (
        v.vehicle_number LIKE ?
        OR v.vehicle_model LIKE ?
        OR r.name LIKE ?
        OR r.flat_number LIKE ?
    )";

    $search_value = "%{$search}%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= 'ssss';
}

$sql .= " ORDER BY v.id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$result = $stmt->get_result();

$vehicles = [];

while ($row = $result->fetch_assoc()) {
    $vehicles[] = $row;
}

$stmt->close();

// Recent vehicle movements
$logs_result = $conn->query(
    "SELECT
        vl.id,
        vl.movement_type,
        vl.movement_time,
        vl.remarks,
        v.vehicle_number,
        v.vehicle_type,
        r.name AS resident_name,
        r.flat_number
     FROM vehicle_logs vl
     JOIN vehicles v ON vl.vehicle_id = v.id
     LEFT JOIN residents r ON v.resident_id = r.id
     ORDER BY vl.movement_time DESC, vl.id DESC
     LIMIT 10"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Vehicle Management | Society Hub</title>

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

/* Main */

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
    margin-bottom: 25px;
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

/* Messages */

.message {
    background: #dcfce7;
    color: #166534;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

/* Statistics */

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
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
    margin-bottom: 13px;
}

.stat-card h3 {
    font-size: 25px;
    margin-bottom: 5px;
}

.stat-card p {
    color: #64748b;
    font-size: 13px;
}

/* Cards */

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    margin-bottom: 25px;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}

.card-header h3 {
    font-size: 19px;
}

/* Search */

.search-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.search-form input,
.search-form select {
    padding: 11px 13px;
    border: 1px solid #dbe1ea;
    border-radius: 7px;
    outline: none;
    background: white;
}

.search-form input {
    min-width: 220px;
    flex: 1;
}

.search-form button {
    background: #2563eb;
    color: white;
    padding: 11px 18px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.reset-btn {
    display: inline-flex;
    align-items: center;
    padding: 11px 15px;
    background: #e2e8f0;
    color: #334155;
    text-decoration: none;
    border-radius: 7px;
    font-size: 13px;
}

/* Table */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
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

/* Movement form */

.movement-form {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.movement-form input {
    width: 120px;
    padding: 8px;
    border: 1px solid #dbe1ea;
    border-radius: 5px;
}

.movement-form button {
    border: none;
    padding: 8px 10px;
    border-radius: 5px;
    color: white;
    cursor: pointer;
    font-size: 11px;
}

.entry-btn {
    background: #16a34a;
}

.exit-btn {
    background: #2563eb;
}

.movement-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.entry {
    background: #dcfce7;
    color: #166534;
}

.exit {
    background: #dbeafe;
    color: #1d4ed8;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #64748b;
}

@media(max-width: 1100px) {
    .stats {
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

    .stats {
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

    <a href="dashboard.php">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="visitors.php">
        <i class="fas fa-user-check"></i> Visitor Management
    </a>

    <a href="vehicles.php" class="active">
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

<!-- Main Content -->

<main class="main">

    <div class="topbar">

        <div>
            <h2>Vehicle Management</h2>
            <p>View registered vehicles and record their entry and exit.</p>
        </div>

        <div class="guard-info">
            <i class="fas fa-user-shield"></i>
            <?php echo e($guard_name); ?>
        </div>

    </div>

    <?php if ($message): ?>
        <div class="message">
            <i class="fas fa-check-circle"></i>
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->

    <div class="stats">

        <div class="stat-card">
            <i class="fas fa-car"></i>
            <h3><?php echo $total_vehicles; ?></h3>
            <p>Total Registered Vehicles</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-motorcycle"></i>
            <h3><?php echo $total_two_wheelers; ?></h3>
            <p>Two Wheelers</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-car-side"></i>
            <h3><?php echo $total_four_wheelers; ?></h3>
            <p>Four Wheelers</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-sign-in-alt"></i>
            <h3><?php echo $total_entries_today; ?></h3>
            <p>Entries Today</p>
        </div>

    </div>

    <!-- Vehicle Records -->

    <div class="card">

        <div class="card-header">
            <h3>
                <i class="fas fa-list"></i>
                Registered Vehicles
            </h3>
        </div>

        <!-- Search -->

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search vehicle number, resident or flat..."
                value="<?php echo e($search); ?>"
            >

            <select name="type">

                <option value="All"
                <?php echo $type_filter === 'All' ? 'selected' : ''; ?>>
                    All Vehicle Types
                </option>

                <option value="Two Wheeler"
                <?php echo $type_filter === 'Two Wheeler' ? 'selected' : ''; ?>>
                    Two Wheeler
                </option>

                <option value="Four Wheeler"
                <?php echo $type_filter === 'Four Wheeler' ? 'selected' : ''; ?>>
                    Four Wheeler
                </option>

                <option value="Other"
                <?php echo $type_filter === 'Other' ? 'selected' : ''; ?>>
                    Other
                </option>

            </select>

            <button type="submit">
                <i class="fas fa-search"></i> Search
            </button>

            <a href="vehicles.php" class="reset-btn">Reset</a>

        </form>

        <!-- Table -->

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Vehicle Number</th>
                        <th>Vehicle Type</th>
                        <th>Model</th>
                        <th>Resident Name</th>
                        <th>Flat Number</th>
                        <th>Resident Phone</th>
                        <th>Parking Slot</th>
                        <th>Record Movement</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($vehicles) > 0): ?>

                    <?php foreach ($vehicles as $vehicle): ?>

                    <tr>

                        <td>VEH-<?php echo (int)$vehicle['id']; ?></td>

                        <td>
                            <strong><?php echo e($vehicle['vehicle_number']); ?></strong>
                        </td>

                        <td><?php echo e($vehicle['vehicle_type']); ?></td>

                        <td><?php echo e($vehicle['vehicle_model']); ?></td>

                        <td><?php echo e($vehicle['resident_name'] ?? 'Not Available'); ?></td>

                        <td><?php echo e($vehicle['flat_number'] ?? 'Not Available'); ?></td>

                        <td><?php echo e($vehicle['resident_phone'] ?? 'Not Available'); ?></td>

                        <td><?php echo e($vehicle['parking_slot'] ?: 'Not Assigned'); ?></td>

                        <td>

                            <form method="POST" class="movement-form">

                                <input type="hidden" name="csrf_token"
                                value="<?php echo e($_SESSION['vehicle_log_csrf']); ?>">

                                <input type="hidden" name="vehicle_id"
                                value="<?php echo (int)$vehicle['id']; ?>">

                                <input type="text"
                                name="remarks"
                                maxlength="255"
                                placeholder="Remarks (optional)">

                                <button type="submit"
                                name="movement_type"
                                value="Entry"
                                class="entry-btn">
                                    <i class="fas fa-sign-in-alt"></i> Entry
                                </button>

                                <button type="submit"
                                name="movement_type"
                                value="Exit"
                                class="exit-btn">
                                    <i class="fas fa-sign-out-alt"></i> Exit
                                </button>

                            </form>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            <i class="fas fa-car fa-2x"></i>
                            <p style="margin-top:10px;">No registered vehicles found.</p>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- Recent Movement History -->

    <div class="card">

        <div class="card-header">
            <h3>
                <i class="fas fa-history"></i>
                Recent Vehicle Movement History
            </h3>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Log ID</th>
                        <th>Vehicle Number</th>
                        <th>Vehicle Type</th>
                        <th>Resident</th>
                        <th>Flat Number</th>
                        <th>Movement</th>
                        <th>Date & Time</th>
                        <th>Remarks</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($logs_result && $logs_result->num_rows > 0): ?>

                    <?php while ($log = $logs_result->fetch_assoc()): ?>

                    <tr>

                        <td>LOG-<?php echo (int)$log['id']; ?></td>

                        <td><?php echo e($log['vehicle_number']); ?></td>

                        <td><?php echo e($log['vehicle_type']); ?></td>

                        <td><?php echo e($log['resident_name'] ?? 'Not Available'); ?></td>

                        <td><?php echo e($log['flat_number'] ?? 'Not Available'); ?></td>

                        <td>
                            <span class="movement-badge <?php echo strtolower($log['movement_type']); ?>">
                                <?php echo e($log['movement_type']); ?>
                            </span>
                        </td>

                        <td>
                            <?php echo e(date('d M Y, h:i A', strtotime($log['movement_time']))); ?>
                        </td>

                        <td><?php echo e($log['remarks'] ?: '-'); ?></td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            No vehicle movement records found.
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
