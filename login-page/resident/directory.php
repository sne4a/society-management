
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

// Search and category filter
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? 'All');

// Fetch available categories
$categories = ['All'];

$category_result = $conn->query(
    "SELECT DISTINCT category FROM directory ORDER BY category ASC"
);

if ($category_result) {
    while ($row = $category_result->fetch_assoc()) {
        if (!empty($row['category'])) {
            $categories[] = $row['category'];
        }
    }
}

// Fetch directory contacts
$sql = "SELECT * FROM directory WHERE 1=1";
$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (
        contact_name LIKE ?
        OR category LIKE ?
        OR phone LIKE ?
        OR email LIKE ?
        OR address LIKE ?
    )";

    $keyword = "%".$search."%";

    $params = array_fill(0, 5, $keyword);
    $types .= "sssss";
}

if ($category !== '' && $category !== 'All') {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY category ASC, contact_name ASC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$contacts = [];

while ($row = $result->fetch_assoc()) {
    $contacts[] = $row;
}

$stmt->close();

// Total contacts
$total_contacts = count($contacts);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Society Directory | Society Hub</title>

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

/* Summary */

.summary {
    display: flex;
    align-items: center;
    gap: 18px;
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    margin-bottom: 25px;
}

.summary-icon {
    width: 55px;
    height: 55px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #dbeafe;
    color: #2563eb;
    border-radius: 12px;
    font-size: 23px;
}

.summary h3 {
    font-size: 25px;
    margin-bottom: 5px;
}

.summary p {
    color: #64748b;
    font-size: 14px;
}

/* Search */

.search-card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    margin-bottom: 25px;
}

.search-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: 12px;
    margin-top: 18px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dbe1ea;
    border-radius: 7px;
    outline: none;
    background: white;
}

input:focus, select:focus {
    border-color: #2563eb;
}

.search-btn {
    background: #2563eb;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.search-btn:hover {
    background: #1d4ed8;
}

.reset-btn {
    display: inline-block;
    margin-top: 13px;
    color: #2563eb;
    text-decoration: none;
    font-size: 13px;
}

/* Contact Cards */

.section-title {
    margin-bottom: 18px;
    font-size: 19px;
}

.contact-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.contact-card {
    background: white;
    padding: 23px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    border-top: 3px solid #2563eb;
}

.contact-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 18px;
}

.contact-icon {
    width: 48px;
    height: 48px;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 20px;
}

.contact-name {
    font-size: 17px;
    margin-bottom: 5px;
}

.category {
    color: #2563eb;
    font-size: 12px;
    font-weight: bold;
    background: #eff6ff;
    padding: 5px 9px;
    border-radius: 20px;
}

.contact-details {
    border-top: 1px solid #e5e7eb;
    padding-top: 15px;
}

.contact-details p {
    margin-bottom: 12px;
    color: #475569;
    font-size: 14px;
    overflow-wrap: anywhere;
}

.contact-details i {
    width: 23px;
    color: #2563eb;
}

.contact-actions {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}

.action-btn {
    display: inline-block;
    text-decoration: none;
    padding: 9px 13px;
    border-radius: 6px;
    font-size: 13px;
    background: #2563eb;
    color: white;
}

.action-btn.email {
    background: #0f766e;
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
    .contact-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 800px) {
    .search-form {
        grid-template-columns: 1fr;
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

    <a href="directory.php" class="active">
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

<!-- Main Content -->

<main class="main">

    <div class="topbar">
        <h2>Society Directory</h2>
        <p>Welcome, <?php echo e($resident_name); ?>. Find important society contacts.</p>
    </div>

    <!-- Total Contacts -->

    <div class="summary">

        <div class="summary-icon">
            <i class="fas fa-address-book"></i>
        </div>

        <div>
            <h3><?php echo $total_contacts; ?></h3>
            <p>Available Contacts</p>
        </div>

    </div>

    <!-- Search and Filter -->

    <div class="search-card">

        <h3>
            <i class="fas fa-search"></i>
            Search Directory
        </h3>

        <form method="GET" action="directory.php" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search name, phone, category..."
                value="<?php echo e($search); ?>"
            >

            <select name="category">

                <?php foreach ($categories as $item): ?>

                    <option
                        value="<?php echo e($item); ?>"
                        <?php echo $category === $item ? 'selected' : ''; ?>
                    >
                        <?php echo e($item); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> Search
            </button>

        </form>

        <a href="directory.php" class="reset-btn">
            <i class="fas fa-refresh"></i> Reset Filters
        </a>

    </div>

    <!-- Contact List -->

    <h3 class="section-title">
        <i class="fas fa-users"></i>
        Society Contacts
    </h3>

    <div class="contact-grid">

        <?php if (count($contacts) > 0): ?>

            <?php foreach ($contacts as $contact): ?>

                <div class="contact-card">

                    <div class="contact-header">

                        <div class="contact-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>

                        <div>
                            <h3 class="contact-name">
                                <?php echo e($contact['contact_name']); ?>
                            </h3>

                            <span class="category">
                                <?php echo e($contact['category']); ?>
                            </span>
                        </div>

                    </div>

                    <div class="contact-details">

                        <p>
                            <i class="fas fa-phone"></i>
                            <?php echo e($contact['phone']); ?>
                        </p>

                        <?php if (!empty($contact['email'])): ?>
                            <p>
                                <i class="fas fa-envelope"></i>
                                <?php echo e($contact['email']); ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($contact['address'])): ?>
                            <p>
                                <i class="fas fa-location-dot"></i>
                                <?php echo e($contact['address']); ?>
                            </p>
                        <?php endif; ?>

                    </div>

                    <div class="contact-actions">

                        <a class="action-btn"
                           href="tel:<?php echo e($contact['phone']); ?>">
                            <i class="fas fa-phone"></i> Call
                        </a>

                        <?php if (!empty($contact['email'])): ?>

                            <a class="action-btn email"
                               href="mailto:<?php echo e($contact['email']); ?>">
                                <i class="fas fa-envelope"></i> Email
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                <i class="fas fa-address-book"></i>
                <h3>No Contacts Found</h3>
                <p>No directory contacts match your search.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
