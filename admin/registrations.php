
<?php
session_start();
require_once "../database.php";

// 1. Protect page
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

// 2. CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["csrf_token"];
$message = "";
$error = "";

// 3. Handle actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        die("Invalid request.");
    }

    $id = (int)($_POST["id"] ?? 0);
    $action = $_POST["action"] ?? "";

    // Delete
    if ($action === "delete" && $id > 0) {
        $stmt = $pdo->prepare(
            "DELETE FROM registration WHERE id = ?"
        );
        $stmt->execute([$id]);

        header("Location: registrations.php?message=deleted");
        exit;
    }

    // Update participant information
    if ($action === "edit" && $id > 0) {

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phonenumber"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $organization = trim($_POST["organization"] ?? "");
        $status = $_POST["status"] ?? "";

        $allowed = ["Pending", "Approved", "Rejected"];

        if (
            $name === "" ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !in_array($status, $allowed, true)
        ) {
            $error = "Please check the entered information.";
        } else {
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

            header("Location: registrations.php?view=" . $id . "&message=updated");
            exit;
        }
    }

    // Change status
    if ($action === "status" && $id > 0) {

        $status = $_POST["status"] ?? "";
        $allowed = ["Pending", "Approved", "Rejected"];

        if (in_array($status, $allowed, true)) {
            $stmt = $pdo->prepare(
                "UPDATE registration SET status = ? WHERE id = ?"
            );
            $stmt->execute([$status, $id]);

            header("Location: registrations.php?view=" . $id . "&message=updated");
            exit;
        }
    }
}

// 4. Export CSV
if (isset($_GET["export"])) {

    $stmt = $pdo->query("
        SELECT * FROM registration
        ORDER BY created_at DESC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=registrations.csv");

    $file = fopen("php://output", "w");
    fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

    if ($rows) {
        fputcsv($file, array_keys($rows[0]));

        foreach ($rows as $row) {
            fputcsv($file, $row);
        }
    }

    fclose($file);
    exit;
}

// 5. Messages
if (($_GET["message"] ?? "") === "deleted") {
    $message = "Registration deleted successfully.";
}

if (($_GET["message"] ?? "") === "updated") {
    $message = "Registration updated successfully.";
}

// 6. Search participants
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

// 7. Get selected participant
$viewId = (int)($_GET["view"] ?? 0);
$editId = (int)($_GET["edit"] ?? 0);

$selected = null;

if ($viewId > 0 || $editId > 0) {
    $selectedId = $viewId ?: $editId;

    $stmt = $pdo->prepare(
        "SELECT * FROM registration WHERE id = ?"
    );
    $stmt->execute([$selectedId]);
    $selected = $stmt->fetch(PDO::FETCH_ASSOC);
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registration Management | CIRCA 2027</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #f4f3fa;
    color: #252044;
}

.container {
    max-width: 1200px;
    margin: auto;
}

h1, h2 {
    color: #30205e;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin: 22px 0;
}

.message {
    padding: 12px;
    background: #e5f5e9;
    color: #216b37;
    border-radius: 8px;
}

.error {
    padding: 12px;
    background: #ffe8e8;
    color: #a52b2b;
    border-radius: 8px;
}

.toolbar, .actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}

input, select {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 7px;
    margin: 5px 0;
}

button, .btn {
    padding: 10px 14px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 13px;
}

.primary {
    background: #39266e;
    color: white;
}

.edit {
    background: #e8ddff;
    color: #39266e;
}

.delete {
    background: #ffe2e2;
    color: #a32222;
}

.back {
    background: #e5e3ed;
    color: #30205e;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

th {
    background: #30205e;
    color: white;
}

.table-wrap {
    overflow-x: auto;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.form-grid input, .form-grid select {
    width: 100%;
}

.detail {
    padding: 13px 0;
    border-bottom: 1px solid #eee;
}

.detail strong {
    display: block;
    color: #777;
    font-size: 13px;
    margin-bottom: 6px;
}

.detail span {
    overflow-wrap: anywhere;
}

@media(max-width: 650px) {
    body { padding: 15px; }
    .form-grid { grid-template-columns: 1fr; }
}
</style>
</head>

<body>
<div class="container">

<h1>Registration Management</h1>
<p>Manage CIRCA 2027 participants.</p>

<?php if ($message): ?>
    <p class="message"><?= e($message) ?></p>
<?php endif; ?>

<?php if ($error): ?>
    <p class="error"><?= e($error) ?></p>
<?php endif; ?>

<!-- EDIT PARTICIPANT -->
<?php if ($editId > 0 && $selected): ?>

<div class="card">
    <h2>Edit Registration #<?= (int)$selected["id"] ?></h2>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?= (int)$selected["id"] ?>">

        <div class="form-grid">

            <div>
                <label>Full Name</label>
                <input name="name" required value="<?= e($selected["name"]) ?>">
            </div>

            <div>
                <label>Email</label>
                <input type="email" name="email" required value="<?= e($selected["email"]) ?>">
            </div>

            <div>
                <label>Phone</label>
                <input name="phonenumber" value="<?= e($selected["phonenumber"]) ?>">
            </div>

            <div>
                <label>Category</label>
                <input name="category" value="<?= e($selected["category"]) ?>">
            </div>

            <div>
                <label>Organization</label>
                <input name="organization" value="<?= e($selected["organization"]) ?>">
            </div>

            <div>
                <label>Status</label>
                <select name="status">
                    <?php foreach (["Pending", "Approved", "Rejected"] as $s): ?>
                        <option value="<?= e($s) ?>"
                            <?= ($selected["status"] ?? "") === $s ? "selected" : "" ?>>
                            <?= e($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>

        <button class="primary" type="submit">Save Changes</button>
        <a class="btn back" href="registrations.php">Cancel</a>
    </form>
</div>

<?php elseif ($viewId > 0): ?>

<!-- PARTICIPANT DETAILS -->
<div class="card">

    <?php if ($selected): ?>

        <h2>Participant Details</h2>

        <?php
        $fields = [
            "id" => "Registration ID",
            "name" => "Full Name",
            "email" => "Email",
            "phonenumber" => "Phone Number",
            "category" => "Category",
            "organization" => "Organization",
            "sessions" => "Selected Sessions",
            "conditions_accepted" => "Terms and Conditions",
            "status" => "Registration Status",
            "created_at" => "Registration Date"
        ];
        ?>

        <?php foreach ($fields as $key => $label): ?>
            <div class="detail">
                <strong><?= e($label) ?></strong>
                <span>
                    <?php
                    if ($key === "conditions_accepted") {
                        echo !empty($selected[$key]) ? "Accepted" : "Not accepted";
                    } else {
                        echo nl2br(e($selected[$key] ?? "Not specified"));
                    }
                    ?>
                </span>
            </div>
        <?php endforeach; ?>

        
<div class="detail">
    <strong>Student Certificate</strong>

    <?php if (!empty($selected["certificate_path"])): ?>

        <?php
        $certificateUrl = $selected["certificate_path"];

        // Support the old stored path too
        if (strpos($certificateUrl, "/uploads/") === 0) {
            $certificateUrl = "/CIRCA2027" . $certificateUrl;
        }

        $extension = strtolower(
            pathinfo($certificateUrl, PATHINFO_EXTENSION)
        );
        ?>

        <?php if ($extension === "pdf"): ?>

            <iframe
                src="<?= e($certificateUrl) ?>"
                width="100%"
                height="600"
                style="border:1px solid #ddd; border-radius:10px;">
            </iframe>

        <?php elseif (in_array($extension, ["jpg", "jpeg", "png"], true)): ?>

            <img
                src="<?= e($certificateUrl) ?>"
                alt="Student Certificate"
                style="max-width:100%; max-height:600px;
                       object-fit:contain; border-radius:10px;">

        <?php else: ?>

            <span>Unsupported certificate format.</span>

        <?php endif; ?>

    <?php else: ?>

        <span>No certificate uploaded.</span>

    <?php endif; ?>
</div>


        <div class="detail">
            <strong>Change Registration Status</strong>

            <form method="POST" class="actions">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id" value="<?= (int)$selected["id"] ?>">

                <button class="primary" name="status" value="Approved">Approve</button>
                <button class="delete" name="status" value="Rejected">Reject</button>
                <button class="back" name="status" value="Pending">Set Pending</button>
            </form>
        </div>

        <a class="btn back" href="registrations.php">Back to Registrations</a>

    <?php else: ?>
        <p>Registration not found.</p>
        <a class="btn back" href="registrations.php">Back</a>
    <?php endif; ?>

</div>

<?php endif; ?>

<!-- SEARCH AND ACTIONS -->
<div class="card">

    <div class="toolbar">

        <form method="GET">
            <input type="text" name="search"
                   placeholder="Search name or email"
                   value="<?= e($search) ?>">
            <button class="primary">Search</button>
        </form>

        <a class="btn primary" href="registrations.php?export=1">
            Export CSV
        </a>

        <a class="btn back" href="dashboard.php">
            Back to Dashboard
        </a>

    </div>

    <h2>Participants (<?= count($registrations) ?>)</h2>

    <div class="table-wrap">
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

            <?php if (!$registrations): ?>
                <tr>
                    <td colspan="7">No registrations found.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($registrations as $r): ?>
                <tr>
                    <td><?= (int)$r["id"] ?></td>
                    <td><?= e($r["name"]) ?></td>
                    <td><?= e($r["email"]) ?></td>
                    <td><?= e($r["phonenumber"]) ?></td>
                    <td><?= e($r["category"]) ?></td>
                    <td><?= e($r["status"]) ?></td>

                    <td>
                        <div class="actions">

                            <a class="btn primary"
                               href="registrations.php?view=<?= (int)$r["id"] ?>">
                                Details
                            </a>

                            <a class="btn edit"
                               href="registrations.php?edit=<?= (int)$r["id"] ?>">
                                Edit
                            </a>

                            <form method="POST"
                                  onsubmit="return confirm('Delete this registration?');">

                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$r["id"] ?>">

                                <button class="delete" type="submit">Delete</button>
                            </form>

                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            </tbody>
        </table>
    </div>

</div>

</div>
</body>
</html>
