<?php
include 'db_connect.php';

// Handle multi-item Stock In / Stock Out submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    try {
        if ($action === 'stock_in_bulk') {
            $productIds = isset($_POST['productid']) ? $_POST['productid'] : [];
            $quantities = isset($_POST['quantity']) ? $_POST['quantity'] : [];
            $supplierId = isset($_POST['supplierid']) ? (int)$_POST['supplierid'] : 0;
            $createdById = 1; // TODO: replace with logged-in user id

            if ($supplierId <= 0) { throw new Exception('Supplier is required.'); }
            if (!is_array($productIds) || count($productIds) === 0) { throw new Exception('Add at least one item.'); }

            $conn->begin_transaction();
            // Prepare statements once
            $insertDetail = $conn->prepare("INSERT INTO stockdetails (productid, supplierid, quantity, unitprice, createdbyid) VALUES (?, ?, ?, ?, ?)");
            $insertAdjustment = $conn->prepare("INSERT INTO stockadjustment (productid, quantity, adjustedbyid, adjustmenttype, adjustmentdate, reason) VALUES (?, ?, ?, 'Stock-In', NOW(), 'Stock-in')");
            $updateProduct = $conn->prepare("UPDATE product SET stockquantity = stockquantity + ? WHERE productid = ?");
            $selectPrice = $conn->prepare("SELECT price FROM product WHERE productid = ?");

            foreach ($productIds as $i => $pid) {
                $pid = (int)$pid;
                $qty = isset($quantities[$i]) ? (int)$quantities[$i] : 0;

                // Fetch current product price from DB
                $selectPrice->bind_param("i", $pid);
                if (!$selectPrice->execute()) { throw new Exception($selectPrice->error); }
                $priceResult = $selectPrice->get_result();
                if (!$priceResult || $priceResult->num_rows === 0) { throw new Exception('Price not found for product in row ' . ($i + 1)); }
                $priceRow = $priceResult->fetch_assoc();
                $price = (float)$priceRow['price'];

                // Insert into stockdetails table
                $insertDetail->bind_param("iiidi", $pid, $supplierId, $qty, $price, $createdById);
                if (!$insertDetail->execute()) { throw new Exception($insertDetail->error); }

                // Insert into stockadjustment table for history tracking
                $insertAdjustment->bind_param("iii", $pid, $qty, $createdById);
                if (!$insertAdjustment->execute()) { throw new Exception($insertAdjustment->error); }

                // Update product stock quantity
                $updateProduct->bind_param("ii", $qty, $pid);
                if (!$updateProduct->execute()) { throw new Exception($updateProduct->error); }
            }

            $conn->commit();
            header("Location: stockadjustments.php?success=Stock in recorded for " . count($productIds) . " item(s)");
            exit();
        } elseif ($action === 'stock_out_bulk') {
            $productIds = isset($_POST['productid']) ? $_POST['productid'] : [];
            $quantities = isset($_POST['quantity']) ? $_POST['quantity'] : [];
            $types = isset($_POST['adjustmenttype']) ? $_POST['adjustmenttype'] : [];
            $reasons = isset($_POST['reason']) ? $_POST['reason'] : [];
            $adjustedById = 1; // TODO: replace with logged-in user id

            if (!is_array($productIds) || count($productIds) === 0) { throw new Exception('Add at least one item.'); }

            $conn->begin_transaction();

            // Lock and process each row individually to validate stock
            $selectStock = $conn->prepare("SELECT stockquantity FROM product WHERE productid = ? FOR UPDATE");
            $insertAdj = $conn->prepare("INSERT INTO stockadjustment (productid, quantity, adjustedbyid, adjustmenttype, adjustmentdate, reason) VALUES (?, ?, ?, ?, NOW(), ?)");
            $updateStock = $conn->prepare("UPDATE product SET stockquantity = ? WHERE productid = ?");

            foreach ($productIds as $i => $pid) {
                $pid = (int)$pid;
                $qty = isset($quantities[$i]) ? (int)$quantities[$i] : 0;
                $type = isset($types[$i]) ? $types[$i] : '';
                $reason = isset($reasons[$i]) ? $reasons[$i] : '';
                if ($pid <= 0 || $qty <= 0) { throw new Exception('Invalid product or quantity in row ' . ($i + 1)); }
                if (!in_array($type, ['Stock-Out', 'Damage', 'Return'], true)) { throw new Exception('Invalid type in row ' . ($i + 1)); }

                $selectStock->bind_param("i", $pid);
                if (!$selectStock->execute()) { throw new Exception($selectStock->error); }
                $res = $selectStock->get_result();
                if (!$res || $res->num_rows === 0) { throw new Exception('Product not found in row ' . ($i + 1)); }
                $row = $res->fetch_assoc();
                $currentStock = (int)$row['stockquantity'];

                $delta = ($type === 'Return') ? +$qty : -$qty;
                $newStock = $currentStock + $delta;
                if ($newStock < 0) { throw new Exception('Insufficient stock for product #' . $pid . '. Available: ' . $currentStock); }

                $insertAdj->bind_param("iiiss", $pid, $qty, $adjustedById, $type, $reason);
                if (!$insertAdj->execute()) { throw new Exception($insertAdj->error); }

                $updateStock->bind_param("ii", $newStock, $pid);
                if (!$updateStock->execute()) { throw new Exception($updateStock->error); }
            }

            $conn->commit();
            header("Location: stockadjustments.php?success=Stock adjustments recorded for " . count($productIds) . " item(s)");
            exit();
        }
    } catch (Exception $e) {
        if ($conn->errno === 0) { /* ignore */ }
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Migrate existing stockdetails to stockadjustment table (one-time migration)
$migrationCheck = $conn->query("SELECT COUNT(*) as count FROM stockadjustment WHERE adjustmenttype = 'Stock-In'");
$migrationCount = $migrationCheck->fetch_assoc()['count'];

if ($migrationCount == 0) {
    // Only run migration if no stock-in records exist in stockadjustment table
    $migrationSql = "INSERT INTO stockadjustment (productid, quantity, adjustedbyid, adjustmenttype, adjustmentdate, reason)
                     SELECT productid, quantity, createdbyid, 'Stock-In', createddate, 'Stock-in'
                     FROM stockdetails";
    $conn->query($migrationSql);
}

// Fetch suppliers and products for modals
$suppliers = $conn->query("SELECT supplierid, suppliername FROM supplier ORDER BY suppliername");
$products = $conn->query("SELECT productid, productname, stockquantity FROM product ORDER BY productname");

// Load history table - include all stock adjustments (stock-in, stock-out, damage, returns)
$sql = "SELECT sa.stockadjid, sa.productid, p.productname, sa.quantity, sa.adjustmenttype, sa.adjustmentdate, sa.reason, sa.adjustedbyid
        FROM stockadjustment sa
        LEFT JOIN product p ON p.productid = sa.productid
        ORDER BY sa.adjustmentdate DESC";
$result = $conn->query($sql);

include 'header.php';
?>
            <div class="surface">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                     <!--   <h2 class="page-title">Stock Adjustments</h2> -->
                        <div class="page-subtitle">History of stock in, stock out, damage, returns</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#modalStockIn">Stock In (Multiple)</button>
                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalStockOut">Stock Out / Adjust (Multiple)</button>
                        <a class="btn btn-outline-secondary" href="dashboard.php">Back</a>
                    </div>
                </div>

                <table class="table table-striped surface-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Type</th>
                            <th>Reason</th>
                            <th>Date</th>
                            <th>Adjusted By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['stockadjid']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['productname'] ?? ('#' . $row['productid'])) . "</td>";
                                echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['adjustmenttype']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['reason']) . "</td>";
                                echo "<td>" . date('Y-m-d', strtotime($row['adjustmentdate'])) . "</td>";
                                echo "<td>" . htmlspecialchars($row['adjustedbyid']) . "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center'>No stock adjustments found</td></tr>";
                        }
                        // do not close here; we still render modals using $suppliers/$products
                        ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (isset($error)) echo "<div class='alert alert-danger alert-dismissible fade show' role='alert'>" . htmlspecialchars($error) . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>
            <?php if (isset($_GET['success'])) echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>" . htmlspecialchars($_GET['success']) . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>

            <!-- Stock In Modal -->
            <div class="modal fade" id="modalStockIn" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Stock In - Multiple Items</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post">
                            <input type="hidden" name="action" value="stock_in_bulk">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Supplier</label>
                                    <select class="form-select" name="supplierid" required>
                                        <option value="">Select Supplier</option>
<?php if ($suppliers) { while ($s = $suppliers->fetch_assoc()) { ?>
                                        <option value="<?= htmlspecialchars($s['supplierid']) ?>"><?= htmlspecialchars($s['suppliername']) ?></option>
<?php } $suppliers->data_seek(0); } ?>
                                    </select>
                                </div>
                                <div class="table-responsive">
                                    <table class="table align-middle" id="tblStockInItems">
                                        <thead>
                                            <tr>
                                                <th style="width:40%">Product</th>
                                                <th style="width:20%">Quantity</th>
                                                <th style="width:20%"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td style="display: flex; flex-direction: column; align-items: flex-start; gap: 2px; min-width: 220px;">
                                                    <div style="display: flex; align-items: center; width: 100%; gap: 12px;">
                                                        <select name="productid[]" class="form-select stock-product-select" required onchange="showStockOutInfo(this)" style="min-width: 160px;">
                                                            <option value="">Select Product</option>
<?php if ($products) { while ($p = $products->fetch_assoc()) { ?>
                                                            <option value="<?= htmlspecialchars($p['productid']) ?>" data-stock="<?= htmlspecialchars($p['stockquantity']) ?>">
                                                                <?= htmlspecialchars($p['productname']) ?>
                                                            </option>
<?php } $products->data_seek(0); } ?>
                                                        </select>
                                                        <span class="text-muted stock-info" style="display:none; font-size: 15px;"></span>
                                                    </div>
                                                </td>
                                                <td><input type="number" name="quantity[]" class="form-control" min="1" required></td>
                                                <td><button type="button" class="btn btn-outline-danger btnRemoveRow">Remove</button></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" class="btn btn-outline-primary" id="btnAddStockInRow">Add Item</button>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-brand">Confirm Stock In</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Stock Out / Adjust Modal -->
            <div class="modal fade" id="modalStockOut" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Stock Out / Adjust - Multiple Items</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post">
                            <input type="hidden" name="action" value="stock_out_bulk">
                            <div class="modal-body">
                                <div class="table-responsive">
                                    <table class="table align-middle" id="tblStockOutItems">
                                        <thead>
                                            <tr>
                                                <th style="width:35%">Product</th>
                                                <th style="width:15%">Quantity</th>
                                                <th style="width:25%">Type</th>
                                                <th style="width:25%">Reason</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td style="display: flex; flex-direction: column; align-items: flex-start; gap: 2px; min-width: 220px;">
                                                    <div style="display: flex; align-items: center; width: 100%; gap: 12px;">
                                                        <select name="productid[]" class="form-select stock-product-select" required onchange="showStockOutInfo(this)" style="min-width: 160px;">
                                                            <option value="">Select Product</option>
<?php if ($products) { while ($p = $products->fetch_assoc()) { ?>
                                                            <option value="<?= htmlspecialchars($p['productid']) ?>" data-stock="<?= htmlspecialchars($p['stockquantity']) ?>">
                                                                <?= htmlspecialchars($p['productname']) ?>
                                                            </option>
<?php } $products->data_seek(0); } ?>
                                                        </select>
                                                        <span class="text-muted stock-info" style="display:none; font-size: 15px;"></span>
                                                    </div>
                                                </td>
                                                <td><input type="number" name="quantity[]" class="form-control" min="1" required></td>
                                                <td>
                                                    <select name="adjustmenttype[]" class="form-select" required>
                                                        <option value="Stock-Out">Stock-Out</option>
                                                        <option value="Damage">Damage</option>
                                                        <option value="Return">Return</option>
                                                    </select>
                                                </td>
                                                <td><input type="text" name="reason[]" class="form-control" placeholder="Optional"></td>
                                                <td><button type="button" class="btn btn-outline-danger btnRemoveRow">Remove</button></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" class="btn btn-outline-primary" id="btnAddStockOutRow">Add Item</button>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-warning">Confirm Adjustments</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
            (function(){
                // Auto-hide alerts after 5 seconds
                document.addEventListener('DOMContentLoaded', function() {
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
                function addRow(tableId, rowHtml) {
                    var tbody = document.querySelector('#' + tableId + ' tbody');
                    var tr = document.createElement('tr');
                    tr.innerHTML = rowHtml;
                    tbody.appendChild(tr);
                }

                function getProductOptions() {
                    var options = '<option value="">Select Product<\/option>';
<?php if ($products) { while ($p2 = $products->fetch_assoc()) { ?>
                    options += '<option value="<?= htmlspecialchars($p2['productid']) ?>" data-stock="<?= htmlspecialchars($p2['stockquantity']) ?>"><?= htmlspecialchars($p2['productname']) ?><\/option>';
<?php } $products->data_seek(0); } ?>
                    return options;
                }

                document.addEventListener('click', function(e){
                    if (e.target && e.target.classList.contains('btnRemoveRow')) {
                        var tr = e.target.closest('tr');
                        var tbody = tr.parentElement;
                        if (tbody.children.length > 1) {
                            tr.remove();
                        }
                    }
                });

                var btnIn = document.getElementById('btnAddStockInRow');
                if (btnIn) {
                    btnIn.addEventListener('click', function(){
                        var row = '' +
                        '<td style="display: flex; flex-direction: column; align-items: flex-start; gap: 2px; min-width: 220px;">' +
                        '  <div style="display: flex; align-items: center; width: 100%; gap: 12px;">' +
                        '    <select name="productid[]" class="form-select stock-product-select" required onchange="showStockOutInfo(this)" style="min-width: 160px;">' + getProductOptions() + '</select>' +
                        '    <span class="text-muted stock-info" style="display:none; font-size: 15px;"></span>' +
                        '  </div>' +
                        '</td>' +
                        '<td><input type="number" name="quantity[]" class="form-control" min="1" required></td>' +
                        '<td><button type="button" class="btn btn-outline-danger btnRemoveRow">Remove</button></td>';
                        addRow('tblStockInItems', row);
                    });
                }

                var btnOut = document.getElementById('btnAddStockOutRow');
                if (btnOut) {
                    btnOut.addEventListener('click', function(){
                        var row = '' +
                        '<td style="display: flex; flex-direction: column; align-items: flex-start; gap: 2px; min-width: 220px;">' +
                        '  <div style="display: flex; align-items: center; width: 100%; gap: 12px;">' +
                        '    <select name="productid[]" class="form-select stock-product-select" required onchange="showStockOutInfo(this)" style="min-width: 160px;">' + getProductOptions() + '</select>' +
                        '    <span class="text-muted stock-info" style="display:none; font-size: 15px;"></span>' +
                        '  </div>' +
                        '</td>' +
                        '<td><input type="number" name="quantity[]" class="form-control" min="1" required></td>' +
                        '<td>' +
                        '  <select name="adjustmenttype[]" class="form-select" required>' +
                        '    <option value="Stock-Out">Stock-Out</option>' +
                        '    <option value="Damage">Damage</option>' +
                        '    <option value="Return">Return</option>' +
                        '  </select>' +
                        '</td>' +
                        '<td><input type="text" name="reason[]" class="form-control" placeholder="Optional"></td>' +
                        '<td><button type="button" class="btn btn-outline-danger btnRemoveRow">Remove</button></td>';
                        addRow('tblStockOutItems', row);
                    });
                }

                // Show stock info for selected product
                window.showStockOutInfo = function(selectElem) {
                    // Find the stock-info span next to the select
                    var wrapper = selectElem.closest('div');
                    var stockInfoSpan = wrapper.querySelector('.stock-info');
                    var selected = selectElem.options[selectElem.selectedIndex];
                    var stock = selected.getAttribute('data-stock');
                    if (selectElem.value && stock !== null) {
                        stockInfoSpan.style.display = 'inline-block';
                        stockInfoSpan.textContent = 'Current Stock: ' + stock;
                    } else {
                        stockInfoSpan.style.display = 'none';
                        stockInfoSpan.textContent = '';
                    }
                };

                // Initialize stock info on page load
                document.addEventListener('DOMContentLoaded', function() {
                    var selects = document.querySelectorAll('.stock-product-select');
                    selects.forEach(function(sel){ showStockOutInfo(sel); });
                });
            })();
            </script>

<?php include 'footer.php'; ?>


