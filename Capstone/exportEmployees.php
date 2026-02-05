<?php
include('config.php');
session_start();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=employees_with_timelogs.csv');

$output = fopen('php://output', 'w');

// CSV Header (updated with day, time_in, time_out fields)
fputcsv($output, ['Employee Number','Name','Position','Status','Day','Time In','Time Out','Basic Pay','SSS','Pag-Ibig','PhilHealth','Other Deduction']);

// Check if employee_time_logs table exists, if not create it
$tableCheck = $mysqli->query("SHOW TABLES LIKE 'employee_time_logs'");
if ($tableCheck->num_rows == 0) {
    createTimeLogsTable($mysqli);
}

// Get active employees with their time logs
$query = $mysqli->query("
    SELECT e.employee_number, e.name, e.position, e.status, 
           COALESCE(t.day, '2023-01-01') as day, 
           COALESCE(t.time_in, '08:00:00') as time_in, 
           COALESCE(t.time_out, '17:00:00') as time_out, 
           e.basic_pay, e.sss, e.pag_ibig, e.philhealth, e.other_deduction
    FROM employees e
    LEFT JOIN employee_time_logs t ON e.employee_number = t.employee_number
    WHERE e.is_deleted = 0
    ORDER BY e.employee_number, t.day
");

while($row = $query->fetch_assoc()) {
    fputcsv($output, $row);
}
fclose($output);
exit();

// Function to create the time logs table without foreign key constraints
function createTimeLogsTable($mysqli) {
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS employee_time_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_number VARCHAR(50) NOT NULL,
        day DATE NOT NULL,
        time_in TIME,
        time_out TIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_employee_day (employee_number, day)
    )";
    
    $mysqli->query($createTableSQL);
}
?>