
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

// Super Admin Session Protection
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'super_admin'
) {
    header("Location: ../index.php");
    exit;
}

$message = "";
$error = "";

// Process form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $societyName = trim($_POST['society_name'] ?? '');
    $registrationNumber = trim($_POST['registration_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $totalFlats = filter_var(
        $_POST['total_flats'] ?? '',
        FILTER_VALIDATE_INT
    );
    $status = $_POST['status'] ?? 'Pending';

    $allowedStatuses = ['Active', 'Inactive', 'Pending'];

    // Validation
    if (
        $societyName === '' ||
        $address === '' ||
        $city === '' ||
        $state === ''
    ) {
        $error = "Please fill all required fields.";
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif ($totalFlats === false || $totalFlats < 0) {
        $error = "Please enter a valid number of flats.";
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $error = "Invalid society status.";
    } else {

        $sql = "INSERT INTO societies
        (
            society_name,
            registration_number,
            address,
            city,
            state,
            pincode,
            contact_person,
            email,
            phone,
            total_flats,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssssssssds",
                $societyName,
                $registrationNumber,
                $address,
                $city,
                $state,
                $pincode,
                $contactPerson,
                $email,
                $phone,
                $totalFlats,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Society registered successfully!";

                // Clear form values after successful insertion
                $_POST = [];
            } else {
                if (mysqli_stmt_errno($stmt) == 1062) {
                    $error = "This registration number already exists.";
                } else {
                    $error = "Unable to register society. Please check the database.";
                }
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Database query preparation failed.";
        }
    }
}

function oldValue($field) {
    return htmlspecialchars($_POST[$field] ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Society | Society Hub</title>

    <!-- Poppins Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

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

        /* MAIN CONTENT */

        .main {
            margin-left: 250px;
            padding: 25px 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .topbar h2 {
            font-size: 23px;
            font-weight: 600;
        }

        .topbar p {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        .profile {
            background: white;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        /* FORM CARD */

        .form-card {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
            max-width: 1000px;
        }

        .form-title {
            margin-bottom: 25px;
        }

        .form-title h3 {
            font-size: 17px;
            font-weight: 600;
        }

        .form-title p {
            color: #64748b;
            font-size: 12px;
            margin-top: 5px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 5px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .required {
            color: #dc2626;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            outline: none;
            font-size: 12px;
            color: #263247;
            background: white;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 90px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #2563eb;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .save-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
        }

        .save-btn:hover {
            background: #1d4ed8;
        }

        .cancel-btn {
            background: #e2e8f0;
            color: #334155;
            padding: 12px 22px;
            border-radius: 7px;
            font-size: 12px;
            text-decoration: none;
        }

        .cancel-btn:hover {
            background: #cbd5e1;
        }

        .message {
            padding: 13px 16px;
            background: #dcfce7;
            color: #15803d;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .error {
            padding: 13px 16px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        /* RESPONSIVE */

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

            .topbar h2 {
                font-size: 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }

        @media(max-width: 480px) {

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .form-card {
                padding: 18px;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions a,
            .form-actions button {
                text-align: center;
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

    <a href="Manage.php" class="active">
        <i class="bi bi-buildings"></i><span>Manage Societies</span>
    </a>

    <a href="manageadmin.php">
        <i class="bi bi-person-badge"></i><span>Manage Administrators</span>
    </a>

    <a href="resident.php">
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
            <h2>Add New Society</h2>
            <p>Register a new housing society on Society Hub.</p>
        </div>

        <div class="profile">
            <i class="bi bi-person-circle"></i>
            Super Admin
        </div>

    </div>

    <?php if ($message): ?>
        <div class="message">
            <i class="bi bi-check-circle"></i>
            <?php echo htmlspecialchars($message); ?>

            <br><br>

            <a href="Manage.php">Go to Manage Societies</a>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <i class="bi bi-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- SOCIETY FORM -->

    <div class="form-card">

        <div class="form-title">
            <h3>
                <i class="bi bi-buildings"></i>
                Society Information
            </h3>

            <p>Fields marked with * are required.</p>
        </div>

        <form method="POST" action="">

            <div class="form-grid">

                <div class="form-group">
                    <label>
                        Society Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="society_name"
                        value="<?php echo oldValue('society_name'); ?>"
                        placeholder="Enter society name"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Registration Number</label>

                    <input
                        type="text"
                        name="registration_number"
                        value="<?php echo oldValue('registration_number'); ?>"
                        placeholder="Enter registration number"
                        maxlength="100"
                    >
                </div>

                <div class="form-group full">
                    <label>
                        Society Address <span class="required">*</span>
                    </label>

                    <textarea
                        name="address"
                        placeholder="Enter complete society address"
                        required
                    ><?php echo oldValue('address'); ?></textarea>
                </div>

                <div class="form-group">
                    <label>
                        City <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="city"
                        value="<?php echo oldValue('city'); ?>"
                        placeholder="Enter city"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>
                        State <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="state"
                        value="<?php echo oldValue('state'); ?>"
                        placeholder="Enter state"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>PIN Code</label>

                    <input
                        type="text"
                        name="pincode"
                        value="<?php echo oldValue('pincode'); ?>"
                        placeholder="Enter PIN code"
                        maxlength="10"
                    >
                </div>

                <div class="form-group">
                    <label>Contact Person</label>

                    <input
                        type="text"
                        name="contact_person"
                        value="<?php echo oldValue('contact_person'); ?>"
                        placeholder="Enter contact person's name"
                    >
                </div>

                <div class="form-group">
                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        value="<?php echo oldValue('email'); ?>"
                        placeholder="Enter email address"
                    >
                </div>

                <div class="form-group">
                    <label>Phone Number</label>

                    <input
                        type="tel"
                        name="phone"
                        value="<?php echo oldValue('phone'); ?>"
                        placeholder="Enter phone number"
                    >
                </div>

                <div class="form-group">
                    <label>Total Flats</label>

                    <input
                        type="number"
                        name="total_flats"
                        value="<?php echo oldValue('total_flats') ?: '0'; ?>"
                        min="0"
                        placeholder="Enter total flats"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Society Status</label>

                    <select name="status" required>

                        <option value="Pending"
                            <?php echo oldValue('status') === 'Pending' || oldValue('status') === '' ? 'selected' : ''; ?>>
                            Pending
                        </option>

                        <option value="Active"
                            <?php echo oldValue('status') === 'Active' ? 'selected' : ''; ?>>
                            Active
                        </option>

                        <option value="Inactive"
                            <?php echo oldValue('status') === 'Inactive' ? 'selected' : ''; ?>>
                            Inactive
                        </option>

                    </select>
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="save-btn">
                    <i class="bi bi-save"></i>
                    Save Society
                </button>

                <a href="Manage.php" class="cancel-btn">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
