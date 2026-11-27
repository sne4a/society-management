
<?php

session_start();

 header("Cache-Control: no store, no-cache, mus-revalidate, max-age-0");
    header("Cache-Control: post-check-0, pre-check=0",false);
    header("Pragma: no-cache");
    header("Expires: 0");

if (
    empty($_SESSION['user_id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'super_admin'
) {
    header("Location: ../index.php");
    exit;
}

if (
    !isset($_SESSION['last_activity']) ||
    time() - $_SESSION['last_activity'] > 1800
) 
$_SESSION['last_activity'] = time();

require_once dirname(__DIR__) . '/backend/db.php';

?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Super Admin Dashboard - Society Hub</title>

<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- Bootstrap Icons -->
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

/* Sidebar */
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

/* Main Content */
.main {
    margin-left: 250px;
    padding: 25px 30px;
}

/* Topbar */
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

/* Welcome Section */
.welcome {
    background: linear-gradient(120deg, #1d4ed8, #3b82f6);
    color: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.welcome h2 {
    font-size: 21px;
    margin-bottom: 8px;
}

.welcome p {
    font-size: 13px;
    color: #dbeafe;
}

/* Statistics Cards */
.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.stat-icon {
    width: 42px;
    height: 42px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
}

.blue { background: #dbeafe; color: #2563eb; }
.green { background: #dcfce7; color: #16a34a; }
.orange { background: #ffedd5; color: #ea580c; }
.purple { background: #f3e8ff; color: #9333ea; }

.stat-card h3 {
    font-size: 25px;
    font-weight: 600;
}

.stat-card p {
    font-size: 12px;
    color: #64748b;
}

/* Content Grid */
.content-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 25px;
}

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

.panel-header a {
    color: #2563eb;
    text-decoration: none;
    font-size: 12px;
}

/* Table */
table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

th {
    background: #f8fafc;
    color: #64748b;
    font-size: 11px;
    padding: 12px 10px;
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

/* Subscription */
.plan {
    border-bottom: 1px solid #f1f5f9;
    padding: 14px 0;
    display: flex;
    justify-content: space-between;
    font-size: 13px;
}

.plan strong {
    color: #2563eb;
}

/* Quick Actions */
.quick-actions {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
}

.action {
    background: white;
    padding: 20px;
    text-align: center;
    border-radius: 10px;
    text-decoration: none;
    color: #263247;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    transition: 0.3s;
}

.action:hover {
    transform: translateY(-4px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.action i {
    font-size: 25px;
    color: #2563eb;
    display: block;
    margin-bottom: 10px;
}

.action span {
    font-size: 12px;
    font-weight: 500;
}

/* Responsive */
@media(max-width: 1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .quick-actions {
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

    .content-grid {
        grid-template-columns: 1fr;
    }

    .topbar h2 {
        font-size: 18px;
    }
}

@media(max-width: 480px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .quick-actions {
        grid-template-columns: repeat(2, 1fr);
    }

    .table-wrapper {
        overflow-x: auto;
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

    <a href="dashboard.php" class="active">
        <i class="bi bi-grid"></i><span>Dashboard</span>
    </a>

    <a href="Manage.php">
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
    <a href="logout.php">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
    </a>
</div>

</div>

<!-- MAIN CONTENT -->
<div class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div>
            <h2>Dashboard Overview</h2>
            <p>Welcome back! Here's what's happening with Society Hub.</p>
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

    <!-- WELCOME -->
    <div class="welcome">
        <h2>Welcome to Society Hub!</h2>
        <p>Manage societies, administrators, residents and subscriptions from one place.</p>
    </div>

    <!-- STATISTICS -->
    <div class="stats">

        <div class="stat-card">
            <div class="stat-top">
                <p>Total Societies</p>
                <div class="stat-icon blue">
                    <i class="bi bi-buildings"></i>
                </div>
            </div>
            <h3>120</h3>
            <p>Registered societies</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <p>Active Societies</p>
                <div class="stat-icon green">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
            <h3>98</h3>
            <p>Currently active</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <p>Administrators</p>
                <div class="stat-icon orange">
                    <i class="bi bi-person-badge"></i>
                </div>
            </div>
            <h3>85</h3>
            <p>Registered administrators</p>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <p>Total Residents</p>
                <div class="stat-icon purple">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <h3>2,450</h3>
            <p>Registered residents</p>
        </div>

    </div>

    <!-- TABLE AND SUBSCRIPTION -->
    <div class="content-grid">

        <div class="panel">
            <div class="panel-header">
                <h3>Recent Society Registrations</h3>
                <a href="Manage.html">View All</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Society Name</th>
                            <th>Location</th>
                            <th>Registration</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td>Green Valley</td>
                            <td>Raipur</td>
                            <td>15 Nov 2026</td>
                            <td><span class="status active-status">Active</span></td>
                        </tr>

                        <tr>
                            <td>Sunshine Residency</td>
                            <td>Indore</td>
                            <td>12 Nov 2026</td>
                            <td><span class="status active-status">Active</span></td>
                        </tr>

                        <tr>
                            <td>Royal Heights</td>
                            <td>Bhopal</td>
                            <td>10 Nov 2026</td>
                            <td><span class="status pending-status">Pending</span></td>
                        </tr>

                        <tr>
                            <td>City Paradise</td>
                            <td>Bilaspur</td>
                            <td>08 Nov 2026</td>
                            <td><span class="status active-status">Active</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>Subscription Overview</h3>
            </div>

            <div class="plan">
                <span>Basic Plan</span>
                <strong>45 Societies</strong>
            </div>

            <div class="plan">
                <span>Standard Plan</span>
                <strong>35 Societies</strong>
            </div>

            <div class="plan">
                <span>Premium Plan</span>
                <strong>18 Societies</strong>
            </div>

            <div class="plan">
                <span>Pending Plans</span>
                <strong>22 Societies</strong>
            </div>
        </div>

    </div>

    <!-- QUICK ACTIONS -->
    <div class="panel">

        <div class="panel-header">
            <h3>Quick Actions</h3>
        </div>

        <div class="quick-actions">

            <a href="Manage.php" class="action">
                <i class="bi bi-plus-circle"></i>
                <span>Add Society</span>
            </a>

            <a href="manageadmin.php" class="action">
                <i class="bi bi-person-plus"></i>
                <span>Add Administrator</span>
            </a>

            <a href="payment.php" class="action">
                <i class="bi bi-credit-card"></i>
                <span>Manage Payments</span>
            </a>

            <a href="reports.php" class="action">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>View Reports</span>
            </a>

        </div>

    </div>

</div>

<script>

// Check page when browser Back/Forward is used
window.addEventListener("pageshow", function(event) {

    // If page comes from browser cache
    if (event.persisted) {

        window.location.replace("../index.php");

    }

    // Also check navigation restoration
    if (performance.navigation &&
        performance.navigation.type === 2) {

        window.location.replace("../index.php");

    }

});

</script>
</body>


</body>
</html>
