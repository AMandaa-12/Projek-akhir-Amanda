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

// Fetch orders with customer and admin info
$sql = "SELECT o.*, c.nama_cstmr, a.email AS admin_email
        FROM orders o
        JOIN customers c ON o.id_cstmr = c.id_cstmr
        JOIN admins a ON o.id_admin = a.id_admin
        ORDER BY o.created_at DESC";

$result = $conn->query($sql);
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Order List</h1>
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Order Date</th>
                    <th>Customer</th>
                    <th>Admin</th>
                    <th>Total Products</th>
                    <th>Total Payment ($)</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['created_at']); ?></td>
                        <td><?php echo htmlspecialchars($order['nama_cstmr']); ?></td>
                        <td><?php echo htmlspecialchars($order['admin_email']); ?></td>
                        <td><?php echo intval($order['total_product']); ?></td>
                        <td><?php echo number_format($order['total_payment'], 2); ?></td>
                        <td><a href="order_details.php?id_order=<?php echo htmlspecialchars($order['id_order']); ?>">View</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No orders found.</p>
    <?php endif; ?>
</div>
