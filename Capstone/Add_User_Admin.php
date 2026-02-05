<?php
require 'config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeNumber = $_POST['employee_number'];
    $name = $_POST['name'];
    $position = $_POST['position'];
    $status = $_POST['status'];
    $username = $_POST['username'];
    $password = $_POST['password']; // Get the plain text password
    $dob = $_POST['dob'];
    $age = $_POST['age'];
    $basic_pay = $_POST['basic_pay'] ?? 0;
    $sss = $_POST['sss'] ?? 0;
    $pag_ibig = $_POST['pag_ibig'] ?? 0;
    $philhealth = $_POST['philhealth'] ?? 0;
    $other_deduction = $_POST['other_deduction'] ?? 0;

    // Strong password regex validation: 8+ characters, upper/lowercase, digit, special char
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password)) {
        echo 'Password must be at least 8 characters long, including an uppercase letter, lowercase letter, number, and special character.';
        exit();
    }

    // Hash the password after validation
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Handle face image
    $face_image_path = null;
    
    // Check if base64 image data is provided from camera
    if (!empty($_POST['face_image_data'])) {
        $face_image_path = saveBase64Image($_POST['face_image_data'], $employeeNumber);
    }
    // Check if file upload is provided
    elseif (isset($_FILES['face_image']) && $_FILES['face_image']['error'] === UPLOAD_ERR_OK) {
        $face_image_path = saveUploadedImage($_FILES['face_image'], $employeeNumber);
    }

    // Prepare the SQL query to insert the employee with all fields
    $stmt = $mysqli->prepare("INSERT INTO employees (employee_number, name, position, status, username, password, dob, age, basic_pay, sss, pag_ibig, philhealth, other_deduction, face_image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if ($stmt === false) {
        die('Error preparing statement: ' . $mysqli->error);
    }
    
    $stmt->bind_param("issssssiddddds", 
        $employeeNumber, 
        $name, 
        $position, 
        $status, 
        $username, 
        $hashedPassword, 
        $dob, 
        $age,
        $basic_pay,
        $sss,
        $pag_ibig,
        $philhealth,
        $other_deduction,
        $face_image_path
    );

    // Execute the statement and check for success
    if ($stmt->execute()) {
        echo 'New employee added successfully!';
    } else {
        echo 'Error adding employee: ' . $stmt->error;
    }

    $stmt->close();
} else {
    echo 'Invalid request method.';
}

$mysqli->close();

// Function to save base64 image data
function saveBase64Image($base64_image, $employee_number) {
    // Create directory if it doesn't exist
    $upload_dir = 'uploads/face_images/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Extract the base64 data
    $image_parts = explode(";base64,", $base64_image);
    if (count($image_parts) < 2) {
        return null;
    }
    
    $image_type_aux = explode("image/", $image_parts[0]);
    $image_type = $image_type_aux[1] ?? 'jpeg';
    $image_base64 = base64_decode($image_parts[1]);
    
    // Validate that it's a valid image
    if (!$image_base64) {
        return null;
    }
    
    // Generate filename
    $filename = $employee_number . '_face.' . $image_type;
    $file_path = $upload_dir . $filename;
    
    // Save file
    if (file_put_contents($file_path, $image_base64)) {
        return $file_path;
    }
    
    return null;
}

// Function to save uploaded image file
function saveUploadedImage($uploaded_file, $employee_number) {
    // Create directory if it doesn't exist
    $upload_dir = 'uploads/face_images/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $file_type = mime_content_type($uploaded_file['tmp_name']);
    
    if (!in_array($file_type, $allowed_types)) {
        return null;
    }
    
    // Validate file size (5MB max)
    if ($uploaded_file['size'] > 5 * 1024 * 1024) {
        return null;
    }
    
    // Get file extension based on MIME type
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    
    $file_extension = $extensions[$file_type] ?? 'jpg';
    $filename = $employee_number . '_face.' . $file_extension;
    $file_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($uploaded_file['tmp_name'], $file_path)) {
        return $file_path;
    }
    
    return null;
}
?>