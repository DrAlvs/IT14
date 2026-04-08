<?php
session_start();
include 'db_connect.php'; // Ensure this file contains the database connection

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Prepare SQL query to prevent SQL injection
    $stmt = $conn->prepare("SELECT EMPLOYEEID, USERNAME, PASSWORD FROM employee WHERE USERNAME = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Verify password (assuming plain text, use password_hash() in real applications)
        if ($password === $row['PASSWORD']) { 
            $_SESSION['employeeid'] = $row['EMPLOYEEID'];
            $_SESSION['username'] = $row['USERNAME'];
            header("Location: dashboard.php"); // Redirect to the main dashboard
            exit();
        } else {
            echo "Invalid password!";
        }
    } else {
        echo "User not found!";
    }

    $stmt->close();
    $conn->close();
}
?>
