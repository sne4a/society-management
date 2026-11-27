
<?php
session_start();

 header("Cache-Control: no store, no-cache, mus-revalidate, max-age-0");
    header("Cache-Control: post-check-0, pre-check=0",false);
    header("Pragma: no-cache");
    header("Expires: 0");

require_once dirname(__DIR__) . '/backend/db.php';

// Resident authentication
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'resident'
) {
    header("Location: ../index.php");
    exit;
}

// Get logged-in resident ID
$resident_id = (int)($_SESSION['resident_id'] ?? $_SESSION['user_id']);

// Safe output function
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Fetch resident profile
$stmt = $conn->prepare("
    SELECT id, name, email, phone, flat_number, status
    FROM residents
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$resident = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$resident) {
    die("Resident profile not found. Please check your login session and resident database record.");
}

$resident_name = $resident['name'];

// Helper for dashboard counts
function getCount($conn, $sql) {
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? 0);
}

// Family members
$family_count = getCount($conn, "
    SELECT COUNT(*) AS total
    FROM family_members
    WHERE resident_id = $resident_id
");

// Complaints
$complaint_count = getCount($conn, "
    SELECT COUNT(*) AS total
    FROM complaints
    WHERE resident_id = $resident_id
");

// Pending complaints
$pending_complaints = getCount($conn, "
    SELECT COUNT(*) AS total
    FROM complaints
    WHERE resident_id = $resident_id
    AND status IN ('Pending', 'In Progress')
");

// Upcoming events
$upcoming_events = getCount($conn, "
    SELECT COUNT(*) AS total
    FROM events
    WHERE event_date >= CURDATE()
    AND status IN ('Upcoming', 'Ongoing')
");

// Outstanding maintenance
$outstanding = 0;

$sql = "
    SELECT COALESCE(
        SUM(GREATEST(m.amount - COALESCE(p.paid_amount, 0), 0)),
        0
    ) AS outstanding
    FROM maintenance m
    LEFT JOIN (
        SELECT maintenance_id, SUM(amount) AS paid_amount
        FROM payments
        WHERE status = 'Completed'
        GROUP BY maintenance_id
    ) p ON p.maintenance_id = m.id
    WHERE m.resident_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$outstanding = (float)$stmt->get_result()->fetch_assoc()['outstanding'];
$stmt->close();

// Recent complaints
$stmt = $conn->prepare("
    SELECT subject, category, complaint_date, status
    FROM complaints
    WHERE resident_id = ?
    ORDER BY complaint_date DESC
    LIMIT 5
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$recent_complaints = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resident Dashboard | Society Hub</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fb;
            color: #263238;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #172554;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 15px;
            overflow-y: auto;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
            padding: 5px 12px 25px;
        }

        .logo i {
            margin-right: 8px;
            color: #60a5fa;
        }

        .resident-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 10px;
            margin-bottom: 20px;
            background: #1e3a8a;
            border-radius: 9px;
        }

        .resident-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .resident-info h4 {
            font-size: 13px;
        }

        .resident-info span {
            font-size: 11px;
            color: #bfdbfe;
        }

        .sidebar h4.menu-heading {
            color: #a5b4fc;
            font-size: 11px;
            margin: 18px 12px 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #dbeafe;
            padding: 12px;
            margin: 4px 0;
            text-decoration: none;
            border-radius: 7px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .sidebar a i {
            width: 18px;
        }

        .logout {
            margin-top: 25px !important;
            background: #991b1b;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .page-navigation {
            margin-bottom: 18px;
        }

        .back-btn {
            border: none;
            background: #e2e8f0;
            color: #172554;
            padding: 9px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .topbar h2 {
            font-size: 25px;
        }

        .topbar p {
            color: #64748b;
            margin-top: 5px;
        }

        .topbar-user {
            background: white;
            padding: 11px 16px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .welcome-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .welcome-section h1 {
            color: #172554;
            margin-bottom: 8px;
            font-size: 25px;
        }

        .welcome-section p {
            color: #64748b;
        }

        .welcome-icon {
            font-size: 45px;
            color: #2563eb;
        }

        .profile-details {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 18px;
            font-size: 14px;
        }

        .profile-details span {
            color: #475569;
        }

        .profile-details strong {
            color: #172554;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: #dbeafe;
            color: #2563eb;
            margin-bottom: 15px;
            font-size: 18px;
        }

        .stat-card h3 {
            font-size: 17px;
            margin-bottom: 7px;
        }

        .stat-card h2 {
            font-size: 23px;
            margin-bottom: 5px;
            color: #172554;
        }

        .stat-card p {
            color: #64748b;
            font-size: 13px;
        }

        .quick-section {
            margin-top: 25px;
        }

        .quick-section h2 {
            font-size: 21px;
            color: #172554;
            margin-bottom: 7px;
        }

        .quick-section > p {
            color: #64748b;
            margin-bottom: 18px;
        }

        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 17px;
        }

        .module-card {
            background: white;
            padding: 21px;
            border-radius: 11px;
            border: 1px solid #e5e7eb;
            transition: 0.2s;
        }

        .module-card:hover {
            transform: translateY(-3px);
            border-color: #2563eb;
            box-shadow: 0 5px 15px rgba(0,0,0,0.06);
        }

        .module-icon {
            font-size: 25px;
            margin-bottom: 12px;
            color: #2563eb;
        }

        .module-card h3 {
            font-size: 16px;
            margin-bottom: 7px;
        }

        .module-card p {
            font-size: 13px;
            color: #64748b;
            line-height: 1.5;
            min-height: 38px;
        }

        .module-card a {
            display: inline-block;
            margin-top: 14px;
            background: #2563eb;
            color: white;
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
        }

        .module-card a:hover {
            background: #1d4ed8;
        }

        .table-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            overflow-x: auto;
            margin-top: 28px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }

        .table-card h2 {
            color: #172554;
            font-size: 19px;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
        }

        th {
            color: #475569;
            background: #f8fafc;
        }

        .status {
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            background: #fef3c7;
            color: #92400e;
        }

        .status.Resolved {
            background: #dcfce7;
            color: #166534;
        }

        .status.Rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        footer {
            text-align: center;
            margin-top: 35px;
            padding: 18px;
            color: #64748b;
            font-size: 13px;
        }

        @media(max-width: 800px) {
            .sidebar {
                width: 210px;
            }

            .main-content {
                margin-left: 210px;
                padding: 18px;
            }
        }

        @media(max-width: 600px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 18px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .welcome-section {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-building"></i>
        Society Hub
    </div>

    <div class="resident-info">
        <div class="resident-avatar">
            <?= e(strtoupper(substr($resident_name, 0, 1))) ?>
        </div>

        <div>
            <h4><?= e($resident_name) ?></h4>
            <span>Society Resident</span>
        </div>
    </div>

    <h4 class="menu-heading">MAIN MENU</h4>

    <a href="dashboard.php" class="active">
        <i class="fa-solid fa-house"></i>
        Dashboard
    </a>

    <a href="profile.php">
        <i class="fa-solid fa-user"></i>
        My Profile
    </a>

    <a href="flat-information.php">
        <i class="fa-solid fa-building"></i>
        My Flat
    </a>

    <a href="family-members.php">
        <i class="fa-solid fa-people-group"></i>
        Family Members
    </a>

    <h4 class="menu-heading">PAYMENTS</h4>

    <a href="maintenance.php">
        <i class="fa-solid fa-file-invoice"></i>
        Maintenance Invoices
    </a>

    <a href="payments.php">
    <i class="fas fa-credit-card"></i> Payments
</a>
    <a href="receipts.php">
    <i class="fas fa-receipt"></i> Receipts
</a>
    <h4 class="menu-heading">SOCIETY SERVICES</h4>

    <a href="visitors.php">
    <i class="fas fa-user-check"></i> Visitors
</a>

    <a href="directory.php">
    <i class="fas fa-address-book"></i> Directory
</a>

    <a href="directory.php">
        <i class="fa-solid fa-address-book"></i>
        Phone Directory
    </a>
<a href="complaints.php">
    <i class="fas fa-comment"></i> Complaints
</a>

    <a href="vehicles.php">
        <i class="fa-solid fa-car"></i>
        My Vehicles
    </a>

    <a href="notifications.php">
        <i class="fa-solid fa-bell"></i>
        Notifications
    </a>

    <h4 class="menu-heading">ACCOUNT</h4>

    <a href="../logout.php" class="logout">
        <i class="fa-solid fa-right-from-bracket"></i>
        Logout
    </a>

</aside>

<!-- MAIN CONTENT -->
<main class="main-content">

    <div class="page-navigation">
        <button type="button" class="back-btn" onclick="goBack()">
            &#8592; Back
        </button>
    </div>

    <!-- TOPBAR -->
    <header class="topbar">

        <div>
            <h2>Resident Dashboard</h2>
            <p>Welcome to your Society Hub resident panel.</p>
        </div>

        <div class="topbar-user">
            <i class="fa-solid fa-user-circle"></i>
            <?= e($resident_name) ?>
        </div>

    </header>

    <!-- WELCOME SECTION -->
    <section class="welcome-section">

        <div>
            <h1>Welcome, <?= e($resident_name) ?>!</h1>

            <p>
                Manage your flat, payments, family members and society services.
            </p>

            <div class="profile-details">

                <span>
                    Flat:
                    <strong><?= e($resident['flat_number']) ?></strong>
                </span>

                <span>
                    Email:
                    <strong><?= e($resident['email']) ?></strong>
                </span>

                <span>
                    Phone:
                    <strong><?= e($resident['phone']) ?></strong>
                </span>

                <span>
                    Status:
                    <strong><?= e($resident['status']) ?></strong>
                </span>

            </div>
        </div>

        <div class="welcome-icon">
            <i class="fa-solid fa-building-user"></i>
        </div>

    </section>

    <!-- STATISTICS -->
    <section class="stats-container">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-wallet"></i>
            </div>

            <h3>Outstanding Maintenance</h3>
            <h2>₹<?= number_format($outstanding, 2) ?></h2>
            <p>Your pending maintenance amount</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-users"></i>
            </div>

            <h3>Family Members</h3>
            <h2><?= $family_count ?></h2>
            <p>Registered family members</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-comments"></i>
            </div>

            <h3>My Complaints</h3>
            <h2><?= $complaint_count ?></h2>
            <p>Total complaints submitted</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-clock"></i>
            </div>

            <h3>Pending Complaints</h3>
            <h2><?= $pending_complaints ?></h2>
            <p>Pending or in progress</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-calendar-check"></i>
            </div>

            <h3>Upcoming Events</h3>
            <h2><?= $upcoming_events ?></h2>
            <p>Society events</p>
        </div>

    </section>

    <!-- QUICK ACCESS MODULES -->
    <section class="quick-section">

        <h2>My Account & Services</h2>
        <p>Choose a module to continue.</p>

        <div class="module-grid">

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-user"></i></div>
                <h3>My Profile</h3>
                <p>View your personal information.</p>
                <a href="profile.php">View Profile</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-house"></i></div>
                <h3>My Flat</h3>
                <p>View your assigned flat information.</p>
                <a href="flat-information.php">View Flat</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-people-group"></i></div>
                <h3>Family Members</h3>
                <p>Add and manage authorized family members.</p>
                <a href="family-members.php">Manage</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-file-invoice"></i></div>
                <h3>Maintenance</h3>
                <p>View your maintenance invoices.</p>
                <a href="maintenance.php">View Invoices</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-credit-card"></i></div>
                <h3>Payments</h3>
                <p>View outstanding maintenance fees.</p>
                <a href="payment.php">View Payments</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-receipt"></i></div>
                <h3>Payment Receipts</h3>
                <p>View your recorded payment receipts.</p>
                <a href="receipts.php">View Receipts</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-user-check"></i></div>
                <h3>Visitor Approval</h3>
                <p>Submit visitor pre-approval requests.</p>
                <a href="visitors.php">Manage Visitors</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-calendar-days"></i></div>
                <h3>Society Events</h3>
                <p>View upcoming society events.</p>
                <a href="events.php">View Events</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-address-book"></i></div>
                <h3>Phone Directory</h3>
                <p>Access society contact information.</p>
                <a href="directory.php">Open Directory</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-comment-dots"></i></div>
                <h3>My Complaints</h3>
                <p>Submit complaints and track their status.</p>
                <a href="complaints.php">Manage Complaints</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-car"></i></div>
                <h3>My Vehicles</h3>
                <p>Manage your registered vehicles.</p>
                <a href="vehicles.php">Manage Vehicles</a>
            </div>

            <div class="module-card">
                <div class="module-icon"><i class="fa-solid fa-bell"></i></div>
                <h3>Notifications</h3>
                <p>View society announcements and updates.</p>
                <a href="notifications.php">View Notifications</a>
            </div>

        </div>

    </section>

    <!-- RECENT COMPLAINTS -->
    <section class="table-card">

        <h2>My Recent Complaints</h2>

        <table>
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Category</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($recent_complaints->num_rows > 0): ?>

                    <?php while ($row = $recent_complaints->fetch_assoc()): ?>

                        <tr>
                            <td><?= e($row['subject']) ?></td>
                            <td><?= e($row['category']) ?></td>
                            <td><?= e($row['complaint_date']) ?></td>
                            <td>
                                <span class="status <?= e(str_replace(' ', '', $row['status'])) ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">
                            You have not submitted any complaints yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </section>

    <footer>
        Society Hub © 2026 | Resident Panel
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
</script>

</body>
</html>
