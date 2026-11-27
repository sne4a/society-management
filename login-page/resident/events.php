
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

$resident_name = $_SESSION['name'] ?? 'Resident';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Fetch events
$sql = "SELECT * FROM events ORDER BY event_date DESC, event_time DESC";
$result = $conn->query($sql);

$events = [];
$upcoming = 0;
$ongoing = 0;
$completed = 0;

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;

        if ($row['status'] === 'Upcoming') {
            $upcoming++;
        } elseif ($row['status'] === 'Ongoing') {
            $ongoing++;
        } elseif ($row['status'] === 'Completed') {
            $completed++;
        }
    }
}

// Filter events
$filter = $_GET['filter'] ?? 'All';

$allowed_filters = ['All', 'Upcoming', 'Ongoing', 'Completed', 'Cancelled'];

if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'All';
}

$filtered_events = array_filter($events, function($event) use ($filter) {
    return $filter === 'All' || $event['status'] === $filter;
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Society Events | Society Hub</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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
    margin-bottom: 25px;
}

.topbar h2 {
    font-size: 25px;
}

.topbar p {
    color: #64748b;
    margin-top: 7px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.stat-card i {
    font-size: 24px;
    color: #2563eb;
    margin-bottom: 12px;
}

.stat-card h3 {
    font-size: 25px;
    margin-bottom: 5px;
}

.stat-card p {
    color: #64748b;
    font-size: 14px;
}

.filter-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.filters a {
    padding: 9px 16px;
    border-radius: 6px;
    background: #f1f5f9;
    color: #475569;
    text-decoration: none;
    font-size: 13px;
}

.filters a.active,
.filters a:hover {
    background: #2563eb;
    color: white;
}

.event-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.event-card {
    background: white;
    border-radius: 12px;
    padding: 23px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    border-left: 4px solid #2563eb;
}

.event-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 15px;
}

.event-icon {
    width: 45px;
    height: 45px;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 20px;
}

.event-type {
    color: #64748b;
    font-size: 13px;
    margin-top: 5px;
}

.status {
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    white-space: nowrap;
}

.Upcoming {
    background: #dbeafe;
    color: #1e40af;
}

.Ongoing {
    background: #dcfce7;
    color: #166534;
}

.Completed {
    background: #f1f5f9;
    color: #475569;
}

.Cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.event-title {
    font-size: 19px;
    margin-bottom: 12px;
}

.event-description {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 18px;
    overflow-wrap: anywhere;
}

.event-info {
    border-top: 1px solid #e5e7eb;
    padding-top: 15px;
}

.event-info p {
    margin-bottom: 10px;
    font-size: 13px;
    color: #475569;
}

.event-info i {
    width: 22px;
    color: #2563eb;
}

.empty {
    grid-column: 1 / -1;
    background: white;
    padding: 50px 20px;
    text-align: center;
    border-radius: 12px;
    color: #64748b;
}

.empty i {
    font-size: 35px;
    margin-bottom: 15px;
}

@media(max-width: 1000px) {
    .event-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 800px) {
    .stats {
        grid-template-columns: 1fr 1fr;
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

    <a href="flat-information.php">
        <i class="fas fa-house"></i> My Flat
    </a>

    <a href="family-members.php">
        <i class="fas fa-users"></i> Family Members
    </a>

    <a href="maintenance.php">
        <i class="fas fa-file-invoice"></i> Maintenance
    </a>

    <a href="payments.php">
        <i class="fas fa-credit-card"></i> Payments
    </a>

    <a href="receipts.php">
        <i class="fas fa-receipt"></i> Receipts
    </a>

    <a href="visitors.php">
        <i class="fas fa-user-check"></i> Visitors
    </a>

    <a href="events.php" class="active">
        <i class="fas fa-calendar"></i> Events
    </a>

    <a href="directory.php">
        <i class="fas fa-address-book"></i> Directory
    </a>

    <a href="complaints.php">
        <i class="fas fa-comment"></i> Complaints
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

<main class="main">

    <div class="topbar">
        <h2>Society Events</h2>
        <p>Welcome, <?php echo e($resident_name); ?>. Stay updated with society activities and celebrations.</p>
    </div>

    <!-- Event Statistics -->
    <div class="stats">

        <div class="stat-card">
            <i class="fas fa-calendar-alt"></i>
            <h3><?php echo $upcoming; ?></h3>
            <p>Upcoming Events</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-calendar-check"></i>
            <h3><?php echo $ongoing; ?></h3>
            <p>Ongoing Events</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-flag-checkered"></i>
            <h3><?php echo $completed; ?></h3>
            <p>Completed Events</p>
        </div>

    </div>

    <!-- Event Filters -->
    <div class="filter-card">

        <h3>
            <i class="fas fa-filter"></i>
            Filter Events
        </h3>

        <div class="filters">

            <?php foreach ($allowed_filters as $item): ?>

                <a href="events.php?filter=<?php echo urlencode($item); ?>"
                   class="<?php echo $filter === $item ? 'active' : ''; ?>">
                    <?php echo e($item); ?>
                </a>

            <?php endforeach; ?>

        </div>

    </div>

    <!-- Event Cards -->
    <div class="event-grid">

        <?php if (count($filtered_events) > 0): ?>

            <?php foreach ($filtered_events as $event): ?>

                <div class="event-card">

                    <div class="event-header">

                        <div>
                            <div class="event-icon">
                                <i class="fas fa-calendar-star"></i>
                            </div>

                            <p class="event-type">
                                <?php echo e($event['event_type']); ?>
                            </p>
                        </div>

                        <span class="status <?php echo e($event['status']); ?>">
                            <?php echo e($event['status']); ?>
                        </span>

                    </div>

                    <h3 class="event-title">
                        <?php echo e($event['event_name']); ?>
                    </h3>

                    <p class="event-description">
                        <?php echo nl2br(e($event['description'] ?: 'No description available.')); ?>
                    </p>

                    <div class="event-info">

                        <p>
                            <i class="fas fa-calendar"></i>
                            <?php echo e(date('d M Y', strtotime($event['event_date']))); ?>
                        </p>

                        <p>
                            <i class="fas fa-clock"></i>
                            <?php echo e(date('h:i A', strtotime($event['event_time']))); ?>
                        </p>

                        <p>
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo e($event['venue']); ?>
                        </p>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <i class="fas fa-calendar-times"></i>
                <h3>No Events Found</h3>
                <p>There are no events available in this category.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
