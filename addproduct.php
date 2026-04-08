<?php
include __DIR__ . '/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header('Location: products.php');
    exit();
}

if (!isset($_POST['product_name'], $_POST['supplier_id'], $_POST['price'], $_POST['stockquantity'])) {
    header("Location: products.php?error=Missing required fields");
    exit();
}

$productName = trim($_POST['product_name']);
$supplierId = (int) $_POST['supplier_id'];
$price = (float) $_POST['price'];
$stockQuantity = (int) $_POST['stockquantity'];

if ($productName === '' || $supplierId <= 0 || $price < 0 || $stockQuantity < 0) {
    header("Location: products.php?error=Invalid input values");
    exit();
}

$stmt = $conn->prepare("INSERT INTO product (productname, supplierid, price, stockquantity) VALUES (?, ?, ?, ?)");
if (!$stmt) {
    header("Location: products.php?error=Database error: " . urlencode($conn->error));
    exit();
}

$stmt->bind_param("sidi", $productName, $supplierId, $price, $stockQuantity);

if ($stmt->execute()) {
    header("Location: products.php?success=Product added successfully");
    exit();
} else {
    header("Location: products.php?error=Error adding product: " . urlencode($stmt->error));
    exit();
}

$stmt->close();
$conn->close();
?>