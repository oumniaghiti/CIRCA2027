
<?php
session_start();

require_once "../database.php";

// 1. Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

// 2. Get registration ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid registration ID.");
}

// 3. Get participant information
$stmt = $pdo->prepare("
    SELECT * FROM registration
    WHERE id = :id
");

$stmt->execute([":id" => $id]);

$registration = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$registration) {
    die("Registration not found.");
}

// 4. Update registration status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $newStatus = $_POST["status"] ?? "";

    if (in_array($newStatus, ["Pending", "Approved", "Rejected"], true)) {

        $update = $pdo->prepare("
            UPDATE registration
            SET status = :status
            WHERE id = :id
        ");

        $update->execute([
            ":status" => $newStatus,
            ":id" => $id
        ]);

        // Refresh page after update
        header("Location: registration_details.php?id=" . $id);
        exit;
    }
}

// 5. Current status
$currentStatus = $registration["status"] ?? "Pending";

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Participant Details | CIRCA 2027</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 35px;
    font-family: Arial, sans-serif;
    background: #f5f4fa;
    color: #222;
}

.container {
    max-width: 850px;
    margin: auto;
}

h1 {
    color: #30205e;
    margin-bottom: 8px;
}

.subtitle {
    color: #777;
    margin-bottom: 25px;
}

.details-card {
    background: white;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

.detail {
    padding: 16px 0;
    border-bottom: 1px solid #eee;
}

.detail:last-child {
    border-bottom: none;
}

.label {
    color: #777;
    font-size: 13px;
    margin-bottom: 7px;
}

.value {
    color: #30205e;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.certificate {
    color: #493584;
    text-decoration: none;
    font-weight: bold;
}

.status {
    display: inline-block;
    padding: 8px 15px;
    border-radius: 20px;
    background: #fff3cd;
    color: #856404;
    font-size: 13px;
}

.status-actions {
    display: flex;
    gap: 10px;
    margin-top: 25px;
    flex-wrap: wrap;
}

.status-actions button {
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    color: white;
    cursor: pointer;
    font-weight: bold;
}

.approve {
    background: #218838;
}

.reject {
    background: #c0392b;
}

.pending {
    background: #b8860b;
}

.status-actions button:hover {
    opacity: 0.85;
}

.back {
    display: inline-block;
    margin-top: 25px;
    color: #30205e;
    text-decoration: none;
    font-weight: bold;
}

</style>

</head>

<body>

<div class="container">

    <h1>Participant Details</h1>

    <p class="subtitle">
        Complete registration information.
    </p>

    <div class="details-card">

        <div class="detail">
            <div class="label">Registration ID</div>
            <div class="value">
                <?= htmlspecialchars($registration["id"]) ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Full Name</div>
            <div class="value">
                <?= htmlspecialchars($registration["name"]) ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Email Address</div>
            <div class="value">
                <?= htmlspecialchars($registration["email"]) ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Phone Number</div>
            <div class="value">
                <?= htmlspecialchars($registration["phonenumber"]) ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Category</div>
            <div class="value">
                <?= htmlspecialchars($registration["category"]) ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Organization</div>
            <div class="value">
                <?= htmlspecialchars($registration["organization"] ?? "Not specified") ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Selected Sessions</div>
            <div class="value">
                <?= nl2br(htmlspecialchars($registration["sessions"] ?? "Not specified")) ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Terms and Conditions</div>
            <div class="value">
                <?= !empty($registration["conditions_accepted"]) ? "Accepted" : "Not accepted" ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Registration Status</div>
            <div class="value">
                <span class="status">
                    <?= htmlspecialchars($currentStatus) ?>
                </span>
            </div>
        </div>

        <div class="detail">
            <div class="label">Registration Date</div>
            <div class="value">
                <?= htmlspecialchars($registration["created_at"]) ?>
            </div>
        </div>

        <div class="detail">
            <div class="label">Student Certificate</div>
            <div class="value">

                <?php if (!empty($registration["certificate_path"])): ?>

                    <a
                        class="certificate"
                        href="../<?= htmlspecialchars($registration["certificate_path"]) ?>"
                        target="_blank"
                        rel="noopener"
                    >
                        View Certificate
                    </a>

                <?php else: ?>

                    No certificate uploaded.

                <?php endif; ?>

            </div>
        </div>

        <div class="detail">

            <div class="label">Manage Registration Status</div>

            <form method="POST" class="status-actions">

                <button
                    type="submit"
                    name="status"
                    value="Approved"
                    class="approve"
                >
                    Approve
                </button>

                <button
                    type="submit"
                    name="status"
                    value="Rejected"
                    class="reject"
                >
                    Reject
                </button>

                <button
                    type="submit"
                    name="status"
                    value="Pending"
                    class="pending"
                >
                    Set Pending
                </button>

            </form>

        </div>

    </div>

    <a href="registrations.php" class="back">
        ← Back to Registrations
    </a>

</div>

</body>
</html>
