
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
if (empty($_SESSION['complaint_csrf'])) {
    $_SESSION['complaint_csrf'] = bin2hex(random_bytes(32));
}

// Submit complaint
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_complaint'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['complaint_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $subject = trim($_POST['subject'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = $_POST['priority'] ?? 'Medium';

        $allowed_categories = [
            'Maintenance',
            'Security',
            'Cleanliness',
            'Water Supply',
            'Electricity',
            'Parking',
            'Noise',
            'Other'
        ];

        $allowed_priorities = ['Low', 'Medium', 'High', 'Urgent'];

        if (
            $subject === '' ||
            $category === '' ||
            $description === ''
        ) {
            $error = "Please fill in all required fields.";
        } elseif (strlen($subject) > 200) {
            $error = "Subject cannot exceed 200 characters.";
        } elseif (!in_array($category, $allowed_categories, true)) {
            $error = "Please select a valid complaint category.";
        } elseif (!in_array($priority, $allowed_priorities, true)) {
            $error = "Please select a valid priority.";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO complaints
                (resident_id, subject, category, description, priority, status)
                VALUES (?, ?, ?, ?, ?, 'Pending')"
            );

            $stmt->bind_param(
                "issss",
                $resident_id,
                $subject,
                $category,
                $description,
                $priority
            );

            if ($stmt->execute()) {
                $message = "Your complaint has been submitted successfully.";
            } else {
                $error = "Unable to submit complaint. Please try again.";
            }

            $stmt->close();
        }
    }
}

// Fetch only this resident's complaints
$stmt = $conn->prepare(
    "SELECT * FROM complaints
     WHERE resident_id = ?
     ORDER BY complaint_date DESC, id DESC"
);

$stmt->bind_param("i", $resident_id);
$stmt->execute();

$result = $stmt->get_result();

$complaints = [];

$total_complaints = 0;
$pending = 0;
$in_progress = 0;
$resolved = 0;
$rejected = 0;

while ($row = $result->fetch_assoc()) {

    $complaints[] = $row;
    $total_complaints++;

    switch ($row['status']) {
        case 'Pending':
            $pending++;
            break;

        case 'In Progress':
            $in_progress++;
            break;

        case 'Resolved':
            $resolved++;
            break;

        case 'Rejected':
            $rejected++;
            break;
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Complaints | Society Hub</title>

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
    margin-bottom: 25px;
}

.topbar h2 {
    font-size: 25px;
}

.topbar p {
    color: #64748b;
    margin-top: 7px;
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
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.stat-card i {
    font-size: 23px;
    color: #2563eb;
    margin-bottom: 12px;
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

.card h3 {
    margin-bottom: 20px;
}

/* Form */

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

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #dbe1ea;
    border-radius: 7px;
    outline: none;
    background: white;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

input:focus, select:focus, textarea:focus {
    border-color: #2563eb;
}

.submit-btn {
    background: #2563eb;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    margin-top: 20px;
}

.submit-btn:hover {
    background: #1d4ed8;
}

/* Table */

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
    font-size: 13px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.status, .priority {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.status.Pending {
    background: #fef3c7;
    color: #92400e;
}

.status.In-Progress {
    background: #dbeafe;
    color: #1e40af;
}

.status.Resolved {
    background: #dcfce7;
    color: #166534;
}

.status.Rejected {
    background: #fee2e2;
    color: #991b1b;
}

.priority.Low {
    background: #f1f5f9;
    color: #475569;
}

.priority.Medium {
    background: #dbeafe;
    color: #1e40af;
}

.priority.High {
    background: #ffedd5;
    color: #9a3412;
}

.priority.Urgent {
    background: #fee2e2;
    color: #991b1b;
}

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

.empty {
    text-align: center;
    padding: 35px;
    color: #64748b;
}

@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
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

    .form-grid, .stats {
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

    <a href="visitors.php">
        <i class="fas fa-user-check"></i> Visitors
    </a>

    <a href="events.php">
        <i class="fas fa-calendar"></i> Events
    </a>

    <a href="directory.php">
        <i class="fas fa-address-book"></i> Directory
    </a>

    <a href="complaints.php" class="active">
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

<!-- Main Content -->

<main class="main">

    <div class="topbar">
        <h2>My Complaints</h2>
        <p>Welcome, <?php echo e($resident_name); ?>. Submit complaints and track their progress.</p>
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
            <i class="fas fa-comment-dots"></i>
            <h3><?php echo $total_complaints; ?></h3>
            <p>Total Complaints</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-clock"></i>
            <h3><?php echo $pending; ?></h3>
            <p>Pending</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-spinner"></i>
            <h3><?php echo $in_progress; ?></h3>
            <p>In Progress</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-check-circle"></i>
            <h3><?php echo $resolved; ?></h3>
            <p>Resolved</p>
        </div>

    </div>

    <!-- Complaint Form -->

    <div class="card">

        <h3>
            <i class="fas fa-plus-circle"></i>
            Submit New Complaint
        </h3>

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
            value="<?php echo e($_SESSION['complaint_csrf']); ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Complaint Subject</label>
                    <input type="text"
                    name="subject"
                    maxlength="200"
                    placeholder="Enter complaint subject"
                    required>
                </div>

                <div class="form-group">
                    <label>Complaint Category</label>

                    <select name="category" required>
                        <option value="">Select Category</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="Security">Security</option>
                        <option value="Cleanliness">Cleanliness</option>
                        <option value="Water Supply">Water Supply</option>
                        <option value="Electricity">Electricity</option>
                        <option value="Parking">Parking</option>
                        <option value="Noise">Noise</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Priority</label>

                    <select name="priority" required>
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                        <option value="Urgent">Urgent</option>
                    </select>
                </div>

                <div class="form-group full">
                    <label>Complaint Description</label>

                    <textarea
                    name="description"
                    placeholder="Explain your complaint in detail..."
                    required></textarea>
                </div>

            </div>

            <button type="submit"
            name="submit_complaint"
            class="submit-btn">

                <i class="fas fa-paper-plane"></i>
                Submit Complaint

            </button>

        </form>

    </div>

    <!-- Complaint History -->

    <div class="card">

        <h3>
            <i class="fas fa-history"></i>
            Complaint History
        </h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Complaint ID</th>
                        <th>Subject</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Complaint Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($complaints) > 0): ?>

                    <?php foreach ($complaints as $complaint): ?>

                    <tr>

                        <td>CMP-<?php echo (int)$complaint['id']; ?></td>

                        <td><?php echo e($complaint['subject']); ?></td>

                        <td><?php echo e($complaint['category']); ?></td>

                        <td>
                            <span class="priority <?php echo e($complaint['priority']); ?>">
                                <?php echo e($complaint['priority']); ?>
                            </span>
                        </td>

                        <td>
                            <?php
                            echo e(date(
                                'd M Y',
                                strtotime($complaint['complaint_date'])
                            ));
                            ?>
                        </td>

                        <td>
                            <span class="status <?php echo e(str_replace(' ', '-', $complaint['status'])); ?>">
                                <?php echo e($complaint['status']); ?>
                            </span>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            <i class="fas fa-inbox fa-2x"></i>
                            <p style="margin-top:12px;">You haven't submitted any complaints yet.</p>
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
