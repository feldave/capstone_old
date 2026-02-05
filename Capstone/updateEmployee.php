<?php
include('config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'];
    $name = $_POST['name'];
    $position = $_POST['position'];
    $status = $_POST['status'];
    $role = $_POST['role'];
    $age = $_POST['age'];
    $dob = $_POST['dob'];
    $email = $_POST['email'];
    $time_in = $_POST['time_in'];
    $time_out = $_POST['time_out'];
    $basic_pay = $_POST['basic_pay'];
    $sss = $_POST['sss'];
    $pagibig = $_POST['pagibig'];
    $philhealth = $_POST['philhealth'];

    $sql = "UPDATE employees SET name = '$name', position = '$position', status = '$status', role = '$role', age = $age,
            dob = '$dob', email = '$email', time_in = '$time_in', time_out = '$time_out', basic_pay = $basic_pay,
            sss = $sss, pagibig = $pagibig, philhealth = $philhealth WHERE employee_number = $employee_id";

    if ($mysqli->query($sql) === TRUE) {
        echo "Employee updated successfully!";
    } else {
        echo "Error updating employee: " . $mysqli->error;
    }
}
?>
