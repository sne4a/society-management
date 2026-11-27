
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

$user_id = $_SESSION['user_id'];
$admin_name = $_SESSION['name'] ?? 'Society Admin';

// Add Building
$message = "";

if (isset($_POST['add_building'])) {

    $building_name = trim($_POST['building_name']);
    $total_blocks = (int)$_POST['total_blocks'];
    $description = trim($_POST['description']);

    if ($building_name === "" || $total_blocks < 1) {
        $message = "Please enter a valid building name and number of blocks.";
    } else {

        // Check your database column names before using this query.
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO buildings (building_name, total_blocks, description)
             VALUES (?, ?, ?)"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "sis",
                $building_name,
                $total_blocks,
                $description
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Building added successfully!";
            } else {
                $message = "Error adding building: " . mysqli_stmt_error($stmt);
            }

            mysqli_stmt_close($stmt);
        } else {
            $message = "Database query error: " . mysqli_error($conn);
        }
    }
}

// Fetch Buildings
$buildings = mysqli_query(
    $conn,
    "SELECT * FROM buildings ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buildings & Blocks | Society Hub</title>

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

        <a href="buildings.php" class="menu-link active">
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

    <header class="topbar">
        <h2>Buildings & Blocks</h2>
        <p>Manage society buildings and blocks</p>
    </header>

    <section class="welcome-section">
        <h1>Buildings & Blocks</h1>
        <p>Add and manage buildings in your society.</p>
    </section>

    <?php if ($message != ""): ?>
        <div class="alert-message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- ADD BUILDING FORM -->
    <section class="building-form-card">

        <h2>➕ Add New Building</h2>

        <form method="POST" action="">

            <div class="form-group">
                <label>Building Name</label>
                <input
                    type="text"
                    name="building_name"
                    placeholder="Enter building name"
                    required
                >
            </div>

            <div class="form-group">
                <label>Total Blocks</label>
                <input
                    type="number"
                    name="total_blocks"
                    min="1"
                    placeholder="Enter total blocks"
                    required
                >
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea
                    name="description"
                    placeholder="Enter building description"
                ></textarea>
            </div>

            <button type="submit" name="add_building" class="add-btn">
                Add Building
            </button>

        </form>

    </section>

    <!-- BUILDING LIST -->
    <section class="building-list-card">

        <h2>🏢 Building List</h2>

        <div class="table-container">

            <table class="building-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Building Name</th>
                        <th>Total Blocks</th>
                        <th>Description</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($buildings && mysqli_num_rows($buildings) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($buildings)): ?>

                        <tr>
                            <td><?php echo (int)$row['id']; ?></td>

                            <td>
                                <?php echo htmlspecialchars($row['building_name']); ?>
                            </td>

                            <td>
                                <?php echo (int)$row['total_blocks']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['description'] ?? ''); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">No buildings added yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
