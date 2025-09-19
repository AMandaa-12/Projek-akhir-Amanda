<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Database connection
$host = 'localhost';
$db = 'posproject';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch summary statistics
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$total_customers = $conn->query("SELECT COUNT(*) as count FROM customers")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'];

// Fetch today's sales
$today = date('Y-m-d');
$today_sales = $conn->query("SELECT SUM(total_payment) as total FROM orders WHERE created_at = '$today'")->fetch_assoc()['total'] ?: 0;

// Fetch recent orders (last 5)
$recent_orders = $conn->query("SELECT o.*, c.nama_cstmr FROM orders o JOIN customers c ON o.id_cstmr = c.id_cstmr ORDER BY o.created_at DESC LIMIT 5");

// Fetch low stock alerts (products with stock <= 5)
$low_stock = $conn->query("SELECT p.nama_product, p.stock FROM products p WHERE p.stock <= 5 ORDER BY p.stock ASC");

$conn->close();
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h2 class="mb-4">Dashboard</h2>

    <!-- Summary Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Today's Sales</h5>
                    <h3>$<?php echo number_format($today_sales, 2); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Total Products</h5>
                    <h3><?php echo $total_products; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Total Orders</h5>
                    <h3><?php echo $total_orders; ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Total Customers</h5>
                    <h3><?php echo $total_customers; ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders and Low Stock -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5>Recent Orders</h5>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = $recent_orders->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $order['id_order']; ?></td>
                                <td><?php echo htmlspecialchars($order['nama_cstmr']); ?></td>
                                <td>$<?php echo number_format($order['total_payment'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5>Low Stock Alerts</h5>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = $low_stock->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['nama_product']); ?></td>
                                <td><?php echo $product['stock']; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h5>Quick Actions</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <a href="create_order.php" class="btn btn-primary w-100">Create Order</a>
                </div>
                <div class="col-md-3 mb-2">
                    <a href="manage_products.php" class="btn btn-success w-100">Manage Products</a>
                </div>
                <div class="col-md-3 mb-2">
                    <a href="customers.php" class="btn btn-info w-100">View Customers</a>
                </div>
                <div class="col-md-3 mb-2">
                    <a href="reports.php" class="btn btn-warning w-100">View Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>
