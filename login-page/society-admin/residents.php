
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

// ADD RESIDENT
if (isset($_POST['add_resident'])) {

    $resident_name = trim($_POST['resident_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $flat_number = trim($_POST['flat_number'] ?? '');
    $status = trim($_POST['status'] ?? '');

    if (
        $resident_name === "" ||
        $email === "" ||
        $phone === "" ||
        $flat_number === "" ||
        $status === ""
    ) {
        $message = "Please fill all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } elseif (!in_array($status, ['Active', 'Pending', 'Inactive'], true)) {

        $message = "Invalid resident status.";

    } else {

        // Insert Resident into Existing Database Table
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO residents
            (name, email, phone, flat_number, status)
            VALUES (?, ?, ?, ?, ?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $resident_name,
                $email,
                $phone,
                $flat_number,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {

                $message = "Resident added successfully!";

            } else {

                $message = "Error adding resident: " .
                           mysqli_stmt_error($stmt);
            }

            mysqli_stmt_close($stmt);

        } else {

            $message = "Database query error: " .
                       mysqli_error($conn);
        }
    }
}

// FETCH RESIDENTS
$residents = mysqli_query(
    $conn,
    "SELECT id, name, email, phone, flat_number, status
     FROM residents
     ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Residents | Society Hub</title>

    <link rel="stylesheet" href="css/society-admin.css">

    <style>
        /* RESIDENTS PAGE */

        .resident-form-card,
        .resident-list-card {
            background: #ffffff;
            padding: 25px;
            margin-top: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.06);
        }

        .resident-form-card h2,
        .resident-list-card h2 {
            font-size: 20px;
            color: #1f2937;
            margin-bottom: 22px;
        }

        .resident-form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 14px;
            box-sizing: border-box;
            background: #fff;
        }

        .add-btn {
            padding: 11px 22px;
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .add-btn:hover {
            background: #3730a3;
        }

        .alert-message {
            margin-top: 20px;
            padding: 12px 16px;
            background: #eef2ff;
            color: #3730a3;
            border-radius: 7px;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        .building-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .building-table th,
        .building-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        .building-table th {
            background: #f3f4f6;
            color: #374151;
        }

        .building-table tr:hover {
            background: #f9fafb;
        }

        .menu-link.active {
            background: #4f46e5;
            color: white;
        }

        @media (max-width: 700px) {
            .resident-form-grid {
                grid-template-columns: 1fr;
            }
        }

    </style>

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

        <a href="residents.php" class="menu-link active">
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

        <h2>Residents Management</h2>

        <p>Manage society residents</p>

    </header>


    <section class="welcome-section">

        <h1>Residents</h1>

        <p>
            Add, view and manage residents of your society.
        </p>

    </section>


    <!-- SUCCESS / ERROR MESSAGE -->
    <?php if ($message != ""): ?>

        <div class="alert-message">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <!-- ADD RESIDENT FORM -->
    <section class="resident-form-card">

        <h2>➕ Add New Resident</h2>

        <form method="POST" action="">

            <div class="resident-form-grid">

                <div class="form-group">

                    <label>Resident Name</label>

                    <input
                        type="text"
                        name="resident_name"
                        placeholder="Enter resident name"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        placeholder="Enter email address"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Phone Number</label>

                    <input
                        type="tel"
                        name="phone"
                        placeholder="Enter phone number"
                        required
                    >

                </div>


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

                    <label>Resident Status</label>

                    <select name="status" required>

                        <option value="Active">Active</option>

                        <option value="Pending">Pending</option>

                        <option value="Inactive">Inactive</option>

                    </select>

                </div>

            </div>


            <button
                type="submit"
                name="add_resident"
                class="add-btn"
            >

                Add Resident

            </button>

        </form>

    </section>


    <!-- RESIDENT LIST -->
    <section class="resident-list-card">

        <h2>👥 Residents List</h2>

        <div class="table-container">

            <table class="building-table">

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Resident Name</th>

                        <th>Email</th>

                        <th>Phone</th>

                        <th>Flat Number</th>

                        <th>Status</th>

                    </tr>

                </thead>


                <tbody>

                <?php if ($residents && mysqli_num_rows($residents) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($residents)): ?>

                        <tr>

                            <td>
                                <?php echo (int)$row['id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['email']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['phone'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['flat_number'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['status']); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6">
                            No residents added yet.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
