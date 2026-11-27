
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

$guard_name = $_SESSION['name'] ?? 'Security Guard';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

// CSRF token
if (empty($_SESSION['visitor_csrf'])) {
    $_SESSION['visitor_csrf'] = bin2hex(random_bytes(32));
}

// Handle visitor actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['visitor_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $visitor_id = (int)($_POST['visitor_id'] ?? 0);
        $action = $_POST['action'] ?? '';

        $allowed_actions = [
            'approve',
            'reject',
            'checkin',
            'checkout'
        ];

        if ($visitor_id <= 0 || !in_array($action, $allowed_actions, true)) {

            $error = "Invalid visitor action.";

        } else {

            // Only allow valid status transitions
            $transitions = [
                'approve' => ['Pending', 'Approved'],
                'reject' => ['Pending', 'Cancelled'],
                'checkin' => ['Approved', 'Checked In'],
                'checkout' => ['Checked In', 'Checked Out']
            ];

            [$old_status, $new_status] = $transitions[$action];

            $stmt = $conn->prepare(
                "UPDATE visitors
                 SET status = ?
                 WHERE id = ? AND status = ?"
            );

            $stmt->bind_param(
                "sis",
                $new_status,
                $visitor_id,
                $old_status
            );

            if ($stmt->execute() && $stmt->affected_rows > 0) {

                $action_messages = [
                    'approve' => 'Visitor request approved successfully.',
                    'reject' => 'Visitor request rejected.',
                    'checkin' => 'Visitor checked in successfully.',
                    'checkout' => 'Visitor checked out successfully.'
                ];

                $message = $action_messages[$action];

            } else {
                $error = "This visitor record could not be updated. It may already have changed status.";
            }

            $stmt->close();
        }
    }
}

// Statistics
function getCount($conn, $status = null) {

    if ($status === null) {
        $sql = "SELECT COUNT(*) AS total FROM visitors";
        $result = $conn->query($sql);
    } else {
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total FROM visitors WHERE status = ?"
        );

        $stmt->bind_param("s", $status);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
    }

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int)($row['total'] ?? 0);
}

$total_visitors = getCount($conn);
$pending_visitors = getCount($conn, 'Pending');
$approved_visitors = getCount($conn, 'Approved');
$checked_in_visitors = getCount($conn, 'Checked In');
$checked_out_visitors = getCount($conn, 'Checked Out');

// Search and filter
$search = trim($_GET['search'] ?? '');
$filter = $_GET['status'] ?? 'All';

$allowed_filters = [
    'All',
    'Pending',
    'Approved',
    'Checked In',
    'Checked Out',
    'Cancelled'
];

if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'All';
}

// Fetch visitor records
$sql = "
    SELECT
        v.id,
        v.visitor_name,
        v.phone,
        v.purpose,
        v.visit_date,
        v.visit_time,
        v.status,
        v.created_at,
        r.name AS resident_name,
        r.flat_number
    FROM visitors v
    LEFT JOIN residents r ON v.resident_id = r.id
    WHERE 1 = 1
";

$params = [];
$types = '';

if ($filter !== 'All') {
    $sql .= " AND v.status = ?";
    $params[] = $filter;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (
        v.visitor_name LIKE ?
        OR v.phone LIKE ?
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

$sql .= " ORDER BY v.created_at DESC, v.id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$visitors = [];

while ($row = $result->fetch_assoc()) {
    $visitors[] = $row;
}

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Visitor Management | Society Hub</title>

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

/* Content */

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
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
    min-width: 1050px;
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
    white-space: nowrap;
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

/* Action buttons */

.actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.action-form {
    display: inline-block;
}

.action-btn {
    border: none;
    padding: 8px 10px;
    border-radius: 5px;
    color: white;
    cursor: pointer;
    font-size: 11px;
    white-space: nowrap;
}

.approve-btn {
    background: #16a34a;
}

.reject-btn {
    background: #dc2626;
}

.checkin-btn {
    background: #2563eb;
}

.checkout-btn {
    background: #475569;
}

.no-action {
    color: #94a3b8;
    font-size: 12px;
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

    <a href="visitors.php" class="active">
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

<!-- Main Content -->

<main class="main">

    <div class="topbar">

        <div>
            <h2>Visitor Management</h2>
            <p>Review visitor requests and manage society entry records.</p>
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
            <i class="fas fa-users"></i>
            <h3><?php echo $total_visitors; ?></h3>
            <p>Total Visitors</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-clock"></i>
            <h3><?php echo $pending_visitors; ?></h3>
            <p>Pending Requests</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-door-open"></i>
            <h3><?php echo $checked_in_visitors; ?></h3>
            <p>Currently Inside</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-sign-out-alt"></i>
            <h3><?php echo $checked_out_visitors; ?></h3>
            <p>Checked Out</p>
        </div>

    </div>

    <!-- Visitor Table -->

    <div class="card">

        <div class="card-header">

            <h3>
                <i class="fas fa-list"></i>
                Visitor Records
            </h3>

        </div>

        <!-- Search and filter -->

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search visitor, phone, resident or flat..."
                value="<?php echo e($search); ?>"
            >

            <select name="status">

                <option value="All" <?php echo $filter === 'All' ? 'selected' : ''; ?>>
                    All Status
                </option>

                <option value="Pending" <?php echo $filter === 'Pending' ? 'selected' : ''; ?>>
                    Pending
                </option>

                <option value="Approved" <?php echo $filter === 'Approved' ? 'selected' : ''; ?>>
                    Approved
                </option>

                <option value="Checked In" <?php echo $filter === 'Checked In' ? 'selected' : ''; ?>>
                    Checked In
                </option>

                <option value="Checked Out" <?php echo $filter === 'Checked Out' ? 'selected' : ''; ?>>
                    Checked Out
                </option>

                <option value="Cancelled" <?php echo $filter === 'Cancelled' ? 'selected' : ''; ?>>
                    Cancelled
                </option>

            </select>

            <button type="submit">
                <i class="fas fa-search"></i> Search
            </button>

            <a href="visitors.php" class="reset-btn">
                Reset
            </a>

        </form>

        <!-- Table -->

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Visitor Name</th>
                        <th>Phone</th>
                        <th>Resident</th>
                        <th>Flat Number</th>
                        <th>Purpose</th>
                        <th>Visit Date</th>
                        <th>Visit Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($visitors) > 0): ?>

                    <?php foreach ($visitors as $visitor): ?>

                        <?php
                        $status_class = strtolower(
                            str_replace(' ', '-', $visitor['status'])
                        );
                        ?>

                        <tr>

                            <td>VIS-<?php echo (int)$visitor['id']; ?></td>

                            <td>
                                <strong><?php echo e($visitor['visitor_name']); ?></strong>
                            </td>

                            <td><?php echo e($visitor['phone']); ?></td>

                            <td><?php echo e($visitor['resident_name'] ?? 'Not Available'); ?></td>

                            <td><?php echo e($visitor['flat_number'] ?? 'Not Available'); ?></td>

                            <td><?php echo e($visitor['purpose']); ?></td>

                            <td>
                                <?php echo e(date('d M Y', strtotime($visitor['visit_date']))); ?>
                            </td>

                            <td>
                                <?php echo e(date('h:i A', strtotime($visitor['visit_time']))); ?>
                            </td>

                            <td>
                                <span class="status <?php echo e($status_class); ?>">
                                    <?php echo e($visitor['status']); ?>
                                </span>
                            </td>

                            <td>

                                <div class="actions">

                                    <?php if ($visitor['status'] === 'Pending'): ?>

                                        <form method="POST" class="action-form">

                                            <input type="hidden" name="csrf_token"
                                            value="<?php echo e($_SESSION['visitor_csrf']); ?>">

                                            <input type="hidden" name="visitor_id"
                                            value="<?php echo (int)$visitor['id']; ?>">

                                            <input type="hidden" name="action" value="approve">

                                            <button class="action-btn approve-btn" type="submit">
                                                <i class="fas fa-check"></i> Approve
                                            </button>

                                        </form>

                                        <form method="POST" class="action-form"
                                        onsubmit="return confirm('Reject this visitor request?');">

                                            <input type="hidden" name="csrf_token"
                                            value="<?php echo e($_SESSION['visitor_csrf']); ?>">

                                            <input type="hidden" name="visitor_id"
                                            value="<?php echo (int)$visitor['id']; ?>">

                                            <input type="hidden" name="action" value="reject">

                                            <button class="action-btn reject-btn" type="submit">
                                                <i class="fas fa-times"></i> Reject
                                            </button>

                                        </form>

                                    <?php elseif ($visitor['status'] === 'Approved'): ?>

                                        <form method="POST" class="action-form">

                                            <input type="hidden" name="csrf_token"
                                            value="<?php echo e($_SESSION['visitor_csrf']); ?>">

                                            <input type="hidden" name="visitor_id"
                                            value="<?php echo (int)$visitor['id']; ?>">

                                            <input type="hidden" name="action" value="checkin">

                                            <button class="action-btn checkin-btn" type="submit">
                                                <i class="fas fa-sign-in-alt"></i> Check In
                                            </button>

                                        </form>

                                    <?php elseif ($visitor['status'] === 'Checked In'): ?>

                                        <form method="POST" class="action-form"
                                        onsubmit="return confirm('Mark this visitor as checked out?');">

                                            <input type="hidden" name="csrf_token"
                                            value="<?php echo e($_SESSION['visitor_csrf']); ?>">

                                            <input type="hidden" name="visitor_id"
                                            value="<?php echo (int)$visitor['id']; ?>">

                                            <input type="hidden" name="action" value="checkout">

                                            <button class="action-btn checkout-btn" type="submit">
                                                <i class="fas fa-sign-out-alt"></i> Check Out
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="no-action">
                                            No actions
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="empty">
                            <i class="fas fa-user-slash"></i>
                            <p style="margin-top:10px;">No visitor records found.</p>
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
