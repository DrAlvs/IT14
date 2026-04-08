<?php
include 'db_connect.php';
$id = $_GET['id'];
$conn->query("DELETE FROM product WHERE productid=$id");
header("Location: products.php");
?>