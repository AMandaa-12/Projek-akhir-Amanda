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

// Handle add category
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $category = $conn->real_escape_string($_POST['category']);

    if ($category === '') {
        $error = "Category name is required.";
    } else {
        $sql = "INSERT INTO categories (category) VALUES ('$category')";
        if ($conn->query($sql)) {
            $success = "Category added successfully.";
        } else {
            $error = "Failed to add category.";
        }
    }
}

// Handle delete category
if (isset($_GET['delete'])) {
    $id_category = intval($_GET['delete']);
    $conn->query("DELETE FROM categories WHERE id_category = $id_category");
    header("Location: categories.php");
    exit;
}

// Fetch categories
$categories = [];
$res = $conn->query("SELECT * FROM categories ORDER BY category ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Categories</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <h4>Add New Category</h4>
    <form method="POST" action="categories.php" class="mb-4">
        <input type="hidden" name="action" value="add" />
        <div class="mb-3">
            <label for="category" class="form-label">Category Name</label>
            <input type="text" class="form-control" id="category" name="category" required />
        </div>
        <button type="submit" class="btn btn-primary">Add Category</button>
    </form>

    <h4>Category List</h4>
    <?php if (count($categories) > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cat['category']); ?></td>
                        <td>
                            <a href="edit_category.php?id_category=<?php echo $cat['id_category']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <a href="categories.php?delete=<?php echo $cat['id_category']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this category?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No categories found.</p>
    <?php endif; ?>
</div>
