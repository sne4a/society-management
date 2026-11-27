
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

// Escape output
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$guard_name = $_SESSION['name'] ?? 'Security Guard';

// Search and filter
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');

$allowed_statuses = ['Active', 'Pending', 'Inactive'];

if (!in_array($status, $allowed_statuses, true)) {
    $status = '';
}

// Fetch residents
$sql = "SELECT id, name, email, phone, flat_number, status
        FROM residents
        WHERE 1=1";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (
        name LIKE ? OR
        email LIKE ? OR
        phone LIKE ? OR
        flat_number LIKE ?
    )";

    $term = "%{$search}%";

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;

    $types .= "ssss";
}

if ($status !== '') {
    $sql .= " AND status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to prepare resident query.");
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$residents = $stmt->get_result();

// Dashboard counts
$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'Active'), 0) AS active,
        COALESCE(SUM(status = 'Pending'), 0) AS pending,
        COALESCE(SUM(status = 'Inactive'), 0) AS inactive
    FROM residents
");

$counts = $countResult
    ? $countResult->fetch_assoc()
    : [
        'total' => 0,
        'active' => 0,
        'pending' => 0,
        'inactive' => 0
    ];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Residents | Security Guard - Society Hub</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome - Same as Vehicle Management -->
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

        /* SIDEBAR - SAME AS VEHICLE MANAGEMENT */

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

        /* MAIN CONTENT */

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .topbar h2 {
            font-size: 25px;
        }

        .topbar p {
            color: #64748b;
            margin-top: 7px;
            font-size: 13px;
        }

        .guard-info {
            background: white;
            padding: 12px 18px;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,.04);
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
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .stat-card .icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #dbeafe;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            margin-bottom: 13px;
        }

        .stat-card h3 {
            font-size: 25px;
            margin-bottom: 5px;
        }

        .stat-card p {
            color: #64748b;
            font-size: 13px;
        }

        /* CONTENT CARD */

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
            margin-bottom: 25px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .card-header h3 {
            font-size: 19px;
        }

        /* SEARCH AND FILTER */

        .filter-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-form input,
        .filter-form select {
            padding: 11px 13px;
            border: 1px solid #dbe1ea;
            border-radius: 7px;
            outline: none;
            font-size: 13px;
            background: white;
        }

        .filter-form input {
            flex: 1;
            min-width: 220px;
        }

        .filter-form input:focus,
        .filter-form select:focus {
            border-color: #2563eb;
        }

        .filter-form button {
            background: #2563eb;
            color: white;
            padding: 11px 18px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 13px;
        }

        .filter-form button:hover {
            background: #1d4ed8;
        }

        .reset-btn {
            display: inline-flex;
            align-items: center;
            padding: 11px 15px;
            background: #e2e8f0;
            color: #334155;
            text-decoration: none;
            border-radius: 7px;
            font-size: 13px;
        }

        /* TABLE */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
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
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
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

        /* EMPTY MESSAGE */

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

        /* RESPONSIVE - SAME AS VEHICLE MANAGEMENT */

        @media(max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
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

        <a href="residents.php" class="active">
            <i class="fas fa-users"></i> Residents
        </a>

        <a href="visitor-history.php">
            <i class="fas fa-history"></i> Visitor History
        </a>

        <a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>

    </aside>

    <!-- MAIN CONTENT -->

    <main class="main">

        <div class="topbar">

            <div>
                <h2>Residents</h2>
                <p>View registered residents and their flat information.</p>
            </div>

            <div class="guard-info">
                <i class="fas fa-user-shield"></i>
                <?php echo e($guard_name); ?>
            </div>

        </div>

        <div class="page-heading">

            <h3>Resident Directory</h3>

            <p>
                View registered residents, contact information,
                flat numbers and account status.
            </p>

        </div>

        <!-- STATISTICS -->

        <div class="stats">

            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>

                <h3><?php echo (int)$counts['total']; ?></h3>
                <p>Total Residents</p>
            </div>

            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-user-check"></i>
                </div>

                <h3><?php echo (int)$counts['active']; ?></h3>
                <p>Active Residents</p>
            </div>

            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>

                <h3><?php echo (int)$counts['pending']; ?></h3>
                <p>Pending Residents</p>
            </div>

            <div class="stat-card">
                <div class="icon">
                    <i class="fas fa-user-times"></i>
                </div>

                <h3><?php echo (int)$counts['inactive']; ?></h3>
                <p>Inactive Residents</p>
            </div>

        </div>

        <!-- RESIDENT DIRECTORY -->

        <section class="card">

            <div class="card-header">

                <h3>
                    <i class="fas fa-list"></i>
                    Registered Residents
                </h3>

            </div>

            <!-- SEARCH FORM -->

            <form method="GET" class="filter-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search name, flat, phone or email..."
                    value="<?php echo e($search); ?>"
                >

                <select name="status">

                    <option value="">All Status</option>

                    <option value="Active"
                    <?php echo $status === 'Active' ? 'selected' : ''; ?>>
                        Active
                    </option>

                    <option value="Pending"
                    <?php echo $status === 'Pending' ? 'selected' : ''; ?>>
                        Pending
                    </option>

                    <option value="Inactive"
                    <?php echo $status === 'Inactive' ? 'selected' : ''; ?>>
                        Inactive
                    </option>

                </select>

                <button type="submit">
                    <i class="fas fa-search"></i> Search
                </button>

                <a href="residents.php" class="reset-btn">
                    Reset
                </a>

            </form>

            <!-- RESIDENT TABLE -->

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Resident Name</th>
                            <th>Flat Number</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($residents->num_rows > 0): ?>

                        <?php while ($resident = $residents->fetch_assoc()): ?>

                            <?php
                            $statusClass = 'pending-status';

                            if ($resident['status'] === 'Active') {
                                $statusClass = 'active-status';
                            } elseif ($resident['status'] === 'Inactive') {
                                $statusClass = 'inactive-status';
                            }
                            ?>

                            <tr>

                                <td>
                                    RES-<?php echo (int)$resident['id']; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo e($resident['name']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?php echo e($resident['flat_number']); ?>
                                </td>

                                <td>
                                    <?php echo e($resident['phone']); ?>
                                </td>

                                <td>
                                    <?php echo e($resident['email']); ?>
                                </td>

                                <td>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo e($resident['status']); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">

                                <i class="fas fa-users"></i>

                                No residents found.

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
