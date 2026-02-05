<?php
include('config.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Retrieve the basic form data
    $employee_number = $_POST['employee_number'];
    $name = $_POST['name'];
    $position = $_POST['position'];
    $status = $_POST['status'];
    $basic_pay = $_POST['basic_pay'];
    $sss = $_POST['sss'];
    $pag_ibig = $_POST['pag_ibig'];
    $philhealth = $_POST['philhealth'];
    $other_deduction = $_POST['other_deduction'];

    // Update the employee details in the database
    $query = "UPDATE employees SET 
                name = ?, 
                position = ?, 
                status = ?, 
                basic_pay = ?, 
                sss = ?, 
                pag_ibig = ?, 
                philhealth = ?, 
                other_deduction = ?
              WHERE employee_number = ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('sssssdddi', $name, $position, $status, $basic_pay, $sss, $pag_ibig, $philhealth, $other_deduction, $employee_number);
    
    if ($stmt->execute()) {
        // Now process the days and time logs
        for ($day = 1; $day <= 31; $day++) {
            $day_status = $_POST["day_status_$day"];
            $time_in = $_POST["time_in_$day"];
            $time_out = $_POST["time_out_$day"];
            
            // Insert or update the day records (you may need a table to store this data separately)
            $time_query = "INSERT INTO employee_days (employee_number, day, status, time_in, time_out)
                           VALUES (?, ?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE
                           status = ?, time_in = ?, time_out = ?";
            
            $time_stmt = $mysqli->prepare($time_query);
            $time_stmt->bind_param('iissssss', $employee_number, $day, $day_status, $time_in, $time_out, $day_status, $time_in, $time_out);
            $time_stmt->execute();
        }

        echo "<script type='text/javascript'>
                alert('Employee updated successfully!');
                window.location.href = 'Admin.php';
              </script>";
    } else {
        echo "<script type='text/javascript'>
                alert('Error updating employee.');
                window.location.href = 'Admin.php';
              </script>";
    }
}
?>
