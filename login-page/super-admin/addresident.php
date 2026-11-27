
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Super Admin session protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'super_admin'
) {
    header("Location: ../index.php");
    exit;
}

$message = "";
$messageType = "";

$name = "";
$email = "";
$phone = "";
$flatNumber = "";
$societyId = "";
$status = "Active";

// Fetch societies for dropdown
$societies = mysqli_query(
    $conn,
    "SELECT id, society_name FROM societies ORDER BY society_name ASC"
);

// Add resident
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $flatNumber = trim($_POST['flat_number'] ?? '');
    $societyId = (int)($_POST['society_id'] ?? 0);
    $status = $_POST['status'] ?? 'Active';

    if (
        $name === '' ||
        $email === '' ||
        $phone === '' ||
        $flatNumber === '' ||
        $societyId <= 0
    ) {
        $message = "Please fill all required fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $message = "Please enter a valid phone number.";
        $messageType = "error";

    } elseif (!in_array($status, ['Active', 'Pending', 'Inactive'], true)) {
        $message = "Invalid resident status.";
        $messageType = "error";

    } else {

        // Verify society exists
        $checkSociety = mysqli_prepare(
            $conn,
            "SELECT id FROM societies WHERE id = ?"
        );

        mysqli_stmt_bind_param($checkSociety, "i", $societyId);
        mysqli_stmt_execute($checkSociety);
        $societyResult = mysqli_stmt_get_result($checkSociety);

        if (mysqli_num_rows($societyResult) === 0) {

            $message = "Selected society does not exist.";
            $messageType = "error";

        } else {

            // Check duplicate email within the same society
            $checkEmail = mysqli_prepare(
                $conn,
                "SELECT id FROM residents WHERE email = ? AND society_id = ?"
            );

            mysqli_stmt_bind_param(
                $checkEmail,
                "si",
                $email,
                $societyId
            );

            mysqli_stmt_execute($checkEmail);
            $emailResult = mysqli_stmt_get_result($checkEmail);

            if (mysqli_num_rows($emailResult) > 0) {

                $message = "This email is already registered in this society.";
                $messageType = "error";

            } else {

                // Insert resident into database
                $sql = "INSERT INTO residents
                        (society_id, name, email, phone, flat_number, status)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssss",
                    $societyId,
                    $name,
                    $email,
                    $phone,
                    $flatNumber,
                    $status
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: addresident.php?success=1");
                    exit;
                } else {
                    $message = "Unable to save resident. Please check your database table.";
                    $messageType = "error";
                }
            }
        }
    }
}

if (isset($_GET['success'])) {
    $message = "Resident added successfully!";
    $messageType = "success";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Resident | Society Hub</title>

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
            background: #172554;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 18px;
            overflow-y: auto;
        }

        .logo {
            font-size: 23px;
            font-weight: 700;
            margin-bottom: 35px;
            padding-left: 10px;
        }

        .logo i {
            color: #60a5fa;
            margin-right: 8px;
        }

        .sidebar h4 {
            font-size: 11px;
            color: #94a3b8;
            margin: 20px 10px 12px;
            letter-spacing: 1px;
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
            transition: 0.3s;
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

        .logout {
            margin-top: 30px;
            border-top: 1px solid #334155;
            padding-top: 15px;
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
        }

        .topbar h2 {
            font-size: 24px;
            font-weight: 600;
        }

        .topbar p {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        .back-btn {
            background: white;
            color: #334155;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 7px;
            font-size: 13px;
            border: 1px solid #e2e8f0;
        }

        .form-card {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.04);
            max-width: 850px;
        }

        .form-card h3 {
            font-size: 18px;
            margin-bottom: 8px;
        }

        .description {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dbe2ea;
            border-radius: 7px;
            outline: none;
            font-size: 13px;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #2563eb;
        }

        .message {
            padding: 12px 15px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }

        .save-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 13px;
        }

        .cancel-btn {
            background: #e2e8f0;
            color: #334155;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 7px;
            font-size: 13px;
        }

        @media(max-width: 768px) {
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

            .topbar h2 {
                font-size: 18px;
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
            <i class="bi bi-grid"></i><span>Dashboard</span>
        </a>

        <a href="Manage.php">
            <i class="bi bi-buildings"></i><span>Manage Societies</span>
        </a>

        <a href="manageadmin.php">
            <i class="bi bi-person-badge"></i><span>Manage Administrators</span>
        </a>

        <a href="resident.php" class="active">
            <i class="bi bi-people"></i><span>Residents</span>
        </a>

        <h4>FINANCE & REPORTS</h4>

        <a href="payment.php">
            <i class="bi bi-credit-card"></i><span>Payments</span>
        </a>

        <a href="subscription.php">
            <i class="bi bi-wallet2"></i><span>Subscriptions</span>
        </a>

        <a href="reports.php">
            <i class="bi bi-bar-chart"></i><span>Reports</span>
        </a>

        <h4>SYSTEM</h4>

        <a href="settings.php">
            <i class="bi bi-gear"></i><span>Settings</span>
        </a>

        <a href="support.php">
            <i class="bi bi-headset"></i><span>Support</span>
        </a>

        <div class="logout">
            <a href="../index.php">
                <i class="bi bi-box-arrow-right"></i><span>Logout</span>
            </a>
        </div>

    </div>

    <!-- MAIN CONTENT -->
    <div class="main">

        <div class="topbar">
            <div>
                <h2>Add Resident</h2>
                <p>Register a new resident in Society Hub.</p>
            </div>

            <a href="resident.php" class="back-btn">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <div class="form-card">

            <h3>Resident Information</h3>

            <p class="description">
                Enter resident details and assign their society and flat.
            </p>

            <?php if ($message !== ""): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="form-grid">

                    <div class="form-group">
                        <label>Resident Name *</label>
                        <input
                            type="text"
                            name="name"
                            placeholder="Enter full name"
                            value="<?php echo htmlspecialchars($name); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Email Address *</label>
                        <input
                            type="email"
                            name="email"
                            placeholder="Enter email address"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input
                            type="tel"
                            name="phone"
                            placeholder="Enter phone number"
                            value="<?php echo htmlspecialchars($phone); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Flat Number *</label>
                        <input
                            type="text"
                            name="flat_number"
                            placeholder="Example: A-101"
                            value="<?php echo htmlspecialchars($flatNumber); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Assign Society *</label>
                        <select name="society_id" required>
                            <option value="">Select Society</option>

                            <?php if ($societies): ?>
                                <?php while ($society = mysqli_fetch_assoc($societies)): ?>
                                    <option
                                        value="<?php echo (int)$society['id']; ?>"
                                        <?php echo ((string)$societyId === (string)$society['id']) ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($society['society_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>Resident Status *</label>
                        <select name="status" required>
                            <option value="Active" <?php echo $status === 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Pending" <?php echo $status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Inactive" <?php echo $status === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" class="save-btn">
                        <i class="bi bi-check-circle"></i>
                        Save Resident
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
