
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

$resident_id = $_SESSION['resident_id'] ?? $_SESSION['user_id'];
$resident_name = $_SESSION['name'] ?? 'Resident';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = '';
$message_type = '';

// ADD FAMILY MEMBER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please try again.";
        $message_type = "error";
    } else {
        $member_name = trim($_POST['member_name'] ?? '');
        $relation = trim($_POST['relation'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($member_name === '' || $relation === '') {
            $message = "Name and relationship are required.";
            $message_type = "error";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
            $message_type = "error";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO family_members
                (resident_id, member_name, relation, phone, email)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "issss",
                $resident_id,
                $member_name,
                $relation,
                $phone,
                $email
            );

            if ($stmt->execute()) {
                header("Location: family-members.php?success=added");
                exit;
            } else {
                $message = "Unable to add family member.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }
}

// DELETE FAMILY MEMBER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_member'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please try again.";
        $message_type = "error";
    } else {
        $member_id = (int)($_POST['member_id'] ?? 0);

        // Only delete a family member belonging to this resident
        $stmt = $conn->prepare("
            DELETE FROM family_members
            WHERE id = ? AND resident_id = ?
        ");

        $stmt->bind_param("ii", $member_id, $resident_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            header("Location: family-members.php?success=deleted");
            exit;
        } else {
            $message = "Family member not found.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

// SUCCESS MESSAGES
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') {
        $message = "Family member added successfully!";
        $message_type = "success";
    } elseif ($_GET['success'] === 'deleted') {
        $message = "Family member deleted successfully!";
        $message_type = "success";
    }
}

// FETCH ONLY LOGGED-IN RESIDENT'S FAMILY MEMBERS
$stmt = $conn->prepare("
    SELECT id, member_name, relation, phone, email, created_at
    FROM family_members
    WHERE resident_id = ?
    ORDER BY id DESC
");

$stmt->bind_param("i", $resident_id);
$stmt->execute();
$members = $stmt->get_result();

$total_members = $members->num_rows;

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Family Members | Society Hub</title>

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

/* SIDEBAR */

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

/* MAIN CONTENT */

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
    margin-bottom: 22px;
}

.page-heading h1 {
    margin: 0 0 7px;
    font-size: 26px;
}

.page-heading p {
    color: #64748b;
    margin: 0;
}

/* STAT CARD */

.stats-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.stats-icon {
    width: 55px;
    height: 55px;
    border-radius: 10px;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.stats-card h3 {
    margin: 0 0 6px;
    font-size: 24px;
}

.stats-card p {
    margin: 0;
    color: #64748b;
}

/* CONTENT CARD */

.content-card {
    background: white;
    padding: 24px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.card-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.card-heading h2 {
    margin: 0;
    font-size: 19px;
}

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    outline: none;
    font-size: 14px;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #2563eb;
}

.btn {
    border: none;
    padding: 12px 18px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
}

.btn-primary {
    background: #2563eb;
    color: white;
}

.btn-primary:hover {
    background: #1d4ed8;
}

.btn-danger {
    background: #fee2e2;
    color: #b91c1c;
}

.form-action {
    margin-top: 20px;
}

/* TABLE */

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.member-icon {
    width: 36px;
    height: 36px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    background: #dbeafe;
    color: #2563eb;
    border-radius: 50%;
    margin-right: 8px;
}

.alert {
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.alert.success {
    background: #dcfce7;
    color: #166534;
}

.alert.error {
    background: #fee2e2;
    color: #991b1b;
}

.empty-state {
    text-align: center;
    padding: 35px;
    color: #64748b;
}

.empty-state i {
    font-size: 38px;
    margin-bottom: 12px;
    color: #94a3b8;
}

@media(max-width: 800px) {
    .sidebar {
        width: 210px;
    }

    .main-content {
        margin-left: 210px;
        padding: 15px;
    }

    .form-grid {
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
        flex-wrap: wrap;
        gap: 10px;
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

    <a href="profile.php">
        <i class="fas fa-user"></i> My Profile
    </a>

    <a href="flat-information.php">
        <i class="fas fa-house"></i> Flat Information
    </a>

    <a href="family-members.php" class="active">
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

        <h2>Family Members</h2>

        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            Welcome, <?php echo e($resident_name); ?>
        </div>

    </div>

    <div class="page-heading">
        <h1>My Family Members</h1>
        <p>Manage the family members registered under your flat.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert <?php echo e($message_type); ?>">
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <!-- TOTAL FAMILY MEMBERS -->

    <div class="stats-card">

        <div class="stats-icon">
            <i class="fas fa-users"></i>
        </div>

        <div>
            <h3><?php echo $total_members; ?></h3>
            <p>Total Family Members</p>
        </div>

    </div>

    <!-- ADD FAMILY MEMBER FORM -->

    <div class="content-card">

        <div class="card-heading">
            <h2><i class="fas fa-user-plus"></i> Add Family Member</h2>
        </div>

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
                   value="<?php echo e($_SESSION['csrf_token']); ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Member Name *</label>
                    <input type="text"
                           name="member_name"
                           placeholder="Enter full name"
                           maxlength="100"
                           required>
                </div>

                <div class="form-group">
                    <label>Relationship *</label>

                    <select name="relation" required>
                        <option value="">Select Relationship</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Husband">Husband</option>
                        <option value="Wife">Wife</option>
                        <option value="Son">Son</option>
                        <option value="Daughter">Daughter</option>
                        <option value="Brother">Brother</option>
                        <option value="Sister">Sister</option>
                        <option value="Grandfather">Grandfather</option>
                        <option value="Grandmother">Grandmother</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel"
                           name="phone"
                           placeholder="Enter phone number"
                           maxlength="20">
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email"
                           name="email"
                           placeholder="Enter email address"
                           maxlength="150">
                </div>

            </div>

            <div class="form-action">
                <button type="submit" name="add_member"
                        class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Family Member
                </button>
            </div>

        </form>

    </div>

    <!-- FAMILY MEMBERS TABLE -->

    <div class="content-card">

        <div class="card-heading">
            <h2><i class="fas fa-list"></i> Family Members List</h2>
        </div>

        <?php if ($total_members > 0): ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Relationship</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php while ($member = $members->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <span class="member-icon">
                                <i class="fas fa-user"></i>
                            </span>
                            <?php echo e($member['member_name']); ?>
                        </td>

                        <td><?php echo e($member['relation']); ?></td>

                        <td><?php echo e($member['phone'] ?: 'Not provided'); ?></td>

                        <td><?php echo e($member['email'] ?: 'Not provided'); ?></td>

                        <td>
                            <form method="POST"
                                  action=""
                                  onsubmit="return confirm('Are you sure you want to delete this family member?');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                                <input type="hidden"
                                       name="member_id"
                                       value="<?php echo (int)$member['id']; ?>">

                                <button type="submit"
                                        name="delete_member"
                                        class="btn btn-danger">
                                    <i class="fas fa-trash"></i> Delete
                                </button>

                            </form>
                        </td>

                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>

        </div>

        <?php else: ?>

            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No Family Members Found</h3>
                <p>You have not added any family members yet.</p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
