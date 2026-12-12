
<?php
session_start();
require_once "../database.php";

// 1. Check if admin is logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

// 2. Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// 3. Initialize variables
$errors = [];
$success = "";

$title = "";
$description = "";
$sessionDate = "";
$startTime = "";
$endTime = "";
$speaker = "";
$location = "";

// 4. Process the form
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Receive form data
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $sessionDate = trim($_POST["session_date"] ?? "");
    $startTime = trim($_POST["start_time"] ?? "");
    $endTime = trim($_POST["end_time"] ?? "");
    $speaker = trim($_POST["speaker"] ?? "");
    $location = trim($_POST["location"] ?? "");

    // Check CSRF token
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errors[] = "Invalid form submission. Please try again.";
    }

    // Validate title
    if ($title === "") {
        $errors[] = "Session title is required.";
    } elseif (strlen($title) > 200) {
        $errors[] = "Title must not exceed 200 characters.";
    }

    // Validate date
    $dateObject = DateTime::createFromFormat("!Y-m-d", $sessionDate);

    if (!$dateObject || $dateObject->format("Y-m-d") !== $sessionDate) {
        $errors[] = "Please enter a valid date.";
    }

    // Validate time
    if ($startTime === "" || $endTime === "") {
        $errors[] = "Start time and end time are required.";
    } elseif ($endTime <= $startTime) {
        $errors[] = "End time must be later than start time.";
    }

    // Validate speaker and location
    if (strlen($speaker) > 150) {
        $errors[] = "Speaker name is too long.";
    }

    if (strlen($location) > 150) {
        $errors[] = "Location is too long.";
    }

    // 5. Insert into database if no errors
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

        // Generate a new token
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Session - CIRCA 2027</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            color: #333;
        }

        /* Sidebar */
        .sidebar {
            width: 240px;
            height: 100vh;
            background: #25213b;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 15px;
        }

        .sidebar h2 {
            color: white;
            text-align: center;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #ddd;
            text-decoration: none;
            padding: 13px;
            margin-bottom: 8px;
            border-radius: 5px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #6823d7;
            color: white;
        }

        /* Main content */
        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .page-header p {
            color: #777;
        }

        /* Form card */
        .form-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            max-width: 850px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #6823d7;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row .form-group {
            flex: 1;
        }

        /* Buttons */
        .buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .save-button {
            background: #6823d7;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        .save-button:hover {
            background: #5019a8;
        }

        .cancel-button {
            background: #eee;
            color: #333;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 5px;
            font-size: 14px;
        }

        .cancel-button:hover {
            background: #ddd;
        }

        /* Messages */
        .success {
            background: #e5f7e9;
            color: #207a36;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error {
            background: #fde8e8;
            color: #b42318;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error ul {
            padding-left: 20px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }

            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>

<body>

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>CIRCA 2027</h2>

        <a href="dashboard.php">Dashboard</a>

        <a href="manage_program.php" class="active">
            Manage Program
        </a>

        <a href="registrations.php">Manage Registrations</a>

        <?php if (($_SESSION["role"] ?? "") === "super_admin"): ?>
            <a href="manage_admins.php">Manage Admins</a>
        <?php endif; ?>

        <a href="../index.html">View Website</a>

    </aside>


    <!-- Main content -->
    <main class="main">

        <div class="page-header">
            <h1>Add New Session</h1>
            <p>Fill in the information to add a conference session.</p>
        </div>

        <div class="form-card">

            <!-- Success message -->
            <?php if ($success): ?>
                <div class="success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <!-- Error messages -->
            <?php if (!empty($errors)): ?>
                <div class="error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>


            <!-- Add session form -->
            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>"
                >

                <div class="form-group">
                    <label for="title">Session Title *</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?php echo htmlspecialchars($title); ?>"
                        maxlength="200"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea
                        id="description"
                        name="description"
                    ><?php echo htmlspecialchars($description); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="session_date">Session Date *</label>
                    <input
                        type="date"
                        id="session_date"
                        name="session_date"
                        value="<?php echo htmlspecialchars($sessionDate); ?>"
                        required
                    >
                </div>

                <div class="form-row">

                    <div class="form-group">
                        <label for="start_time">Start Time *</label>
                        <input
                            type="time"
                            id="start_time"
                            name="start_time"
                            value="<?php echo htmlspecialchars($startTime); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="end_time">End Time *</label>
                        <input
                            type="time"
                            id="end_time"
                            name="end_time"
                            value="<?php echo htmlspecialchars($endTime); ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-group">
                    <label for="speaker">Speaker Name</label>
                    <input
                        type="text"
                        id="speaker"
                        name="speaker"
                        value="<?php echo htmlspecialchars($speaker); ?>"
                        maxlength="150"
                    >
                </div>

                <div class="form-group">
                    <label for="location">Location</label>
                    <input
                        type="text"
                        id="location"
                        name="location"
                        value="<?php echo htmlspecialchars($location); ?>"
                        maxlength="150"
                    >
                </div>

                <div class="buttons">

                    <button type="submit" class="save-button">
                        Save Session
                    </button>

                    <a href="manage_program.php" class="cancel-button">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </main>

</body>
</html>
