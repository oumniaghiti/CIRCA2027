
<?php
session_start();
require_once "../database.php";

// 1. Check if admin is logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

// 2. Initialize variables
$errors = [];
$success = "";

$title = "";
$description = "";
$sessionDate = "";
$startTime = "";
$endTime = "";
$speaker = "";
$location = "";

// 3. Process the form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Receive form data
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $sessionDate = trim($_POST["session_date"] ?? "");
    $startTime = trim($_POST["start_time"] ?? "");
    $endTime = trim($_POST["end_time"] ?? "");
    $speaker = trim($_POST["speaker"] ?? "");
    $location = trim($_POST["location"] ?? "");

    // 4. Validate title
    if ($title === "") {
        $errors[] = "Session title is required.";
    } elseif (strlen($title) > 200) {
        $errors[] = "Title must not exceed 200 characters.";
    }

    // 5. Validate date
    $dateObject = DateTime::createFromFormat("!Y-m-d", $sessionDate);

    if (!$dateObject || $dateObject->format("Y-m-d") !== $sessionDate) {
        $errors[] = "Please enter a valid date.";
    }

    // 6. Validate time
    if ($startTime === "" || $endTime === "") {
        $errors[] = "Start time and end time are required.";
    } elseif ($endTime <= $startTime) {
        $errors[] = "End time must be later than start time.";
    }

    // 7. Validate speaker and location
    if (strlen($speaker) > 150) {
        $errors[] = "Speaker name is too long.";
    }

    if (strlen($location) > 150) {
        $errors[] = "Location is too long.";
    }

    // 8. Insert into database if no errors
    if (empty($errors)) {

        $sql = "INSERT INTO sessions
                (title, description, session_date, start_time,
                 end_time, speaker, location)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $title,
            $description,
            $sessionDate,
            $startTime,
            $endTime,
            $speaker,
            $location
        ]);

        $success = "Session added successfully!";

        // Clear form fields
        $title = "";
        $description = "";
        $sessionDate = "";
        $startTime = "";
        $endTime = "";
        $speaker = "";
        $location = "";
    }
}
?>
