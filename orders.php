<?php
include 'db_connect.php';

// Fetch customers
$customerResult = $conn->query("SELECT customerid, name FROM customer ORDER BY name ASC");
$customers = [];
if ($customerResult) {
    while ($row = $customerResult->fetch_assoc()) {
        $customers[] = $row;
    }
}

// Fetch products
$productResult = $conn->query("SELECT productid, productname, price FROM product ORDER BY productname ASC");
$products = [];
if ($productResult) {
    while ($row = $productResult->fetch_assoc()) {
        $products[] = $row;
    }
}

// Handle add order (from modal arrays order_productid[] and order_quantity[])
if (isset($_POST['add_order'])) {
  $customerid = isset($_POST['customerid']) ? (int)$_POST['customerid'] : 0;
  $productIds = isset($_POST['order_productid']) ? $_POST['order_productid'] : [];
  $quantities = isset($_POST['order_quantity']) ? $_POST['order_quantity'] : [];
  $orderTotal = 0;
  $orderid = null;
  $processedbyid = 1; // Set to a valid employeeid, or use session value

  // Build items map of productid => quantity
  $orderItems = [];
  for ($i = 0; $i < count($productIds); $i++) {
    $pid = (int)$productIds[$i];
    $qty = max(1, (int)$quantities[$i]);
    if ($pid > 0) {
      if (!isset($orderItems[$pid])) $orderItems[$pid] = 0;
      $orderItems[$pid] += $qty;
    }
  }

  // Calculate total amount using loaded $products
  foreach ($orderItems as $pid => $qty) {
    foreach ($products as $prod) {
      if ((int)$prod['productid'] === (int)$pid) {
        $price = (float)$prod['price'];
        $orderTotal += $price * $qty;
      }
    }
  }

  // Insert order
  $stmtOrder = $conn->prepare("INSERT INTO orders (customerid, orderdate, totalamount, processedbyid) VALUES (?, NOW(), ?, ?)");
  $stmtOrder->bind_param("idi", $customerid, $orderTotal, $processedbyid);
  if ($stmtOrder->execute()) {
    $orderid = $conn->insert_id;
    // Insert order details
    foreach ($orderItems as $pid => $qty) {
      foreach ($products as $prod) {
        if ((int)$prod['productid'] === (int)$pid) {
          $price = (float)$prod['price'];
          $stmtDetail = $conn->prepare("INSERT INTO orderdetails (orderid, productid, quantity, price) VALUES (?, ?, ?, ?)");
          $stmtDetail->bind_param("iiid", $orderid, $pid, $qty, $price);
          $stmtDetail->execute();
          $stmtDetail->close();
        }
      }
    }
  }
  $stmtOrder->close();
  echo "<script>alert('Order added successfully!'); window.location.href='orders.php';</script>";
  exit();
}

// Handle edit order save
if (isset($_POST['edit_order'])) {
  $orderid = isset($_POST['edit_orderid']) ? (int)$_POST['edit_orderid'] : 0;
  $items = isset($_POST['edit_order_items']) ? $_POST['edit_order_items'] : [];

  if ($orderid > 0) {
    // Recalculate total and rewrite details
    $newTotal = 0;
    // Remove existing details
    $conn->query("DELETE FROM orderdetails WHERE orderid = " . (int)$orderid);

    foreach ($items as $pid => $qty) {
      $pid = (int)$pid;
      $qty = max(0, (int)$qty);
      if ($pid <= 0 || $qty <= 0) continue;
      $price = 0;
      foreach ($products as $prod) {
        if ((int)$prod['productid'] === $pid) {
          $price = (float)$prod['price'];
          break;
        }
      }
      $stmtDetail = $conn->prepare("INSERT INTO orderdetails (orderid, productid, quantity, price) VALUES (?, ?, ?, ?)");
      $stmtDetail->bind_param("iiid", $orderid, $pid, $qty, $price);
      $stmtDetail->execute();
      $stmtDetail->close();
      $newTotal += $price * $qty;
    }

    // Update order total
    $stmtUp = $conn->prepare("UPDATE orders SET totalamount = ? WHERE orderid = ?");
    $stmtUp->bind_param("di", $newTotal, $orderid);
    $stmtUp->execute();
    $stmtUp->close();
  }

  echo "<script>alert('Order updated successfully!'); window.location.href='orders.php';</script>";
  exit();
}

// Handle delete order
if (isset($_GET['delete'])) {
    $orderid = (int)$_GET['delete'];
    $conn->query("DELETE FROM orderdetails WHERE orderid = $orderid");
    $conn->query("DELETE FROM orders WHERE orderid = $orderid");
    echo "<script>alert('Order deleted!'); window.location.href='orders.php';</script>";
    exit();
}

// Fetch orders
$orderList = $conn->query("SELECT o.orderid, o.orderdate, c.name AS customer FROM orders o JOIN customer c ON o.customerid = c.customerid ORDER BY o.orderdate DESC");

?>
<?php include 'header.php'; ?>
<div class="surface">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="page-title">Orders</h2>
            <div class="page-subtitle">Manage orders and order details</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addOrderModal"><i class="fa fa-plus me-1"></i> Add Order</button>
            <a class="btn btn-outline-secondary" href="dashboard.php">Back</a>
        </div>
    </div>
    <table class="table table-striped surface-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Order Date</th>
                <!-- <th>Created By</th> -->
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($order = $orderList->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $order['orderid']; ?></td>
                    <td><?php echo htmlspecialchars($order['customer']); ?></td>
                    <td><?php echo $order['orderdate']; ?></td>
                    <!-- <td><?php echo $order['createdbyid']; ?></td> -->
                    <td>
                        <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editOrderModal<?php echo $order['orderid']; ?>">Edit</button>
                        <button type="button" class="btn btn-outline-danger btn-sm ms-1 order-delete-btn" data-bs-toggle="modal" data-bs-target="#confirmDeleteOrderModal" data-orderid="<?php echo $order['orderid']; ?>">Delete</button>
                        <a href="cashier.php?orderid=<?php echo $order['orderid']; ?>" class="btn btn-success btn-sm ms-1">Go to Cashier</a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <!-- Confirm Delete Order Modal -->
    <div class="modal fade" id="confirmDeleteOrderModal" tabindex="-1" aria-labelledby="confirmDeleteOrderModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="confirmDeleteOrderModalLabel"><i class="fa fa-triangle-exclamation me-2"></i>Confirm Deletion</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            Are you sure you want to delete this order? This action cannot be undone.
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <a id="confirmDeleteOrderBtn" href="#" class="btn btn-danger">Delete</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Order Modals -->
    <?php
    $orderList2 = $conn->query("SELECT o.orderid, o.customerid, o.orderdate, o.totalamount, c.name AS customer FROM orders o JOIN customer c ON o.customerid = c.customerid ORDER BY o.orderdate DESC");
    while ($order = $orderList2->fetch_assoc()) {
        $orderid = $order['orderid'];
        // Fetch order details
        $details = $conn->query("SELECT od.*, p.productname FROM orderdetails od JOIN product p ON od.productid = p.productid WHERE od.orderid = $orderid");
    ?>
    <div class="modal fade" id="editOrderModal<?php echo $orderid; ?>" tabindex="-1" aria-labelledby="editOrderModalLabel<?php echo $orderid; ?>" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form method="POST" action="orders.php">
            <input type="hidden" name="edit_orderid" value="<?php echo $orderid; ?>">
            <div class="modal-header">
              <h5 class="modal-title" id="editOrderModalLabel<?php echo $orderid; ?>">
                <i class="fas fa-edit me-2"></i>Edit Order #<?php echo $orderid; ?>
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label fw-bold">Customer</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($order['customer']); ?>" readonly>
              </div>
              <div class="mb-3">
                <label class="form-label fw-bold">Order Date</label>
                <input type="text" class="form-control" value="<?php echo $order['orderdate']; ?>" readonly>
              </div>
              <div class="mb-3">
                <label class="form-label fw-bold">Products</label>
                <?php while ($row = $details->fetch_assoc()) { ?>
                  <div class="input-group mb-2">
                    <span class="input-group-text bg-light text-dark">
                      <?php echo htmlspecialchars($row['productname']); ?>
                    </span>
                    <input type="number" class="form-control" name="edit_order_items[<?php echo $row['productid']; ?>]" value="<?php echo $row['quantity']; ?>" min="0">
                  </div>
                <?php } ?>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" name="edit_order" class="btn btn-secondary"><i class="fas fa-save me-1"></i>Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php } ?>
        </tbody>
    </table>
</div>

<!-- Add Order Modal -->
<div class="modal fade" id="addOrderModal" tabindex="-1" aria-labelledby="addOrderModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="orders.php">
        <div class="modal-header">
          <h5 class="modal-title" id="addOrderModalLabel"><i class="fa fa-plus me-2"></i>Add Order</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="customerid" class="form-label">Customer</label>
            <select class="form-select" name="customerid" id="customerid" required>
              <option value="">Choose...</option>
              <?php foreach ($customers as $cust) { ?>
                <option value="<?php echo $cust['customerid']; ?>"><?php echo htmlspecialchars($cust['name']); ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Products</label>
            <div class="table-responsive">
              <table class="table align-middle" id="tblOrderItems">
                <thead>
                  <tr>
                    <th style="width:60%">Product</th>
                    <th style="width:30%">Quantity</th>
                    <th style="width:10%"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>
                      <select name="order_productid[]" class="form-select" required>
                        <option value="">Select Product</option>
                        <?php foreach ($products as $prod) { ?>
                          <option value="<?php echo $prod['productid']; ?>">
                            <?php echo htmlspecialchars($prod['productname']) . " (₱" . number_format($prod['price'],2) . ")"; ?>
                          </option>
                        <?php } ?>
                      </select>
                    </td>
                    <td><input type="number" name="order_quantity[]" class="form-control" min="1" value="1" required></td>
                    <td><button type="button" class="btn btn-outline-danger btnRemoveOrderRow">Remove</button></td>
                  </tr>
                </tbody>
              </table>
            </div>
            <button type="button" class="btn btn-outline-primary" id="btnAddOrderRow">Add Item</button>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="add_order" class="btn btn-brand">Add Order</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
(function(){
  function addOrderRow() {
    var products = <?php echo json_encode($products); ?>;
    var options = '<option value="">Select Product<\/option>';
    products.forEach(function(prod){
      options += '<option value="'+prod.productid+'">'+prod.productname+' (₱'+parseFloat(prod.price).toFixed(2)+')<\/option>';
    });
    var row = '' +
      '<td>' +
      '  <select name="order_productid[]" class="form-select" required>' + options + '</select>' +
      '</td>' +
      '<td><input type="number" name="order_quantity[]" class="form-control" min="1" value="1" required></td>' +
      '<td><button type="button" class="btn btn-outline-danger btnRemoveOrderRow">Remove</button></td>';
    var tr = document.createElement('tr');
    tr.innerHTML = row;
    document.querySelector('#tblOrderItems tbody').appendChild(tr);
  }
  document.getElementById('btnAddOrderRow').addEventListener('click', addOrderRow);
  document.addEventListener('click', function(e){
    if (e.target && e.target.classList.contains('btnRemoveOrderRow')) {
      var tr = e.target.closest('tr');
      var tbody = tr.parentElement;
      if (tbody.children.length > 1) {
        tr.remove();
      }
    }
  });
})();

// Wire up delete modal for orders
(function(){
  document.addEventListener('DOMContentLoaded', function(){
    var confirmBtn = document.getElementById('confirmDeleteOrderBtn');
    document.querySelectorAll('.order-delete-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        var orderId = this.getAttribute('data-orderid');
        if (confirmBtn) {
          confirmBtn.setAttribute('href', 'orders.php?delete=' + encodeURIComponent(orderId));
        }
      });
    });
  });
})();
</script>
<?php include 'footer.php'; ?>
