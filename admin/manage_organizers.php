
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
$formData = [
    "full_name" => "",
    "role" => "",
    "institution" => "",
    "photo" => ""
];

$action = $_GET["action"] ?? "list";
$organizerId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

// Handle form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrf, $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $postAction = $_POST["action"] ?? "";

        // Delete organizer
        if ($postAction === "delete") {

            $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM organizers WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Team member deleted successfully.";
            } else {
                $error = "Invalid team member.";
            }

            $action = "list";
        }

        // Add or edit organizer
        elseif (
            $postAction === "save_add" ||
            $postAction === "save_edit"
        ) {

            $full_name = trim($_POST["full_name"] ?? "");
            $member_role = trim($_POST["role"] ?? "");
            $institution = trim($_POST["institution"] ?? "");
            $photo = trim($_POST["photo"] ?? "");

            $formData = [
                "full_name" => $full_name,
                "role" => $member_role,
                "institution" => $institution,
                "photo" => $photo
            ];

            if ($full_name === "" || $member_role === "") {
                $error = "Please fill in all required fields.";
                $action = $postAction === "save_add" ? "add" : "edit";

            } elseif (
                strlen($full_name) > 150 ||
                strlen($member_role) > 150 ||
                strlen($institution) > 150 ||
                strlen($photo) > 255
            ) {
                $error = "Some fields are too long.";
                $action = $postAction === "save_add" ? "add" : "edit";

            } else {

                if ($postAction === "save_add") {

                    $stmt = $pdo->prepare(
                        "INSERT INTO organizers
                         (full_name, role, institution, photo)
                         VALUES (?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $full_name,
                        $member_role,
                        $institution,
                        $photo
                    ]);

                    $message = "Team member added successfully.";
                    $action = "list";

                } else {

                    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

                    if (!$id) {
                        $error = "Invalid team member.";
                        $action = "list";
                    } else {
                        $stmt = $pdo->prepare(
                            "UPDATE organizers
                             SET full_name = ?,
                                 role = ?,
                                 institution = ?,
                                 photo = ?
                             WHERE id = ?"
                        );

                        $stmt->execute([
                            $full_name,
                            $member_role,
                            $institution,
                            $photo,
                            $id
                        ]);

                        $message = "Team member updated successfully.";
                        $action = "list";
                    }
                }
            }
        }
    }
}

// Load organizer for editing
if ($action === "edit" && $organizerId && $_SERVER["REQUEST_METHOD"] !== "POST") {

    $stmt = $pdo->prepare("SELECT * FROM organizers WHERE id = ?");
    $stmt->execute([$organizerId]);
    $organizer = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($organizer) {
        $formData = $organizer;
    } else {
        $error = "Team member not found.";
        $action = "list";
    }
}

// Get all organizers
$stmt = $pdo->query("SELECT * FROM organizing_team ORDER BY id DESC");
$organizers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.organizers-page {
    padding: 25px;
    font-family: Arial, sans-serif;
    color: #222;
}

.organizers-page h2 {
    color: #29234d;
    margin-bottom: 8px;
}

.organizers-subtitle {
    color: #777;
    margin-bottom: 25px;
}

.organizer-section {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}

.organizer-section h3 {
    color: #29234d;
    margin-bottom: 18px;
}

.organizer-message,
.organizer-error {
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 18px;
}

.organizer-message {
    background: #e4f7e9;
    color: #176b35;
}

.organizer-error {
    background: #fde8e8;
    color: #a52828;
}

.organizer-btn {
    display: inline-block;
    border: none;
    padding: 10px 17px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    color: white;
    background: #33265f;
}

.organizer-btn:hover {
    background: #493781;
}

.add-organizer {
    margin-bottom: 18px;
}

.organizer-table {
    width: 100%;
    border-collapse: collapse;
}

.organizer-table th,
.organizer-table td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.organizer-table th {
    background: #f7f6fa;
    color: #30264e;
}

.organizer-photo {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
}

.organizer-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.organizer-edit {
    color: #33265f;
    text-decoration: none;
}

.organizer-delete {
    border: none;
    padding: 7px 11px;
    border-radius: 5px;
    color: white;
    background: #c93636;
    cursor: pointer;
}

.organizer-form {
    max-width: 700px;
}

.organizer-form .form-group {
    margin-bottom: 18px;
}

.organizer-form label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

.organizer-form input {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 6px;
    box-sizing: border-box;
}

.organizer-form small {
    display: block;
    color: #777;
    margin-top: 6px;
}

.organizer-form .form-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.organizer-cancel,
.organizer-back {
    color: #555;
    text-decoration: none;
}

.organizer-empty {
    color: #777;
    padding: 15px 0;
}

@media(max-width: 700px) {
    .organizer-section {
        overflow-x: auto;
    }
}
</style>

<div class="organizers-page">

    <h2>Manage Organizing Team</h2>
    <p class="organizers-subtitle">
        Add, edit and manage organizing team members.
    </p>

    <?php if ($message): ?>
        <div class="organizer-message"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="organizer-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($action === "list"): ?>

        <!-- Organizing team list -->
        <div class="organizer-section">

            <a href="manage_organizers.php?action=add"
               class="organizer-btn add-organizer">
                + Add Team Member
            </a>

            <h3>Organizing Team (<?= count($organizers) ?>)</h3>

            <?php if (count($organizers) > 0): ?>

                <table class="organizer-table">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Institution</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($organizers as $organizer): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($organizer["photo"])): ?>
                                        <img
                                            src="../<?= e(ltrim($organizer["photo"], "/")) ?>"
                                            class="organizer-photo"
                                            alt="Organizer">
                                    <?php else: ?>
                                        No photo
                                    <?php endif; ?>
                                </td>

                                <td><?= e($organizer["full_name"]) ?></td>
                                <td><?= e($organizer["role"]) ?></td>
                                <td><?= e($organizer["institution"]) ?></td>

                                <td>
                                    <div class="organizer-actions">

                                        <a
                                            class="organizer-edit"
                                            href="manage_organizers.php?action=edit&id=<?= (int)$organizer["id"] ?>">
                                            Edit
                                        </a>

                                        <form method="POST"
                                              onsubmit="return confirm('Delete this team member?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($csrf) ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="delete">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= (int)$organizer["id"] ?>">

                                            <button type="submit"
                                                    class="organizer-delete">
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

                <p class="organizer-empty">
                    No organizing team members found.
                    Click Add Team Member to create one.
                </p>

            <?php endif; ?>

        </div>

    <?php elseif ($action === "add" || $action === "edit"): ?>

        <!-- Add or edit form -->
        <a href="manage_organizers.php" class="organizer-back">
            ← Back to Organizing Team
        </a>

        <div class="organizer-section">

            <h3>
                <?= $action === "add" ? "Add Team Member" : "Edit Team Member" ?>
            </h3>

            <form method="POST" class="organizer-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($csrf) ?>">

                <input type="hidden"
                       name="action"
                       value="<?= $action === "add" ? "save_add" : "save_edit" ?>">

                <?php if ($action === "edit"): ?>
                    <input type="hidden"
                           name="id"
                           value="<?= (int)$organizerId ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        value="<?= e($formData["full_name"]) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="role">Role *</label>
                    <input
                        type="text"
                        id="role"
                        name="role"
                        placeholder="Example: Conference Chair"
                        value="<?= e($formData["role"]) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="institution">Institution</label>
                    <input
                        type="text"
                        id="institution"
                        name="institution"
                        placeholder="Example: CIRCA 2027"
                        value="<?= e($formData["institution"]) ?>">
                </div>

                <div class="form-group">
                    <label for="photo">Photo Path</label>
                    <input
                        type="text"
                        id="photo"
                        name="photo"
                        placeholder="images/organizer1.jpg"
                        value="<?= e($formData["photo"]) ?>">

                    <small>
                        Enter the relative path of the image.
                        This field stores a path, not an uploaded file.
                    </small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="organizer-btn">
                        <?= $action === "add" ? "Add Team Member" : "Save Changes" ?>
                    </button>

                    <a href="manage_organizers.php"
                       class="organizer-cancel">
                        Cancel
                    </a>
                </div>

            </form>

        </div>

    <?php endif; ?>

</div>
