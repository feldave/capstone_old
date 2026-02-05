<?php
include('config.php');
session_start();

if (!isset($_SESSION['user']) || !isset($_GET['employee_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$employee_number = $_GET['employee_id'];

// Get employee ID first
$employee_stmt = $mysqli->prepare("SELECT id FROM employees WHERE employee_number = ? AND is_deleted = 0");
$employee_stmt->bind_param("s", $employee_number);
$employee_stmt->execute();
$employee_result = $employee_stmt->get_result();

if ($employee_result->num_rows === 0) {
    echo json_encode([]);
    exit();
}

$employee_row = $employee_result->fetch_assoc();
$employee_id = $employee_row['id'];

// Get time logs for this employee
$stmt = $mysqli->prepare("SELECT day, status, time_in, time_out FROM time_logs WHERE employee_id = ? ORDER BY day");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();

$timeLogs = [];
while ($row = $result->fetch_assoc()) {
    $timeLogs[] = $row;
}

header('Content-Type: application/json');
echo json_encode($timeLogs);
?>