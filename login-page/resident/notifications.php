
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

$resident_id = (int)($_SESSION['resident_id'] ?? $_SESSION['user_id']);
$resident_name = $_SESSION['name'] ?? 'Resident';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';

// CSRF token
if (empty($_SESSION['notification_csrf'])) {
    $_SESSION['notification_csrf'] = bin2hex(random_bytes(32));
}

// Handle notification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['notification_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        // Mark one notification as read
        if (isset($_POST['mark_read'])) {

            $notification_id = (int)$_POST['notification_id'];

            $stmt = $conn->prepare(
                "UPDATE notifications
                 SET is_read = 1
                 WHERE id = ? AND resident_id = ?"
            );

            $stmt->bind_param("ii", $notification_id, $resident_id);

            if ($stmt->execute()) {
                $message = "Notification marked as read.";
            } else {
                $error = "Unable to update notification.";
            }

            $stmt->close();
        }

        // Mark all notifications as read
        elseif (isset($_POST['mark_all_read'])) {

            $stmt = $conn->prepare(
                "UPDATE notifications
                 SET is_read = 1
                 WHERE resident_id = ? AND is_read = 0"
            );

            $stmt->bind_param("i", $resident_id);

            if ($stmt->execute()) {
                $message = "All notifications marked as read.";
            } else {
                $error = "Unable to update notifications.";
            }

            $stmt->close();
        }

        // Delete one notification
        elseif (isset($_POST['delete_notification'])) {

            $notification_id = (int)$_POST['notification_id'];

            $stmt = $conn->prepare(
                "DELETE FROM notifications
                 WHERE id = ? AND resident_id = ?"
            );

            $stmt->bind_param("ii", $notification_id, $resident_id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "Notification deleted successfully.";
            } else {
                $error = "Notification could not be deleted.";
            }

            $stmt->close();
        }
    }
}

// Fetch notifications belonging to this resident
$stmt = $conn->prepare(
    "SELECT * FROM notifications
     WHERE resident_id = ?
     ORDER BY created_at DESC, id DESC"
);

$stmt->bind_param("i", $resident_id);
$stmt->execute();

$result = $stmt->get_result();

$notifications = [];

while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

$stmt->close();

// Statistics
$total_notifications = count($notifications);
$unread_count = 0;
$read_count = 0;

foreach ($notifications as $notification) {
    if ((int)$notification['is_read'] === 0) {
        $unread_count++;
    } else {
        $read_count++;
    }
}

// Filter
$filter = $_GET['filter'] ?? 'all';

if (!in_array($filter, ['all', 'unread', 'read'], true)) {
    $filter = 'all';
}

$filtered_notifications = array_filter(
    $notifications,
    function ($notification) use ($filter) {
        if ($filter === 'unread') {
            return (int)$notification['is_read'] === 0;
        }

        if ($filter === 'read') {
            return (int)$notification['is_read'] === 1;
        }

        return true;
    }
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Notifications | Society Hub</title>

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

/* Sidebar */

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

/* Main */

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

/* Statistics */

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

/* Notification section */

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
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

.mark-all-btn {
    background: #2563eb;
    color: white;
    padding: 10px 14px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

/* Filters */

.filters {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.filters a {
    text-decoration: none;
    color: #475569;
    background: #f1f5f9;
    padding: 9px 16px;
    border-radius: 20px;
    font-size: 13px;
}

.filters a.active {
    background: #dbeafe;
    color: #1d4ed8;
    font-weight: bold;
}

/* Notification item */

.notification {
    display: flex;
    gap: 15px;
    padding: 18px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    margin-bottom: 13px;
    background: white;
}

.notification.unread {
    background: #eff6ff;
    border-color: #bfdbfe;
}

.notification-icon {
    min-width: 43px;
    height: 43px;
    border-radius: 50%;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-content h4 {
    margin-bottom: 7px;
    font-size: 16px;
}

.notification-content p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.notification-meta {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 10px;
    color: #94a3b8;
    font-size: 12px;
}

.notification-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 12px;
}

.read-btn, .delete-btn {
    border: none;
    padding: 8px 11px;
    border-radius: 5px;
    font-size: 12px;
    cursor: pointer;
}

.read-btn {
    background: #dbeafe;
    color: #1d4ed8;
}

.delete-btn {
    background: #fee2e2;
    color: #b91c1c;
}

.action-form {
    display: inline-block;
}

.unread-label {
    color: #2563eb;
    font-size: 11px;
    font-weight: bold;
    margin-left: 6px;
}

.empty {
    text-align: center;
    padding: 50px 20px;
    color: #64748b;
}

.empty i {
    font-size: 38px;
    margin-bottom: 15px;
    color: #94a3b8;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

@media(max-width: 900px) {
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

<!-- Sidebar -->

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

    <a href="events.php">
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

    <a href="notifications.php" class="active">
        <i class="fas fa-bell"></i> Notifications
    </a>

    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</aside>

<!-- Main -->

<main class="main">

    <div class="topbar">
        <h2>Notifications</h2>
        <p>Welcome, <?php echo e($resident_name); ?>. Stay updated with your society announcements.</p>
    </div>

    <?php if ($message): ?>
        <div class="message">
            <i class="fas fa-check-circle"></i>
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <!-- Statistics -->

    <div class="stats">

        <div class="stat-card">
            <i class="fas fa-bell"></i>
            <h3><?php echo $total_notifications; ?></h3>
            <p>Total Notifications</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-envelope"></i>
            <h3><?php echo $unread_count; ?></h3>
            <p>Unread Notifications</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-envelope-open"></i>
            <h3><?php echo $read_count; ?></h3>
            <p>Read Notifications</p>
        </div>

    </div>

    <!-- Notification List -->

    <div class="card">

        <div class="card-header">

            <h3>
                <i class="fas fa-bell"></i>
                Notification Centre
            </h3>

            <?php if ($unread_count > 0): ?>

                <form method="POST">

                    <input type="hidden" name="csrf_token"
                    value="<?php echo e($_SESSION['notification_csrf']); ?>">

                    <button type="submit"
                    name="mark_all_read"
                    class="mark-all-btn">
                        <i class="fas fa-check-double"></i>
                        Mark All as Read
                    </button>

                </form>

            <?php endif; ?>

        </div>

        <!-- Filters -->

        <div class="filters">

            <a href="notifications.php?filter=all"
            class="<?php echo $filter === 'all' ? 'active' : ''; ?>">
                All (<?php echo $total_notifications; ?>)
            </a>

            <a href="notifications.php?filter=unread"
            class="<?php echo $filter === 'unread' ? 'active' : ''; ?>">
                Unread (<?php echo $unread_count; ?>)
            </a>

            <a href="notifications.php?filter=read"
            class="<?php echo $filter === 'read' ? 'active' : ''; ?>">
                Read (<?php echo $read_count; ?>)
            </a>

        </div>

        <?php if (count($filtered_notifications) > 0): ?>

            <?php foreach ($filtered_notifications as $notification): ?>

                <?php
                    $icon = 'fa-bell';

                    switch ($notification['notification_type']) {
                        case 'Maintenance':
                            $icon = 'fa-file-invoice';
                            break;

                        case 'Payment':
                            $icon = 'fa-credit-card';
                            break;

                        case 'Event':
                            $icon = 'fa-calendar';
                            break;

                        case 'Complaint':
                            $icon = 'fa-comment';
                            break;

                        case 'Visitor':
                            $icon = 'fa-user-check';
                            break;
                    }
                ?>

                <div class="notification <?php echo (int)$notification['is_read'] === 0 ? 'unread' : ''; ?>">

                    <div class="notification-icon">
                        <i class="fas <?php echo e($icon); ?>"></i>
                    </div>

                    <div class="notification-content">

                        <h4>

                            <?php echo e($notification['title']); ?>

                            <?php if ((int)$notification['is_read'] === 0): ?>
                                <span class="unread-label">NEW</span>
                            <?php endif; ?>

                        </h4>

                        <p><?php echo nl2br(e($notification['message'])); ?></p>

                        <div class="notification-meta">

                            <span>
                                <i class="fas fa-tag"></i>
                                <?php echo e($notification['notification_type']); ?>
                            </span>

                            <span>
                                <i class="fas fa-clock"></i>
                                <?php echo e(date('d M Y, h:i A', strtotime($notification['created_at']))); ?>
                            </span>

                        </div>

                        <div class="notification-actions">

                            <?php if ((int)$notification['is_read'] === 0): ?>

                                <form method="POST" class="action-form">

                                    <input type="hidden" name="csrf_token"
                                    value="<?php echo e($_SESSION['notification_csrf']); ?>">

                                    <input type="hidden" name="notification_id"
                                    value="<?php echo (int)$notification['id']; ?>">

                                    <button type="submit"
                                    name="mark_read"
                                    class="read-btn">
                                        <i class="fas fa-check"></i>
                                        Mark as Read
                                    </button>

                                </form>

                            <?php endif; ?>

                            <form method="POST"
                            class="action-form"
                            onsubmit="return confirm('Delete this notification?');">

                                <input type="hidden" name="csrf_token"
                                value="<?php echo e($_SESSION['notification_csrf']); ?>">

                                <input type="hidden" name="notification_id"
                                value="<?php echo (int)$notification['id']; ?>">

                                <button type="submit"
                                name="delete_notification"
                                class="delete-btn">
                                    <i class="fas fa-trash"></i>
                                    Delete
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">

                <i class="fas fa-bell-slash"></i>

                <h3>No Notifications Found</h3>

                <p style="margin-top:8px;">
                    You don't have any notifications in this category.
                </p>

            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
