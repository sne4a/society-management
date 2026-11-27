
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Super Admin authentication
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'super_admin'
) {
    header("Location: ../index.php");
    exit;
}

// Fetch administrators with society names
$sql = "SELECT a.*, s.society_name
        FROM admins a
        LEFT JOIN societies s ON a.society_id = s.id
        ORDER BY a.id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database Error: " . mysqli_error($conn));
}

// Total administrators
$totalQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM admins");
$totalAdmins = mysqli_fetch_assoc($totalQuery)['total'];

// Active administrators
$activeQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM admins WHERE status='Active'");
$activeAdmins = mysqli_fetch_assoc($activeQuery)['total'];

// Pending administrators
$pendingQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM admins WHERE status='Pending'");
$pendingAdmins = mysqli_fetch_assoc($pendingQuery)['total'];
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Administrators - Society Hub</title>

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

/* SIDEBAR - SAME AS DASHBOARD */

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

/* MAIN CONTENT */

.main {
    margin-left: 250px;
    padding: 25px 30px;
}

/* TOPBAR */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h2 {
    font-size: 23px;
    font-weight: 600;
}

.topbar p {
    color: #64748b;
    font-size: 12px;
    margin-top: 4px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 12px;
}

.profile-icon {
    background: #dbeafe;
    color: #2563eb;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.profile h4 {
    font-size: 13px;
}

.profile span {
    font-size: 11px;
    color: #64748b;
}

/* PAGE HEADING */

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.page-heading h2 {
    font-size: 19px;
}

.page-heading p {
    color: #64748b;
    font-size: 12px;
    margin-top: 5px;
}

.add-btn {
    background: #2563eb;
    color: white;
    padding: 11px 17px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    font-size: 12px;
    cursor: pointer;
}

.add-btn:hover {
    background: #1d4ed8;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.stat-card p {
    font-size: 12px;
    color: #64748b;
}

.stat-card h3 {
    font-size: 25px;
    margin-top: 10px;
}

.stat-card i {
    font-size: 23px;
    color: #2563eb;
}

/* PANEL */

.panel {
    background: white;
    padding: 22px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.panel-header h3 {
    font-size: 16px;
}

/* SEARCH */

.search-box input {
    padding: 10px 13px;
    border: 1px solid #dbe2ea;
    border-radius: 6px;
    outline: none;
    font-size: 12px;
    width: 230px;
}

.search-box input:focus {
    border-color: #2563eb;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    min-width: 750px;
}

th {
    background: #f8fafc;
    color: #64748b;
    font-size: 11px;
    padding: 13px 10px;
}

td {
    padding: 14px 10px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12px;
}

.status {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
}

.active-status {
    background: #dcfce7;
    color: #15803d;
}

.pending-status {
    background: #fef3c7;
    color: #b45309;
}

.inactive-status {
    background: #fee2e2;
    color: #b91c1c;
}

/* ACTION BUTTONS */

.edit-btn,
.delete-btn {
    padding: 6px 9px;
    border-radius: 5px;
    border: none;
    cursor: pointer;
    font-size: 12px;
    text-decoration: none;
}

.edit-btn {
    background: #dbeafe;
    color: #2563eb;
}

.delete-btn {
    background: #fee2e2;
    color: #dc2626;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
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

    .stats {
        grid-template-columns: 1fr;
    }

    .topbar h2 {
        font-size: 18px;
    }

    .page-heading {
        align-items: flex-start;
        gap: 12px;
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

    <a href="Manage.php">
        <i class="bi bi-buildings"></i><span>Manage Societies</span>
    </a>

    <a href="manageadmin.php" class="active">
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
        <a href="../logout.php">
            <i class="bi bi-box-arrow-right"></i><span>Logout</span>
        </a>
    </div>

</div>
   <a href="editadmin.php?id=<?php echo (int)$row['id']; ?>"
   class="edit-btn">
    <i class="bi bi-pencil"></i>
</a>


<!-- MAIN CONTENT -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>
            <h2>Manage Administrators</h2>
            <p>Manage society administrators and their account status.</p>
        </div>

        <div class="profile">

            <div class="profile-icon">
                <i class="bi bi-person-fill"></i>
            </div>

            <div>
                <h4>Super Admin</h4>
                <span>System Administrator</span>
            </div>

        </div>

    </div>


    <!-- PAGE HEADING -->

    <div class="page-heading">

        <div>
            <h2>Administrator Management</h2>
            <p>Add, view and manage all registered society administrators.</p>
        </div>

        <a href="addadmin.php" class="add-btn">
            <i class="bi bi-person-plus"></i> Add Administrator
        </a>

    </div>


    <!-- STATISTICS -->

    <div class="stats">

        <div class="stat-card">
            <p><i class="bi bi-people"></i> Total Administrators</p>
            <h3><?php echo $totalAdmins; ?></h3>
        </div>

        <div class="stat-card">
            <p><i class="bi bi-check-circle"></i> Active Administrators</p>
            <h3><?php echo $activeAdmins; ?></h3>
        </div>

        <div class="stat-card">
            <p><i class="bi bi-clock-history"></i> Pending Administrators</p>
            <h3><?php echo $pendingAdmins; ?></h3>
        </div>

    </div>
 


    <!-- ADMINISTRATOR TABLE -->

    <div class="panel">

        <div class="panel-header">

            <h3>All Registered Administrators</h3>

            <div class="search-box">
                <input type="text"
                       id="searchInput"
                       placeholder="Search administrator...">
            </div>

        </div>

        <div class="table-wrapper">

            <table id="adminTable">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Administrator Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Society</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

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
                            <?php echo htmlspecialchars($row['phone']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['society_name'] ?? 'Not Assigned'); ?>
                        </td>

                        <td>

                            <?php
                            $status = $row['status'];

                            $statusClass = '';

                            if ($status == 'Active') {
                                $statusClass = 'active-status';
                            } elseif ($status == 'Pending') {
                                $statusClass = 'pending-status';
                            } else {
                                $statusClass = 'inactive-status';
                            }
                            ?>

                            <span class="status <?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>

                        </td>

                        <td>

                            <a href="editadmin.php?id=<?php echo (int)$row['id']; ?>"
                               class="edit-btn">
                                <i class="bi bi-pencil"></i>
                            </a>

                            <a href="deleteadmin.php?id=<?php echo (int)$row['id']; ?>"
                               class="delete-btn"
                               onclick="return confirm('Are you sure you want to delete this administrator?');">
                                <i class="bi bi-trash"></i>
                            </a>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" style="text-align:center;">
                            No administrators registered yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- SEARCH JAVASCRIPT -->

<script>

document.getElementById("searchInput").addEventListener("keyup", function() {

    let searchValue = this.value.toLowerCase();

    let rows = document.querySelectorAll("#adminTable tbody tr");

    rows.forEach(function(row) {

        let rowText = row.innerText.toLowerCase();

        row.style.display = rowText.includes(searchValue) ? "" : "none";

    });

});

</script>

</body>
</html>
