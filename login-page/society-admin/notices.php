<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Society Admin Session Protection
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

// Helper function
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ADD NOTICE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $notice_date = $_POST['notice_date'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Published';

    $allowed_statuses = ['Published', 'Draft'];

    if (
        $title === '' ||
        $category === '' ||
        $notice_date === '' ||
        $description === '' ||
        !in_array($status, $allowed_statuses, true)
    ) {
        $message = "Please fill all fields correctly.";
        $message_type = "error";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO notices (title, category, notice_date, description, status)
             VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssss",
            $title,
            $category,
            $notice_date,
            $description,
            $status
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: notices.php?message=added");
            exit;
        } else {
            $message = "Unable to add notice. Please try again.";
            $message_type = "error";
        }
    }
}

// UPDATE NOTICE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {

    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $notice_date = $_POST['notice_date'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'Published';

    $allowed_statuses = ['Published', 'Draft'];

    if (
        $id <= 0 ||
        $title === '' ||
        $category === '' ||
        $notice_date === '' ||
        $description === '' ||
        !in_array($status, $allowed_statuses, true)
    ) {
        $message = "Please fill all fields correctly.";
        $message_type = "error";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE notices
             SET title = ?, category = ?, notice_date = ?, description = ?, status = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssssi",
            $title,
            $category,
            $notice_date,
            $description,
            $status,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: notices.php?message=updated");
            exit;
        } else {
            $message = "Unable to update notice.";
            $message_type = "error";
        }
    }
}

// DELETE NOTICE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {

    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM notices WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: notices.php?message=deleted");
            exit;
        } else {
            $message = "Unable to delete notice.";
            $message_type = "error";
        }
    }
}

// Success messages
if (isset($_GET['message'])) {
    $success_messages = [
        'added' => 'Notice added successfully!',
        'updated' => 'Notice updated successfully!',
        'deleted' => 'Notice deleted successfully!'
    ];

    if (isset($success_messages[$_GET['message']])) {
        $message = $success_messages[$_GET['message']];
        $message_type = "success";
    }
}

// Fetch notice for editing
$edit_notice = null;

if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];

    if ($edit_id > 0) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM notices WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $edit_notice = mysqli_fetch_assoc($result);
    }
}

// Dashboard counts
$total_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM notices");
$total_notices = (int)mysqli_fetch_assoc($total_result)['total'];

$published_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM notices WHERE status = 'Published'"
);
$published_notices = (int)mysqli_fetch_assoc($published_result)['total'];

$draft_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM notices WHERE status = 'Draft'"
);
$draft_notices = (int)mysqli_fetch_assoc($draft_result)['total'];

// Fetch all notices
$notices = mysqli_query(
    $conn,
    "SELECT * FROM notices ORDER BY notice_date DESC, id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notices | Society Admin</title>

    <link rel="stylesheet" href="css/society-admin.css">
</head>

<body>

<div class="admin-container">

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

            <a href="dashboard.php" class="menu-link"><span>📊</span> Dashboard</a>
            <a href="society-profile.php" class="menu-link"><span>🏢</span> Society Profile</a>
            <a href="buildings.php" class="menu-link"><span>🏬</span> Buildings & Blocks</a>
            <a href="flats.php" class="menu-link"><span>🏠</span> Manage Flats</a>
            <a href="residents.php" class="menu-link"><span>👥</span> Residents</a>
            <a href="family-members.php" class="menu-link"><span>👨‍👩‍👧</span> Family Members</a>
            <a href="security-guards.php" class="menu-link"><span>🛡️</span> Security Guards</a>
            <a href="maintenance.php" class="menu-link"><span>💰</span> Maintenance</a>
            <a href="payments.php" class="menu-link"><span>💳</span> Payments</a>
            <a href="events.php" class="menu-link"><span>🎉</span> Events</a>
            <a href="notices.php" class="menu-link active"><span>📢</span> Notices</a>
            <a href="directory.php" class="menu-link"><span>📞</span> Directory</a>
            <a href="complaints.php" class="menu-link"><span>📝</span> Complaints</a>
            <a href="expenses.php" class="menu-link"><span>📉</span> Expenses</a>
            <a href="reports.php" class="menu-link"><span>📑</span> Reports</a>
            <a href="permissions.php" class="menu-link"><span>🔐</span> Permissions</a>

            <p class="menu-heading">ACCOUNT</p>

            <a href="logout.php" class="menu-link logout">
                <span>🚪</span> Logout
            </a>

        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="notices-heading">
            <div>
                <h1>Notice Management</h1>
                <p>Create and manage society announcements.</p>
            </div>
        </div>

        <?php if ($message !== ''): ?>
            <div class="notices-message <?= clean($message_type) ?>">
                <?= clean($message) ?>
            </div>
        <?php endif; ?>

        <!-- STATISTICS -->
        <div class="notices-stats">

            <div class="notices-stat">
                <h3>Total Notices</h3>
                <p><?= $total_notices ?></p>
            </div>

            <div class="notices-stat">
                <h3>Published</h3>
                <p><?= $published_notices ?></p>
            </div>

            <div class="notices-stat">
                <h3>Drafts</h3>
                <p><?= $draft_notices ?></p>
            </div>

        </div>

        <!-- ADD / EDIT FORM -->
        <section class="notices-card">

            <h2>
                <?= $edit_notice ? 'Edit Notice' : 'Create New Notice' ?>
            </h2>

            <form method="POST" action="notices.php<?= $edit_notice ? '?edit=' . (int)$edit_notice['id'] : '' ?>">

                <input
                    type="hidden"
                    name="action"
                    value="<?= $edit_notice ? 'update' : 'add' ?>"
                >

                <?php if ($edit_notice): ?>
                    <input type="hidden" name="id" value="<?= (int)$edit_notice['id'] ?>">
                <?php endif; ?>

                <div class="notices-form-grid">

                    <div class="notices-form-group">
                        <label>Notice Title</label>
                        <input
                            type="text"
                            name="title"
                            placeholder="Enter notice title"
                            maxlength="200"
                            value="<?= $edit_notice ? clean($edit_notice['title']) : '' ?>"
                            required
                        >
                    </div>

                    <div class="notices-form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <?php
                            $categories = [
                                'General',
                                'Maintenance',
                                'Meeting',
                                'Event',
                                'Emergency',
                                'Holiday',
                                'Other'
                            ];

                            foreach ($categories as $category):
                                $selected = (
                                    $edit_notice &&
                                    $edit_notice['category'] === $category
                                ) ? 'selected' : '';
                            ?>
                                <option value="<?= clean($category) ?>" <?= $selected ?>>
                                    <?= clean($category) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="notices-form-group">
                        <label>Notice Date</label>
                        <input
                            type="date"
                            name="notice_date"
                            value="<?= $edit_notice ? clean($edit_notice['notice_date']) : date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div class="notices-form-group">
                        <label>Status</label>
                        <select name="status" required>
                            <option value="Published"
                                <?= (!$edit_notice || $edit_notice['status'] === 'Published') ? 'selected' : '' ?>>
                                Published
                            </option>

                            <option value="Draft"
                                <?= ($edit_notice && $edit_notice['status'] === 'Draft') ? 'selected' : '' ?>>
                                Draft
                            </option>
                        </select>
                    </div>

                    <div class="notices-form-group full-width">
                        <label>Description</label>
                        <textarea
                            name="description"
                            rows="5"
                            placeholder="Write your notice details here..."
                            required
                        ><?= $edit_notice ? clean($edit_notice['description']) : '' ?></textarea>
                    </div>

                </div>

                <div class="notices-form-actions">

                    <button type="submit" class="notices-add-btn">
                        <?= $edit_notice ? 'Update Notice' : 'Publish Notice' ?>
                    </button>

                    <?php if ($edit_notice): ?>
                        <a href="notices.php" class="notices-cancel-btn">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- NOTICE TABLE -->
        <section class="notices-card">

            <h2>All Notices</h2>

            <div class="notices-table-wrapper">

                <table class="notices-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($notices && mysqli_num_rows($notices) > 0): ?>

                        <?php while ($notice = mysqli_fetch_assoc($notices)): ?>

                            <tr>
                                <td><?= (int)$notice['id'] ?></td>

                                <td>
                                    <strong><?= clean($notice['title']) ?></strong>
                                </td>

                                <td><?= clean($notice['category']) ?></td>

                                <td>
                                    <?= date('d M Y', strtotime($notice['notice_date'])) ?>
                                </td>

                                <td class="notice-description">
                                    <?= clean($notice['description']) ?>
                                </td>

                                <td>
                                    <span class="notice-status <?= strtolower(clean($notice['status'])) ?>">
                                        <?= clean($notice['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="notice-actions">

                                        <a
                                            href="notices.php?edit=<?= (int)$notice['id'] ?>"
                                            class="notice-edit-btn"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="notices.php"
                                            onsubmit="return confirm('Are you sure you want to delete this notice?');"
                                        >
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$notice['id'] ?>">

                                            <button type="submit" class="notice-delete-btn">
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="no-notices">
                                No notices found. Create your first notice above.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>