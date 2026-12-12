
<?php
session_start();
require_once "../database.php";

// Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

$message = "";

// CSRF protection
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
$stmt = $pdo->query(
    "SELECT * FROM contacts ORDER BY created_at DESC"
);

$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Safe output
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
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f3fa;
    color: #252044;
    padding: 30px;
}

.container {
    max-width: 1100px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.header h1 {
    font-size: 27px;
}

a {
    color: #59418b;
    text-decoration: none;
}

a:hover {
    color: #38205f;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 14px;
    margin-bottom: 18px;
    box-shadow: 0 5px 20px #20134b09;
    border: 1px solid #eeeaf6;
}

.card h3 {
    margin-bottom: 20px;
}

.message {
    color: #27834b;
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
    vertical-align: top;
}

th {
    color: #77718e;
    font-size: 14px;
}

td {
    font-size: 14px;
    line-height: 1.6;
}

.delete {
    background: #fae8e8;
    color: #a52b2b;
    border: none;
    padding: 9px 13px;
    border-radius: 7px;
    cursor: pointer;
}

.delete:hover {
    background: #f5d5d5;
}

.table-wrap {
    overflow-x: auto;
}

@media(max-width: 650px) {
    body {
        padding: 15px;
    }

    table {
        min-width: 650px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Contact Messages</h1>

        <a href="dashboard.php?content=home"
           target="contentFrame">
            ← Back to Dashboard
        </a>
    </div>

    <?php if ($message): ?>
        <p class="message"><?= e($message) ?></p>
    <?php endif; ?>

    <section class="card">

        <h3>
            Received Messages (<?= count($messages) ?>)
        </h3>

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

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($_SESSION["csrf_token"]) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="message_id"
                                    value="<?= (int)$item["id"] ?>"
                                >

                                <button
                                    type="submit"
                                    class="delete"
                                    name="delete"
                                    value="1">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            No messages received yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

</body>
</html>
