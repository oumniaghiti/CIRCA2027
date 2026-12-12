
<?php
session_start();
require_once "database.php";

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Redirect
function go($url) {
    header("Location: " . $url);
    exit;
}

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";

// Check if a Super Admin already exists
$stmt = $pdo->query(
    "SELECT COUNT(*) FROM admins WHERE role = 'super_admin'"
);

$superAdminCount = (int)$stmt->fetchColumn();


// =====================================
// CREATE FIRST SUPER ADMIN
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["create_super_admin"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    // Check again before creating
    $check = $pdo->query(
        "SELECT COUNT(*) FROM admins WHERE role = 'super_admin'"
    );

    if ((int)$check->fetchColumn() > 0) {

        $message = "A Super Admin account already exists.";

    } else {

        $first_name = trim($_POST["first_name"] ?? "");
        $last_name  = trim($_POST["last_name"] ?? "");
        $username   = trim($_POST["username"] ?? "");
        $email      = trim($_POST["email"] ?? "");
        $password   = $_POST["password"] ?? "";

        if (
            $first_name === "" ||
            $last_name === "" ||
            $username === "" ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($password) < 8
        ) {

            $message = "Please complete all fields correctly. Password must contain at least 8 characters.";

        } else {

            try {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO admins
                    (first_name, last_name, username, email, password, role)
                    VALUES (?, ?, ?, ?, ?, 'super_admin')"
                );

                $stmt->execute([
                    $first_name,
                    $last_name,
                    $username,
                    $email,
                    $hashedPassword
                ]);

                // Automatically log in the new Super Admin
                session_regenerate_id(true);

                $_SESSION["admin_id"] = $pdo->lastInsertId();
                $_SESSION["first_name"] = $first_name;
                $_SESSION["username"] = $username;
                $_SESSION["role"] = "super_admin";

                go("admin/dashboard.php");

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $message = "Username or email already exists, or a database error occurred.";
            }
        }
    }
}


// =====================================
// LOGIN FOR ALL ADMINS
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["login"])) {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request.");
    }

    $identifier = trim($_POST["identifier"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT * FROM admins
         WHERE username = ? OR email = ?
         LIMIT 1"
    );

    $stmt->execute([$identifier, $identifier]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin["password"])) {

        session_regenerate_id(true);

        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["first_name"] = $admin["first_name"];
        $_SESSION["username"] = $admin["username"];
        $_SESSION["role"] = $admin["role"];

        go("admin/dashboard.php");

    } else {

        $message = "Incorrect username/email or password.";
    }
}


// =====================================
// PAGE DISPLAY
// =====================================

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CIRCA 2027 - Admin</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #10102d;
            color: white;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: #1c1b46;
            width: 90%;
            max-width: 430px;
            padding: 30px;
            border-radius: 15px;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        p {
            text-align: center;
            color: #ddd;
        }

        label {
            display: block;
            margin-top: 12px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: none;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 22px;
            border: none;
            border-radius: 7px;
            background: #7652a8;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #906bc2;
        }

        .message {
            color: #ffb5b5;
            margin-top: 15px;
        }

    </style>

</head>

<body>

<div class="container">

    <?php if (isset($_SESSION["admin_id"])): ?>

        <h2>Welcome!</h2>

        <p>You are already logged in.</p>

        <button onclick="window.location.href='admin/dashboard.php'">
            Go to Dashboard
        </button>


    <?php elseif ($superAdminCount === 0): ?>

        <!-- FIRST SUPER ADMIN SETUP -->

        <h2>Create Super Admin</h2>

        <p>Create your personal administrator account.</p>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >

            <label>First Name</label>

            <input
                type="text"
                name="first_name"
                required
            >

            <label>Last Name</label>

            <input
                type="text"
                name="last_name"
                required
            >

            <label>Username</label>

            <input
                type="text"
                name="username"
                required
            >

            <label>Email</label>

            <input
                type="email"
                name="email"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                minlength="8"
                required
            >

            <button type="submit" name="create_super_admin">
                Create My Super Admin Account
            </button>

        </form>


    <?php else: ?>

        <!-- LOGIN FOR ALL ADMINS -->

        <h2>CIRCA 2027 Admin Login</h2>

        <p>Login to your account.</p>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >

            <label>Username or Email</label>

            <input
                type="text"
                name="identifier"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                required
            >

            <button type="submit" name="login">
                Login
            </button>

        </form>

    <?php endif; ?>


    <?php if ($message !== ""): ?>

        <p class="message"><?= e($message) ?></p>

    <?php endif; ?>

</div>

</body>
</html>
