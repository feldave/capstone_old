<?php
require 'config.php';

// Fetch the last employee number
$result = $mysqli->query("SELECT MAX(employee_number) AS max_employee_number FROM employees");
$row = $result->fetch_assoc();

// If max_employee_number is null (no records), start with 2024001; otherwise, increment by 1
$nextEmployeeNumber = ($row['max_employee_number'] !== null) ? $row['max_employee_number'] + 1 : 2024001;

echo $nextEmployeeNumber;
?>
