<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$host = 'localhost';
$db = 'posproject';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Total sales and orders
$sql_sales = "SELECT COUNT(*) AS total_orders, SUM(total_payment) AS total_sales FROM orders";
$res_sales = $conn->query($sql_sales);
$sales = $res_sales->fetch_assoc();

// Products low in stock (stock <= 5)
$sql_low_stock = "SELECT nama_product, stock FROM products WHERE stock <= 5 ORDER BY stock ASC";
$res_low_stock = $conn->query($sql_low_stock);
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Reports</h1>
    <p><strong>Total Orders:</strong> <?php echo intval($sales['total_orders']); ?></p>
    <p><strong>Total Sales:</strong> $<?php echo number_format($sales['total_sales'], 2); ?></p>

    <h4>Low Stock Products (Stock ≤ 5)</h4>
    <?php if ($res_low_stock && $res_low_stock->num_rows > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $res_low_stock->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['nama_product']); ?></td>
                        <td><?php echo intval($row['stock']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No products are low in stock.</p>
    <?php endif; ?>
</div>
