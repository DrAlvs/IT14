<?php
include 'db_connect.php';

// If confirmed via POST, perform delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['id']) && is_numeric($_POST['id'])) {
        $id = (int) $_POST['id'];
        $stmt = $conn->prepare("DELETE FROM customer WHERE customerid = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: customers.php");
    exit();
}

// Otherwise, show confirmation modal
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: customers.php");
    exit();
}

$id = (int) $_GET['id'];

include 'header.php';
?>
			<div class="surface">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<div>
						<div class="page-subtitle">Confirm customer deletion</div>
					</div>
					<div class="d-flex gap-2">
						<a class="btn btn-outline-secondary" href="customers.php">Back</a>
					</div>
				</div>
			</div>

<div class="modal fade" id="confirmDeleteCustomerModal" tabindex="-1" aria-labelledby="confirmDeleteCustomerModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="confirmDeleteCustomerModalLabel"><i class="fa fa-triangle-exclamation me-2"></i>Confirm Deletion</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.location.href='customers.php'"></button>
			</div>
			<div class="modal-body">
				Are you sure you want to delete this customer? This action cannot be undone.
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="window.location.href='customers.php'">Cancel</button>
				<form method="POST" action="deletecustomers.php" class="m-0">
					<input type="hidden" name="id" value="<?php echo htmlspecialchars($id, ENT_QUOTES); ?>">
					<button type="submit" class="btn btn-danger">Delete</button>
				</form>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
	var modalEl = document.getElementById('confirmDeleteCustomerModal');
	if (!modalEl) return;
	var modal = new bootstrap.Modal(modalEl, { backdrop: 'static', keyboard: false });
	modal.show();
});
</script>

<?php include 'footer.php'; ?>
