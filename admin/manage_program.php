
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
    "SELECT first_name, last_name FROM admins WHERE id = ?"
);
$stmt->execute([$_SESSION["admin_id"]]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header("Location: ../admin.php");
    exit;
}

// Get all sessions
$stmt = $pdo->prepare(
    "SELECT * FROM sessions ORDER BY session_date, start_time"
);
$stmt->execute();
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Program | CIRCA 2027</title>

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

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    background: linear-gradient(180deg, #24134b, #11113d);
    color: white;
    padding: 30px 20px;
    display: flex;
    flex-direction: column;
}

.logo {
    font-size: 27px;
    font-weight: bold;
    letter-spacing: 3px;
    margin-bottom: 5px;
}

.logo-sub {
    color: #b8a6e8;
    font-size: 11px;
    letter-spacing: 2px;
    margin-bottom: 45px;
}

.nav-title {
    color: #a99bc9;
    font-size: 11px;
    margin-bottom: 15px;
    letter-spacing: 2px;
}

.nav a {
    display: block;
    color: #ddd6f0;
    text-decoration: none;
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 8px;
    transition: .3s;
}

.nav a:hover,
.nav a.active {
    background: #59418b;
    color: white;
}

.sidebar-bottom {
    margin-top: auto;
}

.logout {
    display: block;
    padding: 13px;
    border-radius: 10px;
    text-decoration: none;
    color: #ffcccc;
    background: #ffffff12;
}

/* MAIN CONTENT */

.main {
    flex: 1;
    padding: 35px;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
    gap: 15px;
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

/* PAGE INTRODUCTION */

.page-intro {
    background: linear-gradient(110deg, #38205f, #171747);
    color: white;
    border-radius: 18px;
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 10px 25px #21134b20;
}

.page-intro h2 {
    font-size: 24px;
    margin-bottom: 10px;
}

.page-intro p {
    color: #d4c9ed;
    line-height: 1.7;
}

/* CONTENT CARD */

.content-card {
    background: white;
    border: 1px solid #eeeaf6;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 5px 20px #20134b09;
}

.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.content-header h2 {
    font-size: 20px;
}

/* ADD BUTTON */

.add-btn {
    display: inline-block;
    background: #6823d7;
    color: white;
    padding: 13px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
    transition: .3s;
}

.add-btn:hover {
    background: #4e19a8;
    transform: translateY(-2px);
}

/* TABLE */

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

thead {
    background: #f5f2fc;
}

th {
    text-align: left;
    padding: 16px 12px;
    color: #59418b;
    font-size: 13px;
}

td {
    padding: 16px 12px;
    border-bottom: 1px solid #eeeaf6;
    font-size: 14px;
    color: #504b65;
}

tbody tr:hover {
    background: #faf9fe;
}

/* EMPTY MESSAGE */

.empty-message {
    text-align: center;
    padding: 40px 15px;
    color: #858096;
}

.empty-message p {
    margin-top: 10px;
}

/* RESPONSIVE */

@media(max-width: 850px) {
    .sidebar {
        width: 200px;
    }
}

@media(max-width: 600px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
    }

    .main {
        padding: 20px;
    }

    .topbar,
    .content-header {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">CIRCA</div>
        <div class="logo-sub">CONFERENCE 2027</div>

        <div class="nav-title">MAIN MENU</div>

        <nav class="nav">
            <a href="dashboard.php">▦ Dashboard</a>
            <a href="../index.html">⌂ View Website</a>
            <a href="manage_program.php" class="active">📅 Manage Program</a>
            <a href="registrations.php">📝 Manage Registrations</a>
            <a href="manage_admins.php">♙ Manage Admins</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../logout.php" class="logout">↪ Logout</a>
        </div>

    </aside>

    <!-- MAIN -->
    <main class="main">

        <header class="topbar">
            <div>
                <h1>Manage Program</h1>
                <p>Organize your CIRCA 2027 conference sessions.</p>
            </div>

            <div class="profile">
                👤 <?= htmlspecialchars($admin["first_name"] . " " . $admin["last_name"]) ?>
            </div>
        </header>

        <section class="page-intro">
            <h2>Conference Program</h2>
            <p>
                Manage your conference schedule, organize sessions
                and keep your program updated.
            </p>
        </section>

        <section class="content-card">

            <div class="content-header">
                <h2>All Conference Sessions</h2>

                <a href="add_session.php" class="add-btn">
                    + Add New Session
                </a>
            </div>

            <?php if (count($sessions) > 0): ?>

                <div class="table-container">

                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Session Title</th>
                                <th>Date</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Speaker</th>
                                <th>Location</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($sessions as $session): ?>

                                <tr>
                                    <td><?= htmlspecialchars($session["id"]) ?></td>
                                    <td><?= htmlspecialchars($session["title"]) ?></td>
                                    <td><?= htmlspecialchars($session["session_date"]) ?></td>
                                    <td><?= htmlspecialchars($session["start_time"]) ?></td>
                                    <td><?= htmlspecialchars($session["end_time"]) ?></td>
                                    <td><?= htmlspecialchars($session["speaker"] ?? "") ?></td>
                                    <td><?= htmlspecialchars($session["location"] ?? "") ?></td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>

            <?php else: ?>

                <div class="empty-message">
                    <h3>No Sessions Yet</h3>
                    <p>Click "Add New Session" to create your first conference session.</p>
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
