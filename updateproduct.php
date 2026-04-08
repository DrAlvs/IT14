<?php
include 'db_connect.php'; // Ensure database connection is included

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $productId = $_POST['product_id'] ?? null;
    $productName = $_POST['product_name'] ?? null;
    $supplierId = $_POST['supplier_id'] ?? null;
    $price = $_POST['price'] ?? null;
    $stockQuantity = $_POST['stockquantity'] ?? null;

    if (!$productId || !$productName || !$supplierId || !$price || !$stockQuantity) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields!']);
        exit();
    }

    $stmt = $conn->prepare("UPDATE product SET productname=?, supplierid=?, price=?, stockquantity=? WHERE productid=?");
    $stmt->bind_param("siddi", $productName, $supplierId, $price, $stockQuantity, $productId);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Product updated successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error updating product: ' . $conn->error]);
    }

    $stmt->close();
    $conn->close();
}
?>
