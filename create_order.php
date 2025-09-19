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

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $cart_data = json_decode($_POST['cart_data'], true);
    $id_cstmr = intval($_POST['id_cstmr']);
    $id_admin = $_SESSION['admin_id'];

    if (empty($cart_data) || $id_cstmr <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }

    // Validate stock availability before processing
    $stock_errors = [];
    foreach ($cart_data as $item) {
        $id_product = intval($item['id']);
        $requested_qty = intval($item['qty']);

        // Check current stock
        $sql_check_stock = "SELECT stock, nama_product FROM products WHERE id_product = ?";
        $stmt_check = $conn->prepare($sql_check_stock);
        $stmt_check->bind_param("i", $id_product);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $product = $result_check->fetch_assoc();
            if ($product['stock'] < $requested_qty) {
                $stock_errors[] = "{$product['nama_product']} - Requested: {$requested_qty}, Available: {$product['stock']}";
            }
        } else {
            $stock_errors[] = "Product ID {$id_product} not found";
        }
    }

    if (!empty($stock_errors)) {
        echo json_encode(['success' => false, 'message' => 'Insufficient stock: ' . implode('; ', $stock_errors)]);
        exit;
    }

    // Calculate totals
    $total_product = 0;
    $total_payment = 0;
    foreach ($cart_data as $item) {
        $total_product += $item['qty'];
        $total_payment += $item['price'] * $item['qty'];
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert order
        $sql_order = "INSERT INTO orders (id_cstmr, id_admin, total_product, total_payment, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt_order = $conn->prepare($sql_order);
        $stmt_order->bind_param("iiid", $id_cstmr, $id_admin, $total_product, $total_payment);
        $stmt_order->execute();
        $id_order = $conn->insert_id;

        // Insert order products and update stock
        $sql_product = "INSERT INTO order_products (id_order, id_product, quantity, total_price) VALUES (?, ?, ?, ?)";
        $stmt_product = $conn->prepare($sql_product);

        $sql_update_stock = "UPDATE products SET stock = stock - ? WHERE id_product = ? AND stock >= ?";
        $stmt_stock = $conn->prepare($sql_update_stock);

        foreach ($cart_data as $item) {
            $id_product = $item['id'];
            $quantity = $item['qty'];
            $total_price = $item['price'] * $quantity;

            // Insert order product
            $stmt_product->bind_param("iiid", $id_order, $id_product, $quantity, $total_price);
            $stmt_product->execute();

            // Update stock with additional check
            $stmt_stock->bind_param("iii", $quantity, $id_product, $quantity);
            $affected_rows = $stmt_stock->execute();

            if ($stmt_stock->affected_rows == 0) {
                throw new Exception("Failed to update stock for product ID {$id_product}");
            }
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Order created successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to create order: ' . $e->getMessage()]);
    }

    exit;
}

// Ambil kategori
$categories_result = $conn->query("SELECT * FROM categories ORDER BY
    FIELD(LOWER(category), 'books','food','groceries','toys')");

// Ambil produk + kategori (urut sama dengan products.php)
$sql = "SELECT p.id_product, p.nama_product, p.price, p.stock, c.category
        FROM products p
        JOIN categories c ON p.id_category = c.id_category
        ORDER BY c.category ASC, p.id_product ASC";
$result = $conn->query($sql);

// Ambil customers untuk dropdown
$customers_result = $conn->query("SELECT * FROM customers ORDER BY nama_cstmr ASC");

// fungsi ambil gambar produk
function getProductImage($category, $index) {
    $folderName = strtolower($category);
    // Handle special case: "books" folder is named "book"
    if ($folderName === 'books') {
        $folderName = 'book';
    }
    $imgFolder = "img/" . $folderName;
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
  <h2 class="mb-4">Create Order</h2>

  <div class="row">
    <!-- Produk -->
    <div class="col-md-8">
      <div class="row row-cols-1 row-cols-md-3 g-4">
        <?php 
        $categoryIndex = [];
        while ($product = $result->fetch_assoc()): 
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
                 alt="Product Image"
                 style="object-fit:contain; max-height:180px; background:#f8f9fa;">
            <div class="card-body">
              <h5 class="card-title mb-2"><?= htmlspecialchars($product['nama_product']); ?></h5>
              <p class="card-text fw-bold text-primary mb-2">
                $<?= number_format($product['price'],2); ?>
              </p>
              <p class="card-text mb-2">
                <?php
                $stock = intval(trim($product['stock']));
                echo ($stock > 0)
                    ? 'Stock: ' . $stock
                    : '<span class="text-danger fw-bold">Sold Out</span>';
                ?>
              </p>
              <?php if (intval(trim($product['stock'])) > 0): ?>
                <button class="btn btn-sm btn-success add-to-cart" 
                        data-id="<?= $product['id_product']; ?>"
                        data-name="<?= htmlspecialchars($product['nama_product']); ?>"
                        data-price="<?= $product['price']; ?>">
                  Add
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>

    <!-- Cart -->
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0">Cart</h5>
        </div>
        <div class="card-body">
          <!-- Customer Selection -->
          <div class="mb-3">
            <label for="customer-select" class="form-label">Customer</label>
            <select class="form-select form-select-sm" id="customer-select">
              <option value="">-- Select Customer --</option>
              <?php while ($customer = $customers_result->fetch_assoc()): ?>
                <option value="<?php echo $customer['id_cstmr']; ?>"><?php echo htmlspecialchars($customer['nama_cstmr']); ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div id="cart-items">
            <p class="text-muted">Cart is empty.</p>
          </div>
        </div>
        <div class="card-footer">
          <h6 class="fw-bold">Total: $<span id="cart-total">0.00</span></h6>
          <button class="btn btn-success w-100 mt-2" id="checkout-btn">Checkout</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// cart object
let cart = {};

function updateCart() {
  const cartContainer = document.getElementById('cart-items');
  const totalSpan = document.getElementById('cart-total');
  cartContainer.innerHTML = '';

  let total = 0;
  const keys = Object.keys(cart);
  if (keys.length === 0) {
    cartContainer.innerHTML = '<p class="text-muted">Cart is empty.</p>';
  } else {
    keys.forEach(id => {
      const item = cart[id];
      const subtotal = item.price * item.qty;
      total += subtotal;

      const row = document.createElement('div');
      row.classList.add('d-flex','justify-content-between','align-items-center','mb-2');
      row.innerHTML = `
        <div>
          <strong>${item.name}</strong><br>
          <small>$${item.price.toFixed(2)}</small>
        </div>
        <div class="d-flex align-items-center">
          <button class="btn btn-sm btn-outline-secondary me-1" onclick="changeQty('${id}',-1)">-</button>
          <span>${item.qty}</span>
          <button class="btn btn-sm btn-outline-secondary ms-1" onclick="changeQty('${id}',1)">+</button>
        </div>
      `;
      cartContainer.appendChild(row);
    });
  }

  totalSpan.textContent = total.toFixed(2);
}

function changeQty(id, delta) {
  if (cart[id]) {
    cart[id].qty += delta;
    if (cart[id].qty <= 0) delete cart[id];
    updateCart();
  }
}

document.querySelectorAll('.add-to-cart').forEach(btn => {
  btn.addEventListener('click', function() {
    const id = this.dataset.id;
    const name = this.dataset.name;
    const price = parseFloat(this.dataset.price);

    if (!cart[id]) {
      cart[id] = { name, price, qty: 1 };
    } else {
      cart[id].qty++;
    }
    updateCart();
  });
});

document.getElementById('checkout-btn').addEventListener('click', () => {
  if (Object.keys(cart).length === 0) {
    alert('Cart is empty.');
    return;
  }
  const customerSelect = document.getElementById('customer-select');
  const id_cstmr = customerSelect.value;
  if (!id_cstmr) {
    alert('Please select a customer.');
    return;
  }

  // Prepare cart data for sending
  const cartData = Object.keys(cart).map(id => ({
    id: parseInt(id),
    qty: cart[id].qty,
    price: cart[id].price
  }));

  // Send checkout request to server
  fetch('create_order.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: new URLSearchParams({
      checkout: '1',
      id_cstmr: id_cstmr,
      cart_data: JSON.stringify(cartData)
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert('Checkout successful!');
      // Refresh the page to show updated stock levels
      location.reload();
    } else {
      alert('Checkout failed: ' + data.message);
    }
  })
  .catch(error => {
    alert('Error during checkout: ' + error.message);
  });
});
</script>

<?php $conn->close(); ?>
