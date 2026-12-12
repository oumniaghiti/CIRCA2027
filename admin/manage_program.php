<?php
session_start();
require_once "../database.php";

// Check admin login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

// Get admin information
$stmt = $pdo->prepare(
    "SELECT first_name, last_name
     FROM admins WHERE id = ?"
);
$stmt->execute([$_SESSION["admin_id"]]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header("Location: ../admin.php");
    exit;
}

$adminName = $admin["first_name"] . " " . $admin["last_name"];

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Initialize variables
$action = $_GET["action"] ?? "list";
$error = "";

$formData = [
    "title" => "",
    "description" => "",
    "session_date" => "",
    "start_time" => "",
    "end_time" => "",
    "speaker" => "",
    "location" => ""
];

$sessionId = 0;

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Check CSRF token
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST["action"] ?? "";

    // Delete session
    if ($action === "delete") {

        $id = (int)($_POST["id"] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare(
                "DELETE FROM sessions WHERE id = ?"
            );
            $stmt->execute([$id]);
        }

        header("Location: manage_program.php?msg=deleted");
        exit;
    }

    // Add or edit session
    if ($action === "save_add" || $action === "save_edit") {

        $formData = [
            "title" => trim($_POST["title"] ?? ""),
            "description" => trim($_POST["description"] ?? ""),
            "session_date" => $_POST["session_date"] ?? "",
            "start_time" => $_POST["start_time"] ?? "",
            "end_time" => $_POST["end_time"] ?? "",
            "speaker" => trim($_POST["speaker"] ?? ""),
            "location" => trim($_POST["location"] ?? "")
        ];

        $sessionId = (int)($_POST["id"] ?? 0);

        if (
            $formData["title"] === "" ||
            $formData["session_date"] === "" ||
            $formData["start_time"] === "" ||
            $formData["end_time"] === ""
        ) {
            $error = "Please fill in all required fields.";
        } elseif ($formData["end_time"] <= $formData["start_time"]) {
            $error = "End time must be after start time.";
        } else {

            // Add session
            if ($action === "save_add") {

                $stmt = $pdo->prepare(
                    "INSERT INTO sessions
                    (title, description, session_date, start_time,
                     end_time, speaker, location)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $formData["title"],
                    $formData["description"],
                    $formData["session_date"],
                    $formData["start_time"],
                    $formData["end_time"],
                    $formData["speaker"],
                    $formData["location"]
                ]);

                header("Location: manage_program.php?msg=added");
                exit;
            }

            // Edit session
            if ($action === "save_edit" && $sessionId > 0) {

                $stmt = $pdo->prepare(
                    "UPDATE sessions SET
                    title = ?,
                    description = ?,
                    session_date = ?,
                    start_time = ?,
                    end_time = ?,
                    speaker = ?,
                    location = ?
                    WHERE id = ?"
                );

                $stmt->execute([
                    $formData["title"],
                    $formData["description"],
                    $formData["session_date"],
                    $formData["start_time"],
                    $formData["end_time"],
                    $formData["speaker"],
                    $formData["location"],
                    $sessionId
                ]);

                header("Location: manage_program.php?msg=updated");
                exit;
            }
        }

        // Display the form again if there is an error
        $action = ($action === "save_add") ? "add" : "edit";
    }
}

// Load session for editing
if ($action === "edit" && $_SERVER["REQUEST_METHOD"] !== "POST") {

    $sessionId = (int)($_GET["id"] ?? 0);

    if ($sessionId <= 0) {
        header("Location: manage_program.php");
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM sessions WHERE id = ?"
    );
    $stmt->execute([$sessionId]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        header("Location: manage_program.php");
        exit;
    }

    $formData = $session;
}

// Get all sessions
$sessions = [];

if ($action === "list") {

    $stmt = $pdo->prepare(
        "SELECT * FROM sessions
         ORDER BY session_date, start_time"
    );

    $stmt->execute();
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Display success messages
$message = "";

if (isset($_GET["msg"])) {

    $messages = [
        "added" => "Session added successfully!",
        "updated" => "Session updated successfully!",
        "deleted" => "Session deleted successfully!"
    ];

    $message = $messages[$_GET["msg"]] ?? "";
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CIRCA 2027 | Manage Program</title>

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
}

.main {
    padding: 35px;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 35px;
}

.topbar h1 {
    font-size: 27px;
}

.topbar p {
    color: #77718e;
    margin-top: 7px;
}

.profile {
    background: white;
    padding: 12px 18px;
    border-radius: 12px;
    box-shadow: 0 4px 18px #20134b0c;
    font-size: 14px;
}

.welcome {
    background: linear-gradient(110deg, #38205f, #171747);
    color: white;
    border-radius: 18px;
    padding: 32px;
    margin-bottom: 30px;
    box-shadow: 0 10px 25px #21134b20;
}

.welcome h2 {
    font-size: 25px;
    margin-bottom: 12px;
}

.welcome p {
    color: #d4c9ed;
    line-height: 1.7;
}

.program-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.section-title {
    font-size: 19px;
}

.btn {
    display: inline-block;
    border: none;
    border-radius: 8px;
    padding: 11px 16px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.add-btn,
.save-btn {
    background: #6823d7;
    color: white;
}

.add-btn:hover,
.save-btn:hover {
    background: #5116b0;
}

.table-container,
.form-container {
    background: white;
    padding: 24px;
    border-radius: 15px;
    box-shadow: 0 5px 20px #20134b09;
    border: 1px solid #eeeaf6;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 15px 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

th {
    background: #f5f0ff;
    color: #59418b;
}

td {
    color: #514b65;
}

.actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.actions form {
    margin: 0;
}

.edit-btn {
    background: #eee5ff;
    color: #6823d7;
}

.delete-btn {
    background: #ffe6e6;
    color: #d62828;
}

.edit-btn:hover {
    background: #dfd0ff;
}

.delete-btn:hover {
    background: #ffd0d0;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #858096;
}

.form-container {
    max-width: 750px;
}

.form-container h2 {
    margin-bottom: 25px;
    color: #34215c;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 14px;
    font-weight: bold;
    color: #34215c;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd8eb;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
    background: white;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color: #6823d7;
}

.form-group textarea {
    min-height: 100px;
    resize: vertical;
}

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
}

.cancel-btn {
    background: #eeeaf5;
    color: #514b65;
}

.back-btn {
    display: inline-block;
    margin-bottom: 18px;
    color: #6823d7;
    text-decoration: none;
}

.message {
    background: #e5f7e9;
    color: #20743a;
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 20px;
}

.error {
    background: #ffe6e6;
    color: #b42318;
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 20px;
}

@media(max-width: 600px) {
    .main {
        padding: 20px;
    }

    .topbar,
    .program-header {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>
<main class="main">

    <header class="topbar">
        <div>
            <h1>Manage Program</h1>
            <p>Manage your CIRCA 2027 conference sessions.</p>
        </div>

        <div class="profile">
            👤 <?= e($adminName) ?>
        </div>
    </header>

    <section class="welcome">
        <h2>Conference Program</h2>
        <p>
            Add, edit and delete the sessions of your conference.
            Keep your program organized from here.
        </p>
    </section>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($action === "list"): ?>

        <div class="program-header">
            <h2 class="section-title">Conference Sessions</h2>

            <a href="manage_program.php?action=add" class="btn add-btn">
                + Add New Session
            </a>
        </div>

        <div class="table-container">

            <?php if (count($sessions) > 0): ?>

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Session Title</th>
                            <th>Date</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Speaker</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($sessions as $session): ?>
                            <tr>
                                <td><?= (int)$session["id"] ?></td>
                                <td><?= e($session["title"]) ?></td>
                                <td><?= e($session["session_date"]) ?></td>
                                <td><?= e($session["start_time"]) ?></td>
                                <td><?= e($session["end_time"]) ?></td>
                                <td><?= e($session["speaker"]) ?></td>
                                <td><?= e($session["location"]) ?></td>
                                <td>
                                    <div class="actions">

                                        <a
                                            href="manage_program.php?action=edit&id=<?= (int)$session["id"] ?>"
                                            class="btn edit-btn">
                                            Edit
                                        </a>

                                        <form
                                            action="manage_program.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this session?');">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION["csrf_token"]) ?>">

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$session["id"] ?>">

                                            <button type="submit" class="btn delete-btn">
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php else: ?>

                <p class="empty">
                    No sessions found. Click Add New Session to create one.
                </p>

            <?php endif; ?>

        </div>

    <?php elseif ($action === "add" || $action === "edit"): ?>

        <a href="manage_program.php" class="back-btn">
            ← Back to Manage Program
        </a>

        <div class="form-container">
            <h2>
                <?= $action === "add" ? "Add New Session" : "Edit Session" ?>
            </h2>

            <form action="manage_program.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION["csrf_token"]) ?>">

                <input
                    type="hidden"
                    name="action"
                    value="<?= $action === "add" ? "save_add" : "save_edit" ?>">

                <?php if ($action === "edit"): ?>
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$sessionId ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="title">Session Title *</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?= e($formData["title"]) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea
                        id="description"
                        name="description"><?= e($formData["description"]) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="session_date">Session Date *</label>
                    <input
                        type="date"
                        id="session_date"
                        name="session_date"
                        value="<?= e($formData["session_date"]) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="start_time">Start Time *</label>
                    <input
                        type="time"
                        id="start_time"
                        name="start_time"
                        value="<?= e($formData["start_time"]) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="end_time">End Time *</label>
                    <input
                        type="time"
                        id="end_time"
                        name="end_time"
                        value="<?= e($formData["end_time"]) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="speaker">Speaker</label>
                    <input
                        type="text"
                        id="speaker"
                        name="speaker"
                        value="<?= e($formData["speaker"]) ?>">
                </div>

                <div class="form-group">
                    <label for="location">Location</label>
                    <input
                        type="text"
                        id="location"
                        name="location"
                        value="<?= e($formData["location"]) ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn save-btn">
                        <?= $action === "add" ? "Add Session" : "Save Changes" ?>
                    </button>

                    <a href="manage_program.php" class="btn cancel-btn">
                        Cancel
                    </a>
                </div>

            </form>
        </div>

    <?php endif; ?>

</main>
</body>
</html>