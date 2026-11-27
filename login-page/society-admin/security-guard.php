
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Society Admin Authentication
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['guard_csrf'])) {
    $_SESSION['guard_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

$uploadDir = dirname(__DIR__) . '/uploads/security_guards/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['guard_csrf'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST['action'] ?? '';

        // REGISTER NEW SECURITY GUARD
        if ($action === 'add_guard') {

            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $joiningDate = trim($_POST['joining_date'] ?? '');
            $password = $_POST['password'] ?? '';

            if (
                $name === '' ||
                $email === '' ||
                $phone === '' ||
                $joiningDate === '' ||
                $password === ''
            ) {
                $error = "Please fill in all required fields.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } elseif (strlen($password) < 8) {
                $error = "Password must contain at least 8 characters.";
            } elseif (
                !isset($_FILES['photo']) ||
                $_FILES['photo']['error'] !== UPLOAD_ERR_OK
            ) {
                $error = "Please upload a valid guard photograph.";
            } elseif ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
                $error = "Photo size must not exceed 2 MB.";
            } else {

                // Validate actual image type
                $imageInfo = getimagesize($_FILES['photo']['tmp_name']);

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($_FILES['photo']['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (
                    !$imageInfo ||
                    !isset($allowedTypes[$mimeType])
                ) {
                    $error = "Only JPG, PNG and WEBP photographs are allowed.";
                } else {

                    $extension = $allowedTypes[$mimeType];
                    $photoName = bin2hex(random_bytes(16)) . '.' . $extension;
                    $photoPath = $uploadDir . $photoName;

                    // Check duplicate email
                    $check = $conn->prepare(
                        "SELECT id FROM security_guards WHERE email = ?"
                    );
                    $check->bind_param("s", $email);
                    $check->execute();
                    $existing = $check->get_result();

                    if ($existing->num_rows > 0) {
                        $error = "This email is already registered.";
                    } elseif (!move_uploaded_file(
                        $_FILES['photo']['tmp_name'],
                        $photoPath
                    )) {
                        $error = "Unable to upload photograph.";
                    } else {

                        $hashedPassword = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        $stmt = $conn->prepare("
                            INSERT INTO security_guards
                            (name, email, phone, address, photo, joining_date, password)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");

                        $stmt->bind_param(
                            "sssssss",
                            $name,
                            $email,
                            $phone,
                            $address,
                            $photoName,
                            $joiningDate,
                            $hashedPassword
                        );

                        if ($stmt->execute()) {

                            $newId = $conn->insert_id;
                            $guardCode = 'SG-' . str_pad(
                                (string)$newId,
                                4,
                                '0',
                                STR_PAD_LEFT
                            );

                            $update = $conn->prepare("
                                UPDATE security_guards
                                SET guard_code = ?
                                WHERE id = ?
                            ");

                            $update->bind_param("si", $guardCode, $newId);
                            $update->execute();
                            $update->close();

                            $message = "Security guard registered successfully. Guard ID: " . $guardCode;

                        } else {
                            if (file_exists($photoPath)) {
                                unlink($photoPath);
                            }

                            $error = "Unable to register guard. Please check the entered details.";
                        }

                        $stmt->close();
                    }

                    $check->close();
                }
            }
        }

        // ACTIVATE / DEACTIVATE GUARD
        if ($action === 'change_status') {

            $guardId = (int)($_POST['guard_id'] ?? 0);
            $newStatus = $_POST['new_status'] ?? '';

            if ($guardId > 0 && in_array($newStatus, ['Active', 'Inactive'], true)) {

                $update = $conn->prepare("
                    UPDATE security_guards
                    SET status = ?
                    WHERE id = ?
                ");

                $update->bind_param("si", $newStatus, $guardId);

                if ($update->execute() && $update->affected_rows >= 0) {
                    $message = "Guard status updated successfully.";
                } else {
                    $error = "Unable to update guard status.";
                }

                $update->close();

            } else {
                $error = "Invalid guard details.";
            }
        }
    }
}

// Fetch all guards
$guards = $conn->query("
    SELECT id, guard_code, name, email, phone, photo,
           joining_date, status
    FROM security_guards
    ORDER BY id DESC
");

$adminName = $_SESSION['name'] ?? 'Society Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Security Guards | Society Hub</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: #f4f6fb;
    color: #263238;
}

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

.main {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 15px;
}

.topbar h2 {
    font-size: 24px;
}

.admin-info {
    background: white;
    padding: 11px 18px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
    font-size: 14px;
}

.page-heading {
    margin-bottom: 22px;
}

.page-heading h3 {
    font-size: 21px;
    margin-bottom: 5px;
}

.page-heading p {
    color: #64748b;
    font-size: 13px;
}

.card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
    margin-bottom: 25px;
}

.card h3 {
    font-size: 18px;
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 17px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    font-size: 13px;
    font-weight: 500;
}

input, textarea {
    width: 100%;
    padding: 11px 13px;
    border: 1px solid #dbe1ea;
    border-radius: 7px;
    outline: none;
    font-size: 13px;
}

input:focus, textarea:focus {
    border-color: #2563eb;
}

textarea {
    min-height: 80px;
    resize: vertical;
}

.help {
    color: #64748b;
    font-size: 11px;
}

.btn {
    display: inline-block;
    border: none;
    padding: 11px 17px;
    background: #2563eb;
    color: white;
    border-radius: 7px;
    text-decoration: none;
    font-size: 13px;
    cursor: pointer;
}

.btn:hover {
    background: #1d4ed8;
}

.btn-secondary {
    background: #64748b;
}

.btn-secondary:hover {
    background: #475569;
}

.btn-danger {
    background: #dc2626;
}

.btn-success {
    background: #15803d;
}

.alert {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}

th, td {
    padding: 13px 12px;
    text-align: left;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.guard-photo {
    width: 48px;
    height: 48px;
    border-radius: 8px;
    object-fit: cover;
}

.status {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.status.active {
    background: #dcfce7;
    color: #15803d;
}

.status.inactive {
    background: #fee2e2;
    color: #b91c1c;
}

.action-buttons {
    display: flex;
    gap: 7px;
    align-items: center;
}

.action-buttons form {
    display: inline;
}

.small-btn {
    padding: 7px 10px;
    font-size: 11px;
}

@media(max-width: 900px) {
    .form-grid {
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

    .topbar {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <i class="fas fa-building"></i> Society Hub
    </div>

    <a href="society_admin.php">
        <i class="fas fa-home"></i> Dashboard
    </a>

    <a href="residents.php">
        <i class="fas fa-users"></i> Residents
    </a>

    <a href="family-members.php">
        <i class="fas fa-user-group"></i> Family Members
    </a>

    <a href="security-guards.php" class="active">
        <i class="fas fa-user-shield"></i> Security Guards
    </a>

    <a href="maintenance.php">
        <i class="fas fa-money-bill"></i> Maintenance
    </a>

    <a href="complaints.php">
        <i class="fas fa-comment-dots"></i> Complaints
    </a>

    <a href="../logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

</aside>

<main class="main">

    <div class="topbar">
        <h2>Security Guards</h2>

        <div class="admin-info">
            <i class="fas fa-user-shield"></i>
            <?php echo e($adminName); ?>
        </div>
    </div>

    <div class="page-heading">
        <h3>Security Guard Management</h3>
        <p>Register guards, upload photographs and generate staff ID cards.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert success">
            <i class="fas fa-check-circle"></i>
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <!-- ADD GUARD FORM -->

    <section class="card">

        <h3>
            <i class="fas fa-user-plus"></i>
            Register New Security Guard
        </h3>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
                   value="<?php echo e($_SESSION['guard_csrf']); ?>">

            <input type="hidden" name="action" value="add_guard">

            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" maxlength="100" required>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" maxlength="150" required>
                </div>

                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" maxlength="20" required>
                </div>

                <div class="form-group">
                    <label>Joining Date *</label>
                    <input type="date" name="joining_date" required>
                </div>

                <div class="form-group">
                    <label>Login Password *</label>
                    <input type="password" name="password" minlength="8" required>
                    <span class="help">Use at least 8 characters. Share credentials securely with the guard.</span>
                </div>

                <div class="form-group">
                    <label>Guard Photograph *</label>
                    <input type="file" name="photo"
                           accept=".jpg,.jpeg,.png,.webp" required>
                    <span class="help">JPG, PNG or WEBP. Maximum size: 2 MB.</span>
                </div>

                <div class="form-group full">
                    <label>Address</label>
                    <textarea name="address" placeholder="Enter guard's address"></textarea>
                </div>

                <div class="form-group full">
                    <button type="submit" class="btn">
                        <i class="fas fa-id-card"></i>
                        Register Guard & Generate ID
                    </button>
                </div>

            </div>

        </form>

    </section>

    <!-- GUARD LIST -->

    <section class="card">

        <h3>
            <i class="fas fa-users"></i>
            Registered Security Guards
        </h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Guard ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Joining Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($guards && $guards->num_rows > 0): ?>

                    <?php while ($guard = $guards->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <img
                                    src="../uploads/security_guards/<?php echo rawurlencode($guard['photo']); ?>"
                                    class="guard-photo"
                                    alt="Guard photograph"
                                >
                            </td>

                            <td>
                                <strong><?php echo e($guard['guard_code']); ?></strong>
                            </td>

                            <td><?php echo e($guard['name']); ?></td>

                            <td><?php echo e($guard['email']); ?></td>

                            <td><?php echo e($guard['phone']); ?></td>

                            <td>
                                <?php echo date('d M Y', strtotime($guard['joining_date'])); ?>
                            </td>

                            <td>
                                <span class="status <?php echo strtolower($guard['status']); ?>">
                                    <?php echo e($guard['status']); ?>
                                </span>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a
                                        href="guard-id-card.php?id=<?php echo (int)$guard['id']; ?>"
                                        class="btn small-btn"
                                    >
                                        <i class="fas fa-id-card"></i> ID Card
                                    </a>

                                    <form method="POST">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo e($_SESSION['guard_csrf']); ?>">

                                        <input type="hidden" name="action"
                                               value="change_status">

                                        <input type="hidden" name="guard_id"
                                               value="<?php echo (int)$guard['id']; ?>">

                                        <?php if ($guard['status'] === 'Active'): ?>

                                            <input type="hidden" name="new_status" value="Inactive">

                                            <button type="submit" class="btn btn-danger small-btn">
                                                Deactivate
                                            </button>

                                        <?php else: ?>

                                            <input type="hidden" name="new_status" value="Active">

                                            <button type="submit" class="btn btn-success small-btn">
                                                Activate
                                            </button>

                                        <?php endif; ?>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" style="text-align:center;padding:30px;">
                            No security guards registered yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
