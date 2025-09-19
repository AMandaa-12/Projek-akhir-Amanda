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

// Handle search and category filter
$search = '';
$category_filter = '';
if (isset($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
}
if (isset($_GET['category']) && $_GET['category'] !== '') {
    $category_filter = $conn->real_escape_string($_GET['category']);
}

// Fetch categories for filter dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY 
    FIELD(LOWER(category), 'books','food','groceries','toys')");

// Fetch products with category
$sql = "SELECT p.id_product, p.nama_product, p.price, p.stock, c.category
        FROM products p
        JOIN categories c ON p.id_category = c.id_category";

$conditions = [];
if ($search !== '') {
    $conditions[] = "(p.nama_product LIKE '%$search%' OR c.category LIKE '%$search%')";
}
if ($category_filter !== '') {
    $conditions[] = "c.category = '$category_filter'";
}
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY c.category ASC, p.id_product ASC";
$result = $conn->query($sql);

function getProductImage($category, $index) {
    $imgFolder = "img/" . strtolower($category);
    $files = glob($imgFolder . "/*.{jpg,jpeg,png,gif}", GLOB_BRACE);
    if ($files && count($files) > 0) {
        natsort($files);
        $files = array_values($files);
        return str_replace('\\','/',$files[$index % count($files)]);
    }
    return "img/no-image.png";
}
?>

<?php include 'layout.php'; ?>

<div class="content">
  <h2 class="mb-4">Products</h2>

  <!-- Filter Form -->
  <div class="row mb-4">
    <div class="col-md-6">
      <form method="GET" action="products.php" class="d-flex">
        <select name="category" class="form-select me-2">
          <option value="">All Categories</option>
          <?php while ($cat = $categories_result->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($cat['category']); ?>" 
              <?= ($category_filter === $cat['category']) ? 'selected' : ''; ?>>
              <?= htmlspecialchars($cat['category']); ?>
            </option>
          <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
      </form>
    </div>
  </div>

  <?php if ($result && $result->num_rows > 0): ?>
    <div class="row row-cols-1 row-cols-md-3 g-4">
      <?php $categoryIndex = []; while ($product = $result->fetch_assoc()): ?>
        <?php
          $category = $product['category'];
          if (!isset($categoryIndex[$category])) {
            $categoryIndex[$category] = 0;
          }
          $index = $categoryIndex[$category];
          $categoryIndex[$category]++;
        ?>
        <div class="col">
          <div class="card h-100 shadow-sm text-center">
            <img src="<?= getProductImage($category, $index); ?>" 
                 class="card-img-top img-fluid" 
                 alt="Product Image" style="object-fit:contain; max-height:180px; background:#f8f9fa;">
            <div class="card-body">
              <h5 class="card-title mb-2"><?= htmlspecialchars($product['nama_product']); ?></h5>
              <p class="card-text fw-bold text-primary mb-2">
                $<?= number_format($product['price'],2); ?>
              </p>
              <p class="card-text">
                <?= (intval($product['stock'])>0) 
                    ? 'Stock: '.intval($product['stock']) 
                    : '<span class="text-danger fw-bold">Sold Out</span>'; ?>
              </p>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <p>No products found.</p>
  <?php endif; ?>
</div>

<?php $conn->close(); ?>
