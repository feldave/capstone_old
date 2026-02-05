<?php
include('config.php');
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file']['tmp_name'];

    if (pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION) !== 'csv') {
        $_SESSION['flash'] = "❌ Please upload a CSV file only.";
        header("Location: importEmployees.php");
        exit();
    }

    if (($handle = fopen($file, "r")) !== false) {
        fgetcsv($handle); // skip header row

        while (($data = fgetcsv($handle, 1000, ",")) !== false) {
            $employee_number = (int)trim($data[0]);
            $day             = !empty($data[1]) ? date("Y-m-d", strtotime($data[1])) : null;
            $status          = trim($data[2]);
            $time_in         = !empty($data[3]) ? date("H:i:s", strtotime($data[3])) : null;
            $time_out        = !empty($data[4]) ? date("H:i:s", strtotime($data[4])) : null;

            if ($day !== null) {
                // Prepare statements
                $check = $mysqli->prepare("SELECT id FROM attendance WHERE employee_number=? AND day=?");
                if (!$check) { die("❌ SQL Error (check): ".$mysqli->error); }
                $check->bind_param("is", $employee_number, $day);
                $check->execute();
                $check->store_result();

                if ($check->num_rows > 0) {
                    $att_update = $mysqli->prepare("UPDATE attendance SET status=?, time_in=?, time_out=? WHERE employee_number=? AND day=?");
                    if (!$att_update) { die("❌ SQL Error (update): ".$mysqli->error); }
                    $att_update->bind_param("sss is", $status, $time_in, $time_out, $employee_number, $day);
                    $att_update->execute();
                } else {
                    $att_insert = $mysqli->prepare("INSERT INTO attendance (employee_number, day, status, time_in, time_out) VALUES (?, ?, ?, ?, ?)");
                    if (!$att_insert) { die("❌ SQL Error (insert): ".$mysqli->error); }
                    $att_insert->bind_param("issss", $employee_number, $day, $status, $time_in, $time_out);
                    $att_insert->execute();
                }
            }
        }
        fclose($handle);

        $_SESSION['flash'] = "✅ Daily Time Log imported successfully.";
        header("Location: importEmployees.php");
        exit();
    } else {
        $_SESSION['flash'] = "❌ Could not open file.";
        header("Location: importEmployees.php");
        exit();
    }
}
?>
