<?php
include 'db_connect.php'; // Database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $productid = $_POST['productid'];
    $quantity = $_POST['quantity'];
    $adjustmenttype = $_POST['adjustmenttype']; // User-selected adjustment type
    $adjustedbyID = 1;
    $reason = $_POST['reason'];

    // Perform adjustment in a transaction (and update product stock)
    $conn->begin_transaction();
    try {
        // Lock the product row to get current stock
        $lock = $conn->prepare("SELECT stockquantity FROM product WHERE productid = ? FOR UPDATE");
        $lock->bind_param("i", $productid);
        if (!$lock->execute()) { throw new Exception($lock->error); }
        $res = $lock->get_result();
        if (!$res || $res->num_rows === 0) { throw new Exception('Product not found'); }
        $row = $res->fetch_assoc();
        $currentStock = (int)$row['stockquantity'];

        // Determine the stock delta based on type
        $delta = 0;
        if ($adjustmenttype === 'Return') {
            $delta = + (int)$quantity; // returns add back to stock
        } else { // Stock-Out or Damage
            $delta = - (int)$quantity;
        }

        $newStock = $currentStock + $delta;
        if ($newStock < 0) {
            throw new Exception('Insufficient stock. Available: ' . $currentStock);
        }

        // Insert adjustment record
        $stmt1 = $conn->prepare("INSERT INTO stockadjustment (productid, quantity, adjustedbyid, adjustmenttype, adjustmentdate, reason) VALUES (?, ?, ?, ?, NOW(), ?)");
        $stmt1->bind_param("iiiss", $productid, $quantity, $adjustedbyID, $adjustmenttype, $reason);
        if (!$stmt1->execute()) { throw new Exception($stmt1->error); }

        // Update product stock
        $stmt2 = $conn->prepare("UPDATE product SET stockquantity = ? WHERE productid = ?");
        $stmt2->bind_param("ii", $newStock, $productid);
        if (!$stmt2->execute()) { throw new Exception($stmt2->error); }

        $conn->commit();
        header("Location: stockout.php?success=Stock adjusted successfully");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error adjusting stock: " . $e->getMessage();
    }
}

// Fetch products
$products = $conn->query("SELECT productid, productname FROM product");

if (!$products) {
    die("Query failed: " . $conn->error);
}
?>

<?php include 'header.php'; ?>
            <div class="surface" style="max-width: 640px;">
                <h3 class="page-title">Stock - Adjustment</h3>
                <div class="mb-3">
                    <a class="btn btn-warning" href="stockadjustments.php">View Adjustments</a>
                </div>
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
                        <label class="form-label">Quantity</label>
                        <input type="number" class="form-control" name="quantity" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adjustment Type</label>
                        <select name="adjustmenttype" class="form-select" required>
                            <option value="">Select Adjustment Type</option>
                            <option value="Stock-Out">Stock Out (Sold to Customer)</option>
                            <option value="Damage">Damage</option>
                            <option value="Return">Return</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason for Adjustment</label>
                        <textarea class="form-control" name="reason" rows="3" required></textarea>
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
