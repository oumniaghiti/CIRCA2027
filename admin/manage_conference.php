
<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT first_name, last_name FROM admins WHERE id = ?"
);
$stmt->execute([$_SESSION["admin_id"]]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header("Location: ../admin.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $theme = trim($_POST["theme"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $objectives = trim($_POST["objectives"] ?? "");
    $target_audience = trim($_POST["target_audience"] ?? "");
    $topics = trim($_POST["topics"] ?? "");
    $conference_date = $_POST["conference_date"] ?? "";
    $venue = trim($_POST["venue"] ?? "");
    $address = trim($_POST["address"] ?? "");

    $map_latitude = ($_POST["map_latitude"] ?? "") !== ""
        ? $_POST["map_latitude"] : null;

    $map_longitude = ($_POST["map_longitude"] ?? "") !== ""
        ? $_POST["map_longitude"] : null;

    $capacity = (int) ($_POST["capacity"] ?? 0);

    if ($title === "" || $capacity <= 0) {
        $message = "Please enter a conference title and valid capacity.";
    } else {

        $stmt = $pdo->prepare(
            "UPDATE conference_info SET
                title = ?,
                theme = ?,
                description = ?,
                objectives = ?,
                target_audience = ?,
                topics = ?,
                conference_date = ?,
                venue = ?,
                address = ?,
                map_latitude = ?,
                map_longitude = ?,
                capacity = ?
             WHERE id = 1"
        );

        $stmt->execute([
            $title,
            $theme,
            $description,
            $objectives,
            $target_audience,
            $topics,
            $conference_date ?: null,
            $venue,
            $address,
            $map_latitude,
            $map_longitude,
            $capacity
        ]);

        $message = "Conference information updated successfully!";
    }
}

$stmt = $pdo->prepare(
    "SELECT * FROM conference_info WHERE id = 1"
);
$stmt->execute();
$conference = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$conference) {
    die("Conference information not found. Check your database.");
}

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Conference | CIRCA 2027</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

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

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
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
    font-size: 14px;
    white-space: nowrap;
}

.intro {
    background: linear-gradient(110deg, #38205f, #171747);
    color: white;
    border-radius: 18px;
    padding: 28px;
    margin-bottom: 25px;
}

.intro h2 {
    margin-bottom: 10px;
}

.intro p {
    color: #d4c9ed;
    line-height: 1.6;
}

.form-card {
    background: white;
    border: 1px solid #eeeaf6;
    border-radius: 16px;
    padding: 28px;
    max-width: 1000px;
}

.form-card h2 {
    font-size: 20px;
    margin-bottom: 25px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 9px;
    min-width: 0;
}

.field.full {
    grid-column: 1 / -1;
}

label {
    font-size: 14px;
    font-weight: bold;
    color: #40345e;
}

input, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ded9e9;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
    color: #333;
}

input:focus, textarea:focus {
    border-color: #6823d7;
    box-shadow: 0 0 0 3px #6823d71a;
}

textarea {
    resize: vertical;
    min-height: 100px;
}

.message {
    padding: 14px;
    border-radius: 9px;
    background: #e9f8ed;
    color: #24743c;
    margin-bottom: 20px;
    font-size: 14px;
}

.save-btn {
    background: #6823d7;
    color: white;
    border: none;
    padding: 14px 25px;
    border-radius: 9px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 25px;
}

.save-btn:hover {
    background: #4e19a8;
}

@media(max-width: 650px) {
    body {
        padding: 18px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<header class="topbar">

    <div>
        <h1>Manage Conference</h1>
        <p>Update the general information of CIRCA 2027.</p>
    </div>

    <div class="profile">
        <i class="fa-solid fa-user"></i>
        <?= e($admin["first_name"] . " " . $admin["last_name"]) ?>
    </div>

</header>

<section class="intro">

    <h2>Conference Information</h2>

    <p>
        Edit your conference details here.
        Changes will be saved in your database.
    </p>

</section>

<section class="form-card">

    <h2>General Information</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-grid">

            <div class="field">
                <label>Conference Title</label>
                <input type="text" name="title"
                value="<?= e($conference["title"]) ?>" required>
            </div>

            <div class="field">
                <label>Conference Theme</label>
                <input type="text" name="theme"
                value="<?= e($conference["theme"]) ?>">
            </div>

            <div class="field full">
                <label>Description</label>
                <textarea name="description"><?= e($conference["description"]) ?></textarea>
            </div>

            <div class="field full">
                <label>Objectives</label>
                <textarea name="objectives"><?= e($conference["objectives"]) ?></textarea>
            </div>

            <div class="field full">
                <label>Target Audience</label>
                <textarea name="target_audience"><?= e($conference["target_audience"]) ?></textarea>
            </div>

            <div class="field full">
                <label>Topics</label>
                <textarea name="topics"><?= e($conference["topics"]) ?></textarea>
            </div>

            <div class="field">
                <label>Conference Date</label>
                <input type="date" name="conference_date"
                value="<?= e($conference["conference_date"]) ?>">
            </div>

            <div class="field">
                <label>Venue</label>
                <input type="text" name="venue"
                value="<?= e($conference["venue"]) ?>">
            </div>

            <div class="field full">
                <label>Address</label>
                <input type="text" name="address"
                value="<?= e($conference["address"]) ?>">
            </div>

            <div class="field">
                <label>Map Latitude</label>
                <input type="number" step="any" name="map_latitude"
                value="<?= e($conference["map_latitude"]) ?>">
            </div>

            <div class="field">
                <label>Map Longitude</label>
                <input type="number" step="any" name="map_longitude"
                value="<?= e($conference["map_longitude"]) ?>">
            </div>

            <div class="field">
                <label>Conference Capacity</label>
                <input type="number" min="1" name="capacity"
                value="<?= e($conference["capacity"]) ?>" required>
            </div>

        </div>

        <button type="submit" class="save-btn">
            <i class="fa-solid fa-floppy-disk"></i>
            Save Changes
        </button>

    </form>

</section>

</body>
</html>
