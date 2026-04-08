<?php
include 'db_connect.php';

$sql = "SELECT * FROM customer ORDER BY createddate DESC";
$result = $conn->query($sql);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // If a hidden customer_id is present, treat as update/edit
    if (isset($_POST['customer_id'])) {
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $name = $_POST['name'] ?? '';
        $address = $_POST['address'] ?? '';
        $contactno = $_POST['contactno'] ?? '';
        $email = $_POST['email'] ?? '';
        $updatedbyid = 1;

        if ($customerId <= 0 || $name === '' || $address === '' || $contactno === '' || $email === '') {
            header("Location: customers.php?error=Missing required fields for update");
            exit();
        }

        $stmt = $conn->prepare("UPDATE customer SET name = ?, address = ?, contactno = ?, email = ?, updatedbyid = ?, updateddate = NOW() WHERE customerid = ?");
        $stmt->bind_param("ssssii", $name, $address, $contactno, $email, $updatedbyid, $customerId);

        if ($stmt->execute()) {
            header("Location: customers.php?success=Customer updated successfully");
            exit();
        } else {
            header("Location: customers.php?error=Error updating customer: " . urlencode($conn->error));
            exit();
        }
    } else {
        // Add flow (existing)
        $name = $_POST['name'];
        $address = $_POST['address'];
        $contactno = $_POST['contactno'];
        $email = $_POST['email'];
        $createdbyid = 1;

        $stmt = $conn->prepare("CALL AddCustomer(?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $name, $address, $contactno, $email, $createdbyid);

        if ($stmt->execute()) {
            header("Location: customers.php?success=Customer added successfully");
            exit();
        } else {
            header("Location: customers.php?error=Error adding customer: " . urlencode($conn->error));
            exit();
        }
    }
}
?>
<?php include 'header.php'; ?>
            <?php if (isset($_GET['success'])) echo "<div class='alert alert-success alert-dismissible fade show' role='alert'>" . htmlspecialchars($_GET['success']) . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>
            <?php if (isset($_GET['error'])) echo "<div class='alert alert-danger alert-dismissible fade show' role='alert'>" . htmlspecialchars($_GET['error']) . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>"; ?>
            <div class="surface">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                     <!--   <h2 class="page-title">Customers</h2> -->
                        <div class="page-subtitle">Manage customer records</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addCustomerModal"><i class="fa fa-user-plus me-1"></i> Add Customer</button>
                        <a class="btn btn-outline-secondary" href="dashboard.php">Back</a>
                    </div>
                </div>
                <table class="table table-striped surface-table">
                    <thead>
                        <tr>
                            <th>Customer ID</th>
                            <th>Name</th>
                            <th>Address</th>
                            <th>Contact No</th>
                            <th>Email</th>
                            <th>Created By</th>
                            <th>Created Date</th>
                            <th>Updated By</th>
                            <th>Updated Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $editBtn = '<button type="button" class="btn btn-outline-warning btn-sm edit-customer-btn" data-bs-toggle="modal" data-bs-target="#editCustomerModal"'
                                    . ' data-customer-id="' . $row['customerid'] . '"'
                                    . ' data-name="' . htmlspecialchars($row['name'], ENT_QUOTES) . '"'
                                    . ' data-address="' . htmlspecialchars($row['address'], ENT_QUOTES) . '"'
                                    . ' data-contactno="' . htmlspecialchars($row['contactno'], ENT_QUOTES) . '"'
                                    . ' data-email="' . htmlspecialchars($row['email'], ENT_QUOTES) . '">Edit</button>';
                                echo "<tr>
                                        <td>{$row['customerid']}</td>
                                        <td>{$row['name']}</td>
                                        <td>{$row['address']}</td>
                                        <td>{$row['contactno']}</td>
                                        <td>{$row['email']}</td>
                                        <td>{$row['createdbyid']}</td>
                                        <td>" . date('Y-m-d', strtotime($row['createddate'])) . "</td>
                                        <td>{$row['updatedbyid']}</td>
                                        <td>" . date('Y-m-d', strtotime($row['updateddate'])) . "</td>
                                        <td>
                                            {$editBtn}
                                            <a href='deletecustomers.php?id={$row['customerid']}' class='btn btn-outline-danger ms-1'>Delete</a>
                                        </td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='10' class='text-center'>No customers found</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
<!-- Add Customer Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="customers.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCustomerModalLabel"><i class="fa fa-user-plus me-2"></i>Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control" id="address" name="address" required>
                    </div>
                    <div class="mb-3">
                        <label for="contactno" class="form-label">Contact No</label>
                        <input type="text" class="form-control" id="contactno" name="contactno" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand">Add Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Edit Customer Modal -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-labelledby="editCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="customers.php" id="editCustomerForm">
                <input type="hidden" name="customer_id" id="edit_customer_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="editCustomerModalLabel"><i class="fa fa-user-edit me-2"></i>Edit Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_address" class="form-label">Address</label>
                        <input type="text" class="form-control" id="edit_address" name="address" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_contactno" class="form-label">Contact No</label>
                        <input type="text" class="form-control" id="edit_contactno" name="contactno" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Confirm Delete Customer Modal -->
<div class="modal fade" id="confirmDeleteCustomerModal" tabindex="-1" aria-labelledby="confirmDeleteCustomerModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="confirmDeleteCustomerModalLabel"><i class="fa fa-triangle-exclamation me-2"></i>Confirm Deletion</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body">
				Are you sure you want to delete this customer? This action cannot be undone.
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
				<a id="confirmDeleteCustomerBtn" href="#" class="btn btn-danger">Delete</a>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var deleteModal = document.getElementById('confirmDeleteCustomerModal');
	if (!deleteModal) return;
	deleteModal.addEventListener('show.bs.modal', function (event) {
		var button = event.relatedTarget;
		if (!button) return;
		var customerId = button.getAttribute('data-customer-id');
		var confirmBtn = document.getElementById('confirmDeleteCustomerBtn');
		if (confirmBtn && customerId) {
			confirmBtn.setAttribute('href', 'deletecustomers.php?id=' + encodeURIComponent(customerId));
		}
	});
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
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

  var editModal = document.getElementById('editCustomerModal');
  if (!editModal) return;
  editModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    if (!button) return;
    var id = button.getAttribute('data-customer-id');
    var name = button.getAttribute('data-name');
    var address = button.getAttribute('data-address');
    var contactno = button.getAttribute('data-contactno');
    var email = button.getAttribute('data-email');

    document.getElementById('edit_customer_id').value = id || '';
    document.getElementById('edit_name').value = name || '';
    document.getElementById('edit_address').value = address || '';
    document.getElementById('edit_contactno').value = contactno || '';
    document.getElementById('edit_email').value = email || '';
  });
});
</script>

</div>

<?php include 'footer.php'; ?>
