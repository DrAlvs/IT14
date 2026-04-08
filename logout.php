<?php
session_start();
session_destroy();
header("Location: login.php");
exit();
?>

/* fetch_products.php - Fetch all products */
<?php
include 'db_connect.php';
$result = $conn->query("SELECT * FROM product");
while ($row = $result->fetch_assoc()) {
    echo "<tr>
            <td>{$row['productid']}</td>
            <td>{$row['productname']}</td>
            <td>{$row['supplierid']}</td>
            <td>{$row['price']}</td>
            <td>{$row['stockquantity']}</td>
            <td>
                <a href='edit_product.php?id={$row['productid']}' class='btn btn-warning'>Edit</a>
                <a href='delete_product.php?id={$row['productid']}' class='btn btn-danger'>Delete</a>
            </td>
          </tr>";
}
?>