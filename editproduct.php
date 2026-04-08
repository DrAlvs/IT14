<?php
include 'db_connect.php';

// Check if 'id' is present in the URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Error: Product ID is missing.");
}

$id = intval($_GET['id']); // Ensure it's an integer

$result = $conn->query("SELECT * FROM product WHERE productid=$id");

// Check if product exists
if ($result->num_rows == 0) {
    die("Error: Product not found.");
}

$product = $result->fetch_assoc();
?>

<form action="update_product.php" method="POST">
    <input type="hidden" name="productid" value="<?php echo htmlspecialchars($product['productid']); ?>">
    <input type="text" name="productname" value="<?php echo htmlspecialchars($product['productname']); ?>">
    <input type="number" name="price" value="<?php echo htmlspecialchars($product['price']); ?>">
    <input type="number" name="stockquantity" value="<?php echo htmlspecialchars($product['stockquantity']); ?>">
    <button type="submit">Update</button>
</form>
