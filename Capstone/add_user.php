<?php
// add_user.php
require 'config.php'; // Include your database connection

// Check if database connection is successful
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Adding a regular user
$id = 2024001; // The user's ID (integer)
$username = 'Employee01';
$password = 'TestEmployee'; // The plain-text password

// Hash the password for secure storage
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Prepare the SQL statement for inserting the regular user
$stmt = $mysqli->prepare("INSERT INTO users (id, username, password) VALUES (?, ?, ?)");
if ($stmt === false) {
    die('Error preparing user statement: ' . $mysqli->error);
}

$stmt->bind_param("iss", $id, $username, $hashedPassword); // 'i' for integer (id), 's' for string (username, hashed password)

// Execute the statement and check for success
if ($stmt->execute()) {
    echo "New user added successfully!<br>";
} else {
    echo "Error adding user: " . $stmt->error . "<br>";
}

// Close the first statement and the database connection
$stmt->close();
$mysqli->close();
?>
