
<?php


require_once "database.php";

// 1. استقبال البيانات
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim(strip_tags($_POST["name"] ?? ""));
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phonenumber"] ?? "");
$category = trim($_POST["category"] ?? "");
$organization = trim(strip_tags($_POST["organization"] ?? ""));
    $sessions = $_POST["sessions"] ?? [];
    $conditions = isset($_POST["conditions"]);
     
   $allowedCategories = ["student", "professional", "academic"];
if (!in_array($category, $allowedCategories, true)) {
    die("Invalid participant category.");
}
if (empty($sessions)) {
    die("Please select at least one session.");
}


    // 2. التحقق من المعلومات
    if (
        $name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9+\s()-]{8,20}$/', $phone) ||
        $category === "" ||
        $organization === "" ||
        !is_array($sessions) ||
        !$conditions
    ) {
        die("Please complete all required fields correctly.");
    }

    // Check conference capacity
$stmt = $pdo->prepare(
    "SELECT capacity FROM conference_info WHERE id = 1"
);
$stmt->execute();
$conference = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM registration
     WHERE status IN ('pending', 'approved', 'confirmed')"
);
$stmt->execute();
$registeredCount = (int) $stmt->fetchColumn();

if (!$conference || $registeredCount >= (int)$conference["capacity"]) {
    die("Sorry, the conference is full. Registration is closed.");
}


    // 3. معالجة شهادة الطالب
    $certificatePath = null;

    if (strtolower($category) === "student") {

        if (
            !isset($_FILES["certificate"]) ||
            $_FILES["certificate"]["error"] !== UPLOAD_ERR_OK
        ) {
            die("Student certificate is required.");
        }

        $file = $_FILES["certificate"];
         if ($file["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
    die("Invalid uploaded certificate.");
}
        if ($file["size"] > 5 * 1024 * 1024) {
            die("Certificate must be smaller than 5 MB.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);

        $allowedTypes = [
            "application/pdf" => "pdf",
            "image/jpeg" => "jpg",
            "image/png" => "png"
        ];

        if (!isset($allowedTypes[$mime])) {
            die("Only PDF, JPG and PNG files are allowed.");
        }

        $fileName = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mime];

       $uploadFolder = __DIR__ . "/uploads/certificates-of-students/";

// Create folder if it does not exist
if (!is_dir($uploadFolder)) {

    $created = @mkdir($uploadFolder, 0755, true);

if (!$created && !is_dir($uploadFolder)) {
    $error = error_get_last();
    die("Cannot create folder: " . $error["message"]);
}
}

// Check folder permissions
if (!is_writable($uploadFolder)) {
    die("Upload folder is not writable.");
}

// Check uploaded file
if (!is_uploaded_file($file["tmp_name"])) {
    die("Temporary uploaded file is invalid.");
}

// Move certificate
if (!move_uploaded_file($file["tmp_name"], $uploadFolder . $fileName)) {
    die("Could not save the certificate.");
}

$certificatePath = "/uploads/certificates-of-students/" . $fileName;

        $certificatePath = "/uploads/certificates-of-students/" . $fileName;
    }

    // 4. تحويل الجلسات المختارة إلى نص
    $sessionsText = implode(", ", $sessions);

    // 5. حفظ التسجيل في قاعدة البيانات
    $sql = "INSERT INTO registration
            (name, email, phonenumber, category, organization,
             certificate_path, sessions, conditions_accepted)
            VALUES
            (:name, :email, :phone, :category, :organization,
             :certificate, :sessions, :conditions)";

    $stmt = $pdo->prepare($sql);

   try {
    $stmt->execute([
        ":name" => $name,
        ":email" => $email,
        ":phone" => $phone,
        ":category" => $category,
        ":organization" => $organization,
        ":certificate" => $certificatePath,
        ":sessions" => $sessionsText,
        ":conditions" => 1
    ]);
        echo "Registration submitted successfully!";
} catch (PDOException $e) {
  
//integrity Constraint Violation in our db
    if ($e->getCode() === "23000") {
        http_response_code(409);
        echo "This email is already registered.";
        exit;
    }
//internal erver error
    error_log($e->getMessage());
    http_response_code(500);
    echo "Registration failed. Please try again.";
    exit;
}

}

?>

