
<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require_once dirname(__DIR__) . '/backend/db.php';
// Check login session
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'society_admin'
) {
    header("Location: ../index.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$admin_name = $_SESSION['name'] ?? 'Society Admin';

$error = '';
$success = '';
$society = [];

// Get Society ID directly from logged-in admin account
$stmt = $conn->prepare("
    SELECT s.*
    FROM users u
    INNER JOIN societies s ON s.id = u.society_id
    WHERE u.user_id = ?
      AND u.role = 'society_admin'
    LIMIT 1
");

if (!$stmt) {
    die("Database query error: " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$society = $result->fetch_assoc();

$stmt->close();

if (!$society) {
    die("Society is not linked to this admin account. Please assign the correct society_id in the users table.");
}

$society_id = (int) $society['id'];

// Update Society Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $society_name = trim($_POST['society_name'] ?? '');
    $registration_number = trim($_POST['registration_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');

    if (
        $society_name === '' ||
        $address === '' ||
        $city === '' ||
        $state === ''
    ) {
        $error = "Please fill all required fields.";
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        $update = $conn->prepare("
            UPDATE societies
            SET
                society_name = ?,
                registration_number = NULLIF(?, ''),
                email = NULLIF(?, ''),
                phone = NULLIF(?, ''),
                address = ?,
                city = ?,
                state = ?,
                pincode = NULLIF(?, ''),
                contact_person = NULLIF(?, '')
            WHERE id = ?
        ");

        if (!$update) {
            $error = "Database error: " . $conn->error;
        } else {

            $update->bind_param(
                "sssssssssi",
                $society_name,
                $registration_number,
                $email,
                $phone,
                $address,
                $city,
                $state,
                $pincode,
                $contact_person,
                $society_id
            );

            if ($update->execute()) {
                $success = "Society profile updated successfully.";

                // Fetch updated data
                $fetch = $conn->prepare("
                    SELECT *
                    FROM societies
                    WHERE id = ?
                    LIMIT 1
                ");

                $fetch->bind_param("i", $society_id);
                $fetch->execute();

                $society = $fetch->get_result()->fetch_assoc();

                $fetch->close();
            } else {
                $error = "Unable to update profile: " . $update->error;
            }

            $update->close();
        }
    }
}

// Safe output helper
function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
