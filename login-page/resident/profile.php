
<?php
session_start();
require_once dirname(__DIR__) . '/backend/db.php';

// Check resident login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'resident'
) {
    header("Location: ../index.php");
    exit;
}

// Get logged-in resident ID
$resident_id = $_SESSION['resident_id'] ?? $_SESSION['user_id'];

// Fetch resident details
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
    die("Resident profile not found. Please check your login session.");
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$resident_name = $resident['name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Society Hub</title>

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
            margin-bottom: 20px;
        }

        .page-heading h1 {
            margin: 0 0 7px;
            font-size: 26px;
        }

        .page-heading p {
            color: #64748b;
            margin: 0;
        }

        .profile-card {
            background: white;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 900px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 18px;
            padding-bottom: 25px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 25px;
        }

        .profile-icon {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #dbeafe;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }

        .profile-header h2 {
            margin: 0 0 7px;
        }

        .profile-header p {
            margin: 0;
            color: #64748b;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .detail-box {
            padding: 17px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .detail-box label {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .detail-box p {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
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

        @media(max-width: 800px) {
            .sidebar {
                width: 210px;
            }

            .main-content {
                margin-left: 210px;
                padding: 15px;
            }

            .details-grid {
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

            .topbar {
                gap: 10px;
                flex-wrap: wrap;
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

    <a href="profile.php" class="active">
        <i class="fas fa-user"></i> My Profile
    </a>

    <a href="flat-information.php">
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
        <h2>My Profile</h2>

        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            Welcome, <?php echo e($resident_name); ?>
        </div>
    </div>

    <div class="page-heading">
        <h1>My Profile</h1>
        <p>View your personal and registered society information.</p>
    </div>

    <section class="profile-card">

        <div class="profile-header">

            <div class="profile-icon">
                <i class="fas fa-user"></i>
            </div>

            <div>
                <h2><?php echo e($resident['name']); ?></h2>
                <p>Resident ID: #<?php echo e($resident['id']); ?></p>
            </div>

        </div>

        <div class="details-grid">

            <div class="detail-box">
                <label>Full Name</label>
                <p><?php echo e($resident['name']); ?></p>
            </div>

            <div class="detail-box">
                <label>Email Address</label>
                <p><?php echo e($resident['email']); ?></p>
            </div>

            <div class="detail-box">
                <label>Phone Number</label>
                <p><?php echo e($resident['phone']); ?></p>
            </div>

            <div class="detail-box">
                <label>Flat Number</label>
                <p><?php echo e($resident['flat_number']); ?></p>
            </div>

            <div class="detail-box">
                <label>Account Status</label>
                <p>
                    <span class="status <?php echo e($resident['status']); ?>">
                        <?php echo e($resident['status']); ?>
                    </span>
                </p>
            </div>

            <div class="detail-box">
                <label>Registration Date</label>
                <p>
                    <?php
                    echo !empty($resident['created_at'])
                        ? date('d M Y', strtotime($resident['created_at']))
                        : 'Not available';
                    ?>
                </p>
            </div>

        </div>

    </section>

</main>

</body>
</html>
