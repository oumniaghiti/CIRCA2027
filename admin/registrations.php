
<?php
session_start();

require_once "../database.php";

// 1. Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

// 2. Search registrations
$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $pdo->prepare("
        SELECT * FROM registration
        WHERE name LIKE :search
        OR email LIKE :search
        ORDER BY created_at DESC
    ");

    $stmt->execute([
        ":search" => "%$search%"
    ]);

} else {
    $stmt = $pdo->query("
        SELECT * FROM registration
        ORDER BY created_at DESC
    ");
}

$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Registration Management | CIRCA 2027</title>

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
    max-width: 1400px;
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

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}

.search {
    display: flex;
    gap: 10px;
}

input {
    padding: 12px;
    width: 280px;
    border: 1px solid #ddd;
    border-radius: 8px;
    outline: none;
}

button {
    padding: 12px 20px;
    border: none;
    background: #30205e;
    color: white;
    border-radius: 8px;
    cursor: pointer;
}

button:hover {
    background: #493584;
}

.total {
    background: white;
    padding: 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    color: #555;
}

.total strong {
    color: #30205e;
    font-size: 22px;
    margin-left: 8px;
}

.table-container {
    background: white;
    border-radius: 12px;
    overflow-x: auto;
    box-shadow: 0 3px 15px rgba(0,0,0,0.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #30205e;
    color: white;
}

tr:hover {
    background: #f8f6ff;
}

.status {
    font-weight: bold;
    color: #8a6500;
}

.view-btn {
    display: inline-block;
    padding: 9px 14px;
    background: #30205e;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 13px;
}

.view-btn:hover {
    background: #493584;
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

    <h1>Registration Management</h1>

    <p class="subtitle">
        Manage and view all CIRCA 2027 participants.
    </p>

    <div class="top-bar">

        <form method="GET" class="search">

            <input
                type="text"
                name="search"
                placeholder="Search by name or email..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit">Search</button>

        </form>

    </div>

    <div class="total">
        Total Registrations:
        <strong><?= count($registrations) ?></strong>
    </div>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Category</th>
                    <th>Organization</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($registrations) > 0): ?>

                <?php foreach ($registrations as $registration): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($registration["id"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($registration["name"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($registration["email"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($registration["phonenumber"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($registration["category"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($registration["organization"]) ?>
                        </td>

                        <td class="status">
                            <?= htmlspecialchars($registration["status"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($registration["created_at"]) ?>
                        </td>

                        <td>
                            <a
                                class="view-btn"
                                href="registration_details.php?id=<?= (int)$registration["id"] ?>"
                            >
                                View Details
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9">
                        No registrations found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
