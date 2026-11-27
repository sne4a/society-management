
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// SESSION PROTECTION
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

$admin_name = $_SESSION['name'] ?? 'Society Admin';

$message = "";
$message_type = "";

// ADD EVENT
if (isset($_POST['add_event'])) {

    $event_name = trim($_POST['event_name'] ?? '');
    $event_type = trim($_POST['event_type'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $event_time = $_POST['event_time'] ?? '';
    $venue = trim($_POST['venue'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Upcoming';

    $allowed_statuses = [
        'Upcoming', 'Ongoing', 'Completed', 'Cancelled'
    ];

    $allowed_types = [
        'Festival',
        'Cultural',
        'Sports',
        'Meeting',
        'Celebration',
        'Other'
    ];

    if (
        $event_name === '' ||
        !in_array($event_type, $allowed_types, true) ||
        $event_date === '' ||
        $event_time === '' ||
        $venue === '' ||
        !in_array($status, $allowed_statuses, true)
    ) {
        $message = "Please fill all required fields correctly.";
        $message_type = "error";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO events
            (event_name, event_type, event_date, event_time,
             venue, description, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssssss",
            $event_name,
            $event_type,
            $event_date,
            $event_time,
            $venue,
            $description,
            $status
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = "Event added successfully!";
            $message_type = "success";
        } else {
            $message = "Error adding event: " .
                       mysqli_stmt_error($stmt);
            $message_type = "error";
        }

        mysqli_stmt_close($stmt);
    }
}


// UPDATE EVENT STATUS
if (isset($_POST['update_status'])) {

    $event_id = (int)($_POST['event_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';

    $allowed_statuses = [
        'Upcoming', 'Ongoing', 'Completed', 'Cancelled'
    ];

    if (
        $event_id > 0 &&
        in_array($new_status, $allowed_statuses, true)
    ) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE events SET status = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $new_status,
            $event_id
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = "Event status updated successfully!";
            $message_type = "success";
        } else {
            $message = "Unable to update event status.";
            $message_type = "error";
        }

        mysqli_stmt_close($stmt);

    } else {
        $message = "Invalid event or status.";
        $message_type = "error";
    }
}


// DELETE EVENT
if (isset($_POST['delete_event'])) {

    $event_id = (int)($_POST['event_id'] ?? 0);

    if ($event_id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM events WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $event_id);

        if (mysqli_stmt_execute($stmt)) {
            $message = "Event deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Unable to delete event.";
            $message_type = "error";
        }

        mysqli_stmt_close($stmt);
    }
}


// EVENT SUMMARY
$summary = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_events,
        SUM(status = 'Upcoming') AS upcoming_events,
        SUM(status = 'Ongoing') AS ongoing_events,
        SUM(status = 'Completed') AS completed_events
     FROM events"
);

$totals = mysqli_fetch_assoc($summary);


// FETCH EVENTS
$events = mysqli_query(
    $conn,
    "SELECT *
     FROM events
     ORDER BY event_date DESC, id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Events | Society Admin</title>

    <link rel="stylesheet" href="css/society-admin.css">
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="logo">
        <p>Society Admin Panel</p>
    </div>

   <!-- ADMIN PROFILE -->
    <div class="admin-info">

        <div class="admin-avatar">
            SA
        </div>

        <div>
            <h4>
                <?= htmlspecialchars($admin_name) ?>
            </h4>

            <span>Society Administrator</span>
        </div>

    </div>


    <nav class="sidebar-menu">

        <p class="menu-heading">MAIN MENU</p>

        <a href="dashboard.php" class="menu-link">
            <span>📊</span> Dashboard
        </a>

        <a href="society-profile.php" class="menu-link">
            <span>🏢</span> Society Profile
        </a>

        <a href="buildings.php" class="menu-link">
            <span>🏬</span> Buildings & Blocks
        </a>

        <a href="flats.php" class="menu-link">
            <span>🏠</span> Manage Flats
        </a>

        <a href="residents.php" class="menu-link">
            <span>👥</span> Residents
        </a>

        <a href="family-members.php" class="menu-link">
            <span>👨‍👩‍👧</span> Family Members
        </a>

        <a href="security-guards.php" class="menu-link">
            <span>🛡️</span> Security Guards
        </a>

        <a href="maintenance.php" class="menu-link">
            <span>💰</span> Maintenance
        </a>

        <a href="payments.php" class="menu-link">
            <span>💳</span> Payments
        </a>

        <a href="events.php" class="menu-link active">
            <span>🎉</span> Events
        </a>

        <a href="notices.php" class="menu-link">
            <span>📢</span> Notices
        </a>

        <a href="directory.php" class="menu-link">
            <span>📞</span> Directory
        </a>

        <a href="complaints.php" class="menu-link">
            <span>📝</span> Complaints
        </a>

        <a href="expenses.php" class="menu-link">
            <span>📉</span> Expenses
        </a>

        <a href="reports.php" class="menu-link">
            <span>📑</span> Reports
        </a>

        <a href="permissions.php" class="menu-link">
            <span>🔐</span> Permissions
        </a>

        <p class="menu-heading">ACCOUNT</p>

        <a href="logout.php" class="menu-link logout">
            <span>🚪</span> Logout
        </a>

    </nav>
</aside>


<!-- MAIN CONTENT -->
<main class="main-content">

    <div class="events-heading">
        <h2>Events Management</h2>
        <p>Organize and manage society events and celebrations.</p>
    </div>


    <!-- MESSAGE -->
    <?php if ($message !== ''): ?>
        <div class="events-message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>


    <!-- SUMMARY CARDS -->
    <div class="events-stats">

        <div class="events-stat">
            <h4>Total Events</h4>
            <h2><?= (int)($totals['total_events'] ?? 0) ?></h2>
        </div>

        <div class="events-stat">
            <h4>Upcoming Events</h4>
            <h2><?= (int)($totals['upcoming_events'] ?? 0) ?></h2>
        </div>

        <div class="events-stat">
            <h4>Ongoing Events</h4>
            <h2><?= (int)($totals['ongoing_events'] ?? 0) ?></h2>
        </div>

        <div class="events-stat">
            <h4>Completed Events</h4>
            <h2><?= (int)($totals['completed_events'] ?? 0) ?></h2>
        </div>

    </div>


    <!-- ADD EVENT FORM -->
    <div class="events-card">

        <h3>➕ Add New Event</h3>

        <form method="POST">

            <div class="events-form-grid">

                <div class="events-form-group">
                    <label>Event Name *</label>

                    <input
                        type="text"
                        name="event_name"
                        placeholder="Enter event name"
                        required
                    >
                </div>


                <div class="events-form-group">
                    <label>Event Category *</label>

                    <select name="event_type" required>
                        <option value="">-- Select Category --</option>
                        <option value="Festival">Festival</option>
                        <option value="Cultural">Cultural</option>
                        <option value="Sports">Sports</option>
                        <option value="Meeting">Meeting</option>
                        <option value="Celebration">Celebration</option>
                        <option value="Other">Other</option>
                    </select>
                </div>


                <div class="events-form-group">
                    <label>Event Date *</label>

                    <input
                        type="date"
                        name="event_date"
                        required
                    >
                </div>


                <div class="events-form-group">
                    <label>Event Time *</label>

                    <input
                        type="time"
                        name="event_time"
                        required
                    >
                </div>


                <div class="events-form-group">
                    <label>Event Venue *</label>

                    <input
                        type="text"
                        name="venue"
                        placeholder="Enter venue"
                        required
                    >
                </div>


                <div class="events-form-group">
                    <label>Event Status *</label>

                    <select name="status" required>
                        <option value="Upcoming">Upcoming</option>
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>


                <div class="events-form-group full-width">
                    <label>Description</label>

                    <textarea
                        name="description"
                        rows="4"
                        placeholder="Enter event description"
                    ></textarea>
                </div>

            </div>

            <button
                type="submit"
                name="add_event"
                class="events-add-btn"
            >
                Add Event
            </button>

        </form>

    </div>


    <!-- EVENTS TABLE -->
    <div class="events-card">

        <h3>📅 Society Events</h3>

        <div class="events-table-wrapper">

            <table class="events-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Event Name</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Venue</th>
                        <th>Status</th>
                        <th>Update Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($events && mysqli_num_rows($events) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($events)): ?>

                            <tr>

                                <td><?= (int)$row['id'] ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($row['event_name']) ?>
                                    </strong>
                                    <br>
                                    <small>
                                        <?= htmlspecialchars($row['description'] ?? '') ?>
                                    </small>
                                </td>

                                <td><?= htmlspecialchars($row['event_type']) ?></td>

                                <td><?= htmlspecialchars($row['event_date']) ?></td>

                                <td>
                                    <?= htmlspecialchars(date(
                                        'h:i A',
                                        strtotime($row['event_time'])
                                    )) ?>
                                </td>

                                <td><?= htmlspecialchars($row['venue']) ?></td>

                                <td>
                                    <span class="events-status <?= strtolower($row['status']) ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <form method="POST" class="events-action-form">

                                        <input
                                            type="hidden"
                                            name="event_id"
                                            value="<?= (int)$row['id'] ?>"
                                        >

                                        <select name="new_status">
                                            <option value="Upcoming"
                                                <?= $row['status'] === 'Upcoming' ? 'selected' : '' ?>>
                                                Upcoming
                                            </option>

                                            <option value="Ongoing"
                                                <?= $row['status'] === 'Ongoing' ? 'selected' : '' ?>>
                                                Ongoing
                                            </option>

                                            <option value="Completed"
                                                <?= $row['status'] === 'Completed' ? 'selected' : '' ?>>
                                                Completed
                                            </option>

                                            <option value="Cancelled"
                                                <?= $row['status'] === 'Cancelled' ? 'selected' : '' ?>>
                                                Cancelled
                                            </option>
                                        </select>

                                        <button
                                            type="submit"
                                            name="update_status"
                                            class="events-update-btn"
                                        >
                                            Update
                                        </button>

                                    </form>
                                </td>

                                <td>
                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this event?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="event_id"
                                            value="<?= (int)$row['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_event"
                                            class="events-delete-btn"
                                        >
                                            Delete
                                        </button>

                                    </form>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="events-empty">
                                No events have been added yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

</body>
</html>
