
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

// RECORD PAYMENT
if (isset($_POST['record_payment'])) {

    $maintenance_id = (int)($_POST['maintenance_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';
    $transaction_id = trim($_POST['transaction_id'] ?? '');
    $payment_date = $_POST['payment_date'] ?? '';
    $status = $_POST['status'] ?? 'Completed';
    $notes = trim($_POST['notes'] ?? '');

    $allowed_methods = [
        'Cash', 'UPI', 'Bank Transfer', 'Cheque', 'Card'
    ];

    $allowed_statuses = [
        'Completed', 'Pending', 'Failed'
    ];

    if (
        $maintenance_id <= 0 ||
        $amount <= 0 ||
        !in_array($payment_method, $allowed_methods, true) ||
        !in_array($status, $allowed_statuses, true) ||
        $payment_date === ''
    ) {
        $message = "Please enter valid payment details.";
        $message_type = "error";

    } else {

        // FETCH SELECTED MAINTENANCE BILL
        $check = mysqli_prepare(
            $conn,
            "SELECT resident_id, amount
             FROM maintenance
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($check, "i", $maintenance_id);
        mysqli_stmt_execute($check);
        $bill_result = mysqli_stmt_get_result($check);
        $bill = mysqli_fetch_assoc($bill_result);

        if (!$bill) {

            $message = "Selected maintenance bill was not found.";
            $message_type = "error";

        } else {

            $resident_id = (int)$bill['resident_id'];
            $bill_amount = (float)$bill['amount'];

            // Calculate already completed payments
            $paid_stmt = mysqli_prepare(
                $conn,
                "SELECT COALESCE(SUM(amount), 0) AS paid_total
                 FROM payments
                 WHERE maintenance_id = ?
                 AND status = 'Completed'"
            );

            mysqli_stmt_bind_param(
                $paid_stmt,
                "i",
                $maintenance_id
            );

            mysqli_stmt_execute($paid_stmt);

            $paid_result = mysqli_stmt_get_result($paid_stmt);
            $paid_data = mysqli_fetch_assoc($paid_result);

            $already_paid = (float)$paid_data['paid_total'];

            if (
                $status === 'Completed' &&
                ($already_paid + $amount) > $bill_amount
            ) {

                $message = "Payment exceeds the remaining bill amount.";
                $message_type = "error";

            } else {

                // INSERT PAYMENT
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO payments
                    (
                        maintenance_id,
                        resident_id,
                        amount,
                        payment_method,
                        transaction_id,
                        payment_date,
                        status,
                        notes
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "iidsssss",
                    $maintenance_id,
                    $resident_id,
                    $amount,
                    $payment_method,
                    $transaction_id,
                    $payment_date,
                    $status,
                    $notes
                );

                if (mysqli_stmt_execute($stmt)) {

                    // UPDATE MAINTENANCE BILL IF FULLY PAID
                    if ($status === 'Completed') {

                        $new_paid_total = $already_paid + $amount;

                        if ($new_paid_total >= $bill_amount) {

                            $update = mysqli_prepare(
                                $conn,
                                "UPDATE maintenance
                                 SET status = 'Paid'
                                 WHERE id = ?"
                            );

                            mysqli_stmt_bind_param(
                                $update,
                                "i",
                                $maintenance_id
                            );

                            mysqli_stmt_execute($update);
                            mysqli_stmt_close($update);
                        }
                    }

                    $message = "Payment recorded successfully!";
                    $message_type = "success";

                } else {

                    $message = "Payment error: " .
                               mysqli_stmt_error($stmt);

                    $message_type = "error";
                }

                mysqli_stmt_close($stmt);
            }

            mysqli_stmt_close($paid_stmt);
        }

        mysqli_stmt_close($check);
    }
}


// FETCH MAINTENANCE BILLS FOR DROPDOWN
$bills = mysqli_query(
    $conn,
    "SELECT
        m.id,
        m.amount,
        m.billing_month,
        m.due_date,
        r.name,
        r.flat_number,
        COALESCE(
            (
                SELECT SUM(p.amount)
                FROM payments p
                WHERE p.maintenance_id = m.id
                AND p.status = 'Completed'
            ), 0
        ) AS paid_amount
     FROM maintenance m
     JOIN residents r ON m.resident_id = r.id
     WHERE m.status != 'Paid'
     ORDER BY m.id DESC"
);


// FETCH PAYMENT HISTORY
$payments = mysqli_query(
    $conn,
    "SELECT
        p.id,
        p.amount,
        p.payment_method,
        p.transaction_id,
        p.payment_date,
        p.status,
        p.notes,
        r.name AS resident_name,
        r.flat_number,
        m.billing_month
     FROM payments p
     JOIN residents r ON p.resident_id = r.id
     JOIN maintenance m ON p.maintenance_id = m.id
     ORDER BY p.id DESC"
);


// PAYMENT SUMMARY
$summary = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_records,
        COALESCE(
            SUM(CASE WHEN status = 'Completed'
                THEN amount ELSE 0 END), 0
        ) AS completed_amount,
        COALESCE(
            SUM(CASE WHEN status = 'Pending'
                THEN amount ELSE 0 END), 0
        ) AS pending_amount,
        COALESCE(
            SUM(CASE WHEN status = 'Failed'
                THEN amount ELSE 0 END), 0
        ) AS failed_amount
     FROM payments"
);

$totals = mysqli_fetch_assoc($summary);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Payments | Society Admin</title>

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

        <a href="maintenance.php" class="menu-link">
            <span>💰</span> Maintenance
        </a>

        <a href="payments.php" class="menu-link active">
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

    <div class="payment-heading">
        <h2>Payments Management</h2>
        <p>Manage resident payments and transaction records.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="payment-message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>


    <!-- SUMMARY CARDS -->
    <div class="payment-stats">

        <div class="payment-stat">
            <h4>Total Transactions</h4>
            <h2><?= (int)$totals['total_records'] ?></h2>
        </div>

        <div class="payment-stat">
            <h4>Completed Payments</h4>
            <h2>₹<?= number_format((float)$totals['completed_amount'], 2) ?></h2>
        </div>

        <div class="payment-stat">
            <h4>Pending Payments</h4>
            <h2>₹<?= number_format((float)$totals['pending_amount'], 2) ?></h2>
        </div>

        <div class="payment-stat">
            <h4>Failed Payments</h4>
            <h2>₹<?= number_format((float)$totals['failed_amount'], 2) ?></h2>
        </div>

    </div>


    <!-- RECORD PAYMENT FORM -->
    <div class="payment-card">

        <h3>➕ Record New Payment</h3>

        <form method="POST">

            <div class="payment-form-grid">

                <div class="payment-form-group">
                    <label>Select Maintenance Bill *</label>

                    <select name="maintenance_id" id="maintenance_id" required>

                        <option value="">-- Select Bill --</option>

                        <?php if ($bills): ?>

                            <?php while ($bill = mysqli_fetch_assoc($bills)): ?>

                                <?php
                                $remaining = (float)$bill['amount']
                                           - (float)$bill['paid_amount'];
                                ?>

                                <option
                                    value="<?= (int)$bill['id'] ?>"
                                    data-remaining="<?= htmlspecialchars(number_format($remaining, 2, '.', '')) ?>"
                                >
                                    <?= htmlspecialchars($bill['name']) ?>
                                    - Flat <?= htmlspecialchars($bill['flat_number']) ?>
                                    - <?= htmlspecialchars($bill['billing_month']) ?>
                                    - Remaining ₹<?= number_format($remaining, 2) ?>
                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                    <small id="remaining_amount"></small>
                </div>


                <div class="payment-form-group">
                    <label>Payment Amount (₹) *</label>

                    <input
                        type="number"
                        name="amount"
                        id="payment_amount"
                        min="0.01"
                        step="0.01"
                        placeholder="Enter payment amount"
                        required
                    >
                </div>


                <div class="payment-form-group">
                    <label>Payment Method *</label>

                    <select name="payment_method" required>
                        <option value="">-- Select Method --</option>
                        <option value="Cash">Cash</option>
                        <option value="UPI">UPI</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Card">Card</option>
                    </select>
                </div>


                <div class="payment-form-group">
                    <label>Transaction / Reference ID</label>

                    <input
                        type="text"
                        name="transaction_id"
                        placeholder="Enter transaction ID"
                    >
                </div>


                <div class="payment-form-group">
                    <label>Payment Date *</label>

                    <input
                        type="date"
                        name="payment_date"
                        value="<?= date('Y-m-d') ?>"
                        required
                    >
                </div>


                <div class="payment-form-group">
                    <label>Payment Status *</label>

                    <select name="status" required>
                        <option value="Completed">Completed</option>
                        <option value="Pending">Pending</option>
                        <option value="Failed">Failed</option>
                    </select>
                </div>


                <div class="payment-form-group full-width">
                    <label>Notes</label>

                    <textarea
                        name="notes"
                        rows="3"
                        placeholder="Enter payment details or notes"
                    ></textarea>
                </div>

            </div>

            <button
                type="submit"
                name="record_payment"
                class="payment-add-btn"
            >
                Record Payment
            </button>

        </form>

    </div>


    <!-- PAYMENT HISTORY -->
    <div class="payment-card">

        <h3>📋 Payment History</h3>

        <div class="payment-table-wrapper">

            <table class="payment-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Resident</th>
                        <th>Flat</th>
                        <th>Billing Month</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Transaction ID</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($payments && mysqli_num_rows($payments) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($payments)): ?>

                            <tr>
                                <td><?= (int)$row['id'] ?></td>

                                <td><?= htmlspecialchars($row['resident_name']) ?></td>

                                <td><?= htmlspecialchars($row['flat_number']) ?></td>

                                <td><?= htmlspecialchars($row['billing_month']) ?></td>

                                <td>₹<?= number_format((float)$row['amount'], 2) ?></td>

                                <td><?= htmlspecialchars($row['payment_method']) ?></td>

                                <td><?= htmlspecialchars($row['transaction_id'] ?? '') ?></td>

                                <td><?= htmlspecialchars($row['payment_date']) ?></td>

                                <td>
                                    <span class="payment-status <?= strtolower($row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="payment-empty">
                                No payment records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

<script>
const billSelect = document.getElementById('maintenance_id');
const amountInput = document.getElementById('payment_amount');
const remainingText = document.getElementById('remaining_amount');

billSelect.addEventListener('change', function () {

    const selectedOption = this.options[this.selectedIndex];

    if (selectedOption && selectedOption.dataset.remaining) {

        const remaining = selectedOption.dataset.remaining;

        amountInput.max = remaining;
        remainingText.textContent =
            "Remaining bill amount: ₹" + remaining;

    } else {

        amountInput.removeAttribute('max');
        remainingText.textContent = "";

    }
});
</script>

</body>
</html>
