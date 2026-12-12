
<?php
session_start();
require_once "../database.php";

// Protect page
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

$message = "";

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Delete message
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $id = (int)($_POST["message_id"] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Message deleted successfully.";
    }
}

// Get messages
$stmt = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC");
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CIRCA 2027 | Messages</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 30px;
    font-family: Arial, sans-serif;
    background: #f4f3fa;
    color: #252044;
}

.container {
    max-width: 1100px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 25px;
}

a {
    color: #59418b;
    text-decoration: none;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 14px;
    margin-bottom: 18px;
}

.message {
    color: green;
    margin-bottom: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #eeeaf6;
}

th { color: #77718e; }

.delete {
    background: #fae8e8;
    color: #a52b2b;
    border: none;
    padding: 9px 13px;
    border-radius: 7px;
    cursor: pointer;
}

.table-wrap { overflow-x: auto; }

@media(max-width: 650px) {
    body { padding: 15px; }
    table { min-width: 650px; }
}
</style>
</head>

<body>
<div class="container">

    <div class="header">
        <h1>Contact Messages</h1>
        <a href="dashboard.php">← Back to Dashboard</a>
    </div>

    <?php if ($message): ?>
        <p class="message"><?= e($message) ?></p>
    <?php endif; ?>

    <section class="card">
        <h3>Received Messages (<?= count($messages) ?>)</h3>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($messages): ?>
                <?php foreach ($messages as $item): ?>
                <tr>
                    <td><?= e($item["name"]) ?></td>
                    <td><?= e($item["email"]) ?></td>
                    <td><?= e($item["subject"]) ?></td>
                    <td><?= nl2br(e($item["message"])) ?></td>
                    <td><?= e($item["created_at"]) ?></td>
                    <td>
                        <form method="POST"
                              onsubmit="return confirm('Delete this message?');">
                            <input type="hidden" name="csrf_token"
                                   value="<?= e($_SESSION["csrf_token"]) ?>">
                            <input type="hidden" name="message_id"
                                   value="<?= (int)$item["id"] ?>">
                            <button class="delete" name="delete">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">No messages received yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>

</div>
</body>
</html>
