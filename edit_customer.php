<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id_cstmr'])) {
    die("Customer ID is required.");
}

$id_cstmr = intval($_GET['id_cstmr']);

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

// Fetch customer data
$sql = "SELECT * FROM customers WHERE id_cstmr = $id_cstmr";
$res = $conn->query($sql);
if (!$res || $res->num_rows === 0) {
    die("Customer not found.");
}
$customer = $res->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_cstmr = $conn->real_escape_string($_POST['nama_cstmr']);
    $alamat = $conn->real_escape_string($_POST['alamat']);
    $no_hp = $conn->real_escape_string($_POST['no_hp']);

    if ($nama_cstmr === '' || $alamat === '' || $no_hp === '') {
        $error = "All fields are required.";
    } else {
        $sql_update = "UPDATE customers SET nama_cstmr = '$nama_cstmr', alamat = '$alamat', no_hp = '$no_hp' WHERE id_cstmr = $id_cstmr";
        if ($conn->query($sql_update)) {
            $success = "Customer updated successfully.";
            // Refresh customer data
            $res = $conn->query($sql);
            $customer = $res->fetch_assoc();
        } else {
            $error = "Failed to update customer.";
        }
    }
}
?>

<?php include 'layout.php'; ?>

<div class="content">
    <h1>Edit Customer</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" action="edit_customer.php?id_cstmr=<?php echo $id_cstmr; ?>">
        <div class="mb-3">
            <label for="nama_cstmr" class="form-label">Name</label>
            <input type="text" class="form-control" id="nama_cstmr" name="nama_cstmr" value="<?php echo htmlspecialchars($customer['nama_cstmr']); ?>" required />
        </div>
        <div class="mb-3">
            <label for="alamat" class="form-label">Address</label>
            <input type="text" class="form-control" id="alamat" name="alamat" value="<?php echo htmlspecialchars($customer['alamat']); ?>" required />
        </div>
        <div class="mb-3">
            <label for="no_hp" class="form-label">Phone Number</label>
            <input type="text" class="form-control" id="no_hp" name="no_hp" value="<?php echo htmlspecialchars($customer['no_hp']); ?>" required />
        </div>
        <button type="submit" class="btn btn-primary">Update Customer</button>
        <a href="customers.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
