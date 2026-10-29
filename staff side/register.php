<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// 1. Handle the registration form
$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name            = trim($_POST['full_name'] ?? '');
    $companyName     = trim($_POST['company_name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = "Please fill in all the required fields.";

    } elseif (($emailProblem = check_email_allowed($email)) !== '') {
        $error = $emailProblem;

    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";

    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match. Please try again.";

    } else {
        // Make sure the email is not already registered.
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $error = "That email is already registered.";
        } else {

            // 2. Save the profile picture if one was uploaded.
            $profilePath = null;

            if (isset($_FILES['profilePic']) && $_FILES['profilePic']['error'] === UPLOAD_ERR_OK) {
                $allowed  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                $mimeType = mime_content_type($_FILES['profilePic']['tmp_name']);

                if (!isset($allowed[$mimeType])) {
                    $error = "Profile picture must be a JPG, PNG, GIF or WEBP image.";
                } elseif ($_FILES['profilePic']['size'] > 2 * 1024 * 1024) {
                    $error = "Profile picture must be smaller than 2 MB.";
                } else {
                    $uploadDir = __DIR__ . '/../uploads/profiles/';
                    $fileName  = 'user_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mimeType];

                    if (move_uploaded_file($_FILES['profilePic']['tmp_name'], $uploadDir . $fileName)) {
                        $profilePath = '../uploads/profiles/' . $fileName;
                    }
                }
            }

            if ($error === '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'staff';

                $stmt = $conn->prepare(
                    "INSERT INTO users (name, email, password, role, profile_pic, company_name)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("ssssss", $name, $email, $hash, $role, $profilePath, $companyName);

                if ($stmt->execute()) {
                    $newId = $stmt->insert_id;
                    $stmt->close();

                    log_activity('User registered', $email . ' created an account');
                    add_notification('info', 'Welcome to StockSync', 'Your account has been created successfully.', $newId);

                    $_SESSION['registration_success'] = 'Account created. Sign in with your email and password.';
                    header('Location: userlogin.php');
                    exit();
                } else {
                    $stmt->close();
                    $error = "Could not create the account. Please try again.";
                }
            }
        }
    }
}
?>
