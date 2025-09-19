<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id_product'])) {
    die("Product ID is required.");
}

$id_product = intval($_GET['id_product']);

$host = 'localhost';
$db = 'posproject';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';
$success = '';

// Fetch product data
$sql = "SELECT * FROM products WHERE id_product = $id_product";
$res = $conn->query($sql);
if (!$res || $res->num_rows === 0) {
    die("Product not found.");
}
$product = $res->fetch_assoc();

// Fetch categories for dropdown
$categories = [];
$res_cat = $conn->query("SELECT * FROM categories ORDER BY category ASC");
if ($res_cat) {
    while ($row = $res_cat->fetch_assoc()) {
        $categories[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_product = $conn->real_escape_string($_POST['nama_product']);
    $id_category = intval($_POST['id_category']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if ($nama_product === '' || $id_category <= 0 || $price <= 0 || $stock < 0) {
        $error = "Please fill all fields with valid values.";
    } elseif ($stock < 0) {
        $error = "Stock cannot be negative.";
    } else {
        $sql_update = "UPDATE products SET nama_product = '$nama_product', id_category = $id_category, price = $price, stock = $stock WHERE id_product = $id_product";
        if ($conn->query($sql_update)) {
            $success = "Product updated successfully.";
            // Refresh product data
            $res = $conn->query($sql);
            $product = $res->fetch_assoc();
        } else {
            $error = "Failed to update product.";
        }
    }
}
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Edit Product</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" action="edit_product.php?id_product=<?php echo $id_product; ?>">
        <div class="mb-3">
            <label for="nama_product" class="form-label">Product Name</label>
            <input type="text" class="form-control" id="nama_product" name="nama_product" value="<?php echo htmlspecialchars($product['nama_product']); ?>" required />
        </div>
        <div class="mb-3">
            <label for="id_category" class="form-label">Category</label>
            <select class="form-select" id="id_category" name="id_category" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id_category']; ?>" <?php if ($cat['id_category'] == $product['id_category']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($cat['category']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Price ($)</label>
            <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" value="<?php echo htmlspecialchars($product['price']); ?>" required />
        </div>
        <div class="mb-3">
            <label for="stock" class="form-label">Stock</label>
            <input type="number" min="0" class="form-control" id="stock" name="stock" value="<?php echo htmlspecialchars($product['stock']); ?>" required />
        </div>
        <button type="submit" class="btn btn-primary">Update Product</button>
        <a href="manage_products.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
