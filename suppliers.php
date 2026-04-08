<?php
include 'db_connect.php';
include 'header.php';
?>
            <div class="surface">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                     <!--   <h2 class="page-title">Suppliers</h2> -->
                        <div class="page-subtitle">All supplier records</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSupplierModal"><i class="fa fa-plus me-1"></i> Add Supplier</button>
                        <a class="btn btn-outline-secondary" href="dashboard.php">Back</a>
                    </div>
                </div>

                <table class="table table-striped surface-table">
                    <thead>
                        <tr>
                            <th>Supplier ID</th>
                            <th>Name</th>
                            <th>Contact No</th>
                            <th>Address</th>
                            <th>Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = $conn->query("SELECT supplierid, suppliername, contactno, address, email FROM supplier");
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>{$row['supplierid']}</td>";
                                echo "<td>{$row['suppliername']}</td>";
                                echo "<td>{$row['contactno']}</td>";
                                echo "<td>{$row['address']}</td>";
                                echo "<td>{$row['email']}</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5'>No suppliers found</td></tr>";
                        }
                        $conn->close();
                        ?>
                    </tbody>
                </table>
            </div>

    <!-- Add Supplier Modal -->
    <div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupplierModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addSupplierModalLabel">Add New Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addSupplierForm" action="addsupplier.php" method="POST">
                        <div class="mb-3">
                            <label for="supplier_name" class="form-label">Supplier Name</label>
                            <input type="text" id="supplier_name" name="supplier_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="contact_no" class="form-label">Contact No</label>
                            <input type="text" id="contact_no" name="contact_no" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <input type="text" id="address" name="address" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success">Add Supplier</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.getElementById("addSupplierForm").addEventListener("submit", function(event) {
        event.preventDefault(); // Prevent form from reloading the page

        let formData = new FormData(this); // Get form data

        fetch("addsupplier.php", {
            method: "POST",
            body: formData
        })
        .then(response => response.text())
        .then(data => {
            alert(data); // Show response message (e.g., success or error)
            location.reload(); // Reload the page after adding supplier
        })
        .catch(error => console.error("Error:", error));
    });
    </script>

<?php include 'footer.php'; ?>


