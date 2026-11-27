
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

// CSRF protection
if (empty($_SESSION['vehicle_csrf'])) {
    $_SESSION['vehicle_csrf'] = bin2hex(random_bytes(32));
}

$allowed_types = ['Two Wheeler', 'Four Wheeler', 'Other'];

// Add or update vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    (isset($_POST['add_vehicle']) || isset($_POST['update_vehicle']))) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['vehicle_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $vehicle_type = trim($_POST['vehicle_type'] ?? '');
        $vehicle_number = strtoupper(trim($_POST['vehicle_number'] ?? ''));
        $vehicle_model = trim($_POST['vehicle_model'] ?? '');
        $parking_slot = trim($_POST['parking_slot'] ?? '');

        if (
            $vehicle_type === '' ||
            $vehicle_number === '' ||
            $vehicle_model === ''
        ) {
            $error = "Please fill in all required fields.";
        } elseif (!in_array($vehicle_type, $allowed_types, true)) {
            $error = "Please select a valid vehicle type.";
        } elseif (
            strlen($vehicle_number) > 30 ||
            strlen($vehicle_model) > 100 ||
            strlen($parking_slot) > 50
        ) {
            $error = "One or more fields exceed the allowed length.";
        } else {

            if (isset($_POST['add_vehicle'])) {

                $stmt = $conn->prepare(
                    "INSERT INTO vehicles
                    (resident_id, vehicle_type, vehicle_number, vehicle_model, parking_slot)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "issss",
                    $resident_id,
                    $vehicle_type,
                    $vehicle_number,
                    $vehicle_model,
                    $parking_slot
                );

                if ($stmt->execute()) {
                    $message = "Vehicle registered successfully.";
                } elseif ($conn->errno === 1062) {
                    $error = "This vehicle registration number is already registered.";
                } else {
                    $error = "Unable to register vehicle. Please try again.";
                }

                $stmt->close();

            } else {

                $vehicle_id = (int)($_POST['vehicle_id'] ?? 0);

                $stmt = $conn->prepare(
                    "UPDATE vehicles
                     SET vehicle_type = ?, vehicle_number = ?,
                         vehicle_model = ?, parking_slot = ?
                     WHERE id = ? AND resident_id = ?"
                );

                $stmt->bind_param(
                    "ssssii",
                    $vehicle_type,
                    $vehicle_number,
                    $vehicle_model,
                    $parking_slot,
                    $vehicle_id,
                    $resident_id
                );

                if ($stmt->execute() && $stmt->affected_rows >= 0) {
                    $message = "Vehicle details updated successfully.";
                } elseif ($conn->errno === 1062) {
                    $error = "This vehicle registration number is already registered.";
                } else {
                    $error = "Unable to update vehicle.";
                }

                $stmt->close();
            }
        }
    }
}

// Delete vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_vehicle'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['vehicle_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $vehicle_id = (int)($_POST['vehicle_id'] ?? 0);

        $stmt = $conn->prepare(
            "DELETE FROM vehicles WHERE id = ? AND resident_id = ?"
        );

        $stmt->bind_param("ii", $vehicle_id, $resident_id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "Vehicle deleted successfully.";
        } else {
            $error = "Vehicle could not be deleted.";
        }

        $stmt->close();
    }
}

// Fetch current resident's vehicles
$stmt = $conn->prepare(
    "SELECT * FROM vehicles
     WHERE resident_id = ?
     ORDER BY id DESC"
);

$stmt->bind_param("i", $resident_id);
$stmt->execute();

$result = $stmt->get_result();

$vehicles = [];

while ($row = $result->fetch_assoc()) {
    $vehicles[] = $row;
}

$stmt->close();

$total_vehicles = count($vehicles);
$two_wheelers = 0;
$four_wheelers = 0;

foreach ($vehicles as $vehicle) {
    if ($vehicle['vehicle_type'] === 'Two Wheeler') {
        $two_wheelers++;
    } elseif ($vehicle['vehicle_type'] === 'Four Wheeler') {
        $four_wheelers++;
    }
}

// Fetch vehicle for editing
$edit_vehicle = null;

if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM vehicles
         WHERE id = ? AND resident_id = ?"
    );

    $stmt->bind_param("ii", $edit_id, $resident_id);
    $stmt->execute();

    $edit_vehicle = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Vehicles | Society Hub</title>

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

/* Card */

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    margin-bottom: 25px;
}

.card h3 {
    margin-bottom: 20px;
}

/* Form */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

label {
    font-size: 14px;
    font-weight: 600;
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

.submit-btn {
    background: #2563eb;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    margin-top: 20px;
}

.cancel-link {
    display: inline-block;
    margin-top: 20px;
    margin-left: 10px;
    color: #64748b;
    text-decoration: none;
}

/* Table */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    font-size: 14px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.type-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #dbeafe;
    color: #1e40af;
    font-size: 12px;
}

.edit-btn, .delete-btn {
    padding: 8px 11px;
    border: none;
    border-radius: 5px;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 12px;
}

.edit-btn {
    background: #2563eb;
}

.delete-btn {
    background: #dc2626;
}

.action-form {
    display: inline-block;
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

.empty {
    text-align: center;
    padding: 35px;
    color: #64748b;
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

    .stats, .form-grid {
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

    <a href="vehicles.php" class="active">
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
        <h2>My Vehicles</h2>
        <p>Welcome, <?php echo e($resident_name); ?>. Manage your registered vehicles.</p>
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
            <i class="fas fa-car"></i>
            <h3><?php echo $total_vehicles; ?></h3>
            <p>Total Vehicles</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-motorcycle"></i>
            <h3><?php echo $two_wheelers; ?></h3>
            <p>Two Wheelers</p>
        </div>

        <div class="stat-card">
            <i class="fas fa-car-side"></i>
            <h3><?php echo $four_wheelers; ?></h3>
            <p>Four Wheelers</p>
        </div>

    </div>

    <!-- Add/Edit Vehicle Form -->

    <div class="card">

        <h3>
            <i class="fas fa-car"></i>
            <?php echo $edit_vehicle ? 'Update Vehicle Details' : 'Register New Vehicle'; ?>
        </h3>

        <form method="POST" action="vehicles.php">

            <input type="hidden" name="csrf_token"
            value="<?php echo e($_SESSION['vehicle_csrf']); ?>">

            <?php if ($edit_vehicle): ?>
                <input type="hidden" name="vehicle_id"
                value="<?php echo (int)$edit_vehicle['id']; ?>">
            <?php endif; ?>

            <div class="form-grid">

                <div class="form-group">
                    <label>Vehicle Type</label>

                    <select name="vehicle_type" required>
                        <option value="">Select Vehicle Type</option>

                        <option value="Two Wheeler"
                        <?php echo ($edit_vehicle['vehicle_type'] ?? '') === 'Two Wheeler' ? 'selected' : ''; ?>>
                            Two Wheeler
                        </option>

                        <option value="Four Wheeler"
                        <?php echo ($edit_vehicle['vehicle_type'] ?? '') === 'Four Wheeler' ? 'selected' : ''; ?>>
                            Four Wheeler
                        </option>

                        <option value="Other"
                        <?php echo ($edit_vehicle['vehicle_type'] ?? '') === 'Other' ? 'selected' : ''; ?>>
                            Other
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Registration Number</label>

                    <input type="text"
                    name="vehicle_number"
                    maxlength="30"
                    placeholder="e.g. CG04AB1234"
                    value="<?php echo e($edit_vehicle['vehicle_number'] ?? ''); ?>"
                    required>
                </div>

                <div class="form-group">
                    <label>Vehicle Model</label>

                    <input type="text"
                    name="vehicle_model"
                    maxlength="100"
                    placeholder="Enter vehicle model"
                    value="<?php echo e($edit_vehicle['vehicle_model'] ?? ''); ?>"
                    required>
                </div>

                <div class="form-group">
                    <label>Parking Slot</label>

                    <input type="text"
                    name="parking_slot"
                    maxlength="50"
                    placeholder="e.g. P-101"
                    value="<?php echo e($edit_vehicle['parking_slot'] ?? ''); ?>">
                </div>

            </div>

            <button type="submit"
            name="<?php echo $edit_vehicle ? 'update_vehicle' : 'add_vehicle'; ?>"
            class="submit-btn">

                <i class="fas fa-save"></i>

                <?php echo $edit_vehicle ? 'Update Vehicle' : 'Register Vehicle'; ?>

            </button>

            <?php if ($edit_vehicle): ?>
                <a href="vehicles.php" class="cancel-link">
                    Cancel
                </a>
            <?php endif; ?>

        </form>

    </div>

    <!-- Vehicle Records -->

    <div class="card">

        <h3>
            <i class="fas fa-list"></i>
            My Registered Vehicles
        </h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Vehicle Type</th>
                        <th>Registration Number</th>
                        <th>Vehicle Model</th>
                        <th>Parking Slot</th>
                        <th>Registration Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total_vehicles > 0): ?>

                    <?php foreach ($vehicles as $vehicle): ?>

                    <tr>

                        <td>VEH-<?php echo (int)$vehicle['id']; ?></td>

                        <td>
                            <span class="type-badge">
                                <?php echo e($vehicle['vehicle_type']); ?>
                            </span>
                        </td>

                        <td>
                            <strong><?php echo e($vehicle['vehicle_number']); ?></strong>
                        </td>

                        <td><?php echo e($vehicle['vehicle_model']); ?></td>

                        <td><?php echo e($vehicle['parking_slot'] ?: 'Not Assigned'); ?></td>

                        <td>
                            <?php echo e(date('d M Y', strtotime($vehicle['created_at']))); ?>
                        </td>

                        <td>

                            <a href="vehicles.php?edit=<?php echo (int)$vehicle['id']; ?>"
                            class="edit-btn">
                                <i class="fas fa-edit"></i> Edit
                            </a>

                            <form method="POST"
                            class="action-form"
                            onsubmit="return confirm('Are you sure you want to delete this vehicle?');">

                                <input type="hidden" name="csrf_token"
                                value="<?php echo e($_SESSION['vehicle_csrf']); ?>">

                                <input type="hidden" name="vehicle_id"
                                value="<?php echo (int)$vehicle['id']; ?>">

                                <button type="submit"
                                name="delete_vehicle"
                                class="delete-btn">
                                    <i class="fas fa-trash"></i> Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            <i class="fas fa-car fa-2x"></i>
                            <p style="margin-top:12px;">No vehicles registered yet.</p>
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
