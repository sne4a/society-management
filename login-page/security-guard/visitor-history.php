
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Security Guard Authentication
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

// Search and status filter
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');

$allowedStatuses = [
    'Pending',
    'Approved',
    'Checked In',
    'Checked Out',
    'Cancelled'
];

// Fetch visitor history
$sql = "
    SELECT
        v.id,
        v.visitor_name,
        v.phone,
        v.purpose,
        v.visit_date,
        v.visit_time,
        v.status,
        r.name AS resident_name,
        r.flat_number
    FROM visitors v
    LEFT JOIN residents r ON v.resident_id = r.id
    WHERE 1=1
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= "
        AND (
            v.visitor_name LIKE ?
            OR v.phone LIKE ?
            OR r.name LIKE ?
            OR r.flat_number LIKE ?
            OR v.purpose LIKE ?
        )
    ";

    $term = "%{$search}%";

    $params = [
        $term,
        $term,
        $term,
        $term,
        $term
    ];

    $types .= "sssss";
}

if (in_array($status, $allowedStatuses, true)) {
    $sql .= " AND v.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY v.visit_date DESC, v.visit_time DESC, v.id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to prepare visitor history query.");
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$visitors = $stmt->get_result();

// Visitor statistics
$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'Approved'), 0) AS approved,
        COALESCE(SUM(status = 'Checked In'), 0) AS checked_in,
        COALESCE(SUM(status = 'Checked Out'), 0) AS checked_out,
        COALESCE(SUM(status = 'Cancelled'), 0) AS cancelled
    FROM visitors
");

$counts = $countResult
    ? $countResult->fetch_assoc()
    : [
        'total' => 0,
        'approved' => 0,
        'checked_in' => 0,
        'checked_out' => 0,
        'cancelled' => 0
    ];

$guard_name = $_SESSION['name'] ?? 'Security Guard';
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Visitor History | Society Hub</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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

        /* SIDEBAR - EXACT VEHICLE HISTORY STYLE */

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
            transition: 0.2s;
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

        /* TOPBAR */

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 15px;
        }

        .topbar h2 {
            font-size: 24px;
        }

        .guard-info {
            background: white;
            padding: 11px 18px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
            font-size: 14px;
        }

        /* PAGE HEADING */

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h3 {
            font-size: 21px;
            margin-bottom: 5px;
        }

        .page-heading p {
            color: #64748b;
            font-size: 13px;
        }

        /* STATISTICS */

        .stats {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 18px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: #dbeafe;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            margin-bottom: 10px;
        }

        .stat-card h3 {
            font-size: 24px;
            margin-bottom: 4px;
        }

        .stat-card p {
            color: #64748b;
            font-size: 12px;
        }

        /* CONTENT */

        .content-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
        }

        .card-heading {
            margin-bottom: 20px;
        }

        .card-heading h3 {
            font-size: 18px;
        }

        /* FILTER FORM */

        .filter-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        input, select {
            padding: 11px 13px;
            border: 1px solid #dbe1ea;
            border-radius: 7px;
            outline: none;
            font-size: 13px;
        }

        input {
            flex: 1;
            min-width: 200px;
        }

        input:focus,
        select:focus {
            border-color: #2563eb;
        }

        button {
            padding: 11px 18px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 13px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .reset-btn {
            background: #64748b;
            text-decoration: none;
            color: white;
            padding: 11px 16px;
            border-radius: 7px;
            font-size: 13px;
        }

        .reset-btn:hover {
            background: #475569;
        }

        /* TABLE */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 12px;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-weight: 600;
        }

        td {
            color: #334155;
        }

        /* STATUS BADGES */

        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .pending {
            background: #fef3c7;
            color: #b45309;
        }

        .approved {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .checked-in {
            background: #dcfce7;
            color: #15803d;
        }

        .checked-out {
            background: #e0e7ff;
            color: #4338ca;
        }

        .cancelled {
            background: #fee2e2;
            color: #b91c1c;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #64748b;
        }

        .empty i {
            display: block;
            font-size: 35px;
            margin-bottom: 10px;
        }

        /* RESPONSIVE - SAME AS VEHICLE HISTORY */

        @media(max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 700px) {
            .sidebar {
                width: 190px;
            }

            .main {
                margin-left: 190px;
                padding: 18px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .content-card {
                padding: 15px;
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

    <a href="visitors.php">
        <i class="fas fa-user-check"></i> Visitor Management
    </a>

    <a href="vehicles.php">
        <i class="fas fa-car"></i> Vehicle Management
    </a>

    <a href="residents.php">
        <i class="fas fa-users"></i> Residents
    </a>

    <a href="visitor-history.php" class="active">
        <i class="fas fa-history"></i> Visitor History
    </a>

    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <div class="topbar">

        <h2>Visitor History</h2>

        <div class="guard-info">
            <i class="fas fa-user-shield"></i>
            <?php echo e($guard_name); ?>
        </div>

    </div>

    <div class="page-heading">
        <h3>Visitor Records</h3>
        <p>View and search visitor requests and their latest status.</p>
    </div>

    <!-- STATISTICS -->

    <div class="stats">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>

            <h3><?php echo (int)$counts['total']; ?></h3>
            <p>Total Visitors</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>

            <h3><?php echo (int)$counts['approved']; ?></h3>
            <p>Approved</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-sign-in-alt"></i>
            </div>

            <h3><?php echo (int)$counts['checked_in']; ?></h3>
            <p>Checked In</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-sign-out-alt"></i>
            </div>

            <h3><?php echo (int)$counts['checked_out']; ?></h3>
            <p>Checked Out</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-times-circle"></i>
            </div>

            <h3><?php echo (int)$counts['cancelled']; ?></h3>
            <p>Cancelled</p>
        </div>

    </div>

    <!-- VISITOR HISTORY TABLE -->

    <section class="content-card">

        <div class="card-heading">
            <h3>
                <i class="fas fa-history"></i>
                Visitor History Details
            </h3>
        </div>

        <!-- SEARCH AND FILTER -->

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="search"
                placeholder="Search visitor, resident, flat or phone..."
                value="<?php echo e($search); ?>"
            >

            <select name="status">

                <option value="">All Status</option>

                <?php foreach ($allowedStatuses as $item): ?>

                    <option
                        value="<?php echo e($item); ?>"
                        <?php echo $status === $item ? 'selected' : ''; ?>
                    >
                        <?php echo e($item); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">
                <i class="fas fa-search"></i> Search
            </button>

            <a href="visitor-history.php" class="reset-btn">
                Reset
            </a>

        </form>

        <!-- TABLE -->

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Visitor Name</th>
                        <th>Phone</th>
                        <th>Resident</th>
                        <th>Flat Number</th>
                        <th>Purpose</th>
                        <th>Visit Date</th>
                        <th>Visit Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($visitors->num_rows > 0): ?>

                    <?php while ($visitor = $visitors->fetch_assoc()): ?>

                        <?php
                        $statusClass = match ($visitor['status']) {
                            'Approved' => 'approved',
                            'Checked In' => 'checked-in',
                            'Checked Out' => 'checked-out',
                            'Cancelled' => 'cancelled',
                            default => 'pending'
                        };
                        ?>

                        <tr>

                            <td>
                                <?php echo (int)$visitor['id']; ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo e($visitor['visitor_name']); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo e($visitor['phone']); ?>
                            </td>

                            <td>
                                <?php echo e($visitor['resident_name'] ?? 'Unknown'); ?>
                            </td>

                            <td>
                                <?php echo e($visitor['flat_number'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <?php echo e($visitor['purpose']); ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($visitor['visit_date'])
                                    ? date('d M Y', strtotime($visitor['visit_date']))
                                    : 'N/A';
                                ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($visitor['visit_time'])
                                    ? date('h:i A', strtotime($visitor['visit_time']))
                                    : 'N/A';
                                ?>
                            </td>

                            <td>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo e($visitor['status']); ?>
                                </span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            <i class="fas fa-history"></i>
                            No visitor history found.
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

<?php
$stmt->close();
?>
