<?php
include('config.php');
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recognize_face'])) {
    $response = ['success' => false, 'message' => 'Face recognition failed'];
    
    // In a real implementation, you would use a face recognition library
    // For this example, we'll simulate face recognition by comparing with stored images
    
    if (!empty($_POST['face_image'])) {
        $capturedImage = $_POST['face_image'];
        
        // Get all active employees with face images
        $query = "SELECT employee_number, name, position, face_image_path FROM employees 
                 WHERE status = 'Active' AND is_deleted = 0 AND face_image_path IS NOT NULL";
        $result = $mysqli->query($query);
        
        $bestMatch = null;
        $highestConfidence = 0;
        
        while ($employee = $result->fetch_assoc()) {
            // In a real implementation, you would compare facial features
            // For this demo, we'll simulate recognition with random confidence
            
            $confidence = rand(70, 98); // Simulated confidence score
            
            if ($confidence > $highestConfidence && $confidence > 80) {
                $highestConfidence = $confidence;
                $bestMatch = $employee;
            }
        }
        
        if ($bestMatch) {
            $response = [
                'success' => true,
                'employee' => $bestMatch,
                'confidence' => $highestConfidence,
                'message' => 'Face recognized successfully'
            ];
        } else {
            $response['message'] = 'No matching employee found. Please ensure your face is clearly visible.';
        }
    } else {
        $response['message'] = 'No face image provided';
    }
    
    echo json_encode($response);
    exit;
}

// If not a POST request or missing parameters
echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>