
<?php
session_start();
require_once "../database.php";

// ======================================
// 1. CHECK ADMIN LOGIN
// ======================================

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
// Helper function
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// ======================================
// 3. DEFAULT VALUES
// ======================================

$action = $_GET["action"] ?? "list";
$error = "";

$formData = [
    "first_name" => "",
    "last_name" => "",
    "job_title" => "",
    "organization" => "",
    "biography" => "",
    "photo" => ""
];

$speakerId = 0;

// ======================================
// 4. HANDLE FORM SUBMISSIONS
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {
$action = $_POST["action"] ?? "";

    // ----------------------------------
    // DELETE SPEAKER
    // ----------------------------------

    if ($action === "delete") {

        $id = (int)($_POST["id"] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare(
                "DELETE FROM speakers WHERE id = ?"
            );
            $stmt->execute([$id]);
        }

        header("Location: manage_speakers.php?msg=deleted");
        exit;
    }

    // ----------------------------------
    // ADD OR EDIT SPEAKER
    // ----------------------------------

    if ($action === "save_add" || $action === "save_edit") {

        $formData = [
            "first_name" => trim($_POST["first_name"] ?? ""),
            "last_name" => trim($_POST["last_name"] ?? ""),
            "job_title" => trim($_POST["job_title"] ?? ""),
            "organization" => trim($_POST["organization"] ?? ""),
            "biography" => trim($_POST["biography"] ?? ""),
            "photo" => trim($_POST["photo"] ?? "")
        ];
