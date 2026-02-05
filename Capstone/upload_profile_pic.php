<?php
session_start();
require 'config.php'; // Include your database configuration

// Check if the user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("Location: login.html");
    exit();
}

// Check if a file was uploaded
if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    // Define the upload directory
    $upload_dir = 'uploads/';
    
    // Create the upload directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Get the file extension and generate a unique name for the file
    $file_ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
    $new_file_name = 'profile_' . $_SESSION['id'] . '.' . $file_ext;
    $upload_path = $upload_dir . $new_file_name;

    // Move the uploaded file to the specified directory
    if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
        // Update the profile picture path in the database
        $stmt = $mysqli->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
        $stmt->bind_param("si", $upload_path, $_SESSION['id']);
        
        if ($stmt->execute()) {
            // Update session with the new profile picture path
            $_SESSION['profile_pic'] = $upload_path;
            
            // Redirect back to EmployeeDashboard.php to display the updated picture
            header("Location: EmployeeDashboard.php");
            exit();
        } else {
            echo "Error updating profile picture in the database.";
        }
        
        $stmt->close();
    } else {
        echo "Error uploading file.";
    }
} else {
    echo "No file uploaded or there was an upload error.";
}
?>