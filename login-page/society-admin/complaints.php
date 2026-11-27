<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Session protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

$admin_name = $_SESSION['name'] ?? 'Society Admin';

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$message_type = '';

$categories = [
    'Maintenance',
    'Water Supply',
    'Electricity',
    'Cleaning',
    'Security',
    'Parking',
    'Noise',
    'Other'
];

$priorities = ['Low', 'Medium', 'High', 'Urgent'];
$statuses = ['Pending', 'In Progress', 'Resolved', 'Rejected'];

// ADD COMPLAINT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {

    $resident_id = (int)($_POST['resident_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';

    if (
        $resident_id <= 0 ||
        $subject === '' ||
        $description === '' ||
        !in_array($category, $categories, true) ||
        !in_array($priority, $priorities, true)
    ) {
        $message = "Please fill all fields correctly.";
        $message_type = "error";
    } else {

        // Check that resident exists
        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM residents WHERE id = ?"
        );
        mysqli_stmt_bind_param($check, "i", $resident_id);
        mysqli_stmt_execute($check);
        $resident_result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($resident_result) === 0) {
            $message = "Selected resident was not found.";
            $message_type = "error";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO complaints
                (resident_id, subject, category, description, priority)
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "issss",
                $resident_id,
                $subject,
                $category,
                $description,
                $priority
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: complaints.php?message=added");
                exit;
            } else {
                $message = "Unable to add complaint.";
                $message_type = "error";
            }
        }
    }
}

// UPDATE COMPLAINT STATUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {

    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($id <= 0 || !in_array($status, $statuses, true)) {
        $message = "Invalid complaint or status.";
        $message_type = "error";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE complaints SET status = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "si", $status, $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: complaints.php?message=updated");
            exit;
        } else {
            $message = "Unable to update complaint status.";
            $message_type = "error";
        }
    }
}

// DELETE COMPLAINT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {

    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM complaints WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: complaints.php?message=deleted");
            exit;
        } else {
            $message = "Unable to delete complaint.";
            $message_type = "error";
        }
    }
}

// SUCCESS MESSAGES
if (isset($_GET['message'])) {
    $success_messages = [
        'added' => 'Complaint added successfully!',
        'updated' => 'Complaint status updated successfully!',
        'deleted' => 'Complaint deleted successfully!'
    ];

    if (isset($success_messages[$_GET['message']])) {
        $message = $success_messages[$_GET['message']];
        $message_type = "success";
    }
}

// SUMMARY COUNTS
$count_query = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Resolved') AS resolved
     FROM complaints"
);

$counts = mysqli_fetch_assoc($count_query);

$total_complaints = (int)($counts['total'] ?? 0);
$pending_complaints = (int)($counts['pending'] ?? 0);
$progress_complaints = (int)($counts['in_progress'] ?? 0);
$resolved_complaints = (int)($counts['resolved'] ?? 0);

// RESIDENT LIST FOR FORM
$residents = mysqli_query(
    $conn,
    "SELECT id, name, flat_number FROM residents ORDER BY name ASC"
);

// FETCH COMPLAINTS
$complaints = mysqli_query(
    $conn,
    "SELECT
        c.*,
        r.name AS resident_name,
        r.flat_number
     FROM complaints c
     INNER JOIN residents r ON c.resident_id = r.id
     ORDER BY c.complaint_date DESC, c.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Complaints | Society Admin</title>

    <link rel="stylesheet" href="css/society-admin.css">
</head>

<body>

<div class="admin-container">

    <!-- SIDEBAR -->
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
            <a href="complaints.php" class="menu-link active"><span>📝</span> Complaints</a>
            <a href="expenses.php" class="menu-link"><span>📉</span> Expenses</a>
            <a href="reports.php" class="menu-link"><span>📑</span> Reports</a>
            <a href="permissions.php" class="menu-link"><span>🔐</span> Permissions</a>

            <p class="menu-heading">ACCOUNT</p>

            <a href="logout.php" class="menu-link logout">
                <span>🚪</span> Logout
            </a>

        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="complaints-heading">
            <div>
                <h1>Complaints Management</h1>
                <p>View and manage complaints submitted by society residents.</p>
            </div>
        </div>

        <!-- MESSAGE -->
        <?php if ($message !== ''): ?>
            <div class="complaints-message <?= clean($message_type) ?>">
                <?= clean($message) ?>
            </div>
        <?php endif; ?>

        <!-- STATISTICS -->
        <div class="complaints-stats">

            <div class="complaints-stat">
                <h3>Total Complaints</h3>
                <p><?= $total_complaints ?></p>
            </div>

            <div class="complaints-stat">
                <h3>Pending</h3>
                <p><?= $pending_complaints ?></p>
            </div>

            <div class="complaints-stat">
                <h3>In Progress</h3>
                <p><?= $progress_complaints ?></p>
            </div>

            <div class="complaints-stat">
                <h3>Resolved</h3>
                <p><?= $resolved_complaints ?></p>
            </div>

        </div>

        <!-- ADD COMPLAINT FORM -->
        <section class="complaints-card">

            <h2>Add New Complaint</h2>

            <form method="POST" action="complaints.php">

                <input type="hidden" name="action" value="add">

                <div class="complaints-form-grid">

                    <div class="complaints-form-group">
                        <label>Select Resident</label>

                        <select name="resident_id" required>
                            <option value="">Choose Resident</option>

                            <?php if ($residents): ?>
                                <?php while ($resident = mysqli_fetch_assoc($residents)): ?>

                                    <option value="<?= (int)$resident['id'] ?>">
                                        <?= clean($resident['name']) ?>
                                        - Flat <?= clean($resident['flat_number']) ?>
                                    </option>

                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>
                    </div>

                    <div class="complaints-form-group">
                        <label>Complaint Subject</label>

                        <input
                            type="text"
                            name="subject"
                            placeholder="Enter complaint subject"
                            maxlength="200"
                            required
                        >
                    </div>

                    <div class="complaints-form-group">
                        <label>Category</label>

                        <select name="category" required>
                            <option value="">Select Category</option>

                            <?php foreach ($categories as $category): ?>
                                <option value="<?= clean($category) ?>">
                                    <?= clean($category) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="complaints-form-group">
                        <label>Priority</label>

                        <select name="priority" required>
                            <?php foreach ($priorities as $priority): ?>
                                <option
                                    value="<?= clean($priority) ?>"
                                    <?= $priority === 'Medium' ? 'selected' : '' ?>
                                >
                                    <?= clean($priority) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="complaints-form-group full-width">
                        <label>Complaint Description</label>

                        <textarea
                            name="description"
                            rows="5"
                            placeholder="Describe the complaint..."
                            required
                        ></textarea>
                    </div>

                </div>

                <button type="submit" class="complaints-add-btn">
                    Add Complaint
                </button>

            </form>

        </section>

        <!-- COMPLAINTS TABLE -->
        <section class="complaints-card">

            <h2>All Complaints</h2>

            <div class="complaints-table-wrapper">

                <table class="complaints-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Resident</th>
                            <th>Flat</th>
                            <th>Subject</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Update Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($complaints && mysqli_num_rows($complaints) > 0): ?>

                        <?php while ($complaint = mysqli_fetch_assoc($complaints)): ?>

                            <tr>

                                <td><?= (int)$complaint['id'] ?></td>

                                <td>
                                    <strong><?= clean($complaint['resident_name']) ?></strong>
                                </td>

                                <td><?= clean($complaint['flat_number']) ?></td>

                                <td>
                                    <div class="complaint-subject">
                                        <?= clean($complaint['subject']) ?>
                                        <small><?= clean($complaint['description']) ?></small>
                                    </div>
                                </td>

                                <td><?= clean($complaint['category']) ?></td>

                                <td>
                                    <span class="complaint-priority <?= strtolower(clean($complaint['priority'])) ?>">
                                        <?= clean($complaint['priority']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= date('d M Y', strtotime($complaint['complaint_date'])) ?>
                                </td>

                                <td>
                                    <span class="complaint-status <?= strtolower(str_replace(' ', '-', clean($complaint['status']))) ?>">
                                        <?= clean($complaint['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <form method="POST" action="complaints.php" class="complaint-status-form">

                                        <input type="hidden" name="action" value="update_status">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$complaint['id'] ?>"
                                        >

                                        <select name="status">
                                            <?php foreach ($statuses as $status): ?>
                                                <option
                                                    value="<?= clean($status) ?>"
                                                    <?= $complaint['status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= clean($status) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit" class="complaint-update-btn">
                                            Update
                                        </button>

                                    </form>
                                </td>

                                <td>
                                    <form
                                        method="POST"
                                        action="complaints.php"
                                        onsubmit="return confirm('Are you sure you want to delete this complaint?');"
                                    >
                                        <input type="hidden" name="action" value="delete">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$complaint['id'] ?>"
                                        >

                                        <button type="submit" class="complaint-delete-btn">
                                            Delete
                                        </button>
                                    </form>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="complaints-empty">
                                No complaints found. Add your first complaint above.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>