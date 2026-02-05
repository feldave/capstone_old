<?php
// deleteEmployee.php
include('config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'];

    // Update the employee record to mark as deleted
    if ($stmt = $mysqli->prepare("UPDATE employees SET is_deleted = 1 WHERE employee_number = ?")) {
        $stmt->bind_param("i", $employee_id);
        if ($stmt->execute()) {
            echo "success";
        } else {
            echo "error";
        }
        $stmt->close();
    } else {
        echo "error";
    }
} else {
    echo "invalid_request";
}
$mysqli->close();
?>
