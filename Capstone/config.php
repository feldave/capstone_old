<?php
$servername = "localhost";   // or 127.0.0.1
$username   = "root";        // default for XAMPP
$password   = "";            // default is empty in XAMPP
$dbname     = "payroll_management"; // your database name

// Create connection
$mysqli = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
?>
