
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

// Create settings table if it does not exist
$createTable = "CREATE TABLE IF NOT EXISTS platform_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
)";

if (!mysqli_query($conn, $createTable)) {
    $error = "Unable to prepare settings table.";
}

// Default settings
$defaults = [
    'platform_name' => 'Society Hub',
    'platform_email' => '',
    'contact_number' => '',
    'currency' => 'INR',
    'timezone' => 'Asia/Kolkata',
    'email_notifications' => '1',
    'maintenance_mode' => '0'
];

// Insert defaults if missing
if (!$error) {
    $insert = mysqli_prepare(
        $conn,
        "INSERT IGNORE INTO platform_settings
        (setting_key, setting_value) VALUES (?, ?)"
    );

    if ($insert) {
        foreach ($defaults as $key => $value) {
            mysqli_stmt_bind_param($insert, "ss", $key, $value);
            mysqli_stmt_execute($insert);
        }

        mysqli_stmt_close($insert);
    }
}

// Save settings
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$error) {

    $platformName = trim($_POST['platform_name'] ?? '');
    $platformEmail = trim($_POST['platform_email'] ?? '');
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $currency = $_POST['currency'] ?? 'INR';
    $timezone = $_POST['timezone'] ?? 'Asia/Kolkata';

    $emailNotifications =
        isset($_POST['email_notifications']) ? '1' : '0';

    $maintenanceMode =
        isset($_POST['maintenance_mode']) ? '1' : '0';

    $allowedCurrencies = ['INR', 'USD', 'EUR'];
    $allowedTimezones = ['Asia/Kolkata', 'Asia/Dubai', 'UTC'];

    if ($platformName === '') {
        $error = "Platform name is required.";
    } elseif (
        $platformEmail !== '' &&
        !filter_var($platformEmail, FILTER_VALIDATE_EMAIL)
    ) {
        $error = "Please enter a valid email address.";
    } elseif (!in_array($currency, $allowedCurrencies, true)) {
        $error = "Invalid currency selected.";
    } elseif (!in_array($timezone, $allowedTimezones, true)) {
        $error = "Invalid timezone selected.";
    } else {

        $values = [
            'platform_name' => $platformName,
            'platform_email' => $platformEmail,
            'contact_number' => $contactNumber,
            'currency' => $currency,
            'timezone' => $timezone,
            'email_notifications' => $emailNotifications,
            'maintenance_mode' => $maintenanceMode
        ];

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE platform_settings
             SET setting_value = ?
             WHERE setting_key = ?"
        );

        if ($stmt) {

            $success = true;

            foreach ($values as $key => $value) {
                mysqli_stmt_bind_param($stmt, "ss", $value, $key);

                if (!mysqli_stmt_execute($stmt)) {
                    $success = false;
                    break;
                }
            }

            mysqli_stmt_close($stmt);

            if ($success) {
                $message = "Settings saved successfully!";
            } else {
                $error = "Unable to save settings.";
            }

        } else {
            $error = "Database query preparation failed.";
        }
    }
}

// Fetch current settings
$settings = $defaults;

$result = mysqli_query(
    $conn,
    "SELECT setting_key, setting_value FROM platform_settings"
);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Settings | Society Hub</title>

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

        /* SETTINGS LAYOUT */

        .settings-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .settings-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .settings-card h3 {
            font-size: 16px;
            margin-bottom: 6px;
        }

        .settings-card .description {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            outline: none;
            font-size: 12px;
            background: white;
            color: #263247;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #2563eb;
        }

        .toggle-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5f9;
            gap: 15px;
        }

        .toggle-row:last-child {
            border-bottom: none;
        }

        .toggle-info h4 {
            font-size: 13px;
            font-weight: 500;
        }

        .toggle-info p {
            font-size: 11px;
            color: #64748b;
            margin-top: 4px;
        }

        .toggle-row input {
            width: 18px;
            height: 18px;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .save-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            margin-top: 22px;
            transition: 0.3s;
        }

        .save-btn:hover {
            background: #1d4ed8;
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

        @media(max-width: 1100px) {
            .settings-container {
                grid-template-columns: 1fr;
            }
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

            .topbar h2 {
                font-size: 18px;
            }
        }

        @media(max-width: 480px) {

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .settings-card {
                padding: 18px;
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

    <a href="settings.php" class="active">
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
            <h2>Platform Settings</h2>
            <p>Manage your Society Hub platform configuration.</p>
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
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <i class="bi bi-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="settings-container">

            <!-- GENERAL SETTINGS -->

            <div class="settings-card">

                <h3>
                    <i class="bi bi-sliders"></i>
                    General Settings
                </h3>

                <p class="description">
                    Configure your platform's basic information.
                </p>

                <div class="form-group">
                    <label>Platform Name</label>

                    <input
                        type="text"
                        name="platform_name"
                        value="<?php echo htmlspecialchars($settings['platform_name']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Platform Email</label>

                    <input
                        type="email"
                        name="platform_email"
                        value="<?php echo htmlspecialchars($settings['platform_email']); ?>"
                        placeholder="admin@example.com"
                    >
                </div>

                <div class="form-group">
                    <label>Contact Number</label>

                    <input
                        type="text"
                        name="contact_number"
                        value="<?php echo htmlspecialchars($settings['contact_number']); ?>"
                        placeholder="Enter contact number"
                    >
                </div>

                <div class="form-group">
                    <label>Currency</label>

                    <select name="currency">

                        <option value="INR"
                            <?php echo $settings['currency'] === 'INR' ? 'selected' : ''; ?>>
                            INR - Indian Rupee
                        </option>

                        <option value="USD"
                            <?php echo $settings['currency'] === 'USD' ? 'selected' : ''; ?>>
                            USD - US Dollar
                        </option>

                        <option value="EUR"
                            <?php echo $settings['currency'] === 'EUR' ? 'selected' : ''; ?>>
                            EUR - Euro
                        </option>

                    </select>
                </div>

                <div class="form-group">
                    <label>Timezone</label>

                    <select name="timezone">

                        <option value="Asia/Kolkata"
                            <?php echo $settings['timezone'] === 'Asia/Kolkata' ? 'selected' : ''; ?>>
                            Asia/Kolkata
                        </option>

                        <option value="Asia/Dubai"
                            <?php echo $settings['timezone'] === 'Asia/Dubai' ? 'selected' : ''; ?>>
                            Asia/Dubai
                        </option>

                        <option value="UTC"
                            <?php echo $settings['timezone'] === 'UTC' ? 'selected' : ''; ?>>
                            UTC
                        </option>

                    </select>
                </div>

            </div>

            <!-- SYSTEM PREFERENCES -->

            <div class="settings-card">

                <h3>
                    <i class="bi bi-shield-check"></i>
                    System Preferences
                </h3>

                <p class="description">
                    Manage platform notification and maintenance preferences.
                </p>

                <div class="toggle-row">

                    <div class="toggle-info">
                        <h4>Email Notifications</h4>
                        <p>Enable email notification preferences.</p>
                    </div>

                    <input
                        type="checkbox"
                        name="email_notifications"
                        value="1"
                        <?php echo $settings['email_notifications'] === '1' ? 'checked' : ''; ?>
                    >

                </div>

                <div class="toggle-row">

                    <div class="toggle-info">
                        <h4>Maintenance Mode</h4>
                        <p>Save the maintenance preference for the platform.</p>
                    </div>

                    <input
                        type="checkbox"
                        name="maintenance_mode"
                        value="1"
                        <?php echo $settings['maintenance_mode'] === '1' ? 'checked' : ''; ?>
                    >

                </div>

                <button type="submit" class="save-btn">
                    <i class="bi bi-save"></i>
                    Save Settings
                </button>

            </div>

        </div>

    </form>

</div>

</body>
</html>
