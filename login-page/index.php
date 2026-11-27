
<?php

/* ==========================================
   1. SECURE SESSION CONFIGURATION
========================================== */

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();


   
}

/* ==========================================
   2. PREVENT LOGIN PAGE CACHING
========================================== */

 header("Cache-Control: no store, no-cache, mus-revalidate, max-age-0");
    header("Cache-Control: post-check-0, pre-check=0",false);
    header("Pragma: no-cache");
    header("Expires: 0");

/* ==========================================
   3. DATABASE CONNECTION
========================================== */

require_once __DIR__ . '/backend/db.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("Database connection failed. Please check backend/db.php");
}

/* ==========================================
   4. SESSION TIMEOUT
========================================== */

$sessionTimeout = 1800; // 30 minutes

if (isset($_SESSION['user_id'], $_SESSION['role'])) {

    if (
        isset($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > $sessionTimeout
    ) {
        $_SESSION = [];
        session_destroy();

    } else {

        $_SESSION['last_activity'] = time();

        $roleRedirects = [
            'super_admin' => 'super-admin/dashboard.php',
            'society_admin' => 'society-admin/dashboard.php',
            'resident' => 'resident/dashboard.php',
            'security_guard' => 'security-guard/dashboard.php'
        ];

        $role = $_SESSION['role'];

        if (isset($roleRedirects[$role])) {
            header("Location: " . $roleRedirects[$role]);
            exit;
        }
    }
}

/* ==========================================
   5. CSRF TOKEN
========================================== */

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

/* ==========================================
   6. LOGIN AUTHENTICATION
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        empty($csrfToken) ||
        !hash_equals($_SESSION['login_csrf'], $csrfToken)
    ) {
        $error = "Your login session expired. Please refresh and try again.";

    } elseif ($email === '' || $password === '') {

        $error = "Please enter your email and password.";

    } else {

        $loginSuccessful = false;

        /* ==========================================
           SECURITY GUARD LOGIN
        ========================================== */

        $guardStmt = $conn->prepare("
            SELECT id, guard_name, email, password, status
            FROM security_guards
            WHERE email = ?
            ORDER BY id ASC
        ");

        $guardStmt->bind_param("s", $email);
        $guardStmt->execute();

        $guardResult = $guardStmt->get_result();

        $guardExists = false;
        $inactiveGuardFound = false;
        $activeGuard = null;

        while ($guard = $guardResult->fetch_assoc()) {

            $guardExists = true;

            if ($guard['status'] !== 'Active') {
                $inactiveGuardFound = true;
                continue;
            }

            if (empty($guard['password'])) {
                continue;
            }

            $storedPassword = (string)$guard['password'];

            if (password_verify($password, $storedPassword)) {

                $activeGuard = $guard;
                break;

            } elseif (hash_equals($storedPassword, $password)) {

                // Upgrade legacy plain-text password
                $newHash = password_hash($password, PASSWORD_DEFAULT);

                $update = $conn->prepare("
                    UPDATE security_guards
                    SET password = ?
                    WHERE id = ?
                ");

                $update->bind_param("si", $newHash, $guard['id']);
                $update->execute();
                $update->close();

                $guard['password'] = $newHash;
                $activeGuard = $guard;
                break;
            }
        }

        $guardStmt->close();

        if ($activeGuard) {

            session_regenerate_id(true);

            $_SESSION = [];

            $_SESSION['user_id'] = (int)$activeGuard['id'];
            $_SESSION['name'] = $activeGuard['guard_name'];
            $_SESSION['email'] = $activeGuard['email'];
            $_SESSION['role'] = 'security_guard';
            $_SESSION['last_activity'] = time();

            header("Location: security-guard/dashboard.php");
            exit;

        } elseif ($guardExists) {

            if ($inactiveGuardFound) {
                $error = "Your account is inactive. Please contact your Society Admin.";
            } else {
                $error = "Incorrect email or password.";
            }

        } else {

            /* ==========================================
               OTHER USER LOGIN
               SUPER ADMIN / SOCIETY ADMIN / RESIDENT
            ========================================== */

            $stmt = $conn->prepare("
                SELECT *
                FROM users
                WHERE email = ?
                AND status = 'active'
                LIMIT 1
            ");

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            $stmt->close();

            if ($user) {

                $storedPassword = (string)$user['password_hash'];

                $passwordValid = password_verify(
                    $password,
                    $storedPassword
                );

                // Support legacy plain-text passwords temporarily
                if (
                    !$passwordValid &&
                    hash_equals($storedPassword, $password)
                ) {

                    $passwordValid = true;

                    // Upgrade password to secure hash
                    $newHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $update = $conn->prepare("
                        UPDATE users
                        SET password_hash = ?
                        WHERE user_id = ?
                    ");

                    $update->bind_param(
                        "si",
                        $newHash,
                        $user['user_id']
                    );

                    $update->execute();
                    $update->close();
                }

                if ($passwordValid) {

                    $roleRedirects = [
                        'super_admin' => 'super-admin/dashboard.php',
                        'society_admin' => 'society-admin/dashboard.php',
                        'resident' => 'resident/dashboard.php'
                    ];

if (isset($roleRedirects[$user['role']])) {

    /*
    ==========================================
       VERIFY SOCIETY ADMIN SOCIETY ID
    ==========================================
    */

    $loginSocietyId = 0;

    if ($user['role'] === 'society_admin') {

        $loginSocietyId = (int)($user['society_id'] ?? 0);

        if ($loginSocietyId <= 0) {

            $error = "Your account is not linked to any society. Please contact Super Admin.";

        } else {

            // Check whether society ID exists in societies table
            $societyCheck = $conn->prepare("
                SELECT id
                FROM societies
                WHERE id = ?
                LIMIT 1
            ");

            if (!$societyCheck) {

                $error = "Unable to verify society details. Please try again.";

            } else {

                $societyCheck->bind_param("i", $loginSocietyId);
                $societyCheck->execute();

                $societyResult = $societyCheck->get_result();

                if ($societyResult->num_rows === 0) {

                    $error = "Your assigned society was not found. Please contact Super Admin.";

                }

                $societyCheck->close();
            }
        }
    }

    /*
    ==========================================
       CREATE LOGIN SESSION
    ==========================================
    */

    if ($error === '') {

        session_regenerate_id(true);

        $_SESSION = [];

        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        // Save actual societies.id for Society Admin
        $_SESSION['society_id'] = (
            $user['role'] === 'society_admin'
        ) ? $loginSocietyId : null;

        $_SESSION['last_activity'] = time();

        header("Location: " . $roleRedirects[$user['role']]);
        exit;
    }

} else {

    $error = "Invalid account role. Please contact administrator.";
}


                } else {

                    $error = "Incorrect email or password.";
                }

            } else {

                $error = "Email not found or account is inactive.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Society Hub</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    min-height: 100vh;
    background: #f1f5fb;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
    color: #172554;
}

/* Main Container */

.login-container {
    width: 100%;
    max-width: 1050px;
    min-height: 620px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: white;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(15, 23, 42, 0.12);
}

/* Left Side */

.left-panel {
    background: linear-gradient(145deg, #172554, #1e40af, #2563eb);
    padding: 55px 45px;
    color: white;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

.left-panel::before {
    content: "";
    position: absolute;
    width: 300px;
    height: 300px;
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 50%;
    right: -120px;
    top: -90px;
}

.left-panel::after {
    content: "";
    position: absolute;
    width: 250px;
    height: 250px;
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 50%;
    left: -120px;
    bottom: -100px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    position: relative;
    z-index: 1;
}

.brand-icon {
    width: 48px;
    height: 48px;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
}

.brand h2 {
    font-size: 23px;
    font-weight: 700;
}

.brand span {
    font-size: 11px;
    color: #bfdbfe;
}

.left-content {
    position: relative;
    z-index: 1;
}

.left-content h1 {
    font-size: 35px;
    line-height: 1.4;
    margin-bottom: 18px;
    font-weight: 700;
}

.left-content p {
    color: #dbeafe;
    font-size: 13px;
    line-height: 1.9;
    max-width: 380px;
}

.features {
    margin-top: 35px;
    display: grid;
    gap: 17px;
}

.feature {
    display: flex;
    align-items: center;
    gap: 13px;
    font-size: 12px;
    color: #eff6ff;
}

.feature i {
    width: 35px;
    height: 35px;
    background: rgba(255,255,255,0.14);
    border-radius: 9px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 17px;
}

.left-footer {
    font-size: 11px;
    color: #bfdbfe;
    position: relative;
    z-index: 1;
}

/* Right Side */

.right-panel {
    padding: 55px 50px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-heading {
    margin-bottom: 30px;
}

.login-heading h2 {
    font-size: 27px;
    color: #172554;
    margin-bottom: 8px;
    font-weight: 700;
}

.login-heading p {
    font-size: 12px;
    color: #64748b;
}

/* Form */

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 9px;
}

.input-box {
    position: relative;
}

.input-box > i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 17px;
}

.input-box input {
    width: 100%;
    height: 49px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    border-radius: 9px;
    padding: 0 45px;
    font-size: 12px;
    outline: none;
    color: #172554;
    transition: 0.3s;
}

.input-box input:focus {
    border-color: #2563eb;
    background: white;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
}

.input-box input::placeholder {
    color: #94a3b8;
}

.toggle-password {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    font-size: 17px;
}

/* Remember / Forgot */

.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin: 5px 0 25px;
}

.form-options label {
    font-size: 11px;
    color: #64748b;
    display: flex;
    align-items: center;
    gap: 7px;
}

.form-options input {
    accent-color: #2563eb;
}

.form-options a {
    font-size: 11px;
    color: #2563eb;
    text-decoration: none;
    font-weight: 600;
}

/* Button */

.login-btn {
    width: 100%;
    height: 49px;
    border: none;
    border-radius: 9px;
    background: linear-gradient(120deg, #1d4ed8, #2563eb);
    color: white;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
    box-shadow: 0 6px 15px rgba(37,99,235,0.2);
}

.login-btn:hover {
    background: #1e40af;
    transform: translateY(-2px);
    box-shadow: 0 9px 20px rgba(37,99,235,0.25);
}

.login-btn i {
    margin-left: 7px;
}

/* Error Message */

.error-message {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    padding: 12px;
    border-radius: 8px;
    font-size: 11px;
    margin-bottom: 18px;
    display: flex;
    gap: 9px;
    align-items: center;
}

/* Security Message */

.security-note {
    display: flex;
    gap: 10px;
    align-items: center;
    background: #eff6ff;
    padding: 13px;
    border-radius: 9px;
    margin-top: 23px;
}

.security-note i {
    font-size: 20px;
    color: #2563eb;
}

.security-note p {
    font-size: 10px;
    color: #475569;
    line-height: 1.6;
}

.register-text {
    text-align: center;
    font-size: 11px;
    color: #64748b;
    margin-top: 25px;
}

.register-text a {
    color: #2563eb;
    text-decoration: none;
    font-weight: 600;
}

/* Responsive */

@media(max-width: 850px) {

    .login-container {
        max-width: 500px;
        grid-template-columns: 1fr;
    }

    .left-panel {
        padding: 30px;
        min-height: 260px;
    }

    .left-content {
        margin-top: 35px;
    }

    .left-content h1 {
        font-size: 26px;
    }

    .features {
        display: none;
    }

    .left-footer {
        margin-top: 30px;
    }

    .right-panel {
        padding: 40px 30px;
    }
}

@media(max-width: 480px) {

    body {
        padding: 12px;
    }

    .login-container {
        border-radius: 15px;
    }

    .left-panel {
        padding: 25px;
    }

    .right-panel {
        padding: 30px 22px;
    }

    .login-heading h2 {
        font-size: 23px;
    }

    .form-options {
        flex-wrap: wrap;
    }
}

</style>

</head>

<body>

<div class="login-container">

    <!-- LEFT PANEL -->

    <div class="left-panel">

        <div class="brand">

            <div class="brand-icon">
                <i class="bi bi-buildings"></i>
            </div>

            <div>
                <h2>Society Hub</h2>
                <span>SMART COMMUNITY MANAGEMENT</span>
            </div>

        </div>

        <div class="left-content">

            <h1>
                Manage Your Community.
                <br>
                Simplify Your Life.
            </h1>

            <p>
                A smarter way to manage societies, residents,
                administrators, visitors and payments.
                Everything you need in one secure platform.
            </p>

            <div class="features">

                <div class="feature">
                    <i class="bi bi-shield-check"></i>
                    <span>Secure and reliable access</span>
                </div>

                <div class="feature">
                    <i class="bi bi-people"></i>
                    <span>Complete community management</span>
                </div>

                <div class="feature">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Simple and organized management</span>
                </div>

            </div>

        </div>

        <div class="left-footer">
            © 2026 Society Hub. All rights reserved.
        </div>

    </div>


    <!-- RIGHT PANEL -->

    <div class="right-panel">

        <div class="login-heading">

            <h2>Welcome Back!</h2>

            <p>
                Sign in to continue to your Society Hub account.
            </p>

        </div>


        <?php if (!empty($error)): ?>

            <div class="error-message" role="alert">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </span>

            </div>

        <?php endif; ?>


        <form action="index.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <!-- EMAIL -->

            <div class="form-group">

                <label>Email Address</label>

                <div class="input-box">

                    <i class="bi bi-envelope"></i>

                    <input
                        type="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                        autocomplete="username"
                    >

                </div>

            </div>


            <!-- PASSWORD -->

            <div class="form-group">

                <label>Password</label>

                <div class="input-box">

                    <i class="bi bi-lock"></i>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                        id="eyeBtn"
                        aria-label="Show password"
                    >
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>

                </div>

            </div>


            <!-- OPTIONS -->

            <div class="form-options">

                <label>
                    <input type="checkbox" name="remember" value="1" disabled>
                    Secure session
                </label>

                <a href="forgot-password.php">
                    Forgot Password?
                </a>

            </div>


            <!-- LOGIN BUTTON -->

            <button type="submit" class="login-btn">

                Sign In

                <i class="bi bi-arrow-right"></i>

            </button>

        </form>


        <!-- SECURITY INFORMATION -->

        <div class="security-note">

            <i class="bi bi-shield-lock-fill"></i>

            <p>
                Your account is protected with secure session
                authentication. Always log out when you finish.
            </p>

        </div>


        <div class="register-text">

            Don't have an account?

            <a href="register.php">Create Account</a>

        </div>

    </div>

</div>


<script>

function togglePassword() {

    const password = document.getElementById("password");
    const eyeIcon = document.getElementById("eyeIcon");
    const eyeBtn = document.getElementById("eyeBtn");

    if (password.type === "password") {

        password.type = "text";

        eyeIcon.className = "bi bi-eye-slash";

        eyeBtn.setAttribute("aria-label", "Hide password");

    } else {

        password.type = "password";

        eyeIcon.className = "bi bi-eye";

        eyeBtn.setAttribute("aria-label", "Show password");

    }

}

// Clear password field when returning to login page
window.addEventListener("pageshow", function() {

    const password = document.getElementById("password");

    if (password) {
        password.value = "";
    }

});

</script>

</body>
</html>
