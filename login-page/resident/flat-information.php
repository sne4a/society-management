
<?php
session_start();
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

// Logged-in resident ID
$resident_id = $_SESSION['resident_id'] ?? $_SESSION['user_id'];

// Fetch resident and flat information
$stmt = $conn->prepare("
    SELECT id, name, email, phone, flat_number, status, created_at
    FROM residents
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $resident_id);
$stmt->execute();

$result = $stmt->get_result();
$resident = $result->fetch_assoc();

$stmt->close();

if (!$resident) {
    die("Resident information not found.");
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Flat | Society Hub</title>

    <link rel="stylesheet" href="../css/society-admin.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            color: #263238;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            height: 100vh;
            background: #172554;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 22px 15px;
            overflow-y: auto;
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
            padding: 10px 15px 25px;
        }

        .sidebar a {
            display: block;
            color: #dbeafe;
            text-decoration: none;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 7px;
            font-size: 14px;
        }

        .sidebar a i {
            width: 25px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            padding: 25px 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .topbar h2 {
            margin: 0;
            font-size: 22px;
        }

        .user-info {
            color: #475569;
            font-size: 14px;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h1 {
            margin: 0 0 7px;
            font-size: 26px;
        }

        .page-heading p {
            color: #64748b;
            margin: 0;
        }

        /* FLAT BANNER */
        .flat-banner {
            background: linear-gradient(135deg, #1e40af, #2563eb);
            color: white;
            padding: 28px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .flat-banner h2 {
            margin: 0 0 10px;
            font-size: 27px;
        }

        .flat-banner p {
            margin: 0;
            opacity: 0.9;
        }

        .flat-banner i {
            font-size: 65px;
            opacity: 0.8;
        }

        /* INFORMATION CARDS */
        .section-title {
            margin: 25px 0 15px;
            font-size: 19px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .info-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border: 1px solid #e2e8f0;
        }

        .info-card label {
            color: #64748b;
            display: block;
            font-size: 13px;
            margin-bottom: 9px;
        }

        .info-card h3 {
            margin: 0;
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 6px 13px;
            border-radius: 20px;
            background: #dcfce7;
            color: #166534;
            font-size: 13px;
        }

        .status.Pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status.Inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .note {
            margin-top: 22px;
            padding: 17px;
            background: #eff6ff;
            border-left: 4px solid #2563eb;
            border-radius: 7px;
            color: #1e40af;
            font-size: 14px;
        }

        @media(max-width: 800px) {
            .sidebar {
                width: 210px;
            }

            .main-content {
                margin-left: 210px;
                padding: 15px;
            }

            .info-grid {
                grid-template-columns: 1fr;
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
            }

            .flat-banner {
                padding: 20px;
            }

            .flat-banner i {
                font-size: 40px;
            }

            .topbar {
                flex-wrap: wrap;
                gap: 10px;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="logo">
        <i class="fas fa-building"></i> Society Hub
    </div>

    <a href="dashboard.php">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="profile.php">
        <i class="fas fa-user"></i> My Profile
    </a>

    <a href="flat-information.php" class="active">
        <i class="fas fa-house"></i> Flat Information
    </a>

    <a href="family-members.php">
        <i class="fas fa-users"></i> Family Members
    </a>

    <a href="maintenance.php">
        <i class="fas fa-file-invoice-dollar"></i> Maintenance
    </a>

    <a href="payment.php">
        <i class="fas fa-credit-card"></i> Payments
    </a>

    <a href="receipts.php">
        <i class="fas fa-receipt"></i> Receipts
    </a>

    <a href="visitors.php">
        <i class="fas fa-user-shield"></i> Visitors
    </a>

    <a href="events.php">
        <i class="fas fa-calendar-alt"></i> Events
    </a>

    <a href="directory.php">
        <i class="fas fa-address-book"></i> Directory
    </a>

    <a href="complaints.php">
        <i class="fas fa-comment-dots"></i> Complaints
    </a>

    <a href="vehicles.php">
        <i class="fas fa-car"></i> Vehicles
    </a>

    <a href="notifications.php">
        <i class="fas fa-bell"></i> Notifications
    </a>

    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</aside>

<!-- MAIN CONTENT -->
<main class="main-content">

    <div class="topbar">
        <h2>My Flat</h2>

        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            Welcome, <?php echo e($resident['name']); ?>
        </div>
    </div>

    <div class="page-heading">
        <h1>Flat Information</h1>
        <p>View your registered flat and resident details.</p>
    </div>

    <!-- FLAT BANNER -->
    <div class="flat-banner">

        <div>
            <h2>
                <i class="fas fa-house"></i>
                Flat <?php echo e($resident['flat_number']); ?>
            </h2>

            <p>Your registered flat in Society Hub</p>
        </div>

        <i class="fas fa-building"></i>

    </div>

    <!-- FLAT DETAILS -->
    <h3 class="section-title">Flat & Resident Details</h3>

    <div class="info-grid">

        <div class="info-card">
            <label>Flat Number</label>
            <h3><?php echo e($resident['flat_number']); ?></h3>
        </div>

        <div class="info-card">
            <label>Resident Name</label>
            <h3><?php echo e($resident['name']); ?></h3>
        </div>

        <div class="info-card">
            <label>Resident ID</label>
            <h3>#<?php echo e($resident['id']); ?></h3>
        </div>

        <div class="info-card">
            <label>Registered Email</label>
            <h3><?php echo e($resident['email']); ?></h3>
        </div>

        <div class="info-card">
            <label>Contact Number</label>
            <h3><?php echo e($resident['phone']); ?></h3>
        </div>

        <div class="info-card">
            <label>Resident Status</label>
            <h3>
                <span class="status <?php echo e($resident['status']); ?>">
                    <?php echo e($resident['status']); ?>
                </span>
            </h3>
        </div>

        <div class="info-card">
            <label>Registration Date</label>
            <h3>
                <?php
                echo !empty($resident['created_at'])
                    ? date('d M Y', strtotime($resident['created_at']))
                    : 'Not available';
                ?>
            </h3>
        </div>

    </div>

    <div class="note">
        <i class="fas fa-info-circle"></i>
        This information is retrieved from your registered resident account.
        For corrections to your flat details, contact your Society Administrator.
    </div>

</main>

</body>
</html>
