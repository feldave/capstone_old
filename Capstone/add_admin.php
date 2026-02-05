<?php
// add_admin.php
require 'config.php'; // Include your database connection

// Check if database connection is successful
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Adding an admin user
$id = 'A001'; // The admin's ID (string)
$username = 'Admin1';
$password = 'TestAdmin'; // The plain-text password

// Hash the password for secure storage
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Prepare the SQL statement for inserting the admin user
$stmt = $mysqli->prepare("INSERT INTO `admin` (`id`, `username`, `password`) VALUES (?, ?, ?)");
if ($stmt === false) {
    die('Error preparing admin statement: ' . $mysqli->error);
}

$stmt->bind_param("sss", $id, $username, $hashedPassword); // 'sss' for three string parameters (id, username, hashed password)

// Execute the statement and check for success
if ($stmt->execute()) {
    echo "Admin user added successfully.<br>";
} else {
    echo "Error adding admin user: " . $stmt->error . "<br>";
}

// Close the second statement and the database connection
$stmt->close();
$mysqli->close();
?>
