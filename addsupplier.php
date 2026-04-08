<?php
require 'db_connect.php'; // Include your database connection

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['supplier_name'], $_POST['contact_no'], $_POST['address'], $_POST['email'])) {
        $suppliername = trim($_POST['supplier_name']);
        $contactno = trim($_POST['contact_no']);
        $address = trim($_POST['address']);
        $email = trim($_POST['email']);
        $createdbyid = 1; // Change to dynamic user ID if available
        $createddate = date("Y-m-d H:i:s");

        if (empty($suppliername) || empty($contactno) || empty($address) || empty($email)) {
            die("Error: All fields are required.");
        }

        $stmt = $conn->prepare("INSERT INTO supplier (suppliername, contactno, address, email, createdbyid, createddate) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssis", $suppliername, $contactno, $address, $email, $createdbyid, $createddate);

        if ($stmt->execute()) {
            echo "Supplier added successfully!";
        } else {
            echo "Error: " . $stmt->error;
        }

        $stmt->close();
        $conn->close();
    } else {
        die("Error: Missing required fields.");
    }
} else {
    die("Error: Invalid request.");
}
?>
