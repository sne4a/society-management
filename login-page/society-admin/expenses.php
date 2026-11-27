<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Society Admin Session Protection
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
    'Electricity',
    'Water',
    'Maintenance & Repairs',
    'Cleaning',
    'Security',
    'Gardening',
    'Office Supplies',
    'Events',
    'Other'
];

$payment_methods = [
    'Cash',
    'UPI',
    'Bank Transfer',
    'Cheque',
    'Card'
];

// ADD OR UPDATE EXPENSE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {

    $id = (int)($_POST['id'] ?? 0);
    $expense_title = trim($_POST['expense_title'] ?? '');
    $category = $_POST['category'] ?? '';
    $amount_input = trim($_POST['amount'] ?? '');
    $expense_date = $_POST['expense_date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'Cash';
    $paid_to = trim($_POST['paid_to'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $valid_date = false;
    if ($expense_date !== '') {
        $date_object = DateTime::createFromFormat('Y-m-d', $expense_date);
        $valid_date = $date_object && $date_object->format('Y-m-d') === $expense_date;
    }

    if (
        $expense_title === '' ||
        !in_array($category, $categories, true) ||
        !is_numeric($amount_input) ||
        (float)$amount_input <= 0 ||
        !$valid_date ||
        !in_array($payment_method, $payment_methods, true)
    ) {
        $message = "Please enter valid expense details. Amount must be greater than zero.";
        $message_type = "error";
    } else {

        $amount = (float)$amount_input;

        if ($id > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE expenses
                 SET expense_title = ?, category = ?, amount = ?,
                     expense_date = ?, payment_method = ?, paid_to = ?,
                     description = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssdssssi",
                $expense_title,
                $category,
                $amount,
                $expense_date,
                $payment_method,
                $paid_to,
                $description,
                $id
            );

            $success_message = 'updated';
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO expenses
                 (expense_title, category, amount, expense_date,
                  payment_method, paid_to, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssdssss",
                $expense_title,
                $category,
                $amount,
                $expense_date,
                $payment_method,
                $paid_to,
                $description
            );

            $success_message = 'added';
        }

        if (mysqli_stmt_execute($stmt)) {
            header("Location: expenses.php?message=" . $success_message);
            exit;
        } else {
            $message = "Unable to save expense. Please try again.";
            $message_type = "error";
        }
    }
}

// DELETE EXPENSE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {

    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM expenses WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: expenses.php?message=deleted");
            exit;
        } else {
            $message = "Unable to delete expense.";
            $message_type = "error";
        }
    }
}

// SUCCESS MESSAGES
if (isset($_GET['message'])) {
    $success_messages = [
        'added' => 'Expense added successfully!',
        'updated' => 'Expense updated successfully!',
        'deleted' => 'Expense deleted successfully!'
    ];

    if (isset($success_messages[$_GET['message']])) {
        $message = $success_messages[$_GET['message']];
        $message_type = "success";
    }
}

// FETCH EXPENSE FOR EDITING
$edit_expense = null;

if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];

    if ($edit_id > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM expenses WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $edit_expense = mysqli_fetch_assoc($result);
    }
}

// SUMMARY COUNTS
$total_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total, COALESCE(SUM(amount), 0) AS total_amount
     FROM expenses"
);
$total_data = mysqli_fetch_assoc($total_result);

$total_expenses = (int)$total_data['total'];
$total_amount = (float)$total_data['total_amount'];

$month_result = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) AS month_amount
     FROM expenses
     WHERE YEAR(expense_date) = YEAR(CURDATE())
       AND MONTH(expense_date) = MONTH(CURDATE())"
);
$month_amount = (float)mysqli_fetch_assoc($month_result)['month_amount'];

$category_result = mysqli_query(
    $conn,
    "SELECT category, SUM(amount) AS category_total
     FROM expenses
     GROUP BY category
     ORDER BY category_total DESC"
);

// SEARCH AND FILTER
$search = trim($_GET['search'] ?? '');
$filter_category = $_GET['category'] ?? '';

$sql = "SELECT * FROM expenses WHERE 1=1";
$types = "";
$params = [];

if ($search !== '') {
    $sql .= " AND (expense_title LIKE ? OR paid_to LIKE ? OR description LIKE ?)";
    $search_value = "%" . $search . "%";

    $types .= "sss";
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
}

if ($filter_category !== '' && in_array($filter_category, $categories, true)) {
    $sql .= " AND category = ?";
    $types .= "s";
    $params[] = $filter_category;
}

$sql .= " ORDER BY expense_date DESC, id DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$expenses = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Expenses | Society Admin</title>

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
            <a href="complaints.php" class="menu-link"><span>📝</span> Complaints</a>
            <a href="expenses.php" class="menu-link active"><span>📉</span> Expenses</a>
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

        <div class="expenses-heading">
            <div>
                <h1>Expenses Management</h1>
                <p>Record and monitor society expenses.</p>
            </div>
        </div>

        <!-- MESSAGE -->
        <?php if ($message !== ''): ?>
            <div class="expenses-message <?= clean($message_type) ?>">
                <?= clean($message) ?>
            </div>
        <?php endif; ?>

        <!-- SUMMARY CARDS -->
        <div class="expenses-stats">

            <div class="expenses-stat">
                <h3>Total Expense Records</h3>
                <p><?= $total_expenses ?></p>
            </div>

            <div class="expenses-stat">
                <h3>Total Expenses</h3>
                <p>₹<?= number_format($total_amount, 2) ?></p>
            </div>

            <div class="expenses-stat">
                <h3>This Month</h3>
                <p>₹<?= number_format($month_amount, 2) ?></p>
            </div>

        </div>

        <!-- CATEGORY SUMMARY -->
        <section class="expenses-card">

            <h2>Category-wise Expenses</h2>

            <div class="expense-category-list">

                <?php if ($category_result && mysqli_num_rows($category_result) > 0): ?>

                    <?php while ($category_data = mysqli_fetch_assoc($category_result)): ?>

                        <div class="expense-category-item">
                            <span><?= clean($category_data['category']) ?></span>
                            <strong>
                                ₹<?= number_format((float)$category_data['category_total'], 2) ?>
                            </strong>
                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="expenses-empty">No expense records available yet.</p>

                <?php endif; ?>

            </div>

        </section>

        <!-- ADD / EDIT EXPENSE -->
        <section class="expenses-card">

            <h2>
                <?= $edit_expense ? 'Edit Expense' : 'Add New Expense' ?>
            </h2>

            <form method="POST" action="expenses.php">

                <input type="hidden" name="action" value="save">

                <?php if ($edit_expense): ?>
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$edit_expense['id'] ?>"
                    >
                <?php endif; ?>

                <div class="expenses-form-grid">

                    <div class="expenses-form-group">
                        <label>Expense Title</label>

                        <input
                            type="text"
                            name="expense_title"
                            placeholder="e.g. Electricity Bill"
                            maxlength="200"
                            value="<?= $edit_expense ? clean($edit_expense['expense_title']) : '' ?>"
                            required
                        >
                    </div>

                    <div class="expenses-form-group">
                        <label>Category</label>

                        <select name="category" required>
                            <option value="">Select Category</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= clean($category) ?>"
                                    <?= ($edit_expense && $edit_expense['category'] === $category) ? 'selected' : '' ?>
                                >
                                    <?= clean($category) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="expenses-form-group">
                        <label>Amount (₹)</label>

                        <input
                            type="number"
                            name="amount"
                            placeholder="Enter amount"
                            min="0.01"
                            step="0.01"
                            value="<?= $edit_expense ? clean($edit_expense['amount']) : '' ?>"
                            required
                        >
                    </div>

                    <div class="expenses-form-group">
                        <label>Expense Date</label>

                        <input
                            type="date"
                            name="expense_date"
                            value="<?= $edit_expense ? clean($edit_expense['expense_date']) : date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div class="expenses-form-group">
                        <label>Payment Method</label>

                        <select name="payment_method" required>
                            <?php foreach ($payment_methods as $method): ?>
                                <option
                                    value="<?= clean($method) ?>"
                                    <?= (
                                        $edit_expense &&
                                        $edit_expense['payment_method'] === $method
                                    ) || (!$edit_expense && $method === 'Cash') ? 'selected' : '' ?>
                                >
                                    <?= clean($method) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="expenses-form-group">
                        <label>Paid To (Person / Company)</label>

                        <input
                            type="text"
                            name="paid_to"
                            placeholder="Enter receiver name"
                            maxlength="150"
                            value="<?= $edit_expense ? clean($edit_expense['paid_to']) : '' ?>"
                        >
                    </div>

                    <div class="expenses-form-group full-width">
                        <label>Description</label>

                        <textarea
                            name="description"
                            rows="4"
                            placeholder="Enter expense details..."
                        ><?= $edit_expense ? clean($edit_expense['description']) : '' ?></textarea>
                    </div>

                </div>

                <div class="expenses-form-actions">

                    <button type="submit" class="expenses-add-btn">
                        <?= $edit_expense ? 'Update Expense' : 'Save Expense' ?>
                    </button>

                    <?php if ($edit_expense): ?>
                        <a href="expenses.php" class="expenses-cancel-btn">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- EXPENSE HISTORY -->
        <section class="expenses-card">

            <div class="expenses-table-heading">
                <h2>Expense Records</h2>

                <form method="GET" action="expenses.php" class="expenses-search">

                    <input
                        type="text"
                        name="search"
                        placeholder="Search expense or receiver..."
                        value="<?= clean($search) ?>"
                    >

                    <select name="category">
                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= clean($category) ?>"
                                <?= $filter_category === $category ? 'selected' : '' ?>
                            >
                                <?= clean($category) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <button type="submit">Filter</button>

                    <?php if ($search !== '' || $filter_category !== ''): ?>
                        <a href="expenses.php">Clear</a>
                    <?php endif; ?>

                </form>
            </div>

            <div class="expenses-table-wrapper">

                <table class="expenses-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Expense Title</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Payment Method</th>
                            <th>Paid To</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($expenses && mysqli_num_rows($expenses) > 0): ?>

                        <?php while ($expense = mysqli_fetch_assoc($expenses)): ?>

                            <tr>

                                <td><?= (int)$expense['id'] ?></td>

                                <td>
                                    <strong><?= clean($expense['expense_title']) ?></strong>
                                </td>

                                <td><?= clean($expense['category']) ?></td>

                                <td class="expense-amount">
                                    ₹<?= number_format((float)$expense['amount'], 2) ?>
                                </td>

                                <td>
                                    <?= date('d M Y', strtotime($expense['expense_date'])) ?>
                                </td>

                                <td><?= clean($expense['payment_method']) ?></td>

                                <td><?= clean($expense['paid_to'] ?: '—') ?></td>

                                <td class="expense-description">
                                    <?= clean($expense['description'] ?: '—') ?>
                                </td>

                                <td>
                                    <div class="expense-actions">

                                        <a
                                            href="expenses.php?edit=<?= (int)$expense['id'] ?>"
                                            class="expense-edit-btn"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="expenses.php"
                                            onsubmit="return confirm('Are you sure you want to delete this expense?');"
                                        >
                                            <input type="hidden" name="action" value="delete">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$expense['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="expense-delete-btn"
                                            >
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="expenses-empty">
                                No expense records found.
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