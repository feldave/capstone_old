<?php
require 'config.php';

if (isset($_GET['id'])) {
    $employeeId = $_GET['id'];

    // Query to fetch employee details by employee_number
    $stmt = $mysqli->prepare("SELECT * FROM employees WHERE employee_number = ?");
    $stmt->bind_param("s", $employeeId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $employeeData = $result->fetch_assoc();
        echo json_encode($employeeData); // Send the employee data as JSON
    } else {
        echo json_encode(['error' => 'Employee not found']);
    }

    $stmt->close();
} else {
    echo json_encode(['error' => 'Invalid request']);
}

$mysqli->close();
?>
