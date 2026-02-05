<?php
// change_password.php
session_start();
include('config.php'); // Include the database connection file

if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("Location: login.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $userId = $_SESSION['id'];
    $oldPassword = $_POST['old-password'];
    $newPassword = $_POST['new-password'];
    $confirmPassword = $_POST['confirm-password'];

    // Fetch current password from the database
    $result = $mysqli->query("SELECT password FROM users WHERE id = '$userId'");
    $user = $result->fetch_assoc();

    // Verify old password
    if (password_verify($oldPassword, $user['password'])) {
        // Check if new password matches confirmation
        if ($newPassword === $confirmPassword) {
            // Validate password strength (at least 8 characters, including a mix of letters, numbers, and special characters)
            if (preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[!$%@^&*])[A-Za-z\d!$%@^&*]{8,}$/', $newPassword)) {
                // Hash the new password
                $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

                // Update the password in the database
                $updateQuery = "UPDATE users SET password = '$hashedPassword' WHERE id = '$userId'";

                if ($mysqli->query($updateQuery)) {
                    $_SESSION['success_message'] = "Password successfully changed.";
                } else {
                    $_SESSION['error_message'] = "Error updating password. Please try again.";
                }
            } else {
                $_SESSION['error_message'] = "New password must be at least 8 characters long and include a mix of letters, numbers, and special characters.";
            }
        } else {
            $_SESSION['error_message'] = "New password and confirmation do not match.";
        }
    } else {
        $_SESSION['error_message'] = "The old password is incorrect.";
    }

    header("Location: ChangeEmployeePassword.php"); // Redirect to the password change page
    exit();
}
?>
