<?php
include('config.php');
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    die("Unauthorized access");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register_face') {
    $employee_number = $mysqli->real_escape_string($_POST['employee_number']);
    $face_encoding = $mysqli->real_escape_string($_POST['face_encoding']);
    $face_image_data = $_POST['face_image_data'];
    
    // Save face image
    $face_image_path = saveFaceImage($face_image_data, $employee_number);
    
    if ($face_image_path) {
        // Update employee record with face data
        $query = "UPDATE employees SET face_encoding = ?, face_image_path = ? WHERE employee_number = ?";
        $stmt = $mysqli->prepare($query);
        $stmt->bind_param('sss', $face_encoding, $face_image_path, $employee_number);
        
        if ($stmt->execute()) {
            echo "success: Face registration completed successfully!";
        } else {
            echo "Error updating database: " . $stmt->error;
        }
        
        $stmt->close();
    } else {
        echo "Error: Could not save face image";
    }
    
    $mysqli->close();
} else {
    echo "Invalid request!";
}

function saveFaceImage($base64_image, $employee_number) {
    $uploads_dir = 'uploads/face_images';
    
    if (!is_dir($uploads_dir)) {
        mkdir($uploads_dir, 0777, true);
    }
    
    if (preg_match('/^data:image\/(\w+);base64,/', $base64_image, $type)) {
        $data = substr($base64_image, strpos($base64_image, ',') + 1);
        $type = strtolower($type[1]);
        
        if (!in_array($type, ['jpg', 'jpeg', 'png', 'gif'])) {
            return null;
        }
        
        $data = base64_decode($data);
        
        if ($data === false) {
            return null;
        }
    } else {
        return null;
    }
    
    $filename = "face_{$employee_number}_" . time() . ".{$type}";
    $file_path = "$uploads_dir/$filename";
    
    if (file_put_contents($file_path, $data)) {
        return $file_path;
    }
    
    return null;
}
?>