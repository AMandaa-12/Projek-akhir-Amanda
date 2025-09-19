<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>POS System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <style>
    body {
      margin:0;
      font-family: Arial, sans-serif;
      background:#f9f9f9;
    }
    /* Sidebar */
    .sidebar {
      position: fixed;
      top: 0;
      left: 0;
      width: 220px;
      height: 100vh;
      background: #1a1f3d;
      padding-top: 20px;
      color: white;
      z-index: 1000;
      display: flex;
      flex-direction: column;
    }
    .sidebar h4 {font-weight:700;}
    .sidebar a {
      color: white;
      padding: 12px 20px;
      display: block;
      font-weight: 600;
      text-decoration: none;
    }
    .sidebar a:hover,
    .sidebar a.active {
      background: #2a2f5d;
      color: #f0ad4e;
    }
    /* Navbar */
    .navbar-custom {
      position: fixed;
      top: 0;
      left: 220px;
      width: calc(100% - 220px);
      height: 60px;
      background: #2a2f5d;
      color: white;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 20px;
      z-index: 999;
      box-sizing: border-box;
    }
    .navbar-custom .brand {
      font-weight:700;
      font-size:1.25rem;
      color:white;
      text-decoration:none;
    }
    /* Konten */
    .content {
      margin-left: 220px;          /* geser ke kanan agar tidak tertutup sidebar */
      padding: 80px 20px 20px;     /* beri ruang untuk navbar fixed */
      min-height: calc(100vh - 60px);
      background: #fff;
    }
    .product-card {
      background: white;
      border-radius: 10px;
      padding: 15px;
      transition: transform .2s, box-shadow .2s;
      height: 100%;
    }
    .product-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .product-card img {
      max-width: 100%;
      border-radius: 6px;
      object-fit: cover;
      height: 150px;
      background: #eee;
    }
    .product-title {font-weight:600; font-size:1rem; margin-top:10px;}
    .price {font-weight:bold; color:#2a2f5d;}
    .stock {color:#555;}
  </style>
</head>
<body>

  <div class="sidebar">
    <div class="flex-grow-1">
      <h4 class="text-center mb-4">Point Of Sale</h4>
      <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
      <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">🏠 Dashboard</a>
      <a href="products.php" class="<?php echo ($current_page == 'products.php') ? 'active' : ''; ?>">🛒 Products</a>
      <a href="create_order.php" class="<?php echo ($current_page == 'create_order.php') ? 'active' : ''; ?>">📝 Create Order</a>
      <a href="order_list.php" class="<?php echo ($current_page == 'order_list.php') ? 'active' : ''; ?>">📋 Order List</a>
      <a href="customers.php" class="<?php echo ($current_page == 'customers.php') ? 'active' : ''; ?>">👥 Customers</a>
      <a href="categories.php" class="<?php echo ($current_page == 'categories.php') ? 'active' : ''; ?>">📂 Categories</a>
      <a href="manage_products.php" class="<?php echo ($current_page == 'manage_products.php') ? 'active' : ''; ?>">⚙️ Manage Products</a>
      <a href="reports.php" class="<?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">📊 Reports</a>
    </div>
    <a href="logout.php" class="text-danger mb-3">🚪 Logout</a>
  </div>

  <div class="navbar-custom">
    <a href="dashboard.php" class="brand">Barg'N-Mart</a>
    <form class="d-flex" role="search" method="GET" action="products.php">
      <input class="form-control form-control-sm me-2" type="search" placeholder="Search Here" name="search"/>
      <button class="btn btn-sm btn-primary text-white" type="submit">Search</button>
    </form>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
