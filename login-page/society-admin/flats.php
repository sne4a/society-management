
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

$message = "";

// ADD NEW FLAT
if (isset($_POST['add_flat'])) {

    $flat_number = trim($_POST['flat_number']);
    $building_name = trim($_POST['building_name']);
    $block_name = trim($_POST['block_name']);
    $floor_number = (int)$_POST['floor_number'];
    $flat_type = trim($_POST['flat_type']);
    $status = trim($_POST['status']);

    if ($flat_number === "" || $building_name === "" || $block_name === "") {

        $message = "Please fill all required fields.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO flats
            (flat_number, building_name, block_name, floor_number, flat_type, status)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssiss",
                $flat_number,
                $building_name,
                $block_name,
                $floor_number,
                $flat_type,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Flat added successfully!";
            } else {
                $message = "Error adding flat: " . mysqli_stmt_error($stmt);
            }

            mysqli_stmt_close($stmt);

        } else {
            $message = "Database query error: " . mysqli_error($conn);
        }
    }
}

// FETCH FLATS
$flats = mysqli_query(
    $conn,
    "SELECT * FROM flats ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Flats | Society Hub</title>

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

        <a href="flats.php" class="menu-link active">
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
        <h2>Manage Flats</h2>
        <p>Manage all society flats</p>
    </header>

    <section class="welcome-section">
        <h1>Manage Flats</h1>
        <p>Add, view and manage flats in your society.</p>
    </section>

    <?php if ($message != ""): ?>
        <div class="alert-message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- ADD FLAT FORM -->
    <section class="flat-form-card">

        <h2>➕ Add New Flat</h2>

        <form method="POST" action="">

            <div class="flat-form-grid">

                <div class="form-group">
                    <label>Flat Number</label>
                    <input
                        type="text"
                        name="flat_number"
                        placeholder="Example: A-101"
                        required
                    >
                </div>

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
                    <label>Block Name</label>
                    <input
                        type="text"
                        name="block_name"
                        placeholder="Example: Block A"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Floor Number</label>
                    <input
                        type="number"
                        name="floor_number"
                        min="0"
                        placeholder="Enter floor number"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Flat Type</label>
                    <select name="flat_type" required>
                        <option value="">Select Flat Type</option>
                        <option value="1 BHK">1 BHK</option>
                        <option value="2 BHK">2 BHK</option>
                        <option value="3 BHK">3 BHK</option>
                        <option value="4 BHK">4 BHK</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Flat Status</label>
                    <select name="status" required>
                        <option value="Available">Available</option>
                        <option value="Occupied">Occupied</option>
                        <option value="Under Maintenance">Under Maintenance</option>
                    </select>
                </div>

            </div>

            <button type="submit" name="add_flat" class="add-btn">
                Add Flat
            </button>

        </form>

    </section>

    <!-- FLAT LIST -->
    <section class="flat-list-card">

        <h2>🏠 Flat Records</h2>

        <div class="table-container">

            <table class="building-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Flat Number</th>
                        <th>Building</th>
                        <th>Block</th>
                        <th>Floor</th>
                        <th>Flat Type</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($flats && mysqli_num_rows($flats) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($flats)): ?>

                        <tr>
                            <td><?php echo (int)$row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['flat_number']); ?></td>
                            <td><?php echo htmlspecialchars($row['building_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['block_name']); ?></td>
                            <td><?php echo (int)$row['floor_number']; ?></td>
                            <td><?php echo htmlspecialchars($row['flat_type']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No flats added yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
