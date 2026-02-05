<?php
include('config.php');

if (isset($_GET['id'])) {
    $employee_id = intval($_GET['id']);
    $result = $mysqli->query("SELECT * FROM employees WHERE employee_number = $employee_id");

    if ($result->num_rows > 0) {
        echo json_encode($result->fetch_assoc());
    } else {
        echo json_encode(['error' => 'Employee not found']);
    }
}
?>
