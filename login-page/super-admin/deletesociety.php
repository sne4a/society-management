
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Super Admin session protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'super_admin'
) {
    header("Location: ../index.php");
    exit;
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";
$society = null;

// Get society ID
$societyId = (int)($_GET['id'] ?? $_POST['society_id'] ?? 0);

if ($societyId <= 0) {
    header("Location: Manage.php?error=invalid_id");
    exit;
}

// Fetch society details
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, society_name, registration_number, city, state
     FROM societies WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $societyId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$society = mysqli_fetch_assoc($result);

if (!$society) {
    header("Location: Manage.php?error=not_found");
    exit;
}

// Delete society only after confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        // Check existing residents
        $residentStmt = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS total
             FROM residents
             WHERE society_id = ?"
        );

        mysqli_stmt_bind_param($residentStmt, "i", $societyId);
        mysqli_stmt_execute($residentStmt);

        $residentResult = mysqli_stmt_get_result($residentStmt);
        $residentData = mysqli_fetch_assoc($residentResult);

        $residentCount = (int)$residentData['total'];

        // Check administrators if the admins table exists
        $adminCount = 0;

        $adminTable = mysqli_query(
            $conn,
            "SHOW TABLES LIKE 'admins'"
        );

        if ($adminTable && mysqli_num_rows($adminTable) > 0) {

            $adminStmt = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total
                 FROM admins
                 WHERE society_id = ?"
            );

            mysqli_stmt_bind_param($adminStmt, "i", $societyId);
            mysqli_stmt_execute($adminStmt);

            $adminResult = mysqli_stmt_get_result($adminStmt);
            $adminData = mysqli_fetch_assoc($adminResult);

            $adminCount = (int)$adminData['total'];
        }

        if ($residentCount > 0 || $adminCount > 0) {

            $message = "This society cannot be deleted because it has "
                     . $residentCount . " resident(s) and "
                     . $adminCount . " administrator(s). "
                     . "Remove or reassign these records first.";

            $messageType = "error";

        } else {

            // Delete society
            $deleteStmt = mysqli_prepare(
                $conn,
                "DELETE FROM societies WHERE id = ?"
            );

            mysqli_stmt_bind_param($deleteStmt, "i", $societyId);

            if (mysqli_stmt_execute($deleteStmt)) {

                unset($_SESSION['csrf_token']);

                header("Location: Manage.php?deleted=1");
                exit;

            } else {

                $message = "Unable to delete society. Check whether other database records depend on it.";
                $messageType = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Society | Society Hub</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f4f6fb;
            color: #263247;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #172554;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 18px;
            overflow-y: auto;
        }

        .logo {
            font-size: 23px;
            font-weight: 700;
            margin-bottom: 35px;
            padding-left: 10px;
        }

        .logo i {
            color: #60a5fa;
            margin-right: 8px;
        }

        .sidebar h4 {
            font-size: 11px;
            color: #94a3b8;
            margin: 20px 10px 12px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #cbd5e1;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 6px;
            font-size: 13px;
            transition: 0.3s;
        }

        .sidebar a i {
            margin-right: 12px;
            font-size: 17px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .logout {
            margin-top: 30px;
            border-top: 1px solid #334155;
            padding-top: 15px;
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
            font-size: 24px;
            font-weight: 600;
        }

        .topbar p {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        .back-btn {
            background: white;
            color: #334155;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 7px;
            font-size: 13px;
            border: 1px solid #e2e8f0;
        }

        .delete-card {
            max-width: 650px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.04);
        }

        .warning-icon {
            width: 55px;
            height: 55px;
            background: #fee2e2;
            color: #dc2626;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            margin-bottom: 20px;
        }

        .delete-card h3 {
            font-size: 20px;
            margin-bottom: 10px;
        }

        .delete-card p {
            font-size: 13px;
            color: #64748b;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .society-details {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 22px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 8px 0;
            font-size: 13px;
            border-bottom: 1px solid #e2e8f0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-row span:first-child {
            color: #64748b;
        }

        .detail-row strong {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .message {
            padding: 12px 15px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .delete-btn {
            background: #dc2626;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 7px;
            font-size: 13px;
            cursor: pointer;
        }

        .cancel-btn {
            background: #e2e8f0;
            color: #334155;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 7px;
            font-size: 13px;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 65px;
                padding: 20px 8px;
            }

            .logo {
                font-size: 0;
            }

            .logo i {
                font-size: 23px;
            }

            .sidebar h4,
            .sidebar a span {
                display: none;
            }

            .sidebar a {
                justify-content: center;
            }

            .sidebar a i {
                margin: 0;
            }

            .main {
                margin-left: 65px;
                padding: 18px;
            }

            .topbar h2 {
                font-size: 18px;
            }
        }
    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <div class="sidebar">

        <div class="logo">
            <i class="bi bi-buildings"></i> Society Hub
        </div>

        <h4>MAIN MENU</h4>

        <a href="dashboard.php">
            <i class="bi bi-grid"></i><span>Dashboard</span>
        </a>

        <a href="Manage.php" class="active">
            <i class="bi bi-buildings"></i><span>Manage Societies</span>
        </a>

        <a href="manageadmin.php">
            <i class="bi bi-person-badge"></i><span>Manage Administrators</span>
        </a>

        <a href="resident.php">
            <i class="bi bi-people"></i><span>Residents</span>
        </a>

        <h4>FINANCE & REPORTS</h4>

        <a href="payment.php">
            <i class="bi bi-credit-card"></i><span>Payments</span>
        </a>

        <a href="subscription.php">
            <i class="bi bi-wallet2"></i><span>Subscriptions</span>
        </a>

        <a href="reports.php">
            <i class="bi bi-bar-chart"></i><span>Reports</span>
        </a>

        <h4>SYSTEM</h4>

        <a href="settings.php">
            <i class="bi bi-gear"></i><span>Settings</span>
        </a>

        <a href="support.php">
            <i class="bi bi-headset"></i><span>Support</span>
        </a>

        <div class="logout">
            <a href="../index.php">
                <i class="bi bi-box-arrow-right"></i><span>Logout</span>
            </a>
        </div>

    </div>

    <!-- MAIN CONTENT -->
    <div class="main">

        <div class="topbar">
            <div>
                <h2>Delete Society</h2>
                <p>Review the society before deleting it.</p>
            </div>

            <a href="Manage.php" class="back-btn">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <div class="delete-card">

            <div class="warning-icon">
                <i class="bi bi-trash3"></i>
            </div>

            <h3>Confirm Society Deletion</h3>

            <p>
                You are about to delete this society. This action cannot
                be undone. Make sure you have checked all related records.
            </p>

            <?php if ($message !== ""): ?>
                <div class="message error">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="society-details">

                <div class="detail-row">
                    <span>Society ID</span>
                    <strong><?php echo (int)$society['id']; ?></strong>
                </div>

                <div class="detail-row">
                    <span>Society Name</span>
                    <strong><?php echo htmlspecialchars($society['society_name']); ?></strong>
                </div>

                <div class="detail-row">
                    <span>Registration Number</span>
                    <strong><?php echo htmlspecialchars($society['registration_number'] ?? 'Not provided'); ?></strong>
                </div>

                <div class="detail-row">
                    <span>Location</span>
                    <strong>
                        <?php
                        echo htmlspecialchars(
                            $society['city'] . ', ' . $society['state']
                        );
                        ?>
                    </strong>
                </div>

            </div>

            <form method="POST" action=""
                  onsubmit="return confirm('Are you sure you want to permanently delete this society?');">

                <input
                    type="hidden"
                    name="society_id"
                    value="<?php echo (int)$society['id']; ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                >

                <div class="actions">

                    <button type="submit" class="delete-btn">
                        <i class="bi bi-trash3"></i>
                        Yes, Delete Society
                    </button>

                    <a href="Manage.php" class="cancel-btn">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</body>
</html>
