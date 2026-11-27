
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// SESSION PROTECTION
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

$admin_name = $_SESSION['name'] ?? 'Society Admin';

$message = "";
$message_type = "";

// ADD MAINTENANCE RECORD
if (isset($_POST['add_maintenance'])) {

    $resident_id = (int)($_POST['resident_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $billing_month = trim($_POST['billing_month'] ?? '');
    $due_date = $_POST['due_date'] ?? '';
    $status = $_POST['status'] ?? 'Pending';
    $description = trim($_POST['description'] ?? '');

    $allowed_statuses = ['Pending', 'Paid', 'Overdue'];

    if (
        $resident_id <= 0 ||
        $amount <= 0 ||
        $billing_month === '' ||
        $due_date === '' ||
        !in_array($status, $allowed_statuses, true)
    ) {
        $message = "Please enter valid details in all required fields.";
        $message_type = "error";
    } else {

        // Confirm that the selected resident exists
        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM residents WHERE id = ?"
        );

        mysqli_stmt_bind_param($check, "i", $resident_id);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) === 0) {

            $message = "Selected resident does not exist.";
            $message_type = "error";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO maintenance
                (resident_id, amount, billing_month, due_date, status, description)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "idssss",
                $resident_id,
                $amount,
                $billing_month,
                $due_date,
                $status,
                $description
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Maintenance record added successfully!";
                $message_type = "success";
            } else {
                $message = "Error: " . mysqli_stmt_error($stmt);
                $message_type = "error";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($check);
    }
}

// FETCH RESIDENTS
$residents = mysqli_query(
    $conn,
    "SELECT id, name, flat_number
     FROM residents
     ORDER BY name ASC"
);

// FETCH MAINTENANCE RECORDS
$records = mysqli_query(
    $conn,
    "SELECT
        m.id,
        m.amount,
        m.billing_month,
        m.due_date,
        m.status,
        m.description,
        r.name AS resident_name,
        r.flat_number
     FROM maintenance m
     INNER JOIN residents r ON m.resident_id = r.id
     ORDER BY m.id DESC"
);

// CALCULATE TOTALS
$summary = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_records,
        COALESCE(SUM(amount), 0) AS total_amount,
        COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0) AS paid_amount,
        COALESCE(SUM(CASE WHEN status != 'Paid' THEN amount ELSE 0 END), 0) AS pending_amount
     FROM maintenance"
);

$totals = mysqli_fetch_assoc($summary);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Maintenance | Society Admin</title>

    <link rel="stylesheet" href="css/society-admin.css">
</head>

<body>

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

        <a href="dashboard.php" class="menu-link">
            <span>📊</span> Dashboard
        </a>

        <a href="society-profile.php" class="menu-link">
            <span>🏢</span> Society Profile
        </a>

        <a href="buildings.php" class="menu-link">
            <span>🏬</span> Buildings & Blocks
        </a>

        <a href="flats.php" class="menu-link">
            <span>🏠</span> Manage Flats
        </a>

        <a href="residents.php" class="menu-link">
            <span>👥</span> Residents
        </a>

        <a href="family-members.php" class="menu-link">
            <span>👨‍👩‍👧</span> Family Members
        </a>

        <a href="security-guards.php" class="menu-link">
            <span>🛡️</span> Security Guards
        </a>

        <a href="maintenance.php" class="menu-link active">
            <span>💰</span> Maintenance
        </a>

        <a href="payments.php" class="menu-link">
            <span>💳</span> Payments
        </a>

        <a href="events.php" class="menu-link">
            <span>🎉</span> Events
        </a>

        <a href="notices.php" class="menu-link">
            <span>📢</span> Notices
        </a>

        <a href="directory.php" class="menu-link">
            <span>📞</span> Directory
        </a>

        <a href="complaints.php" class="menu-link">
            <span>📝</span> Complaints
        </a>

        <a href="expenses.php" class="menu-link">
            <span>📉</span> Expenses
        </a>

        <a href="reports.php" class="menu-link">
            <span>📑</span> Reports
        </a>

        <a href="permissions.php" class="menu-link">
            <span>🔐</span> Permissions
        </a>

        <p class="menu-heading">ACCOUNT</p>

        <a href="logout.php" class="menu-link logout">
            <span>🚪</span> Logout
        </a>

    </nav>
</aside>


<!-- MAIN CONTENT -->
<main class="main-content">

    <div class="maintenance-heading">
        <h2>Maintenance Management</h2>
        <p>Manage monthly maintenance charges and payment records.</p>
    </div>

    <!-- MESSAGES -->
    <?php if ($message !== ''): ?>
        <div class="maintenance-message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>


    <!-- SUMMARY CARDS -->
    <div class="maintenance-stats">

        <div class="maintenance-stat">
            <h4>Total Records</h4>
            <h2><?= (int)$totals['total_records'] ?></h2>
        </div>

        <div class="maintenance-stat">
            <h4>Total Maintenance</h4>
            <h2>₹<?= number_format((float)$totals['total_amount'], 2) ?></h2>
        </div>

        <div class="maintenance-stat">
            <h4>Paid Amount</h4>
            <h2>₹<?= number_format((float)$totals['paid_amount'], 2) ?></h2>
        </div>

        <div class="maintenance-stat">
            <h4>Unpaid Amount</h4>
            <h2>₹<?= number_format((float)$totals['pending_amount'], 2) ?></h2>
        </div>

    </div>


    <!-- ADD MAINTENANCE FORM -->
    <div class="maintenance-card">

        <h3>➕ Add Maintenance Charge</h3>

        <form method="POST">

            <div class="maintenance-form-grid">

                <div class="maintenance-form-group">
                    <label>Select Resident *</label>

                    <select name="resident_id" required>
                        <option value="">-- Select Resident --</option>

                        <?php if ($residents): ?>
                            <?php while ($resident = mysqli_fetch_assoc($residents)): ?>

                                <option value="<?= (int)$resident['id'] ?>">
                                    <?= htmlspecialchars($resident['name']) ?>
                                    - Flat <?= htmlspecialchars($resident['flat_number']) ?>
                                </option>

                            <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>


                <div class="maintenance-form-group">
                    <label>Maintenance Amount (₹) *</label>

                    <input
                        type="number"
                        name="amount"
                        min="0.01"
                        step="0.01"
                        placeholder="Enter amount"
                        required
                    >
                </div>


                <div class="maintenance-form-group">
                    <label>Billing Month *</label>

                    <input
                        type="month"
                        name="billing_month"
                        required
                    >
                </div>


                <div class="maintenance-form-group">
                    <label>Due Date *</label>

                    <input
                        type="date"
                        name="due_date"
                        required
                    >
                </div>


                <div class="maintenance-form-group">
                    <label>Payment Status *</label>

                    <select name="status" required>
                        <option value="Pending">Pending</option>
                        <option value="Paid">Paid</option>
                        <option value="Overdue">Overdue</option>
                    </select>
                </div>


                <div class="maintenance-form-group">
                    <label>Description</label>

                    <input
                        type="text"
                        name="description"
                        placeholder="Enter description"
                    >
                </div>

            </div>

            <button type="submit" name="add_maintenance" class="maintenance-add-btn">
                Add Maintenance
            </button>

        </form>

    </div>


    <!-- MAINTENANCE RECORDS TABLE -->
    <div class="maintenance-card">

        <h3>📋 Maintenance Records</h3>

        <div class="maintenance-table-wrapper">

            <table class="maintenance-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Resident</th>
                        <th>Flat Number</th>
                        <th>Amount</th>
                        <th>Billing Month</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Description</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($records && mysqli_num_rows($records) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($records)): ?>

                            <tr>
                                <td><?= (int)$row['id'] ?></td>

                                <td><?= htmlspecialchars($row['resident_name']) ?></td>

                                <td><?= htmlspecialchars($row['flat_number']) ?></td>

                                <td>₹<?= number_format((float)$row['amount'], 2) ?></td>

                                <td><?= htmlspecialchars($row['billing_month']) ?></td>

                                <td><?= htmlspecialchars($row['due_date']) ?></td>

                                <td>
                                    <span class="maintenance-status <?= strtolower($row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars($row['description'] ?? '') ?></td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="maintenance-empty">
                                No maintenance records found.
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
