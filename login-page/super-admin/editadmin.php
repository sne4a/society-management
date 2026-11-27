
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Super Admin Authentication
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'super_admin'
) {
    header("Location: ../index.php");
    exit;
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Check Administrator ID
if (!isset($_GET['id']) || !ctype_digit((string)$_GET['id'])) {
    header("Location: manageadmin.php");
    exit;
}

$id = (int)$_GET['id'];

$message = "";
$message_type = "";

// Fetch Administrator
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM admins WHERE id = ?"
);

if (!$stmt) {
    die("Database Error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$admin) {
    die("Administrator not found!");
}

// Fetch Societies
$societyQuery = mysqli_query(
    $conn,
    "SELECT id, society_name FROM societies ORDER BY society_name ASC"
);

if (!$societyQuery) {
    die("Society Query Error: " . mysqli_error($conn));
}

// Update Administrator
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $society_id = $_POST['society_id'] ?? '';
    $status = trim($_POST['status'] ?? '');

    $allowed_status = ['Active', 'Pending', 'Inactive'];

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $phone === '' ||
        !ctype_digit((string)$society_id) ||
        !in_array($status, $allowed_status, true)
    ) {
        $message = "Please enter valid details in all fields.";
        $message_type = "error";

    } else {

        $society_id = (int)$society_id;

        // Verify selected society exists
        $checkSociety = mysqli_prepare(
            $conn,
            "SELECT id FROM societies WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $checkSociety,
            "i",
            $society_id
        );

        mysqli_stmt_execute($checkSociety);

        $societyResult = mysqli_stmt_get_result($checkSociety);
        $societyExists = mysqli_num_rows($societyResult) > 0;

        mysqli_stmt_close($checkSociety);

        if (!$societyExists) {

            $message = "Selected society does not exist.";
            $message_type = "error";

        } else {

            $update = mysqli_prepare(
                $conn,
                "UPDATE admins
                 SET name = ?,
                     email = ?,
                     phone = ?,
                     society_id = ?,
                     status = ?
                 WHERE id = ?"
            );

            if (!$update) {
                die("Update Query Error: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $update,
                "sssisi",
                $name,
                $email,
                $phone,
                $society_id,
                $status,
                $id
            );

            if (mysqli_stmt_execute($update)) {

                mysqli_stmt_close($update);

                header("Location: manageadmin.php?updated=success");
                exit;

            } else {

                $message = "Update failed: " . mysqli_stmt_error($update);
                $message_type = "error";

                mysqli_stmt_close($update);
            }
        }
    }

    // Keep submitted values
    $admin['name'] = $name;
    $admin['email'] = $email;
    $admin['phone'] = $phone;
    $admin['society_id'] = $society_id;
    $admin['status'] = $status;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Administrator | Society Hub</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: #f4f6fb;
    color: #263247;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    background: #172554;
    color: white;
    padding: 25px 18px;
}

.logo {
    font-size: 23px;
    font-weight: 700;
    margin-bottom: 35px;
}

.logo i {
    color: #60a5fa;
    margin-right: 8px;
}

.sidebar h4 {
    font-size: 11px;
    color: #94a3b8;
    margin: 20px 10px 12px;
}

.sidebar a {
    display: flex;
    align-items: center;
    text-decoration: none;
    color: #cbd5e1;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 6px;
    font-size: 13px;
}

.sidebar a i {
    margin-right: 12px;
    font-size: 17px;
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
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h2 {
    font-size: 23px;
}

.topbar p {
    font-size: 12px;
    color: #64748b;
    margin-top: 5px;
}

.back-btn {
    text-decoration: none;
    background: white;
    color: #2563eb;
    padding: 10px 15px;
    border-radius: 7px;
    font-size: 12px;
    border: 1px solid #dbeafe;
}

.form-panel {
    background: white;
    padding: 30px;
    border-radius: 12px;
    max-width: 850px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.form-panel h3 {
    font-size: 17px;
    margin-bottom: 8px;
}

.subtitle {
    color: #64748b;
    font-size: 12px;
    margin-bottom: 25px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 8px;
}

.form-group input,
.form-group select {
    padding: 12px;
    border: 1px solid #dbe2ea;
    border-radius: 7px;
    outline: none;
    font-size: 12px;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #2563eb;
}

.form-actions {
    margin-top: 25px;
    display: flex;
    gap: 12px;
}

.update-btn {
    background: #2563eb;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 12px;
}

.cancel-btn {
    background: #f1f5f9;
    color: #475569;
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 12px;
}

.message {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 12px;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
}

@media(max-width:768px) {

    .sidebar {
        width: 65px;
        padding: 20px 8px;
    }

    .logo {
        font-size: 0;
    }

    .logo i {
        font-size: 23px;
    }

    .sidebar h4,
    .sidebar a span {
        display: none;
    }

    .sidebar a {
        justify-content: center;
    }

    .sidebar a i {
        margin: 0;
    }

    .main {
        margin-left: 65px;
        padding: 18px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<div class="sidebar">

    <div class="logo">
        <i class="bi bi-buildings"></i> Society Hub
    </div>

    <h4>MAIN MENU</h4>

    <a href="dashboard.php">
        <i class="bi bi-grid"></i><span>Dashboard</span>
    </a>

    <a href="Manage.php">
        <i class="bi bi-buildings"></i><span>Manage Societies</span>
    </a>

    <a href="manageadmin.php" class="active">
        <i class="bi bi-person-badge"></i><span>Manage Administrators</span>
    </a>

    <a href="resident.php">
        <i class="bi bi-people"></i><span>Residents</span>
    </a>

    <h4>SYSTEM</h4>

    <a href="../logout.php">
        <i class="bi bi-box-arrow-right"></i><span>Logout</span>
    </a>

</div>

<div class="main">

    <div class="topbar">

        <div>
            <h2>Edit Administrator</h2>
            <p>Update administrator account information.</p>
        </div>

        <a href="manageadmin.php" class="back-btn">
            <i class="bi bi-arrow-left"></i> Back
        </a>

    </div>

    <div class="form-panel">

        <h3>
            <i class="bi bi-pencil-square"></i>
            Administrator Information
        </h3>

        <p class="subtitle">
            Edit the details of the selected administrator.
        </p>

        <?php if ($message): ?>
            <div class="message error">
                <?php echo clean($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Administrator Name</label>
                    <input
                        type="text"
                        name="name"
                        value="<?php echo clean($admin['name']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        value="<?php echo clean($admin['email']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input
                        type="text"
                        name="phone"
                        value="<?php echo clean($admin['phone']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Select Society</label>

                    <select name="society_id" required>

                        <option value="">Select Society</option>

                        <?php while ($society = mysqli_fetch_assoc($societyQuery)): ?>

                            <option
                                value="<?php echo (int)$society['id']; ?>"
                                <?php echo ((string)$admin['society_id'] === (string)$society['id']) ? 'selected' : ''; ?>
                            >
                                <?php echo clean($society['society_name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Account Status</label>

                    <select name="status" required>

                        <option value="Active"
                            <?php echo ($admin['status'] ?? '') === 'Active' ? 'selected' : ''; ?>>
                            Active
                        </option>

                        <option value="Pending"
                            <?php echo ($admin['status'] ?? '') === 'Pending' ? 'selected' : ''; ?>>
                            Pending
                        </option>

                        <option value="Inactive"
                            <?php echo ($admin['status'] ?? '') === 'Inactive' ? 'selected' : ''; ?>>
                            Inactive
                        </option>

                    </select>
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="update-btn">
                    <i class="bi bi-check-circle"></i>
                    Update Administrator
                </button>

                <a href="manageadmin.php" class="cancel-btn">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
