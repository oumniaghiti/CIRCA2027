
<?php
session_start();
require_once "../database.php";

// Check login
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

// Get admin role
$role = $_SESSION["role"] ?? "organizer";
$isSuperAdmin = ($role === "super_admin");

// Get admin info
$stmt = $pdo->prepare(
    "SELECT first_name, last_name, username
     FROM admins WHERE id = ?"
);
$stmt->execute([$_SESSION["admin_id"]]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["csrf_token"];
$message = "";
$error = "";

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Default values
$editSpeaker = [
    "id" => "",
    "first_name" => "",
    "last_name" => "",
    "job_title" => "",
    "organization" => "",
    "biography" => "",
    "photo" => ""
];

// Handle form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrf, $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $action = $_POST["action"] ?? "";

        // Delete speaker
        if ($action === "delete") {
            $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM speakers WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Speaker deleted successfully.";
            } else {
                $error = "Invalid speaker.";
            }
        }

        // Add or edit speaker
        elseif ($action === "save") {

            $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

            $first_name = trim($_POST["first_name"] ?? "");
            $last_name = trim($_POST["last_name"] ?? "");
            $job_title = trim($_POST["job_title"] ?? "");
            $organization = trim($_POST["organization"] ?? "");
            $biography = trim($_POST["biography"] ?? "");
            $photo = trim($_POST["photo"] ?? "");

            $editSpeaker = [
                "id" => $id ?: "",
                "first_name" => $first_name,
                "last_name" => $last_name,
                "job_title" => $job_title,
                "organization" => $organization,
                "biography" => $biography,
                "photo" => $photo
            ];

            if (
                $first_name === "" ||
                $last_name === "" ||
                $job_title === ""
            ) {
                $error = "Please fill in all required fields.";
            } elseif (
                strlen($first_name) > 100 ||
                strlen($last_name) > 100 ||
                strlen($job_title) > 150 ||
                strlen($organization) > 150
            ) {
                $error = "Some fields are too long.";
            } elseif (
                $photo !== "" &&
                !filter_var($photo, FILTER_VALIDATE_URL)
            ) {
                $error = "Please enter a valid photo URL.";
            } else {

                if ($id) {
                    $stmt = $pdo->prepare(
                        "UPDATE speakers
                         SET first_name = ?,
                             last_name = ?,
                             job_title = ?,
                             organization = ?,
                             biography = ?,
                             photo = ?
                         WHERE id = ?"
                    );

                    $stmt->execute([
                        $first_name,
                        $last_name,
                        $job_title,
                        $organization,
                        $biography,
                        $photo,
                        $id
                    ]);

                    $message = "Speaker updated successfully.";

                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO speakers
                         (first_name, last_name, job_title,
                          organization, biography, photo)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $first_name,
                        $last_name,
                        $job_title,
                        $organization,
                        $biography,
                        $photo
                    ]);

                    $message = "Speaker added successfully.";
                }

                $editSpeaker = [
                    "id" => "",
                    "first_name" => "",
                    "last_name" => "",
                    "job_title" => "",
                    "organization" => "",
                    "biography" => "",
                    "photo" => ""
                ];
            }
        }
    }
}

// Load speaker for editing
if (isset($_GET["edit"]) && !$error) {
    $id = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM speakers WHERE id = ?");
        $stmt->execute([$id]);
        $speaker = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($speaker) {
            $editSpeaker = $speaker;
        }
    }
}

// Get all speakers
$stmt = $pdo->query("SELECT * FROM speakers ORDER BY id DESC");
$speakers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.speakers-page {
    padding: 25px;
    color: #222;
    font-family: Arial, sans-serif;
}

.speakers-page h2 {
    margin-bottom: 8px;
    color: #252044;
}

.speakers-page .subtitle {
    color: #777;
    margin-bottom: 25px;
}

.speaker-message {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
    background: #e4f7e9;
    color: #176b35;
}

.speaker-error {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
    background: #fde8e8;
    color: #a52828;
}

.speaker-section {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}

.speaker-section h3 {
    color: #29234d;
    margin-bottom: 18px;
}

.speaker-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.speaker-form .full {
    grid-column: 1 / -1;
}

.speaker-form label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
    font-size: 14px;
}

.speaker-form input,
.speaker-form textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 6px;
    box-sizing: border-box;
}

.speaker-form textarea {
    min-height: 100px;
    resize: vertical;
}

.speaker-btn {
    border: none;
    padding: 10px 18px;
    border-radius: 6px;
    cursor: pointer;
    color: white;
    background: #33265f;
}

.speaker-btn:hover {
    background: #493781;
}

.speaker-cancel {
    color: #555;
    margin-left: 10px;
    text-decoration: none;
}

.speaker-table {
    width: 100%;
    border-collapse: collapse;
}

.speaker-table th,
.speaker-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.speaker-table th {
    background: #f7f6fa;
    color: #30264e;
}

.speaker-photo {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    object-fit: cover;
}

.speaker-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.speaker-edit {
    color: #33265f;
    text-decoration: none;
}

.speaker-delete {
    background: #c93636;
    border: none;
    color: white;
    padding: 7px 10px;
    border-radius: 5px;
    cursor: pointer;
}

@media(max-width: 700px) {
    .speaker-form {
        grid-template-columns: 1fr;
    }

    .speaker-form .full {
        grid-column: auto;
    }

    .speaker-section {
        overflow-x: auto;
    }
}
</style>

<div class="speakers-page">

    <h2>Manage Speakers</h2>
    <p class="subtitle">Add, edit and manage conference speakers.</p>

    <?php if ($message): ?>
        <div class="speaker-message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="speaker-error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Add or edit form -->
    <div class="speaker-section">

        <h3>
            <?= $editSpeaker["id"] ? "Edit Speaker" : "Add New Speaker" ?>
        </h3>

        <form method="POST" class="speaker-form">

            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e($editSpeaker["id"]) ?>">

            <div>
                <label>First Name *</label>
                <input type="text" name="first_name"
                       value="<?= e($editSpeaker["first_name"]) ?>" required>
            </div>

            <div>
                <label>Last Name *</label>
                <input type="text" name="last_name"
                       value="<?= e($editSpeaker["last_name"]) ?>" required>
            </div>

            <div>
                <label>Job Title *</label>
                <input type="text" name="job_title"
                       value="<?= e($editSpeaker["job_title"]) ?>" required>
            </div>

            <div>
                <label>Organization</label>
                <input type="text" name="organization"
                       value="<?= e($editSpeaker["organization"]) ?>">
            </div>

            <div class="full">
                <label>Biography</label>
                <textarea name="biography"><?= e($editSpeaker["biography"]) ?></textarea>
            </div>

            <div class="full">
                <label>Photo URL</label>
                <input type="url" name="photo"
                       value="<?= e($editSpeaker["photo"]) ?>"
                       placeholder="https://example.com/photo.jpg">
            </div>

            <div class="full">
                <button type="submit" class="speaker-btn">
                    <?= $editSpeaker["id"] ? "Update Speaker" : "Add Speaker" ?>
                </button>

                <?php if ($editSpeaker["id"]): ?>
                    <a href="manage_speakers.php" class="speaker-cancel">
                        Cancel
                    </a>
                <?php endif; ?>
            </div>

        </form>
    </div>

    <!-- Speakers table -->
    <div class="speaker-section">

        <h3>All Speakers (<?= count($speakers) ?>)</h3>

        <table class="speaker-table">

            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Job Title</th>
                    <th>Organization</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($speakers) > 0): ?>

                    <?php foreach ($speakers as $speaker): ?>

                        <tr>
                            <td>
                                <?php if (!empty($speaker["photo"])): ?>
                                    <img src="<?= e($speaker["photo"]) ?>"
                                         class="speaker-photo" alt="Speaker">
                                <?php else: ?>
                                    No photo
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= e($speaker["first_name"] . " " . $speaker["last_name"]) ?>
                            </td>

                            <td><?= e($speaker["job_title"]) ?></td>

                            <td><?= e($speaker["organization"]) ?></td>

                            <td>
                                <div class="speaker-actions">

                                    <a class="speaker-edit"
                                       href="manage_speakers.php?edit=<?= (int)$speaker["id"] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Delete this speaker?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($csrf) ?>">

                                        <input type="hidden" name="action"
                                               value="delete">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$speaker["id"] ?>">

                                        <button type="submit" class="speaker-delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No speakers found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>
