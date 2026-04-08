<?php
include 'db_connect.php';
?>
<?php include 'header.php'; ?>
            <div id="alertContainer"></div>
            <?php if (isset($_GET['success'])) echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>" . htmlspecialchars($_GET['success']) . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>
            <?php if (isset($_GET['error'])) echo "<div class='alert alert-danger alert-dismissible fade show' role='alert'>" . htmlspecialchars($_GET['error']) . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>
            <div class="surface">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                     <!--   <h2 class="page-title">Products</h2> -->
                        <div class="page-subtitle">Manage inventory items</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="fa fa-plus me-1"></i> Add Product</button>

                        <a class="btn btn-outline-secondary" href="dashboard.php">Back</a>
                    </div>
                </div>
            

                <h3 class="mb-3">Product Inventory</h3>
                <table class="table table-striped surface-table">
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Name</th>
                        <th>Supplier</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT * FROM product";
                    $result = $conn->query($query);
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>{$row['productid']}</td>";
                            echo "<td>{$row['productname']}</td>";
                            echo "<td>{$row['supplierid']}</td>";
                            echo "<td>₱" . number_format($row['price'], 2) . "</td>";
                            echo "<td>{$row['stockquantity']}</td>";
                            echo "<td>\n"
                                    . "<button class='btn btn-outline-warning edit-btn' data-bs-toggle='modal' data-bs-target='#editProductModal'\n"
                                    . "data-id='{$row['productid']}' data-name='{$row['productname']}' data-supplier='{$row['supplierid']}'\n"
                                    . "data-price='{$row['price']}' data-stock='{$row['stockquantity']}'>Edit</button>\n"
                                    . "<button type='button' class='btn btn-outline-danger ms-1 delete-btn' data-bs-toggle='modal' data-bs-target='#confirmDeleteProductModal' data-id='{$row['productid']}'>Delete</button>\n"
                                  . "                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='6'>No products found</td></tr>";
                    }
                    $conn->close();
                    ?>
                </tbody>
            </table>
            </div>
    
    <!-- Add Product Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add New Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="addproduct.php" method="POST">
                        <div class="mb-3">
                            <label for="product_name" class="form-label">Product Name</label>
                            <input type="text" id="product_name" name="product_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="supplier_id" class="form-label">Supplier ID</label>
                            <input list="supplier_list" id="supplier_id" name="supplier_id" class="form-control" required>
                            <datalist id="supplier_list">
                                <?php
                                include 'db_connect.php';
                                $supplierQuery = "SELECT supplierid FROM supplier"; // Assuming your table is named 'supplier'
                                $supplierResult = $conn->query($supplierQuery);
                                if ($supplierResult->num_rows > 0) {
                                    while ($row = $supplierResult->fetch_assoc()) {
                                        echo "<option value='{$row['supplierid']}'>";
                                    }
                                }
                                $conn->close();
                                ?>
                            </datalist>
                        </div>

                        <div class="mb-3">
                            <label for="price" class="form-label">Price</label>
                            <input type="text" id="price" name="price" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="stock_quantity" class="form-label">Stock Quantity</label>
                            <input type="text" id="stock_quantity" name="stockquantity" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-brand">Add Product</button>
                    </form>
                </div>
            </div>
        </div>
    </div>



    <!-- Edit Product Modal -->
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Edit Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button> 
                </div>
                <div class="modal-body">
                <form action="updateproduct.php" method="POST">
                    <input type="hidden" id="edit_productid" name="product_id">

                    <div class="mb-3">
                        <label for="edit_productname" class="form-label">Product Name:</label>
                        <input type="text" id="edit_productname" name="product_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_supplierid" class="form-label">Supplier:</label>
                        <select id="edit_supplierid" name="supplier_id" class="form-control" required>
                            <option value="1">Supplier 1</option>
                            <option value="2">Supplier 2</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_price" class="form-label">Price:</label>
                        <input type="number" id="edit_price" name="price" class="form-control" step="0.01" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_stockquantity" class="form-label">Stock Quantity:</label>
                        <input type="number" id="edit_stockquantity" name="stockquantity" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">Save Changes</button>
                </form>

                </div>
            </div>
        </div>
    </div>

    <!-- Confirm Delete Product Modal -->
    <div class="modal fade" id="confirmDeleteProductModal" tabindex="-1" aria-labelledby="confirmDeleteProductModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeleteProductModalLabel"><i class="fa fa-triangle-exclamation me-2"></i>Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this product? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a id="confirmDeleteProductBtn" href="#" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
    // Function to show Bootstrap alerts
    function showAlert(message, type) {
        var alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        var alertHtml = '<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' +
                       message +
                       '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
                       '</div>';
        $('#alertContainer').html(alertHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }

    $(document).ready(function() {
        // Auto-hide URL parameter alerts after 5 seconds
        $('.alert').each(function() {
            var alert = $(this);
            setTimeout(function() {
                alert.fadeOut();
            }, 5000);
        });

        $('.edit-btn').on('click', function() {
            let productId = $(this).data('id');
            let productName = $(this).data('name');
            let supplierId = $(this).data('supplier');
            let price = $(this).data('price');
            let stockQuantity = $(this).data('stock');

            $('#edit_productid').val(productId);
            $('#edit_productname').val(productName);
            $('#edit_supplierid').val(supplierId);
            $('#edit_price').val(price);
            $('#edit_stockquantity').val(stockQuantity);
        });

        $('#updateProductForm').on('submit', function(e) {
            e.preventDefault(); // Prevent default form submission

            $.ajax({
                url: 'updateproduct.php', 
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.status === "success") {
                        showAlert(response.message, 'success');
                        setTimeout(function() {
                            location.reload(); // Refresh the page after showing alert
                        }, 1500);
                    } else {
                        showAlert(response.message, 'danger');
                    }
                },
                error: function() {
                    showAlert("Something went wrong. Please try again.", 'danger');
                }
            });
        });
    });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll(".edit-btn").forEach(function(button) {
                button.addEventListener("click", function() {
                    document.getElementById("edit_productid").value = this.dataset.id;
                    document.getElementById("edit_productname").value = this.dataset.name;
                    document.getElementById("edit_supplierid").value = this.dataset.supplier;
                    document.getElementById("edit_price").value = this.dataset.price;
                    document.getElementById("edit_stockquantity").value = this.dataset.stock;
                });
            });

            // Wire delete buttons
            var confirmDeleteBtn = document.getElementById('confirmDeleteProductBtn');
            document.querySelectorAll('.delete-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var productId = this.getAttribute('data-id');
                    if (confirmDeleteBtn) {
                        confirmDeleteBtn.setAttribute('href', 'deleteproduct.php?id=' + encodeURIComponent(productId));
                    }
                });
            });
        });
    </script>

 


<?php include 'footer.php'; ?>
