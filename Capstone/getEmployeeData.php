<?php
include('config.php');
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['id'])) {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

if (isset($_GET['employee_id'])) {
    $employee_number = $_GET['employee_id'];
    
    $query = "SELECT * FROM employees WHERE employee_number = ?";
    $stmt = $mysqli->prepare($query);
    
    if ($stmt) {
        $stmt->bind_param("s", $employee_number);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $employee = $result->fetch_assoc();
            header('Content-Type: application/json');
            echo json_encode($employee);
        } else {
            header("HTTP/1.1 404 Not Found");
            echo json_encode(['error' => 'Employee not found']);
        }
    } else {
        header("HTTP/1.1 500 Internal Server Error");
        echo json_encode(['error' => 'Database error']);
    }
} else {
    header("HTTP/1.1 400 Bad Request");
    echo json_encode(['error' => 'Employee ID required']);
}
?>