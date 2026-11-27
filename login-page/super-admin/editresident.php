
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

// Check Resident ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header("Location: resident.php");
    exit;
}

$id = (int)$_GET['id'];

$message = "";

// Fetch Resident from residents table
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, email, phone, flat_number, status
     FROM residents
     WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$resident = mysqli_fetch_assoc($result);

if (!$resident) {
    die("Resident not found!");
}

// Update Resident
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $flat_number = trim($_POST['flat_number'] ?? '');
    $status = trim($_POST['status'] ?? '');

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $phone === '' ||
        $flat_number === '' ||
        $status === ''
    ) {
        $message = "Please fill all fields correctly.";
    } else {

        $update = mysqli_prepare(
            $conn,
            "UPDATE residents
             SET name = ?,
                 email = ?,
                 phone = ?,
                 flat_number = ?,
                 status = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "sssssi",
            $name,
            $email,
            $phone,
            $flat_number,
            $status,
            $id
        );

        if (mysqli_stmt_execute($update)) {

            header("Location: resident.php?updated=success");
            exit;

        } else {
            $message = "Update failed: " . mysqli_stmt_error($update);
        }
    }

    $resident['name'] = $name;
    $resident['email'] = $email;
    $resident['phone'] = $phone;
    $resident['flat_number'] = $flat_number;
    $resident['status'] = $status;
}

function clean($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Resident | Society Hub</title>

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

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    background: #172554;
    color: white;
    position: fixed;
    padding: 25px 18px;
    top: 0;
    left: 0;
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

/* MAIN */

.main {
    margin-left: 250px;
    padding: 30px;
}

/* TOPBAR */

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
    color: #64748b;
    font-size: 12px;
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

/* FORM */

.form-panel {
    max-width: 850px;
    background: white;
    padding: 30px;
    border-radius: 12px;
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

.form-group input {
    padding: 12px;
    border: 1px solid #dbe2ea;
    border-radius: 7px;
    outline: none;
    font-size: 12px;
}

.form-group input:focus {
    border-color: #2563eb;
}

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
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
    background: #fee2e2;
    color: #b91c1c;
    padding: 12px;
    border-radius: 7px;
    font-size: 12px;
    margin-bottom: 20px;
}

/* RESPONSIVE */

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

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">
        <i class="bi bi-buildings"></i> Society Hub
    </div>

    <h4>MAIN MENU</h4>

    <a href="dashboard.php">
        <i class="bi bi-grid"></i>
        <span>Dashboard</span>
    </a>

    <a href="Manage.php">
        <i class="bi bi-buildings"></i>
        <span>Manage Societies</span>
    </a>

    <a href="manageadmin.php">
        <i class="bi bi-person-badge"></i>
        <span>Manage Administrators</span>
    </a>

    <a href="resident.php" class="active">
        <i class="bi bi-people"></i>
        <span>Residents</span>
    </a>

    <h4>SYSTEM</h4>

    <a href="../logout.php">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main">

    <div class="topbar">

        <div>
            <h2>Edit Resident</h2>
            <p>Update registered resident information.</p>
        </div>

        <a href="resident.php" class="back-btn">
            <i class="bi bi-arrow-left"></i>
            Back
        </a>

    </div>

    <div class="form-panel">

        <h3>
            <i class="bi bi-person-gear"></i>
            Resident Information
        </h3>

        <p class="subtitle">
            Edit the details of the selected resident.
        </p>

        <?php if ($message): ?>

            <div class="message">
                <?php echo clean($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">

                    <label>Resident Name</label>

                    <input
                        type="text"
                        name="full_name"
                        value="<?php echo clean($resident['name']); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        value="<?php echo clean($resident['email']); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Phone Number</label>

                    <input
                        type="text"
                        name="phone"
                        value="<?php echo clean($resident['phone'] ?? ''); ?>"
                        required
                    >

                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="update-btn">
                    <i class="bi bi-check-circle"></i>
                    Update Resident
                </button>

                <a href="resident.php" class="cancel-btn">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>