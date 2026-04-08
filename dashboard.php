<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db_connect.php';

// Fetch live counts
$totalProducts = 0;
$totalOrders = 0;
$totalCustomers = 0;
$itemsSold = 0;
$damageItems = 0;
$returnedItems = 0;
$stockInItems = 0;

$res = $conn->query("SELECT COUNT(*) AS c FROM product");
if ($res) { $row = $res->fetch_assoc(); $totalProducts = (int)$row['c']; }

$res = $conn->query("SELECT COUNT(*) AS c FROM orders");
if ($res) { $row = $res->fetch_assoc(); $totalOrders = (int)$row['c']; }

$res = $conn->query("SELECT COUNT(*) AS c FROM customer");
if ($res) { $row = $res->fetch_assoc(); $totalCustomers = (int)$row['c']; }

// Count items sold (POS sales)
$res = $conn->query("SELECT COUNT(*) AS c FROM stockadjustment WHERE reason = 'POS Sale'");
if ($res) { $row = $res->fetch_assoc(); $itemsSold = (int)$row['c']; }

// Count damage items
$res = $conn->query("SELECT COUNT(*) AS c FROM stockadjustment WHERE reason = 'Damage'");
if ($res) { $row = $res->fetch_assoc(); $damageItems = (int)$row['c']; }

// Count returned items
$res = $conn->query("SELECT COUNT(*) AS c FROM stockadjustment WHERE reason = 'Returned'");
if ($res) { $row = $res->fetch_assoc(); $returnedItems = (int)$row['c']; }

// Count stock-in items
$res = $conn->query("SELECT COUNT(*) AS c FROM stockadjustment WHERE reason = 'Stock-in'");
if ($res) { $row = $res->fetch_assoc(); $stockInItems = (int)$row['c']; }

// Fetch Stock In data for the last 30 days
$stockInData = [];
$stockInQuery = "SELECT DATE(createddate) as date, SUM(quantity) as total_quantity 
                 FROM stockdetails 
                 WHERE createddate >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                 GROUP BY DATE(createddate) 
                 ORDER BY date";
$stockInResult = $conn->query($stockInQuery);
if ($stockInResult) {
    while ($row = $stockInResult->fetch_assoc()) {
        $stockInData[$row['date']] = (int)$row['total_quantity'];
    }
}

// Fetch most sold item for line chart (top 5 items in last 30 days)
$mostSoldLabels = [];
$mostSoldValues = [];
$mostSoldQuery = "SELECT p.productname, SUM(od.quantity) as total_sold
                  FROM orderdetails od
                  JOIN product p ON od.productid = p.productid
                  JOIN orders o ON od.orderid = o.orderid
                  WHERE o.orderdate >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                  GROUP BY p.productname
                  ORDER BY total_sold DESC
                  LIMIT 5";
$mostSoldResult = $conn->query($mostSoldQuery);
if ($mostSoldResult) {
    while ($row = $mostSoldResult->fetch_assoc()) {
        $mostSoldLabels[] = $row['productname'];
        $mostSoldValues[] = (int)$row['total_sold'];
    }
}

// Fetch Stock Out data for the last 30 days
$stockOutData = [];
$stockOutQuery = "SELECT DATE(adjustmentdate) as date, adjustmenttype, SUM(quantity) as total_quantity 
                  FROM stockadjustment 
                  WHERE adjustmentdate >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                  AND adjustmenttype IN ('Stock-Out', 'Damage', 'Return')
                  GROUP BY DATE(adjustmentdate), adjustmenttype 
                  ORDER BY date";
$stockOutResult = $conn->query($stockOutQuery);
if ($stockOutResult) {
    while ($row = $stockOutResult->fetch_assoc()) {
        if (!isset($stockOutData[$row['date']])) {
            $stockOutData[$row['date']] = ['Stock-Out' => 0, 'Damage' => 0, 'Return' => 0];
        }
        $stockOutData[$row['date']][$row['adjustmenttype']] = (int)$row['total_quantity'];
    }
}

// Prepare chart data using only days with data
$stockInLabels = [];
$stockInValues = [];
foreach ($stockInData as $date => $qty) {
    $stockInLabels[] = date('M j', strtotime($date));
    $stockInValues[] = $qty;
}

$stockOutLabels = [];
$stockOutValues = [];
$damageValues = [];
$returnValues = [];
foreach ($stockOutData as $date => $types) {
    $stockOutLabels[] = date('M j', strtotime($date));
    $stockOutValues[] = isset($types['Stock-Out']) ? $types['Stock-Out'] : 0;
    $damageValues[] = isset($types['Damage']) ? $types['Damage'] : 0;
    $returnValues[] = isset($types['Return']) ? $types['Return'] : 0;
}
?>
<?php include 'header.php'; ?>
            <div class="surface">
                <h1 class="page-title">Welcome, <?php echo $_SESSION['username']; ?> 🎉</h1>
                <p class="page-subtitle">Manage your inventory with ease.</p>
                <div class="row g-4 mt-1">
                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="content-box text-center">
                            <i class="fas fa-box"></i>
                            <h4>Total Products</h4>
                            <p class="text-muted"><?php echo number_format($totalProducts); ?></p>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="content-box text-center">
                            <i class="fas fa-shopping-cart"></i>
                            <h4>Total Orders</h4>
                            <p class="text-muted"><?php echo number_format($totalOrders); ?></p>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="content-box text-center">
                            <i class="fas fa-user"></i>
                            <h4>Customers</h4>
                            <p class="text-muted"><?php echo number_format($totalCustomers); ?></p>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="content-box text-center">
                            <i class="fas fa-cash-register text-success"></i>
                            <h4>Items Sold</h4>
                            <p class="text-muted"><?php echo number_format($itemsSold); ?></p>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="content-box text-center">
                            <i class="fas fa-exclamation-triangle text-danger"></i>
                            <h4>Damage Items</h4>
                            <p class="text-muted"><?php echo number_format($damageItems); ?></p>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6">
                        <div class="content-box text-center">
                            <i class="fas fa-undo text-info"></i>
                            <h4>Returned Items</h4>
                            <p class="text-muted"><?php echo number_format($returnedItems); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="row g-4 mt-4">
                    <div class="col-lg-4">
                        <div class="content-box chart-box shadow-lg" style="max-height:420px; min-height:380px; border: 2px solid #28a745;">
                            <h4 class="mb-3"><i class="fas fa-chart-bar text-success me-2"></i>Stock In (Last 30 Days)</h4>
                            <?php if (array_sum($stockInValues) > 0) { ?>
                                <canvas id="stockInBar" height="220"></canvas>
                            <?php } else { ?>
                                <div style="height:300px;display:flex;align-items:center;justify-content:center;color:#888;">No data available</div>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="content-box chart-box shadow-lg" style="max-height:420px; min-height:380px; border: 2px solid #ffc107;">
                            <h4 class="mb-3"><i class="fas fa-chart-bar text-warning me-2"></i>Monthly Stock Out (Last 30 Days)</h4>
                            <?php if (array_sum($stockOutValues) > 0) { ?>
                                <canvas id="stockOutBar" height="220"></canvas>
                            <?php } else { ?>
                                <div style="height:300px;display:flex;align-items:center;justify-content:center;color:#888;">No data available</div>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="content-box chart-box shadow-lg" style="max-height:420px; min-height:380px; border: 2px solid #007bff;">
                            <h4 class="mb-3"><i class="fas fa-chart-line text-primary me-2"></i>Most Sold Items (Last 30 Days)</h4>
                            <?php if (array_sum($mostSoldValues) > 0) { ?>
                                <canvas id="mostSoldLine" height="220"></canvas>
                            <?php } else { ?>
                                <div style="height:300px;display:flex;align-items:center;justify-content:center;color:#888;">No data available</div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>

    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
    // Stock In Bar Chart
    <?php if (array_sum($stockInValues) > 0) { ?>
    const stockInBarCtx = document.getElementById('stockInBar').getContext('2d');
    new Chart(stockInBarCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($stockInLabels); ?>,
            datasets: [{
                label: 'Stock In Quantity',
                data: <?php echo json_encode($stockInValues); ?>,
                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                borderColor: '#28a745',
                borderWidth: 2,
                borderRadius: 6,
                maxBarThickness: 28
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.1)' },
                    title: { display: true, text: 'Stock In Quantity', font: { weight: 'bold' } }
                },
                x: {
                    grid: { color: 'rgba(0,0,0,0.1)' },
                    title: { display: true, text: 'Date', font: { weight: 'bold' } }
                }
            }
        }
    });
    <?php } ?>
    // Most Sold Items Line Chart
    <?php if (array_sum($mostSoldValues) > 0) { ?>
    const mostSoldLineCtx = document.getElementById('mostSoldLine').getContext('2d');
    new Chart(mostSoldLineCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($mostSoldLabels); ?>,
            datasets: [{
                label: 'Most Sold Quantity',
                data: <?php echo json_encode($mostSoldValues); ?>,
                fill: false,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0,123,255,0.2)',
                tension: 0.3,
                pointBackgroundColor: '#007bff',
                pointBorderColor: '#fff',
                pointRadius: 6,
                pointHoverRadius: 9
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.1)' },
                    title: { display: true, text: 'Quantity Sold', font: { weight: 'bold' } }
                },
                x: {
                    grid: { color: 'rgba(0,0,0,0.1)' },
                    title: { display: true, text: 'Product', font: { weight: 'bold' } }
                }
            }
        }
    });
    <?php } ?>

    // Stock Out Bar Chart
    <?php if (array_sum($stockOutValues) > 0) { ?>
    const stockOutBarCtx = document.getElementById('stockOutBar').getContext('2d');
    new Chart(stockOutBarCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($stockOutLabels); ?>,
            datasets: [{
                label: 'Stock-Out Quantity',
                data: <?php echo json_encode($stockOutValues); ?>,
                backgroundColor: 'rgba(255, 193, 7, 0.8)',
                borderColor: '#ffc107',
                borderWidth: 2,
                borderRadius: 6,
                maxBarThickness: 28
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.1)' },
                    title: { display: true, text: 'Quantity Sold', font: { weight: 'bold' } }
                },
                x: {
                    grid: { color: 'rgba(0,0,0,0.1)' },
                    title: { display: true, text: 'Date', font: { weight: 'bold' } }
                }
            }
        }
    });
    <?php } ?>
    </script>

<?php include 'footer.php'; ?>
