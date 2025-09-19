<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id_order'])) {
    die("Order ID is required.");
}

$id_order = intval($_GET['id_order']);

$host = 'localhost';
$db = 'posproject';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch order info
$sql_order = "SELECT o.*, c.nama_cstmr, a.email AS admin_email
              FROM orders o
              JOIN customers c ON o.id_cstmr = c.id_cstmr
              JOIN admins a ON o.id_admin = a.id_admin
              WHERE o.id_order = $id_order";

$res_order = $conn->query($sql_order);
if (!$res_order || $res_order->num_rows === 0) {
    die("Order not found.");
}
$order = $res_order->fetch_assoc();

// Fetch order products
$sql_products = "SELECT op.*, p.nama_product, c.category
                 FROM order_products op
                 JOIN products p ON op.id_product = p.id_product
                 JOIN categories c ON p.id_category = c.id_category
                 WHERE op.id_order = $id_order";

$res_products = $conn->query($sql_products);

function getProductImage($category, $productId) {
    // Use lowercase category as folder name
    $imgFolder = "img/" . strtolower($category);
    $files = glob("$imgFolder/*.{jpg,jpeg,png,gif}", GLOB_BRACE);
    if ($files && count($files) > 0) {
        // Sort files numerically by filename
        usort($files, function($a, $b) {
            $numA = intval(pathinfo($a, PATHINFO_FILENAME));
            $numB = intval(pathinfo($b, PATHINFO_FILENAME));
            return $numA - $numB;
        });
        // Use product ID to consistently select an image
        $filePath = $files[$productId % count($files)];
        return str_replace('\\', '/', $filePath);
    }
    return "img/no-image.png"; // fallback image
}
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Order Details</h1>
    <p><strong>Order Date:</strong> <?php echo htmlspecialchars($order['created_at']); ?></p>
    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['nama_cstmr']); ?></p>
    <p><strong>Admin:</strong> <?php echo htmlspecialchars($order['admin_email']); ?></p>
    <p><strong>Total Products:</strong> <?php echo intval($order['total_product']); ?></p>
    <p><strong>Total Payment:</strong> $<?php echo number_format($order['total_payment'], 2); ?></p>

    <?php if ($res_products && $res_products->num_rows > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Total Price ($)</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($prod = $res_products->fetch_assoc()): ?>
                    <tr>
                        <td><img src="<?php echo getProductImage($prod['category'], $prod['id_product']); ?>" alt="" style="width:50px;"></td>
                        <td><?php echo htmlspecialchars($prod['nama_product']); ?></td>
                        <td><?php echo intval($prod['quantity']); ?></td>
                        <td><?php echo number_format($prod['total_price'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No products found for this order.</p>
    <?php endif; ?>
</div>
