
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// ======================================
// SESSION PROTECTION
// ======================================

if (
    empty($_SESSION['user_id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

// Session timeout
if (
    !isset($_SESSION['last_activity']) ||
    time() - $_SESSION['last_activity'] > 1800
) {
    $_SESSION = [];
    session_destroy();

    header("Location: ../index.php");
    exit;
}

$_SESSION['last_activity'] = time();

$user_id = (int) $_SESSION['user_id'];
$admin_name = $_SESSION['name'] ?? 'Society Admin';

// No-cache headers
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// ======================================
// HELPER FUNCTION
// ======================================

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = "";
$message_type = "";

// ======================================
// GET SOCIETY ID OF LOGGED-IN ADMIN
// ======================================

$society_id = 0;

$adminStmt = mysqli_prepare(
    $conn,
    "SELECT society_id
     FROM users
     WHERE user_id = ?
     AND role = 'society_admin'
     LIMIT 1"
);

if ($adminStmt) {

    mysqli_stmt_bind_param($adminStmt, "i", $user_id);
    mysqli_stmt_execute($adminStmt);

    $adminResult = mysqli_stmt_get_result($adminStmt);
    $adminData = mysqli_fetch_assoc($adminResult);

    if ($adminData) {
        $society_id = (int) $adminData['society_id'];
    }

    mysqli_stmt_close($adminStmt);
}

if ($society_id <= 0) {
    die("Your account is not linked to a society. Please contact Super Admin.");
}

// ======================================
// CSRF TOKEN
// ======================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ======================================
// ADD SECURITY GUARD
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_guard'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid form request. Please refresh the page.";
        $message_type = "error";

    } else {

        $guard_name = trim($_POST['guard_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $address = trim($_POST['address'] ?? '');
        $gate_number = trim($_POST['gate_number'] ?? '');
        $shift = $_POST['shift'] ?? 'Day';
        $status = $_POST['status'] ?? 'Active';

        // Validate shift and status
        $allowed_shifts = ['Day', 'Night', 'Rotational'];
        $allowed_statuses = ['Active', 'Inactive'];

        if (!in_array($shift, $allowed_shifts, true)) {
            $shift = 'Day';
        }

        if (!in_array($status, $allowed_statuses, true)) {
            $status = 'Active';
        }

        // Required field validation
        if (
            $guard_name === '' ||
            $phone === '' ||
            $email === '' ||
            $password === ''
        ) {

            $message = "Please fill all required fields.";
            $message_type = "error";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Please enter a valid email address.";
            $message_type = "error";

        } elseif (strlen($password) < 8) {

            $message = "Password must contain at least 8 characters.";
            $message_type = "error";

        } else {

            // Check duplicate email
            $checkStmt = mysqli_prepare(
                $conn,
                "SELECT id
                 FROM security_guards
                 WHERE email = ?
                 LIMIT 1"
            );

            if (!$checkStmt) {

                $message = "Unable to check guard email.";
                $message_type = "error";

            } else {

                mysqli_stmt_bind_param($checkStmt, "s", $email);
                mysqli_stmt_execute($checkStmt);

                $checkResult = mysqli_stmt_get_result($checkStmt);

                if (mysqli_num_rows($checkResult) > 0) {

                    $message = "This email is already registered.";
                    $message_type = "error";

                } else {

                    // Secure password hash
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Generate guard code
                    $guard_code = 'GRD' . strtoupper(bin2hex(random_bytes(4)));

                    // Insert guard
                    $insertStmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO security_guards
                        (
                            society_id,
                            guard_name,
                            phone,
                            email,
                            password,
                            address,
                            gate_number,
                            shift,
                            status,
                            guard_code,
                            joining_date
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())"
                    );

                    if ($insertStmt) {

                        mysqli_stmt_bind_param(
                            $insertStmt,
                            "isssssssss",
                            $society_id,
                            $guard_name,
                            $phone,
                            $email,
                            $password_hash,
                            $address,
                            $gate_number,
                            $shift,
                            $status,
                            $guard_code
                        );

                        if (mysqli_stmt_execute($insertStmt)) {

                            $message = "Security guard account created successfully!";
                            $message_type = "success";

                            // Clear password field after successful submission
                            $_POST = [];

                        } else {

                            $message = "Unable to create security guard account.";
                            $message_type = "error";
                        }

                        mysqli_stmt_close($insertStmt);

                    } else {

                        $message = "Database query could not be prepared.";
                        $message_type = "error";
                    }
                }

                mysqli_stmt_close($checkStmt);
            }
        }
    }
}

// ======================================
// FETCH ONLY THIS SOCIETY'S GUARDS
// ======================================

$guardStmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        guard_code,
        guard_name,
        phone,
        email,
        gate_number,
        shift,
        status,
        joining_date
     FROM security_guards
     WHERE society_id = ?
     ORDER BY id DESC"
);

$guards = false;

if ($guardStmt) {

    mysqli_stmt_bind_param($guardStmt, "i", $society_id);
    mysqli_stmt_execute($guardStmt);

    $guards = mysqli_stmt_get_result($guardStmt);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Security Guards | Society Hub</title>

    <link rel="stylesheet" href="css/society-admin.css">

    <style>
        /* PAGE HEADING */

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h2 {
            font-size: 25px;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #64748b;
            font-size: 13px;
        }

        /* MESSAGE */

        .message {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .message.success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* CARDS */

        .form-card,
        .table-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 8px 24px rgba(15,23,42,0.05);
        }

        .form-card h3,
        .table-card h3 {
            font-size: 18px;
            margin-bottom: 22px;
            color: #1e293b;
        }

        /* FORM */

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            background: #fff;
            color: #1e293b;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
        }

        .form-group textarea {
            min-height: 85px;
            resize: vertical;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .form-note {
            font-size: 11px;
            color: #64748b;
            margin-top: 3px;
        }

        /* BUTTON */

        .add-btn {
            background: #1e3a8a;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 13px 22px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 22px;
            transition: 0.2s;
        }

        .add-btn:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }

        /* TABLE */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .guard-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .guard-table th {
            background: #eff6ff;
            color: #1e3a8a;
            padding: 14px;
            text-align: left;
            font-size: 12px;
            white-space: nowrap;
        }

        .guard-table td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
            color: #475569;
        }

        .guard-table tbody tr:hover {
            background: #f8fafc;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .status-active {
            background: #dcfce7;
            color: #166534;
        }

        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty-message {
            text-align: center;
            padding: 30px !important;
            color: #64748b !important;
        }

        @media (max-width: 700px) {

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .form-card,
            .table-card {
                padding: 17px;
            }

            .page-heading h2 {
                font-size: 21px;
            }
        }
    </style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="logo">
        <p>🏢 Society Hub</p>
        <small>Management Portal</small>
    </div>

    <div class="admin-info">

        <div class="admin-avatar">SA</div>

        <div>
            <h4><?= clean($admin_name) ?></h4>
            <span>Society Administrator</span>
        </div>

    </div>

    <nav class="sidebar-menu">

        <p class="menu-heading">MAIN MENU</p>

        <a href="dashboard.php" class="menu-link">
            <span>📊</span> Dashboard
        </a>

        <p class="menu-heading">SOCIETY MANAGEMENT</p>

        <a href="society-profile.php" class="menu-link">
            <span>🏢</span> Society Profile
        </a>

        <a href="buildings.php" class="menu-link">
            <span>🏗️</span> Buildings & Blocks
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

        <a href="security-guards.php" class="menu-link active">
            <span>🛡️</span> Security Guards
        </a>

        <a href="maintenance.php" class="menu-link">
            <span>📄</span> Maintenance
        </a>

        <a href="payments.php" class="menu-link">
            <span>💳</span> Payments
        </a>

        <a href="events.php" class="menu-link">
            <span>📅</span> Events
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
            <span>💰</span> Expenses
        </a>

        <a href="reports.php" class="menu-link">
            <span>📈</span> Reports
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

    <div class="page-navigation">

        <button type="button" class="back-btn" onclick="goBack()">
            &#8592; Back
        </button>

    </div>


    <!-- PAGE HEADING -->

    <div class="page-heading">

        <h2>🛡️ Security Guards Management</h2>

        <p>
            Add security guards, create their login accounts
            and manage their duty information.
        </p>

    </div>


    <!-- MESSAGE -->

    <?php if ($message !== ""): ?>

        <div class="message <?= clean($message_type) ?>">
            <?= clean($message) ?>
        </div>

    <?php endif; ?>


    <!-- ADD GUARD FORM -->

    <div class="form-card">

        <h3>➕ Add New Security Guard</h3>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= clean($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">

                    <label>Guard Full Name *</label>

                    <input
                        type="text"
                        name="guard_name"
                        placeholder="Enter guard full name"
                        maxlength="100"
                        value="<?= clean($_POST['guard_name'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Phone Number *</label>

                    <input
                        type="tel"
                        name="phone"
                        placeholder="Enter phone number"
                        maxlength="20"
                        value="<?= clean($_POST['phone'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Email Address (Login ID) *</label>

                    <input
                        type="email"
                        name="email"
                        placeholder="Enter guard email"
                        maxlength="150"
                        value="<?= clean($_POST['email'] ?? '') ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Create Password *</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Minimum 8 characters"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >

                    <span class="form-note">
                        This password will be used by the guard to log in.
                    </span>

                </div>


                <div class="form-group">

                    <label>Gate Number / Location</label>

                    <input
                        type="text"
                        name="gate_number"
                        placeholder="Example: Main Gate"
                        maxlength="50"
                        value="<?= clean($_POST['gate_number'] ?? '') ?>"
                    >

                </div>


                <div class="form-group">

                    <label>Duty Shift</label>

                    <select name="shift">

                        <option value="Day"
                            <?= ($_POST['shift'] ?? 'Day') === 'Day' ? 'selected' : '' ?>>
                            Day Shift
                        </option>

                        <option value="Night"
                            <?= ($_POST['shift'] ?? '') === 'Night' ? 'selected' : '' ?>>
                            Night Shift
                        </option>

                        <option value="Rotational"
                            <?= ($_POST['shift'] ?? '') === 'Rotational' ? 'selected' : '' ?>>
                            Rotational Shift
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label>Account Status</label>

                    <select name="status">

                        <option value="Active"
                            <?= ($_POST['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="Inactive"
                            <?= ($_POST['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>

                    </select>

                </div>


                <div class="form-group full-width">

                    <label>Address</label>

                    <textarea
                        name="address"
                        placeholder="Enter guard address"
                    ><?= clean($_POST['address'] ?? '') ?></textarea>

                </div>

            </div>


            <button
                type="submit"
                name="add_guard"
                class="add-btn"
            >
                + Create Guard Account
            </button>

        </form>

    </div>


    <!-- GUARDS LIST -->

    <div class="table-card">

        <h3>🛡️ Registered Security Guards</h3>

        <div class="table-wrapper">

            <table class="guard-table">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Guard Code</th>
                        <th>Guard Name</th>
                        <th>Phone</th>
                        <th>Email / Login ID</th>
                        <th>Gate</th>
                        <th>Shift</th>
                        <th>Joining Date</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($guards && mysqli_num_rows($guards) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($guards)): ?>

                            <tr>

                                <td><?= (int)$row['id'] ?></td>

                                <td><?= clean($row['guard_code'] ?? '') ?></td>

                                <td><?= clean($row['guard_name']) ?></td>

                                <td><?= clean($row['phone']) ?></td>

                                <td><?= clean($row['email'] ?? '') ?></td>

                                <td><?= clean($row['gate_number'] ?? '') ?></td>

                                <td><?= clean($row['shift'] ?? '') ?></td>

                                <td><?= clean($row['joining_date'] ?? '') ?></td>

                                <td>

                                    <span class="status <?= ($row['status'] ?? '') === 'Active' ? 'status-active' : 'status-inactive' ?>">

                                        <?= clean($row['status'] ?? '') ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="empty-message">
                                No security guards have been added to your society yet.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <footer>
        Society Hub © 2026 | Society Admin Panel
    </footer>

</main>


<script>

function goBack() {

    if (
        document.referrer &&
        new URL(document.referrer).origin === window.location.origin
    ) {
        window.history.back();
    } else {
        window.location.href = "dashboard.php";
    }

}

window.addEventListener("pageshow", function(event) {

    if (event.persisted) {
        window.location.reload();
    }

});

</script>

</body>
</html>
