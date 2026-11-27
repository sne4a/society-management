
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

// ADD FAMILY MEMBER
if (isset($_POST['add_member'])) {

    $resident_id = (int)$_POST['resident_id'];
    $member_name = trim($_POST['member_name']);
    $relation = trim($_POST['relation']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    if (
        $resident_id <= 0 ||
        $member_name === "" ||
        $relation === ""
    ) {
        $message = "Please fill all required fields.";
        $message_type = "error";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO family_members
            (resident_id, member_name, relation, phone, email)
            VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "issss",
            $resident_id,
            $member_name,
            $relation,
            $phone,
            $email
        );

        if (mysqli_stmt_execute($stmt)) {
            $message = "Family member added successfully!";
            $message_type = "success";
        } else {
            $message = "Error adding family member: " .
                       mysqli_stmt_error($stmt);
            $message_type = "error";
        }

        mysqli_stmt_close($stmt);
    }
}

// FETCH RESIDENTS FOR DROPDOWN
$residents = mysqli_query(
    $conn,
    "SELECT id, name, flat_number
     FROM residents
     ORDER BY name ASC"
);

// FETCH FAMILY MEMBERS
$members = mysqli_query(
    $conn,
    "SELECT
        fm.id,
        fm.member_name,
        fm.relation,
        fm.phone,
        fm.email,
        r.name AS resident_name,
        r.flat_number
     FROM family_members fm
     JOIN residents r ON fm.resident_id = r.id
     ORDER BY fm.id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Family Members | Society Admin</title>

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
            <h4><?= htmlspecialchars($admin_name) ?></h4>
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

        <a href="family-members.php" class="menu-link active">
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

        <a href="events.php" class="menu-link">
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

    <div class="page-heading">
        <h2>Family Members</h2>
        <p>Manage family members registered under society residents.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- ADD FAMILY MEMBER FORM -->
    <div class="form-card">

        <h3>➕ Add Family Member</h3>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Select Resident *</label>

                    <select name="resident_id" required>
                        <option value="">-- Select Resident --</option>

                        <?php if ($residents): ?>
                            <?php while ($resident = mysqli_fetch_assoc($residents)): ?>

                                <option value="<?= (int)$resident['id'] ?>">
                                    <?= htmlspecialchars($resident['name']) ?>
                                    - Flat <?= htmlspecialchars($resident['flat_number']) ?>
                                </option>

                            <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Family Member Name *</label>
                    <input
                        type="text"
                        name="member_name"
                        placeholder="Enter full name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Relationship *</label>

                    <select name="relation" required>
                        <option value="">-- Select Relationship --</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Husband">Husband</option>
                        <option value="Wife">Wife</option>
                        <option value="Son">Son</option>
                        <option value="Daughter">Daughter</option>
                        <option value="Brother">Brother</option>
                        <option value="Sister">Sister</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input
                        type="tel"
                        name="phone"
                        placeholder="Enter phone number"
                    >
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        placeholder="Enter email address"
                    >
                </div>

            </div>

            <button type="submit" name="add_member" class="add-btn">
                Add Family Member
            </button>

        </form>

    </div>

    <!-- FAMILY MEMBERS TABLE -->
    <div class="table-card">

        <h3>👨‍👩‍👧 Family Members List</h3>

        <div class="table-wrapper">

            <table class="member-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Member Name</th>
                        <th>Relationship</th>
                        <th>Resident Name</th>
                        <th>Flat Number</th>
                        <th>Phone</th>
                        <th>Email</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($members && mysqli_num_rows($members) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($members)): ?>

                            <tr>
                                <td><?= (int)$row['id'] ?></td>

                                <td>
                                    <?= htmlspecialchars($row['member_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['relation']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['resident_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['flat_number']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['phone'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['email'] ?? '') ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-message">
                                No family members found.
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
