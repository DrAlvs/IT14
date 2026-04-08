<?php
include 'db_connect.php';

// Fetch products

$productResult = $conn->query("SELECT productid, productname, price, stockquantity FROM product ORDER BY productname ASC");
$products = [];
if ($productResult) {
    while ($row = $productResult->fetch_assoc()) {
        $products[] = $row;
    }
}

// Handle cart and checkout
session_start();
// Only clear cart when no orderid is provided
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['orderid'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// If orderid is provided, load order items into cart
if (isset($_GET['orderid'])) {
    $orderid = (int)$_GET['orderid'];
    // Fetch order details
    $details = $conn->query("SELECT od.productid, od.quantity, p.productname, p.price FROM orderdetails od JOIN product p ON od.productid = p.productid WHERE od.orderid = " . $orderid);
    if ($details) {
        $_SESSION['cart'] = [];
        while ($row = $details->fetch_assoc()) {
            $pid = (int)$row['productid'];
            $_SESSION['cart'][$pid] = [
                'name' => $row['productname'],
                'price' => (float)$row['price'],
                'quantity' => (int)$row['quantity']
            ];
        }
    }
}

// Add to cart
if (isset($_POST['add_to_cart'])) {
    $pid = $_POST['productid'];
    $qty = max(1, (int)$_POST['quantity']);
    foreach ($products as $prod) {
        if ($prod['productid'] == $pid) {
            if (!isset($_SESSION['cart'][$pid])) {
                $_SESSION['cart'][$pid] = ['name' => $prod['productname'], 'price' => $prod['price'], 'quantity' => 0];
            }
            $_SESSION['cart'][$pid]['quantity'] += $qty;
        }
    }
}

// Remove from cart
if (isset($_POST['remove_from_cart'])) {
    $pid = $_POST['productid'];
    unset($_SESSION['cart'][$pid]);
}

// Checkout
$checkoutSuccess = false;
$receiptFile = '';
 $total = 0; // Initialize total for later use
if (isset($_POST['checkout']) && !empty($_SESSION['cart'])) {
    $total = 0;
    $receiptId = 'RC-' . rand(1000,9999);
    // Simulate employee ID and name (replace with DB lookup if available)
    $employeeList = [
        1001 => 'Manny Vargas',
        1002 => 'Anna Cruz',
        1003 => 'John Santos',
        1004 => 'Maria Lopez',
        1005 => 'Carlos Reyes'
    ];
    $employeeId = array_rand($employeeList); // Simulate random employee ID
    $cashierName = $employeeList[$employeeId];
    $date = date('m/d/y');
    $cashReceived = isset($_POST['cashReceived']) ? floatval($_POST['cashReceived']) : 0;
    $change = $cashReceived - $total;

    // Calculate total and build item lines
    $itemLines = [];
    foreach ($_SESSION['cart'] as $pid => $item) {
        $subtotal = $item['price'] * $item['quantity'];
        $itemLines[] = sprintf("%-30s %6d %12.2f", $item['name'], $item['quantity'], $subtotal);
        $total += $subtotal;

        // Deduct stock and record stock adjustment
        $quantity = (int)$item['quantity'];
        $adjustedById = 1; // You may replace with logged-in user id
        $type = 'Stock-Out';
        $reason = 'POS Sale';
        // Insert into stockadjustment
        $stmtAdj = $conn->prepare("INSERT INTO stockadjustment (productid, quantity, adjustedbyid, adjustmenttype, adjustmentdate, reason) VALUES (?, ?, ?, ?, NOW(), ?)");
        $stmtAdj->bind_param("iiiss", $pid, $quantity, $adjustedById, $type, $reason);
        $stmtAdj->execute();
        $stmtAdj->close();
        // Update product stock
        $stmtProd = $conn->prepare("UPDATE product SET stockquantity = stockquantity - ? WHERE productid = ?");
        $stmtProd->bind_param("ii", $quantity, $pid);
        $stmtProd->execute();
        $stmtProd->close();
    }
    $change = $cashReceived - $total;

    $lines = [];
    $lines[] = "Receipt ID: $receiptId";
    $lines[] = "Date: $date";
    $lines[] = $cashierName;
    $lines[] = str_repeat('-', 50);
    $lines[] = sprintf("%-30s %8s %12s", 'Item', 'Quantity', 'Price');
    foreach ($itemLines as $line) {
        $lines[] = $line;
    }
    $lines[] = str_repeat('-', 50);
    $lines[] = sprintf("%-40s %10.2f", 'Total:', $total);
    $lines[] = sprintf("%-40s %10.2f", 'Paid:', $cashReceived);
    $lines[] = sprintf("%-40s %10.2f", 'Change:', $change >= 0 ? $change : 0);

    $receiptFile = 'receipt_' . date('Ymd_His') . '.txt';
    file_put_contents($receiptFile, implode("\r\n", $lines));
    $checkoutSuccess = true;
    $_SESSION['cart'] = [];
}
?>

<?php include 'header.php'; ?>
<div class="surface">
    <h2 class="page-title mb-4">POS - Cashier</h2>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-brand text-white">
                    <h5 class="mb-0">Add Product to Cart</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="mb-3">
                        <div class="mb-3">
                            <label for="productid" class="form-label">Product</label>
                            <select class="form-select" name="productid" id="productid" required onchange="showStock()">
                                <option value="">Choose...</option>
                                <?php foreach ($products as $prod) { ?>
                                    <option value="<?php echo $prod['productid']; ?>" data-stock="<?php echo $prod['stockquantity']; ?>">
                                        <?php echo htmlspecialchars($prod['productname']) . " - ₱" . number_format($prod['price'], 2); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div id="stockInfo" class="mb-2 text-muted" style="display:none;"></div>
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" name="quantity" id="quantity" value="1" min="1" required>
                        </div>
                        <button type="submit" name="add_to_cart" class="btn btn-brand w-100">Add to Cart</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Cart</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($_SESSION['cart'])) { ?>
                        <form method="POST">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Product</th>
                                            <th class="text-center">Qty</th>
                                            <th class="text-end">Price</th>
                                            <th class="text-end">Subtotal</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $total = 0; foreach ($_SESSION['cart'] as $pid => $item) { $subtotal = $item['price'] * $item['quantity']; $total += $subtotal; ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                                <td class="text-end">₱<?php echo number_format($item['price'], 2); ?></td>
                                                <td class="text-end">₱<?php echo number_format($subtotal, 2); ?></td>
                                                <td>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="productid" value="<?php echo $pid; ?>">
                                                        <button type="submit" name="remove_from_cart" class="btn btn-outline-danger btn-sm">Remove</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3 d-flex justify-content-end">
                                <span class="fw-bold fs-4 text-success">Total to Pay: ₱<?php echo number_format($total, 2); ?></span>
                            </div>
                            <form method="POST" class="row g-2 align-items-end justify-content-end">
                                <div class="col-auto">
                                    <label for="cashReceived" class="form-label mb-1">Amount to Pay</label>
                                    <input type="number" class="form-control" name="cashReceived" id="cashReceived" min="0" step="0.01" required placeholder="Enter amount received">
                                </div>
                                <div class="col-auto">
                                    <button type="submit" name="checkout" class="btn btn-success px-4">Checkout</button>
                                </div>
                            </form>
                    <?php } else { ?>
                        <div class="text-muted">Cart is empty.</div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
        <!-- Receipt Popout Modal -->
        <div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="receiptModalLabel">Receipt</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <pre id="receiptText" style="background:#f8f9fa; padding:1em; border-radius:6px; font-size:1rem;">Receipt will appear here.</pre>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <a id="downloadTxtBtn" class="btn btn-primary" download>Download .txt</a>
                    </div>
                </div>
            </div>
        </div>
    <?php if ($checkoutSuccess && $receiptFile) { ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var filePath = '<?php echo $receiptFile; ?>';
            fetch(filePath)
                .then(response => response.text())
                .then(text => {
                    document.getElementById('receiptText').textContent = text;
                    // Point download button to the generated txt file so Notepad can open it
                    var dl = document.getElementById('downloadTxtBtn');
                    if (dl) {
                        dl.href = filePath;
                        dl.setAttribute('download', filePath);
                    }
                    var receiptModal = new bootstrap.Modal(document.getElementById('receiptModal'));
                    receiptModal.show();
                });
        });
        </script>
    <?php } ?>
</div>
<script>
function showStock() {
    var select = document.getElementById('productid');
    var stockInfo = document.getElementById('stockInfo');
    var selected = select.options[select.selectedIndex];
    var stock = selected.getAttribute('data-stock');
    if (select.value && stock !== null) {
        stockInfo.style.display = 'block';
        stockInfo.textContent = 'Current Stock: ' + stock;
    } else {
        stockInfo.style.display = 'none';
        stockInfo.textContent = '';
    }
}
document.addEventListener('DOMContentLoaded', function() {
    showStock();
});
</script>
<?php include 'footer.php'; ?>
