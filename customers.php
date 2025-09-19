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

// Handle add customer
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $nama_cstmr = $conn->real_escape_string($_POST['nama_cstmr']);
    $alamat = $conn->real_escape_string($_POST['alamat']);
    $no_hp = $conn->real_escape_string($_POST['no_hp']);

    if ($nama_cstmr === '' || $alamat === '' || $no_hp === '') {
        $error = "All fields are required.";
    } else {
        $sql = "INSERT INTO customers (nama_cstmr, alamat, no_hp) VALUES ('$nama_cstmr', '$alamat', '$no_hp')";
        if ($conn->query($sql)) {
            $success = "Customer added successfully.";
        } else {
            $error = "Failed to add customer.";
        }
    }
}

// Handle delete customer
if (isset($_GET['delete'])) {
    $id_cstmr = intval($_GET['delete']);
    $conn->query("DELETE FROM customers WHERE id_cstmr = $id_cstmr");
    header("Location: customers.php");
    exit;
}

// Fetch customers
$customers = [];
$res = $conn->query("SELECT * FROM customers ORDER BY nama_cstmr ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $customers[] = $row;
    }
}
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Customers</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <h4>Add New Customer</h4>
    <form method="POST" action="customers.php" class="mb-4">
        <input type="hidden" name="action" value="add" />
        <div class="mb-3">
            <label for="nama_cstmr" class="form-label">Name</label>
            <input type="text" class="form-control" id="nama_cstmr" name="nama_cstmr" required />
        </div>
        <div class="mb-3">
            <label for="alamat" class="form-label">Address</label>
            <input type="text" class="form-control" id="alamat" name="alamat" required />
        </div>
        <div class="mb-3">
            <label for="no_hp" class="form-label">Phone Number</label>
            <input type="text" class="form-control" id="no_hp" name="no_hp" required />
        </div>
        <button type="submit" class="btn btn-primary">Add Customer</button>
    </form>

    <h4>Customer List</h4>
    <?php if (count($customers) > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Phone Number</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['nama_cstmr']); ?></td>
                        <td><?php echo htmlspecialchars($c['alamat']); ?></td>
                        <td><?php echo htmlspecialchars($c['no_hp']); ?></td>
                        <td>
                            <a href="edit_customer.php?id_cstmr=<?php echo $c['id_cstmr']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <a href="customers.php?delete=<?php echo $c['id_cstmr']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this customer?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No customers found.</p>
    <?php endif; ?>
</div>
