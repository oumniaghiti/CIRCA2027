
<?php
session_start();
require_once "../database.php";

// Protect this page
if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "super_admin") {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$error = "";

// Create organizer
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["create"])) {

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        $first_name === "" || $last_name === "" ||
        $username === "" || $email === "" || $password === ""
    ) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO admins
                (first_name, last_name, username, email, password, role)
                VALUES (?, ?, ?, ?, ?, 'organizer')"
            );

            $stmt->execute([
                $first_name,
                $last_name,
                $username,
                $email,
                $hash
            ]);

            $message = "Organizer account created successfully!";

        } catch (PDOException $e) {
            if ($e->getCode() == "23000") {
                $error = "Username or email already exists.";
            } else {
                $error = "Unable to create account. Please try again.";
            }
        }
    }
}

// Delete organizer
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete"])) {

    $id = (int) ($_POST["admin_id"] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare(
            "DELETE FROM admins WHERE id = ? AND role = 'organizer'"
        );
        $stmt->execute([$id]);
        $message = "Organizer deleted successfully.";
    }
}

// Get organizers
$stmt = $pdo->query(
    "SELECT id, first_name, last_name, username, email, created_at
     FROM admins
     WHERE role = 'organizer'
     ORDER BY id DESC"
);

$organizers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CIRCA 2027 | Manage Admins</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f3fa;
    color: #252044;
    padding: 35px;
}

.container {
    max-width: 1050px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.header a {
    text-decoration: none;
    color: #59418b;
}

h1 {
    margin-bottom: 8px;
}

.subtitle {
    color: #77718e;
}

.card {
    background: white;
    padding: 28px;
    border-radius: 16px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px #20134b09;
}

h2 {
    font-size: 20px;
    margin-bottom: 22px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 17px;
}

label {
    display: block;
    font-size: 13px;
    margin-bottom: 8px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ded9e9;
    border-radius: 9px;
    outline: none;
}

input:focus {
    border-color: #59418b;
}

button {
    border: none;
    border-radius: 9px;
    padding: 13px 20px;
    cursor: pointer;
    margin-top: 20px;
}

.create {
    background: #38205f;
    color: white;
}

.delete {
    background: #fae8e8;
    color: #a52b2b;
    margin: 0;
    padding: 9px 13px;
}

.message {
    background: #e5f5e9;
    color: #216b37;
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.error {
    background: #ffe8e8;
    color: #a52b2b;
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 15px 12px;
    text-align: left;
    border-bottom: 1px solid #eeeaf6;
    font-size: 14px;
}

th {
    color: #77718e;
    font-size: 12px;
}

@media(max-width: 650px) {
    body {
        padding: 15px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <div>
            <h1>Manage Organizers</h1>
            <p class="subtitle">Create and manage CIRCA 2027 organizer accounts.</p>
        </div>
        <a href="dashboard.php">← Back to Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Create New Organizer</h2>

        <form method="POST">
            <div class="form-grid">

                <div>
                    <label>First Name</label>
                    <input type="text" name="first_name" required>
                </div>

                <div>
                    <label>Last Name</label>
                    <input type="text" name="last_name" required>
                </div>

                <div>
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>

                <div>
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>

                <div>
                    <label>Password</label>
                    <input type="password" name="password" minlength="8" required>
                </div>

            </div>

            <button type="submit" name="create" class="create">
                + Create Organizer
            </button>
        </form>
    </section>

    <section class="card">
        <h2>Existing Organizers</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($organizers) > 0): ?>

                    <?php foreach ($organizers as $organizer): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($organizer["first_name"] . " " . $organizer["last_name"]) ?>
                        </td>

                        <td><?= htmlspecialchars($organizer["username"]) ?></td>

                        <td><?= htmlspecialchars($organizer["email"]) ?></td>

                        <td><?= htmlspecialchars($organizer["created_at"]) ?></td>

                        <td>
                            <form method="POST"
                                  onsubmit="return confirm('Delete this organizer?');">
                                <input type="hidden" name="admin_id"
                                       value="<?= (int) $organizer["id"] ?>">
                                <button type="submit" name="delete" class="delete">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="5">No organizers have been created yet.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

</body>
</html>
