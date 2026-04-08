<?php
include 'db_connect.php'; // Database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $productid = $_POST['productid'];
    $supplierid = $_POST['supplierid'];
    $quantity = $_POST['quantity'];
    $unitprice = $_POST['unitprice'];
    $createdbyID = 1; // Change this to the logged-in user ID if needed

    // Insert directly and update inventory since stored procedure is missing
    $conn->begin_transaction();
    try {
        // Insert into stockdetails table
        $stmt1 = $conn->prepare("INSERT INTO stockdetails (productid, supplierid, quantity, unitprice, createdbyid) VALUES (?, ?, ?, ?, ?)");
        $stmt1->bind_param("iiidi", $productid, $supplierid, $quantity, $unitprice, $createdbyID);
        if (!$stmt1->execute()) {
            throw new Exception($stmt1->error);
        }

        // Insert into stockadjustment table for history tracking
        $stmt2 = $conn->prepare("INSERT INTO stockadjustment (productid, quantity, adjustedbyid, adjustmenttype, adjustmentdate, reason) VALUES (?, ?, ?, 'Stock-In', NOW(), 'Stock-in')");
        $stmt2->bind_param("iii", $productid, $quantity, $createdbyID);
        if (!$stmt2->execute()) {
            throw new Exception($stmt2->error);
        }

        // Update product stock quantity
        $stmt3 = $conn->prepare("UPDATE product SET stockquantity = stockquantity + ? WHERE productid = ?");
        $stmt3->bind_param("ii", $quantity, $productid);
        if (!$stmt3->execute()) {
            throw new Exception($stmt3->error);
        }

        $conn->commit();
        header("Location: stockin.php?success=Stock added successfully");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error adding stock: " . $e->getMessage();
    }
}

// Fetch suppliers and products
$suppliers = $conn->query("SELECT supplierid, suppliername FROM supplier");
$products = $conn->query("SELECT productid, productname FROM product");

if (!$suppliers || !$products) {
    die("Query failed: " . $conn->error);
}
?>

<?php include 'header.php'; ?>
            <div class="surface" style="max-width: 640px;">
                <h3 class="page-title">Stock - Receiving</h3>
                <?php if (isset($error)) echo "<div class='alert alert-danger alert-dismissible fade show' role='alert'>$error<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>
                <?php if (isset($_GET['success'])) echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>{$_GET['success']}<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">Product</label>
                        <select name="productid" class="form-select" required>
                            <option value="">Select Product</option>
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($product['productid']) ?>">
                                    <?= htmlspecialchars($product['productname']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Supplier</label>
                        <select name="supplierid" class="form-select" required>
                            <option value="">Select Supplier</option>
                            <?php while ($supplier = $suppliers->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($supplier['supplierid']) ?>">
                                    <?= htmlspecialchars($supplier['suppliername']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" class="form-control" name="quantity" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Unit Price</label>
                        <input type="number" class="form-control" name="unitprice" min="0.01" step="0.01" required>
                    </div>
                    <div class="d-grid gap-2 d-md-flex">
                        <button type="submit" class="btn btn-brand">Confirm</button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                    </div>
                </form>
            </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    document.querySelectorAll('.alert').forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });
});
</script>

<?php include 'footer.php'; ?>
