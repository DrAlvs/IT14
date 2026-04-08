<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAREQUIP Inventory System</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="shortcut icon" href="favicon.ico">
    <link rel="apple-touch-icon" href="logo.jpg">
    <link rel="icon" type="image/jpeg" href="logo.jpg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
    <div class="layout">
        <div class="sidebar">
            <div class="logo-container">
                <img src="logo.jpg" alt="SAREQUIP Logo" class="logo-img">
                <h2>SAREQUIP SYSTEM</h2>
            </div>
            <nav class="nav flex-column">
                <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
                </a>
                <a class="nav-link <?php echo ($current_page == 'products.php') ? 'active' : ''; ?>" href="products.php">
                    <i class="fas fa-box"></i> <span>Products</span>
                </a>
                <a class="nav-link <?php echo ($current_page == 'customers.php') ? 'active' : ''; ?>" href="customers.php">
                    <i class="fas fa-users"></i> <span>Customers</span>
                </a>
                <a class="nav-link <?php echo ($current_page == 'suppliers.php') ? 'active' : ''; ?>" href="suppliers.php">
                    <i class="fas fa-truck"></i> <span>Suppliers</span>
                </a>
                <a class="nav-link <?php echo ($current_page == 'stockadjustments.php') ? 'active' : ''; ?>" href="stockadjustments.php">
                    <i class="fas fa-list"></i> <span>Stock Adjustments</span>
                </a>
                <a class="nav-link <?php echo ($current_page == 'orders.php') ? 'active' : ''; ?>" href="orders.php">
                    <i class="fas fa-clipboard-list"></i> <span>Orders</span>
                </a>
                <a class="nav-link <?php echo ($current_page == 'cashier.php') ? 'active' : ''; ?>" href="cashier.php">
                    <i class="fas fa-cash-register"></i> <span>Cashier</span>
                </a>
            </nav>
            <a class="logout" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="main-content">

