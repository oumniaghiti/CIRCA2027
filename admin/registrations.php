
<?php
session_start();
require_once "../database.php";

// Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

$message = "";

// DELETE REGISTRATION
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $id = (int) $_POST["delete_id"];

    $stmt = $pdo->prepare("DELETE FROM registration WHERE id = ?");
    $stmt->execute([$id]);

    $message = "Registration deleted successfully.";
}

// UPDATE REGISTRATION
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_id"])) {
    $id = (int) $_POST["update_id"];

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phonenumber"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $organization = trim($_POST["organization"] ?? "");
    $status = trim($_POST["status"] ?? "Pending");

    $allowedStatus = ["Pending", "Approved", "Rejected"];

    if (
        $name !== "" &&
        filter_var($email, FILTER_VALIDATE_EMAIL) &&
        in_array($status, $allowedStatus, true)
    ) {
        $stmt = $pdo->prepare("
            UPDATE registration
            SET name = ?, email = ?, phonenumber = ?,
                category = ?, organization = ?, status = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $name, $email, $phone,
            $category, $organization, $status, $id
        ]);

        $message = "Registration updated successfully.";
    } else {
        $message = "Please check the entered information.";
    }
}

// EXPORT CSV
if (isset($_GET["export"])) {
    $stmt = $pdo->query("SELECT * FROM registration ORDER BY created_at DESC");
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=registrations.csv");

    $output = fopen("php://output", "w");
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    if (!empty($registrations)) {
        fputcsv($output, array_keys($registrations[0]));
        foreach ($registrations as $registration) {
            fputcsv($output, $registration);
        }
    }

    fclose($output);
    exit;
}

// SEARCH
$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $stmt = $pdo->prepare("
        SELECT * FROM registration
        WHERE name LIKE ? OR email LIKE ?
        ORDER BY created_at DESC
    ");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("
        SELECT * FROM registration
        ORDER BY created_at DESC
    ");
}

$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// EDIT MODE
$editId = isset($_GET["edit"]) ? (int) $_GET["edit"] : 0;
$editRegistration = null;

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM registration WHERE id = ?");
    $stmt->execute([$editId]);
    $editRegistration = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Registrations | CIRCA 2027</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 35px;
    font-family: Arial, sans-serif;
    background: #f4f3fa;
    color: #202044;
}

.container {
    max-width: 1200px;
    margin: auto;
}

h1 { color: #30205f; }

.message {
    background: #e7e1fa;
    padding: 13px;
    border-radius: 8px;
    margin: 15px 0;
}

.toolbar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin: 25px 0;
}

input, select {
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 7px;
}

button, .btn {
    display: inline-block;
    border: none;
    padding: 9px 13px;
    border-radius: 7px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
}

.primary { background: #39266e; color: white; }
.edit { background: #e8ddff; color: #39266e; }
.delete { background: #ffe2e2; color: #a32222; }
.back { background: #ddd; color: #222; }

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 10px;
    overflow: hidden;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
    font-size: 13px;
}

th {
    background: #30205f;
    color: white;
}

.actions {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}

.edit-form {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin: 25px 0;
}

.edit-form input, .edit-form select {
    display: block;
    width: 100%;
    margin: 8px 0 15px;
}

@media(max-width: 750px) {
    body { padding: 15px; }
    table { display: block; overflow-x: auto; }
}
</style>
</head>

<body>
<div class="container">

<h1>Registration Management</h1>
<p>Manage all CIRCA 2027 participants.</p>

<?php if ($message !== ""): ?>
    <div class="message">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php if ($editRegistration): ?>
<div class="edit-form">
    <h2>Edit Registration #<?= (int)$editRegistration["id"] ?></h2>

    <form method="POST">
        <input type="hidden" name="update_id"
               value="<?= (int)$editRegistration["id"] ?>">

        <label>Full Name</label>
        <input type="text" name="name" required
               value="<?= htmlspecialchars($editRegistration["name"]) ?>">

        <label>Email</label>
        <input type="email" name="email" required
               value="<?= htmlspecialchars($editRegistration["email"]) ?>">

        <label>Phone</label>
        <input type="text" name="phonenumber"
               value="<?= htmlspecialchars($editRegistration["phonenumber"]) ?>">

        <label>Category</label>
        <input type="text" name="category"
               value="<?= htmlspecialchars($editRegistration["category"]) ?>">

        <label>Organization</label>
        <input type="text" name="organization"
               value="<?= htmlspecialchars($editRegistration["organization"] ?? "") ?>">

        <label>Status</label>
        <select name="status">
            <?php foreach (["Pending", "Approved", "Rejected"] as $status): ?>
                <option value="<?= $status ?>"
                    <?= $editRegistration["status"] === $status ? "selected" : "" ?>>
                    <?= $status ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="primary" type="submit">Save Changes</button>
        <a class="btn back" href="registrations.php">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="toolbar">
    <form method="GET">
        <input type="text" name="search"
               placeholder="Search name or email..."
               value="<?= htmlspecialchars($search) ?>">
        <button class="primary">Search</button>
    </form>

    <a class="btn primary" href="registrations.php?export=1">
        Export CSV
    </a>

    <a class="btn back" href="dashboard.php">Back to Dashboard</a>
</div>

<h2>Participants (<?= count($registrations) ?>)</h2>

<table>
<thead>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Category</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>
<?php if (empty($registrations)): ?>
<tr>
    <td colspan="7">No registrations found.</td>
</tr>
<?php else: ?>

<?php foreach ($registrations as $r): ?>
<tr>
    <td><?= (int)$r["id"] ?></td>
    <td><?= htmlspecialchars($r["name"]) ?></td>
    <td><?= htmlspecialchars($r["email"]) ?></td>
    <td><?= htmlspecialchars($r["phonenumber"]) ?></td>
    <td><?= htmlspecialchars($r["category"]) ?></td>
    <td><?= htmlspecialchars($r["status"]) ?></td>

    <td>
        <div class="actions">
            <a class="btn edit"
               href="registrations.php?edit=<?= (int)$r["id"] ?>">
                Edit
            </a>

            <form method="POST"
                  onsubmit="return confirm('Are you sure you want to delete this registration?');">
                <input type="hidden" name="delete_id"
                       value="<?= (int)$r["id"] ?>">
                <button class="delete" type="submit">Delete</button>
            </form>
        </div>
    </td>
</tr>
<?php endforeach; ?>

<?php endif; ?>
</tbody>
</table>

</div>
</body>
</html>
