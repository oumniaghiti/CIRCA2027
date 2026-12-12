
<?php
session_start();
require_once "../database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin.php");
    exit;
}

$role = $_SESSION["role"] ?? "organizer";
$isSuperAdmin = ($role === "super_admin");

// Get admin information
$stmt = $pdo->prepare(
    "SELECT first_name, last_name, username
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

// Statistics
$registrations = (int) $pdo->query(
    "SELECT COUNT(*) FROM registration"
)->fetchColumn();

$messages = (int) $pdo->query(
    "SELECT COUNT(*) FROM contacts"
)->fetchColumn();

$organizers = (int) $pdo->query(
    "SELECT COUNT(*) FROM admins WHERE role = 'organizer'"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CIRCA 2027 | Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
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

/* Sidebar */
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

/* Main */
.main {
    flex: 1;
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

/* Welcome */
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

/* Statistics */
.section-title {
    margin-bottom: 20px;
    font-size: 19px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 5px 20px #20134b09;
    border: 1px solid #eeeaf6;
}

.stat-icon {
    font-size: 25px;
    margin-bottom: 18px;
}

.stat-card h3 {
    font-size: 29px;
    margin-bottom: 7px;
    color: #34215c;
}

.stat-card p {
    color: #858096;
    font-size: 14px;
}

/* Actions */
.actions {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.action-card {
    background: white;
    border: 1px solid #eeeaf6;
    border-radius: 15px;
    padding: 24px;
    text-decoration: none;
    color: #30234f;
    transition: .3s;
}

.action-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px #20134b12;
}

.action-card h3 {
    margin: 12px 0 8px;
}

.action-card p {
    color: #858096;
    font-size: 14px;
    line-height: 1.6;
}

.action-icon {
    font-size: 25px;
}

@media(max-width: 850px) {
    .sidebar {
        width: 200px;
    }

    .stats {
        grid-template-columns: 1fr;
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

    .actions {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">CIRCA</div>
        <div class="logo-sub">CONFERENCE 2027</div>

        <div class="nav-title">MAIN MENU</div>

        <nav class="nav">
            <a href="dashboard.php" class="active"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
            <a href="../index.html"><i class="fa-regular fa-window-maximize"></i></i> View Website</a>
            <a href="registrations.php">
        <i class="fa-solid fa-users"></i> Registrations
    </a>
            <a  href="message.php"><i class="fa-solid fa-envelope"></i>  Messages</a>
            <a href="manage_conference.php"><i class="fa-solid fa-building"></i>
            Manage Conference</a>
            <?php if ($isSuperAdmin): ?>
                <a  href="manage_admins.php"><i class="fa-solid fa-users-gear"></i>  Manage Admins</a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-bottom">
            <a href="../logout.php" class="logout"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a>
        </div>

    </aside>

    <main class="main">

        <header class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Welcome to your conference control panel.</p>
            </div>

            <div class="profile">
                👤 <?= htmlspecialchars($adminName) ?>
            </div>
        </header>

        <section class="welcome">
            <h2>Welcome back, <?= htmlspecialchars($admin["first_name"]) ?>!</h2>
            <p>
                Manage your conference activities, monitor registrations
                and keep everything organized from one place.
            </p>
        </section>

        <h2 class="section-title">Overview</h2>

        <section class="stats">

            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-address-book"></i></div>
                <h3><?= $registrations ?></h3>
                <p>Total Registrations</p>
            </div>

            <div class="stat-card">
               <div class="stat-icon">
    <i class="fa-solid fa-envelope"></i>
</div>
                <h3><?= $messages ?></h3>
                <p>Contact Messages</p>
            </div>

            <?php if ($isSuperAdmin): ?>
            <div class="stat-card">
                <div class="stat-icon"><i class="fa-solid fa-user-group"></i></div>
                <h3><?= $organizers ?></h3>
                <p>Organizers</p>
            </div>
            <?php endif; ?>

        </section>

        <h2 class="section-title">Quick Actions</h2>

        <section class="actions">

            <a href="../index.html" class="action-card">
                <div class="action-icon"><i class="fa-regular fa-window-maximize"></i></div>
                <h3>View Website</h3>
                <p>Visit the public CIRCA 2027 conference website.</p>
            </a>

            <?php if ($isSuperAdmin): ?>
            <a href="manage_admins.php" class="action-card">
                <div class="action-icon"><i class="fa-solid fa-users-line"></i></div>
                <h3>Manage Admins</h3>
                <p>Create and manage organizer accounts.</p>
            </a>
            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
