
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

// CSRF token
if (empty($_SESSION['permissions_csrf'])) {
    $_SESSION['permissions_csrf'] = bin2hex(random_bytes(32));
}

// Roles that the Society Admin can configure
$roles = [
    'committee_member' => 'Committee Member',
    'resident' => 'Resident',
    'security_guard' => 'Security Guard'
];

// Available permissions
$permissionGroups = [
    'Dashboard' => [
        'dashboard.view' => 'View Dashboard'
    ],
    'Society Management' => [
        'society_profile.view' => 'View Society Profile',
        'buildings.view' => 'View Buildings & Blocks',
        'flats.view' => 'View Flats'
    ],
    'People Management' => [
        'residents.view' => 'View Residents',
        'residents.manage' => 'Add, Edit and Delete Residents',
        'family_members.view' => 'View Family Members',
        'family_members.manage' => 'Manage Family Members',
        'security_guards.view' => 'View Security Guards',
        'security_guards.manage' => 'Manage Security Guards',
        'directory.view' => 'View Directory'
    ],
    'Financial Management' => [
        'maintenance.view' => 'View Maintenance',
        'maintenance.manage' => 'Manage Maintenance',
        'payments.view' => 'View Payments',
        'payments.manage' => 'Manage Payments',
        'expenses.view' => 'View Expenses',
        'expenses.manage' => 'Manage Expenses'
    ],
    'Society Activities' => [
        'events.view' => 'View Events',
        'events.manage' => 'Manage Events',
        'notices.view' => 'View Notices',
        'notices.manage' => 'Manage Notices',
        'complaints.view' => 'View Complaints',
        'complaints.manage' => 'Manage Complaints',
        'reports.view' => 'View Reports',
        'records.view' => 'View Records'
    ]
];

$selectedRole = $_GET['role'] ?? 'committee_member';

if (!array_key_exists($selectedRole, $roles)) {
    $selectedRole = 'committee_member';
}

$message = '';
$messageType = '';

// Create default permission rows for selected role
$insertStmt = mysqli_prepare(
    $conn,
    "INSERT IGNORE INTO society_permissions
     (role_name, permission_key, is_allowed)
     VALUES (?, ?, 0)"
);

if (!$insertStmt) {
    die("Could not prepare permissions query: " . htmlspecialchars(mysqli_error($conn)));
}

foreach ($permissionGroups as $group) {
    foreach ($group as $permissionKey => $permissionLabel) {
        mysqli_stmt_bind_param(
            $insertStmt,
            "ss",
            $selectedRole,
            $permissionKey
        );

        if (!mysqli_stmt_execute($insertStmt)) {
            die("Could not create default permissions.");
        }
    }
}

mysqli_stmt_close($insertStmt);

// Save permissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_permissions'])) {

    $postedToken = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['permissions_csrf'], $postedToken)) {
        $message = "Invalid request. Please refresh the page and try again.";
        $messageType = "error";
    } else {

        $postRole = $_POST['role_name'] ?? '';

        if (!array_key_exists($postRole, $roles)) {
            $message = "Invalid role selected.";
            $messageType = "error";
        } else {

            $allowedKeys = [];

            foreach ($permissionGroups as $group) {
                foreach ($group as $permissionKey => $permissionLabel) {
                    $allowedKeys[] = $permissionKey;
                }
            }

            $checkedPermissions = $_POST['permissions'] ?? [];

            if (!is_array($checkedPermissions)) {
                $checkedPermissions = [];
            }

            $checkedPermissions = array_intersect(
                $checkedPermissions,
                $allowedKeys
            );

            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE society_permissions
                 SET is_allowed = ?
                 WHERE role_name = ? AND permission_key = ?"
            );

            if (!$updateStmt) {
                $message = "Unable to prepare permission update.";
                $messageType = "error";
            } else {

                mysqli_begin_transaction($conn);

                try {
                    foreach ($allowedKeys as $permissionKey) {

                        $isAllowed = in_array(
                            $permissionKey,
                            $checkedPermissions,
                            true
                        ) ? 1 : 0;

                        mysqli_stmt_bind_param(
                            $updateStmt,
                            "iss",
                            $isAllowed,
                            $postRole,
                            $permissionKey
                        );

                        if (!mysqli_stmt_execute($updateStmt)) {
                            throw new Exception("Permission update failed.");
                        }
                    }

                    mysqli_commit($conn);

                    $selectedRole = $postRole;
                    $message = "Permissions saved successfully.";
                    $messageType = "success";

                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    $message = "Unable to save permissions. Please try again.";
                    $messageType = "error";
                }

                mysqli_stmt_close($updateStmt);
            }
        }
    }
}

// Fetch saved permissions
$savedPermissions = [];

$fetchStmt = mysqli_prepare(
    $conn,
    "SELECT permission_key, is_allowed
     FROM society_permissions
     WHERE role_name = ?"
);

mysqli_stmt_bind_param($fetchStmt, "s", $selectedRole);
mysqli_stmt_execute($fetchStmt);

$result = mysqli_stmt_get_result($fetchStmt);

while ($row = mysqli_fetch_assoc($result)) {
    $savedPermissions[$row['permission_key']] = (int)$row['is_allowed'];
}

mysqli_stmt_close($fetchStmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Permissions</title>

    <link rel="stylesheet" href="css/society-admin.css">
</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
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
            <a href="expenses.php" class="menu-link"><span>📉</span> Expenses</a>
            <a href="records.php" class="menu-link"><span>📁</span> Records</a>
            <a href="reports.php" class="menu-link"><span>📑</span> Reports</a>

            <a href="permissions.php" class="menu-link active">
                <span>🔐</span> Permissions
            </a>

            <p class="menu-heading">ACCOUNT</p>

            <a href="logout.php" class="menu-link logout">
                <span>🚪</span> Logout
            </a>

        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <div class="permissions-heading">
            <div>
                <h1>Manage Permissions</h1>
                <p>Control access to society modules for different roles.</p>
            </div>
        </div>

        <?php if ($message !== ''): ?>
            <div class="permission-message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Role Selection -->
        <div class="permissions-card">

            <h2>Select User Role</h2>

            <form method="GET" action="permissions.php">

                <div class="permission-role-row">

                    <select name="role" onchange="this.form.submit()">

                        <?php foreach ($roles as $roleKey => $roleLabel): ?>
                            <option
                                value="<?= htmlspecialchars($roleKey) ?>"
                                <?= $selectedRole === $roleKey ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($roleLabel) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                </div>

            </form>

            <p class="permission-help">
                Select a role to view and update its access permissions.
            </p>

        </div>

        <!-- Permissions Form -->
        <form method="POST" action="permissions.php?role=<?= urlencode($selectedRole) ?>">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['permissions_csrf']) ?>">

            <input type="hidden" name="role_name"
                   value="<?= htmlspecialchars($selectedRole) ?>">

            <?php foreach ($permissionGroups as $groupName => $group): ?>

                <div class="permissions-card">

                    <div class="permission-group-heading">
                        <h2><?= htmlspecialchars($groupName) ?></h2>
                    </div>

                    <div class="permission-list">

                        <?php foreach ($group as $permissionKey => $permissionLabel): ?>

                            <label class="permission-item">

                                <span>
                                    <?= htmlspecialchars($permissionLabel) ?>
                                </span>

                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="<?= htmlspecialchars($permissionKey) ?>"
                                    <?= !empty($savedPermissions[$permissionKey]) ? 'checked' : '' ?>
                                >

                            </label>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endforeach; ?>

            <div class="permission-save-area">

                <button type="submit" name="save_permissions"
                        class="permission-save-btn">
                    💾 Save Permissions
                </button>

            </div>

        </form>

    </main>

</div>

</body>
</html>
