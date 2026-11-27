<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Session protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

$admin_name = $_SESSION['name'] ?? 'Society Admin';

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = "";
$message_type = "";

// Available categories
$categories = [
    'Resident',
    'Committee Member',
    'Office Staff',
    'Electrician',
    'Plumber',
    'Carpenter',
    'Security',
    'Other'
];

// ADD OR UPDATE CONTACT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {

        $id = (int)($_POST['id'] ?? 0);
        $contact_name = trim($_POST['contact_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (
            $contact_name === '' ||
            $category === '' ||
            $phone === '' ||
            !in_array($category, $categories, true) ||
            ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
        ) {
            $message = "Please enter valid contact details.";
            $message_type = "error";
        } else {

            if ($id > 0) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE directory
                     SET contact_name = ?, category = ?, phone = ?, email = ?, address = ?
                     WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssi",
                    $contact_name,
                    $category,
                    $phone,
                    $email,
                    $address,
                    $id
                );

                $success_text = "Contact updated successfully!";
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO directory
                     (contact_name, category, phone, email, address)
                     VALUES (?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssss",
                    $contact_name,
                    $category,
                    $phone,
                    $email,
                    $address
                );

                $success_text = "Contact added successfully!";
            }

            if (mysqli_stmt_execute($stmt)) {
                header("Location: directory.php?message=" . ($id > 0 ? 'updated' : 'added'));
                exit;
            } else {
                $message = "Unable to save contact. Please try again.";
                $message_type = "error";
            }
        }
    }

    // DELETE CONTACT
    if ($action === 'delete') {

        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM directory WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: directory.php?message=deleted");
                exit;
            } else {
                $message = "Unable to delete contact.";
                $message_type = "error";
            }
        }
    }
}

// Success messages
if (isset($_GET['message'])) {
    $success_messages = [
        'added' => 'Contact added successfully!',
        'updated' => 'Contact updated successfully!',
        'deleted' => 'Contact deleted successfully!'
    ];

    if (isset($success_messages[$_GET['message']])) {
        $message = $success_messages[$_GET['message']];
        $message_type = "success";
    }
}

// FETCH CONTACT FOR EDITING
$edit_contact = null;

if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];

    if ($edit_id > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM directory WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $edit_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $edit_contact = mysqli_fetch_assoc($result);
    }
}

// SEARCH CONTACTS
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $search_value = "%" . $search . "%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM directory
         WHERE contact_name LIKE ?
            OR phone LIKE ?
            OR category LIKE ?
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $search_value,
        $search_value,
        $search_value
    );

    mysqli_stmt_execute($stmt);
    $contacts = mysqli_stmt_get_result($stmt);

} else {
    $contacts = mysqli_query(
        $conn,
        "SELECT * FROM directory ORDER BY id DESC"
    );
}

// SUMMARY COUNTS
$total_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM directory"
);
$total_contacts = (int)mysqli_fetch_assoc($total_result)['total'];

$resident_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM directory WHERE category = 'Resident'"
);
$resident_contacts = (int)mysqli_fetch_assoc($resident_result)['total'];

$service_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM directory
     WHERE category IN ('Electrician', 'Plumber', 'Carpenter')"
);
$service_contacts = (int)mysqli_fetch_assoc($service_result)['total'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Directory | Society Admin</title>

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
            <a href="notices.php" class="menu-link"><span>📢</span> Notices</a>
            <a href="directory.php" class="menu-link active"><span>📞</span> Directory</a>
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

        <div class="directory-heading">
            <div>
                <h1>Society Directory</h1>
                <p>Manage important society and service contacts.</p>
            </div>
        </div>

        <!-- MESSAGE -->
        <?php if ($message !== ''): ?>
            <div class="directory-message <?= clean($message_type) ?>">
                <?= clean($message) ?>
            </div>
        <?php endif; ?>

        <!-- SUMMARY CARDS -->
        <div class="directory-stats">

            <div class="directory-stat">
                <h3>Total Contacts</h3>
                <p><?= $total_contacts ?></p>
            </div>

            <div class="directory-stat">
                <h3>Residents</h3>
                <p><?= $resident_contacts ?></p>
            </div>

            <div class="directory-stat">
                <h3>Service Contacts</h3>
                <p><?= $service_contacts ?></p>
            </div>

        </div>

        <!-- ADD / EDIT FORM -->
        <section class="directory-card">

            <h2>
                <?= $edit_contact ? 'Edit Contact' : 'Add New Contact' ?>
            </h2>

            <form method="POST" action="directory.php">

                <input type="hidden" name="action" value="save">

                <?php if ($edit_contact): ?>
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$edit_contact['id'] ?>"
                    >
                <?php endif; ?>

                <div class="directory-form-grid">

                    <div class="directory-form-group">
                        <label>Contact Name</label>
                        <input
                            type="text"
                            name="contact_name"
                            placeholder="Enter full name"
                            maxlength="150"
                            value="<?= $edit_contact ? clean($edit_contact['contact_name']) : '' ?>"
                            required
                        >
                    </div>

                    <div class="directory-form-group">
                        <label>Category</label>

                        <select name="category" required>
                            <option value="">Select Category</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= clean($category) ?>"
                                    <?= ($edit_contact && $edit_contact['category'] === $category) ? 'selected' : '' ?>
                                >
                                    <?= clean($category) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="directory-form-group">
                        <label>Phone Number</label>
                        <input
                            type="tel"
                            name="phone"
                            placeholder="Enter phone number"
                            maxlength="20"
                            value="<?= $edit_contact ? clean($edit_contact['phone']) : '' ?>"
                            required
                        >
                    </div>

                    <div class="directory-form-group">
                        <label>Email Address</label>
                        <input
                            type="email"
                            name="email"
                            placeholder="Enter email address"
                            maxlength="150"
                            value="<?= $edit_contact ? clean($edit_contact['email']) : '' ?>"
                        >
                    </div>

                    <div class="directory-form-group full-width">
                        <label>Address</label>
                        <textarea
                            name="address"
                            rows="3"
                            placeholder="Enter address or other details"
                        ><?= $edit_contact ? clean($edit_contact['address']) : '' ?></textarea>
                    </div>

                </div>

                <div class="directory-form-actions">

                    <button type="submit" class="directory-add-btn">
                        <?= $edit_contact ? 'Update Contact' : 'Add Contact' ?>
                    </button>

                    <?php if ($edit_contact): ?>
                        <a href="directory.php" class="directory-cancel-btn">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- CONTACT LIST -->
        <section class="directory-card">

            <div class="directory-table-heading">
                <h2>All Contacts</h2>

                <form method="GET" action="directory.php" class="directory-search">
                    <input
                        type="text"
                        name="search"
                        placeholder="Search name, phone or category..."
                        value="<?= clean($search) ?>"
                    >

                    <button type="submit">Search</button>

                    <?php if ($search !== ''): ?>
                        <a href="directory.php">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="directory-table-wrapper">

                <table class="directory-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($contacts && mysqli_num_rows($contacts) > 0): ?>

                        <?php while ($contact = mysqli_fetch_assoc($contacts)): ?>

                            <tr>
                                <td><?= (int)$contact['id'] ?></td>

                                <td>
                                    <strong><?= clean($contact['contact_name']) ?></strong>
                                </td>

                                <td>
                                    <span class="directory-category">
                                        <?= clean($contact['category']) ?>
                                    </span>
                                </td>

                                <td><?= clean($contact['phone']) ?></td>

                                <td><?= clean($contact['email'] ?: '—') ?></td>

                                <td class="directory-address">
                                    <?= clean($contact['address'] ?: '—') ?>
                                </td>

                                <td>
                                    <div class="directory-actions">

                                        <a
                                            href="directory.php?edit=<?= (int)$contact['id'] ?>"
                                            class="directory-edit-btn"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="directory.php"
                                            onsubmit="return confirm('Are you sure you want to delete this contact?');"
                                        >
                                            <input type="hidden" name="action" value="delete">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$contact['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="directory-delete-btn"
                                            >
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="directory-empty">
                                No contacts found.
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