<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id_category'])) {
    die("Category ID is required.");
}

$id_category = intval($_GET['id_category']);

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

// Fetch category data
$sql = "SELECT * FROM categories WHERE id_category = $id_category";
$res = $conn->query($sql);
if (!$res || $res->num_rows === 0) {
    die("Category not found.");
}
$category = $res->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = $conn->real_escape_string($_POST['category']);

    if ($category_name === '') {
        $error = "Category name is required.";
    } else {
        $sql_update = "UPDATE categories SET category = '$category_name' WHERE id_category = $id_category";
        if ($conn->query($sql_update)) {
            $success = "Category updated successfully.";
            // Refresh category data
            $res = $conn->query($sql);
            $category = $res->fetch_assoc();
        } else {
            $error = "Failed to update category.";
        }
    }
}
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Edit Category</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" action="edit_category.php?id_category=<?php echo $id_category; ?>">
        <div class="mb-3">
            <label for="category" class="form-label">Category Name</label>
            <input type="text" class="form-control" id="category" name="category" value="<?php echo htmlspecialchars($category['category']); ?>" required />
        </div>
        <button type="submit" class="btn btn-primary">Update Category</button>
        <a href="categories.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
