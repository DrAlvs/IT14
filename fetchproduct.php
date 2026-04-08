<?php
include 'db_connect.php'; // Ensure you have a database connection

if(isset($_POST['productid'])) {
    $product_id = $_POST['productid'];
    $query = "SELECT * FROM products WHERE productid = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode($row);
    } else {
        echo json_encode(["error" => "Product not found"]);
    }
}
?>
