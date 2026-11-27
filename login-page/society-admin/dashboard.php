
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

// Session timeout: 30 minutes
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

// Prevent browser from displaying cached dashboard after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Society Admin Dashboard | Society Hub</title>

    <link rel="stylesheet" href="css/society-admin.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <!-- LOGO -->
    <div class="logo">
        <p>🏢 Society Hub</p>
        <small>Management Portal</small>
    </div>

    <!-- ADMIN PROFILE -->
    <div class="admin-info">

        <div class="admin-avatar">
            SA
        </div>

        <div>
            <h4><?= clean($admin_name) ?></h4>
            <span>Society Administrator</span>
        </div>

    </div>

    <!-- NAVIGATION -->
    <nav class="sidebar-menu">

        <p class="menu-heading">MAIN MENU</p>

        <a href="dashboard.php" class="menu-link active">
            <span>📊</span>
            Dashboard
        </a>

        <p class="menu-heading">SOCIETY MANAGEMENT</p>

        <a href="society-profile.php" class="menu-link">
            <span>🏢</span>
            Society Profile
        </a>

        <a href="buildings.php" class="menu-link">
            <span>🏗️</span>
            Buildings & Blocks
        </a>

        <a href="flats.php" class="menu-link">
            <span>🏠</span>
            Manage Flats
        </a>

        <a href="residents.php" class="menu-link">
            <span>👥</span>
            Residents
        </a>

        <a href="family-members.php" class="menu-link">
            <span>👨‍👩‍👧</span>
            Family Members
        </a>

        <a href="security-guards.php" class="menu-link">
            <span>🛡️</span>
            Security Guards
        </a>

        <a href="maintenance.php" class="menu-link">
            <span>📄</span>
            Maintenance Invoices
        </a>

        <a href="payments.php" class="menu-link">
            <span>💳</span>
            Payments & Receipts
        </a>

        <a href="events.php" class="menu-link">
            <span>📅</span>
            Events
        </a>

        <a href="notices.php" class="menu-link">
            <span>📢</span>
            Notices
        </a>

        <a href="directory.php" class="menu-link">
            <span>📞</span>
            Phone Directory
        </a>

        <a href="complaints.php" class="menu-link">
            <span>📝</span>
            Complaints
        </a>

        <a href="expenses.php" class="menu-link">
            <span>💰</span>
            Society Expenses
        </a>

        <a href="reports.php" class="menu-link">
            <span>📈</span>
            Financial Reports
        </a>

        <a href="permissions.php" class="menu-link">
            <span>🔐</span>
            Manage Permissions
        </a>

        <p class="menu-heading">ACCOUNT</p>

        <a href="logout.php" class="menu-link logout">
            <span>🚪</span>
            Logout
        </a>

    </nav>

</aside>


<!-- MAIN CONTENT -->

<main class="main-content">

    <!-- BACK BUTTON -->
    <div class="page-navigation">

        <button type="button" class="back-btn" onclick="goBack()">
            &#8592; Back
        </button>

    </div>


    <!-- TOPBAR -->

    <header class="topbar">

        <div>
            <h2>Dashboard Overview</h2>
            <p>Welcome to your society management system.</p>
        </div>

        <div class="topbar-user">
            <span>👤</span>
            <?= clean($admin_name) ?>
        </div>

    </header>


    <!-- WELCOME SECTION -->

    <section class="welcome-section">

        <div>

            <span class="welcome-label">SOCIETY ADMIN PANEL</span>

            <h1>
                Welcome, <?= clean($admin_name) ?>!
            </h1>

            <p>
                Manage your society operations from one place.
                Stay updated and keep everything organized.
            </p>

        </div>

        <div class="welcome-icon">
            🏢
        </div>

    </section>


    <!-- STATISTICS -->

    <section class="stats-container">

        <div class="stat-card">

            <div class="stat-icon">📋</div>

            <h3>Available Modules</h3>

            <h2>16</h2>

            <p>Society management modules</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon">👥</div>

            <h3>Residents</h3>

            <h2>Manage</h2>

            <p>Resident registrations</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon">🛡️</div>

            <h3>Security Guards</h3>

            <h2>Manage</h2>

            <p>Guard accounts and shifts</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon">💳</div>

            <h3>Payments</h3>

            <h2>Manage</h2>

            <p>Invoices and receipts</p>

        </div>

    </section>


    <!-- QUICK ACCESS -->

    <section class="quick-section">

        <div class="section-heading">

            <div>
                <h2>Society Management Modules</h2>
                <p>Choose a module to continue.</p>
            </div>

        </div>


        <div class="module-grid">


            <!-- RESIDENTS -->

            <div class="module-card">

                <div class="module-icon">👥</div>

                <h3>Residents</h3>

                <p>Manage resident registrations and information.</p>

                <a href="residents.php">Manage Residents →</a>

            </div>


            <!-- SECURITY GUARDS -->

            <div class="module-card">

                <div class="module-icon">🛡️</div>

                <h3>Security Guards</h3>

                <p>Add guards, create login accounts and manage shifts.</p>

                <a href="security-guards.php">Manage Guards →</a>

            </div>


            <!-- PAYMENTS -->

            <div class="module-card">

                <div class="module-icon">💳</div>

                <h3>Payments</h3>

                <p>Manage maintenance invoices and payment receipts.</p>

                <a href="payments.php">Manage Payments →</a>

            </div>


            <!-- COMPLAINTS -->

            <div class="module-card">

                <div class="module-icon">📝</div>

                <h3>Complaints</h3>

                <p>View and manage resident complaints.</p>

                <a href="complaints.php">Manage Complaints →</a>

            </div>


            <!-- BUILDINGS -->

            <div class="module-card">

                <div class="module-icon">🏢</div>

                <h3>Buildings & Blocks</h3>

                <p>Manage society buildings and blocks.</p>

                <a href="buildings.php">Manage Buildings →</a>

            </div>


            <!-- FLATS -->

            <div class="module-card">

                <div class="module-icon">🏠</div>

                <h3>Manage Flats</h3>

                <p>Manage flat details and allocations.</p>

                <a href="flats.php">Manage Flats →</a>

            </div>


            <!-- NOTICES -->

            <div class="module-card">

                <div class="module-icon">📢</div>

                <h3>Notices</h3>

                <p>Publish society announcements and updates.</p>

                <a href="notices.php">Manage Notices →</a>

            </div>


            <!-- EVENTS -->

            <div class="module-card">

                <div class="module-icon">📅</div>

                <h3>Events</h3>

                <p>Organize and manage society events.</p>

                <a href="events.php">Manage Events →</a>

            </div>


            <!-- FAMILY MEMBERS -->

            <div class="module-card">

                <div class="module-icon">👨‍👩‍👧</div>

                <h3>Family Members</h3>

                <p>Manage resident family member information.</p>

                <a href="family-members.php">Manage Family →</a>

            </div>


            <!-- DIRECTORY -->

            <div class="module-card">

                <div class="module-icon">📞</div>

                <h3>Phone Directory</h3>

                <p>Access important society contact details.</p>

                <a href="directory.php">Open Directory →</a>

            </div>


            <!-- MAINTENANCE -->

            <div class="module-card">

                <div class="module-icon">📄</div>

                <h3>Maintenance</h3>

                <p>Manage maintenance invoices and records.</p>

                <a href="maintenance.php">Manage Invoices →</a>

            </div>


            <!-- EXPENSES -->

            <div class="module-card">

                <div class="module-icon">💰</div>

                <h3>Society Expenses</h3>

                <p>Track and manage society expenses.</p>

                <a href="expenses.php">Manage Expenses →</a>

            </div>


            <!-- REPORTS -->

            <div class="module-card">

                <div class="module-icon">📈</div>

                <h3>Financial Reports</h3>

                <p>View society financial reports.</p>

                <a href="reports.php">View Reports →</a>

            </div>


            <!-- PERMISSIONS -->

            <div class="module-card">

                <div class="module-icon">🔐</div>

                <h3>Manage Permissions</h3>

                <p>Control access to society management modules.</p>

                <a href="permissions.php">Manage Permissions →</a>

            </div>


            <!-- SOCIETY PROFILE -->

            <div class="module-card">

                <div class="module-icon">🏙️</div>

                <h3>Society Profile</h3>

                <p>View and update society information.</p>

                <a href="society-profile.php">View Profile →</a>

            </div>

        </div>

    </section>


    <!-- FOOTER -->

    <footer>
        Society Hub © 2026 | Society Admin Panel
    </footer>

</main>


<script>

// Back button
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

// Prevent stale dashboard from being shown through browser back-forward cache
window.addEventListener("pageshow", function(event) {

    if (event.persisted) {
        window.location.reload();
    }

});

</script>

</body>
</html>
