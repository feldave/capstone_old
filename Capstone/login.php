<?php
session_start();
require 'config.php'; // Include database connection

// Static admin credentials (you may want to remove this in favor of database entries)
$admin_id = 'A001';
$admin_username = 'Admin1';
$admin_password = 'TestAdmin';

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the posted username and password
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Check if the input matches static admin credentials
    if ($username === $admin_username && $password === $admin_password) {
        // Set session variables for the admin and redirect to Admin.php
        $_SESSION['user'] = $admin_username;
        $_SESSION['id'] = $admin_id;
        header("Location: Admin.php");
        exit();
    }

    // Prepare and bind the statement to select user data based on username
    $stmt = $mysqli->prepare("SELECT * FROM employees WHERE username = ?");
    $stmt->bind_param("s", $username); // 's' specifies the variable type => 'string'
    
    // Execute the statement
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if a user was found
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc(); // Fetch the user data

        // Verify the password
        if (password_verify($password, $user['password'])) {
            // User found, set session variables
            $_SESSION['user'] = $user['username'];
            $_SESSION['id'] = $user['employee_number']; // or any other unique ID
            $_SESSION['role'] = $user['role']; // Store the role (Employee or Admin)
            
            // Redirect based on the role
            if ($_SESSION['role'] == 'Admin') {
                header("Location: Admin.php");
            } else {
                header("Location: EmployeeDashboard.php");
            }
            exit();
        } else {
            // Show alert and redirect to login.html
            echo "<script>
                    alert('Invalid username or password.');
                    window.location.href = 'login.html';
                  </script>";
        }
    } else {
        // Show alert and redirect to login.html
        echo "<script>
                alert('Invalid username or password.');
                window.location.href = 'login.html';
              </script>";
    }

    // Close the statement
    $stmt->close();
}

// Close the connection
$mysqli->close();
?>
