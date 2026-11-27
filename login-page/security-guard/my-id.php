
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'security_guard'
) {
    header("Location: ../index.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// user_id must be the matching security_guards.id
$guardId = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT id, guard_code, name, email, phone, address,
           photo, joining_date, status
    FROM security_guards
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $guardId);
$stmt->execute();

$result = $stmt->get_result();
$guard = $result->fetch_assoc();

$stmt->close();

if (!$guard) {
    exit("Your security guard ID card could not be found. Please contact your Society Admin.");
}

$photoPath = "../uploads/security_guards/" . rawurlencode($guard['photo']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My ID Card | Society Hub</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: #f4f6fb;
    color: #263238;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #172554;
    color: white;
    padding: 25px 15px;
    overflow-y: auto;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    padding: 0 15px 30px;
}

.sidebar a {
    display: block;
    padding: 13px 15px;
    margin-bottom: 7px;
    color: #dbeafe;
    text-decoration: none;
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

.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h2 {
    font-size: 24px;
}

.guard-info {
    background: white;
    padding: 11px 18px;
    border-radius: 10px;
    font-size: 14px;
}

.content-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    max-width: 650px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.content-card h3 {
    margin-bottom: 20px;
    font-size: 19px;
}

.id-card {
    max-width: 420px;
    margin: auto;
    border: 2px solid #172554;
    border-radius: 15px;
    overflow: hidden;
}

.card-header {
    background: #172554;
    color: white;
    text-align: center;
    padding: 20px 15px;
}

.card-header h2 {
    font-size: 22px;
}

.card-header p {
    font-size: 11px;
    letter-spacing: 2px;
    margin-top: 5px;
}

.card-body {
    text-align: center;
    padding: 22px;
}

.photo {
    width: 115px;
    height: 135px;
    object-fit: cover;
    border: 4px solid #dbeafe;
    border-radius: 10px;
}

.guard-name {
    font-size: 21px;
    font-weight: 700;
    margin-top: 12px;
    color: #172554;
}

.role {
    color: #2563eb;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 18px;
}

.details {
    text-align: left;
    border-top: 1px solid #e2e8f0;
    padding-top: 15px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    font-size: 12px;
    border-bottom: 1px solid #f1f5f9;
}

.detail-row span:first-child {
    color: #64748b;
}

.detail-row strong {
    text-align: right;
    overflow-wrap: anywhere;
}

.card-footer {
    background: #eff6ff;
    text-align: center;
    padding: 12px;
    font-size: 11px;
    color: #1e40af;
}

.card-footer strong {
    display: block;
    margin-bottom: 4px;
}

.print-btn {
    display: block;
    margin: 22px auto 0;
    padding: 11px 20px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

@media(max-width: 700px) {
    .sidebar {
        width: 190px;
    }

    .main {
        margin-left: 190px;
        padding: 18px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
}

@media print {
    .sidebar,
    .topbar,
    .content-card h3,
    .print-btn {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
    }

    body {
        background: white;
    }

    .content-card {
        box-shadow: none;
        padding: 0;
    }

    .id-card {
        margin: 25px auto;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <i class="fas fa-building"></i> Society Hub
    </div>

    <a href="dashboard.php">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="visitors.php">
        <i class="fas fa-user-check"></i> Visitor Management
    </a>

    <a href="vehicles.php">
        <i class="fas fa-car"></i> Vehicle Management
    </a>

    <a href="residents.php">
        <i class="fas fa-users"></i> Residents
    </a>

    <a href="visitor-history.php">
        <i class="fas fa-history"></i> Visitor History
    </a>

    <a href="my-id.php" class="active">
        <i class="fas fa-id-card"></i> My ID Card
    </a>

    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</aside>

<main class="main">

    <div class="topbar">
        <h2>My ID Card</h2>

        <div class="guard-info">
            <i class="fas fa-user-shield"></i>
            <?php echo e($guard['name']); ?>
        </div>
    </div>

    <section class="content-card">

        <h3>
            <i class="fas fa-id-card"></i>
            Your Security Staff Identity Card
        </h3>

        <div class="id-card">

            <div class="card-header">
                <h2>SOCIETY HUB</h2>
                <p>SECURITY STAFF IDENTITY CARD</p>
            </div>

            <div class="card-body">

                <img
                    src="<?php echo e($photoPath); ?>"
                    alt="Your photograph"
                    class="photo"
                >

                <div class="guard-name">
                    <?php echo e($guard['name']); ?>
                </div>

                <div class="role">SECURITY GUARD</div>

                <div class="details">

                    <div class="detail-row">
                        <span>Guard ID</span>
                        <strong><?php echo e($guard['guard_code']); ?></strong>
                    </div>

                    <div class="detail-row">
                        <span>Phone</span>
                        <strong><?php echo e($guard['phone']); ?></strong>
                    </div>

                    <div class="detail-row">
                        <span>Email</span>
                        <strong><?php echo e($guard['email']); ?></strong>
                    </div>

                    <div class="detail-row">
                        <span>Joining Date</span>
                        <strong>
                            <?php echo date('d M Y', strtotime($guard['joining_date'])); ?>
                        </strong>
                    </div>

                    <div class="detail-row">
                        <span>Status</span>
                        <strong><?php echo e($guard['status']); ?></strong>
                    </div>

                </div>

            </div>

            <div class="card-footer">
                <strong>AUTHORIZED SECURITY STAFF</strong>
                Please carry this ID card while on duty.
            </div>

        </div>

        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Print My ID Card
        </button>

    </section>

</main>

</body>
</html>
