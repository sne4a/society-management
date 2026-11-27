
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

$message = '';
$error = '';

// CSRF token
if (empty($_SESSION['visitor_csrf'])) {
    $_SESSION['visitor_csrf'] = bin2hex(random_bytes(32));
}

// Add visitor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_visitor'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['visitor_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        $visitor_name = trim($_POST['visitor_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $purpose = trim($_POST['purpose'] ?? '');
        $visit_date = $_POST['visit_date'] ?? '';
        $visit_time = $_POST['visit_time'] ?? '';

        $date_object = DateTime::createFromFormat('Y-m-d', $visit_date);
        $time_object = DateTime::createFromFormat('H:i', $visit_time);

        if (
            $visitor_name === '' ||
            $phone === '' ||
            $purpose === '' ||
            !$date_object ||
            $date_object->format('Y-m-d') !== $visit_date ||
            !$time_object ||
            $time_object->format('H:i') !== $visit_time
        ) {
            $error = "Please fill in all visitor details correctly.";
        } elseif (strlen($visitor_name) > 100 || strlen($phone) > 20 || strlen($purpose) > 200) {
            $error = "One or more fields exceed the allowed length.";
        } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $error = "Please enter a valid phone number.";
        } elseif ($visit_date < date('Y-m-d')) {
            $error = "Please select today or a future date.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO visitors
                (resident_id, visitor_name, phone, purpose, visit_date, visit_time)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isssss",
                $resident_id,
                $visitor_name,
                $phone,
                $purpose,
                $visit_date,
                $visit_time
            );

            if ($stmt->execute()) {
                $message = "Visitor request submitted successfully.";
            } else {
                $error = "Unable to register visitor. Please try again.";
            }

            $stmt->close();
        }
    }
}

// Cancel visitor request; residents can cancel only their own pending/approved requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_visitor'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['visitor_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {
        $visitor_id = (int)($_POST['visitor_id'] ?? 0);

        $stmt = $conn->prepare(
            "UPDATE visitors
             SET status = 'Cancelled'
             WHERE id = ?
             AND resident_id = ?
             AND status IN ('Pending', 'Approved')"
        );

        $stmt->bind_param("ii", $visitor_id, $resident_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "Visitor request cancelled successfully.";
        } else {
            $error = "Visitor request could not be cancelled.";
        }

        $stmt->close();
    }
}

// Fetch only this resident's visitors
$stmt = $conn->prepare(
    "SELECT * FROM visitors
     WHERE resident_id = ?
     ORDER BY visit_date DESC, visit_time DESC, id DESC"
);

$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();

$visitors = [];
$total_visitors = 0;
$pending_visitors = 0;
$approved_visitors = 0;

while ($row = $result->fetch_assoc()) {
    $visitors[] = $row;
    $total_visitors++;

    if ($row['status'] === 'Pending') {
        $pending_visitors++;
    }

    if ($row['status'] === 'Approved') {
        $approved_visitors++;
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Visitors | Society Hub</title>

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
    margin-bottom: 25px;
}

.topbar h2 {
    font-size: 25px;
}

.topbar p {
    color: #64748b;
    margin-top: 7px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card,
.card {
    background: white;
    padding: 23px;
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

.card {
    margin-bottom: 25px;
}

.card h3 {
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    font-size: 14px;
    font-weight: 600;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dbe1ea;
    border-radius: 7px;
    outline: none;
}

input:focus, select:focus {
    border-color: #2563eb;
}

.add-btn {
    background: #2563eb;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 7px;
    cursor: pointer;
    margin-top: 20px;
}

.add-btn:hover {
    background: #1d4ed8;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    font-size: 14px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.Pending {
    background: #fef3c7;
    color: #92400e;
}

.Approved {
    background: #dbeafe;
    color: #1e40af;
}

.Checked-In {
    background: #ede9fe;
    color: #5b21b6;
}

.Checked-Out {
    background: #dcfce7;
    color: #166534;
}

.Cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.cancel-btn {
    background: #dc2626;
    color: white;
    padding: 8px 11px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.cancel-btn:hover {
    background: #b91c1c;
}

.message {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 7px;
    background: #dcfce7;
    color: #166534;
}

.error {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 7px;
    background: #fee2e2;
    color: #991b1b;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #64748b;
}

@media(max-width: 900px) {
    .stats {
        grid-template-columns: 1fr 1fr;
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

    .stats, .form-grid {
        grid-template-columns: 1fr;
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

    <a href="receipts.php">
        <i class="fas fa-receipt"></i> Receipts
    </a>

    <a href="visitors.php" class="active">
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
            <h2>Visitors Management</h2>
            <p>Welcome, <?php echo e($resident_name); ?>. Register and manage your visitors.</p>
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

    <div class="stats">

        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3><?php echo $total_visitors; ?></h3>
            <p>Total Visitor Requests</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-clock"></i>
            <h3><?php echo $pending_visitors; ?></h3>
            <p>Pending Requests</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-check-circle"></i>
            <h3><?php echo $approved_visitors; ?></h3>
            <p>Approved Requests</p>
        </div>

    </div>

    <!-- Add Visitor Form -->
    <div class="card">

        <h3>
            <i class="fas fa-user-plus"></i>
            Register New Visitor
        </h3>

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
            value="<?php echo e($_SESSION['visitor_csrf']); ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Visitor Name</label>
                    <input type="text" name="visitor_name"
                    maxlength="100" placeholder="Enter visitor name" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone"
                    maxlength="20" placeholder="Enter phone number" required>
                </div>

                <div class="form-group">
                    <label>Purpose of Visit</label>
                    <input type="text" name="purpose"
                    maxlength="200" placeholder="e.g. Family visit, Delivery" required>
                </div>

                <div class="form-group">
                    <label>Visit Date</label>
                    <input type="date" name="visit_date"
                    min="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Visit Time</label>
                    <input type="time" name="visit_time" required>
                </div>

            </div>

            <button type="submit" name="add_visitor" class="add-btn">
                <i class="fas fa-plus"></i> Register Visitor
            </button>

        </form>

    </div>

    <!-- Visitor History -->
    <div class="card">

        <h3>
            <i class="fas fa-history"></i>
            My Visitor History
        </h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Visitor Name</th>
                        <th>Phone</th>
                        <th>Purpose</th>
                        <th>Visit Date</th>
                        <th>Visit Time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($visitors) > 0): ?>

                    <?php foreach ($visitors as $visitor): ?>

                    <tr>

                        <td>VIS-<?php echo (int)$visitor['id']; ?></td>

                        <td><?php echo e($visitor['visitor_name']); ?></td>

                        <td><?php echo e($visitor['phone']); ?></td>

                        <td><?php echo e($visitor['purpose']); ?></td>

                        <td><?php echo e($visitor['visit_date']); ?></td>

                        <td><?php echo e(date('h:i A', strtotime($visitor['visit_time']))); ?></td>

                        <td>
                            <span class="status <?php echo e(str_replace(' ', '-', $visitor['status'])); ?>">
                                <?php echo e($visitor['status']); ?>
                            </span>
                        </td>

                        <td>
                            <?php if (in_array($visitor['status'], ['Pending', 'Approved'], true)): ?>

                                <form method="POST"
                                onsubmit="return confirm('Are you sure you want to cancel this visitor request?');">

                                    <input type="hidden" name="csrf_token"
                                    value="<?php echo e($_SESSION['visitor_csrf']); ?>">

                                    <input type="hidden" name="visitor_id"
                                    value="<?php echo (int)$visitor['id']; ?>">

                                    <button type="submit" name="cancel_visitor"
                                    class="cancel-btn">
                                        Cancel
                                    </button>

                                </form>

                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty">
                            <i class="fas fa-user-friends fa-2x"></i>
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
