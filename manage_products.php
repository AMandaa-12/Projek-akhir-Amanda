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

$error = '';
$success = '';

// Handle add product
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $nama_product = $conn->real_escape_string($_POST['nama_product']);
    $id_category = intval($_POST['id_category']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if ($nama_product === '' || $id_category <= 0 || $price <= 0 || $stock < 0) {
        $error = "Please fill all fields with valid values.";
    } else {
        $sql = "INSERT INTO products (nama_product, id_category, price, stock) VALUES ('$nama_product', $id_category, $price, $stock)";
        if ($conn->query($sql)) {
            $success = "Product added successfully.";
        } else {
            $error = "Failed to add product.";
        }
    }
}

// Handle delete product
if (isset($_GET['delete'])) {
    $id_product = intval($_GET['delete']);
    $conn->query("DELETE FROM products WHERE id_product = $id_product");
    header("Location: manage_products.php");
    exit;
}

// Handle restock product
if (isset($_POST['action']) && $_POST['action'] === 'restock') {
    $id_product = intval($_POST['id_product']);
    $restock_qty = intval($_POST['restock_qty']);

    if ($restock_qty > 0) {
        $sql = "UPDATE products SET stock = stock + $restock_qty WHERE id_product = $id_product";
        if ($conn->query($sql)) {
            $success = "Product restocked successfully.";
        } else {
            $error = "Failed to restock product.";
        }
    } else {
        $error = "Restock quantity must be greater than 0.";
    }
}

// Fetch products with category name
$sql = "SELECT p.*, c.category FROM products p JOIN categories c ON p.id_category = c.id_category ORDER BY p.nama_product ASC";
$res = $conn->query($sql);
$products = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $products[] = $row;
    }
}

// Fetch categories for dropdown
$categories = [];
$res_cat = $conn->query("SELECT * FROM categories ORDER BY category ASC");
if ($res_cat) {
    while ($row = $res_cat->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Manage Products</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <h4>Add New Product</h4>
    <form method="POST" action="manage_products.php" class="mb-4">
        <input type="hidden" name="action" value="add" />
        <div class="mb-3">
            <label for="nama_product" class="form-label">Product Name</label>
            <input type="text" class="form-control" id="nama_product" name="nama_product" required />
        </div>
        <div class="mb-3">
            <label for="id_category" class="form-label">Category</label>
            <select class="form-select" id="id_category" name="id_category" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id_category']; ?>"><?php echo htmlspecialchars($cat['category']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Price ($)</label>
            <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" required />
        </div>
        <div class="mb-3">
            <label for="stock" class="form-label">Stock</label>
            <input type="number" min="0" class="form-control" id="stock" name="stock" required />
        </div>
        <button type="submit" class="btn btn-primary">Add Product</button>
    </form>

    <h4>Product List</h4>
    <?php if (count($products) > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price ($)</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['nama_product']); ?></td>
                        <td><?php echo htmlspecialchars($p['category']); ?></td>
                        <td><?php echo number_format($p['price'], 2); ?></td>
                    <td><?php echo intval($p['stock']) > 0 ? intval($p['stock']) : '<span style="color:red;font-weight:bold;">Sold Out</span>'; ?></td>
                        <td>
                            <a href="edit_product.php?id_product=<?php echo $p['id_product']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <form method="POST" action="manage_products.php" style="display: inline;">
                                <input type="hidden" name="action" value="restock" />
                                <input type="hidden" name="id_product" value="<?php echo $p['id_product']; ?>" />
                                <input type="number" name="restock_qty" min="1" placeholder="Qty" style="width: 60px;" required />
                                <button type="submit" class="btn btn-sm btn-success">Restock</button>
                            </form>
                            <a href="manage_products.php?delete=<?php echo $p['id_product']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No products found.</p>
    <?php endif; ?>
</div>
