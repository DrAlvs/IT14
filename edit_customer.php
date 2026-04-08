<?php
include __DIR__ . '/db_connect.php';

$customerId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $customerId = isset($_POST['customer_id']) ? (int) $_POST['customer_id'] : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $contactno = isset($_POST['contactno']) ? trim($_POST['contactno']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $updatedbyid = 1; // Replace with session user id if available

    if ($customerId <= 0 || $name === '' || $address === '' || $contactno === '' || $email === '') {
        echo "<script>alert('Error: Missing or invalid input.'); window.location.href='customers.php';</script>";
        exit();
    }

    $stmt = $conn->prepare("UPDATE customer SET name = ?, address = ?, contactno = ?, email = ?, updatedbyid = ?, updateddate = NOW() WHERE customerid = ?");
    if (!$stmt) {
        echo "<script>alert('Database error: " . $conn->error . "'); window.location.href='customers.php';</script>";
        exit();
    }
    $stmt->bind_param("ssssii", $name, $address, $contactno, $email, $updatedbyid, $customerId);
    if ($stmt->execute()) {
        echo "<script>alert('Customer updated successfully'); window.location.href='customers.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error updating customer: " . $stmt->error . "'); window.location.href='customers.php';</script>";
        exit();
    }
}

if ($customerId <= 0) {
    echo "<script>alert('Invalid customer id.'); window.location.href='customers.php';</script>";
    exit();
}

$stmt = $conn->prepare("SELECT customerid, name, address, contactno, email FROM customer WHERE customerid = ?");
$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$customer) {
    echo "<script>alert('Customer not found.'); window.location.href='customers.php';</script>";
    exit();
}

include __DIR__ . '/header.php';
?>
            <div class="surface">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="page-subtitle">Edit customer details</div>
                    </div>
                    <div class="d-flex gap-2">
                        <a class="btn btn-outline-secondary" href="customers.php">Back</a>
                    </div>
                </div>

                <div class="card p-3">
                    <form method="POST" action="edit_customer.php">
                        <input type="hidden" name="customer_id" value="<?php echo htmlspecialchars($customer['customerid']); ?>">

                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <input type="text" class="form-control" id="address" name="address" value="<?php echo htmlspecialchars($customer['address']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="contactno" class="form-label">Contact No</label>
                            <input type="text" class="form-control" id="contactno" name="contactno" value="<?php echo htmlspecialchars($customer['contactno']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                        </div>

                        <div class="d-grid d-sm-flex gap-2">
                            <button type="submit" class="btn btn-brand">Save Changes</button>
                            <a href="customers.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
<?php include __DIR__ . '/footer.php'; ?>


