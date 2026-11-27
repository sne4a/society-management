
<?php
session_start();

require_once dirname(__DIR__) . '/backend/db.php';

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

$guardId = (int)($_GET['id'] ?? 0);

if ($guardId <= 0) {
    exit("Invalid guard ID.");
}

$stmt = $conn->prepare("
    SELECT id, guard_code, name, email, phone, address,
           photo, joining_date, status
    FROM security_guards
    WHERE id = ?
");

$stmt->bind_param("i", $guardId);
$stmt->execute();

$result = $stmt->get_result();
$guard = $result->fetch_assoc();

$stmt->close();

if (!$guard) {
    exit("Security guard not found.");
}

$photoPath = "../uploads/security_guards/" . rawurlencode($guard['photo']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Security Guard ID Card</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    background: #f1f5f9;
    margin: 0;
    padding: 30px;
    color: #172554;
}

.page {
    max-width: 650px;
    margin: auto;
}

.actions {
    text-align: center;
    margin-bottom: 25px;
}

button, .back {
    padding: 11px 18px;
    border: none;
    border-radius: 7px;
    background: #2563eb;
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
    margin: 4px;
}

.back {
    display: inline-block;
    background: #64748b;
}

.id-card {
    width: 100%;
    max-width: 420px;
    margin: auto;
    background: white;
    border: 2px solid #172554;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,.12);
}

.card-header {
    background: #172554;
    color: white;
    text-align: center;
    padding: 20px 15px;
}

.card-header h2 {
    margin: 0;
    font-size: 22px;
}

.card-header p {
    margin: 5px 0 0;
    font-size: 11px;
    letter-spacing: 2px;
}

.card-body {
    padding: 22px;
    text-align: center;
}

.photo {
    width: 115px;
    height: 135px;
    object-fit: cover;
    border: 4px solid #dbeafe;
    border-radius: 10px;
}

.guard-name {
    font-size: 21px;
    font-weight: 700;
    margin: 12px 0 3px;
    color: #172554;
}

.role {
    color: #2563eb;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 18px;
}

.details {
    text-align: left;
    border-top: 1px solid #e2e8f0;
    padding-top: 15px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 0;
    font-size: 12px;
    border-bottom: 1px solid #f1f5f9;
}

.detail-row span:first-child {
    color: #64748b;
}

.detail-row strong {
    text-align: right;
    overflow-wrap: anywhere;
}

.card-footer {
    background: #eff6ff;
    text-align: center;
    padding: 12px;
    font-size: 11px;
    color: #1e40af;
}

.card-footer strong {
    display: block;
    margin-bottom: 4px;
}

@media print {
    body {
        background: white;
        padding: 0;
    }

    .actions {
        display: none;
    }

    .id-card {
        box-shadow: none;
        margin: 30px auto;
        break-inside: avoid;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
</head>

<body>

<div class="page">

    <div class="actions">
        <a href="security-guards.php" class="back">Back to Security Guards</a>
        <button onclick="window.print()">Print ID Card</button>
    </div>

    <div class="id-card">

        <div class="card-header">
            <h2>SOCIETY HUB</h2>
            <p>SECURITY STAFF IDENTITY CARD</p>
        </div>

        <div class="card-body">

            <img
                src="<?php echo e($photoPath); ?>"
                alt="Security Guard Photograph"
                class="photo"
            >

            <div class="guard-name">
                <?php echo e($guard['name']); ?>
            </div>

            <div class="role">SECURITY GUARD</div>

            <div class="details">

                <div class="detail-row">
                    <span>Guard ID</span>
                    <strong><?php echo e($guard['guard_code']); ?></strong>
                </div>

                <div class="detail-row">
                    <span>Phone</span>
                    <strong><?php echo e($guard['phone']); ?></strong>
                </div>

                <div class="detail-row">
                    <span>Email</span>
                    <strong><?php echo e($guard['email']); ?></strong>
                </div>

                <div class="detail-row">
                    <span>Joining Date</span>
                    <strong>
                        <?php echo date('d M Y', strtotime($guard['joining_date'])); ?>
                    </strong>
                </div>

                <div class="detail-row">
                    <span>Status</span>
                    <strong><?php echo e($guard['status']); ?></strong>
                </div>

            </div>

        </div>

        <div class="card-footer">
            <strong>AUTHORIZED SECURITY STAFF</strong>
            Please carry this ID card while on duty.
        </div>

    </div>

</div>

</body>
</html>
