
<?php
require_once __DIR__ . '/db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $guard_id = (int)($_POST['guard_id'] ?? 0);
    $password = $_POST['password'] ?? '';

    if ($guard_id <= 0 || strlen($password) < 8) {
        $message = "Enter a valid Guard ID and a password of at least 8 characters.";
    } else {

        // Generate secure password hash
        $hashed_password = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Update only the selected guard
        $stmt = $conn->prepare("
            UPDATE security_guards
            SET password = ?
            WHERE id = ?
        ");

        $stmt->bind_param("si", $hashed_password, $guard_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $message = "Password saved successfully!";
        } else {
            $check = $conn->prepare("
                SELECT id FROM security_guards WHERE id = ?
            ");
            $check->bind_param("i", $guard_id);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            $message = $exists
                ? "This password is already set."
                : "Guard ID not found.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Set Guard Password</title>
</head>
<body>

<h2>Set Security Guard Password</h2>

<p><?php echo htmlspecialchars($message); ?></p>

<form method="POST">

    <label>Guard ID</label><br>
    <input type="number" name="guard_id" min="1" required>
    <br><br>

    <label>New Password</label><br>
    <input type="password" name="password" minlength="8" required>
    <br><br>

    <button type="submit">Save Password</button>

</form>

</body>
</html>
