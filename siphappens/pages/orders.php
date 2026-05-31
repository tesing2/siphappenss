<?php
// ============================================================
//  pages/orders.php — Manage Orders (View, Add, Delete)
//
//  HOW THE DATABASE IS USED HERE:
//
//  VIEW   → SELECT orders JOIN menu_items to show all orders
//  ADD    → INSERT INTO orders (...) a new manual order
//  DELETE → DELETE FROM orders WHERE id = ?
//
//  This page is your admin panel for orders.
//  Visit it at: http://localhost/siphappens/pages/orders.php
// ============================================================

session_start();
require_once '../includes/config.php';

$pdo = getDB();

// ── DELETE an order ─────────────────────────────────────────
// When the delete button is clicked, the URL gets ?delete=ID
// PHP reads that and runs DELETE FROM orders WHERE id = ?
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete']; // cast to int for safety

    // Prepared statement prevents SQL injection
    // ? is replaced safely by PDO with the actual $id value
    $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);

    // Redirect back to avoid re-delete on page refresh
    header('Location: orders.php?msg=deleted');
    exit;
}

// ── ADD a new order manually ────────────────────────────────
// Triggered when the add form is submitted (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $customer_name  = trim($_POST['customer_name']  ?? '');
    $menu_item_id   = (int) ($_POST['menu_item_id'] ?? 0);
    $quantity       = (int) ($_POST['quantity']     ?? 1);
    $payment_method = trim($_POST['payment_method'] ?? '');
    $status         = $_POST['status'] ?? 'Pending';

    // Fetch the price from menu_items — never trust user input for price
    $stmt = $pdo->prepare('SELECT price FROM menu_items WHERE id = ?');
    $stmt->execute([$menu_item_id]);
    $item = $stmt->fetch();

    $total = $item ? $item['price'] * $quantity : 0;

    // INSERT the new order into the orders table
    $pdo->prepare('
        INSERT INTO orders (customer_name, menu_item_id, quantity, payment_method, total_price, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ')->execute([$customer_name, $menu_item_id, $quantity, $payment_method, $total, $status]);

    header('Location: orders.php?msg=added');
    exit;
}

// ── VIEW all orders ─────────────────────────────────────────
// JOIN: we combine orders with menu_items so we can show
// the coffee name instead of just the menu_item_id number.
// LEFT JOIN means: show the order even if the menu item was deleted.
$orders = $pdo->query('
    SELECT
        o.id,
        o.customer_name,
        o.quantity,
        o.payment_method,
        o.total_price,
        o.status,
        o.created_at,
        m.name AS item_name,    -- from menu_items table
        m.price AS item_price   -- from menu_items table
    FROM orders o
    LEFT JOIN menu_items m ON o.menu_item_id = m.id
    ORDER BY o.created_at DESC
')->fetchAll();

// Fetch menu items for the Add Order dropdown
$menuItems = $pdo->query('SELECT id, name, price FROM menu_items ORDER BY name')->fetchAll();

// Stats
$total_orders   = count($orders);
$total_revenue  = array_sum(array_column($orders, 'total_price'));
$pending_count  = count(array_filter($orders, fn($o) => $o['status'] === 'Pending'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orders — Sip Happens</title>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

  <style>
    /* Coffee-themed admin panel styling */
    body        { background: #f5f0eb; font-family: 'Poppins', sans-serif; }
    .topbar     { background: #6f4e37; color: white; padding: 14px 24px; display:flex; justify-content:space-between; align-items:center; }
    .topbar h4  { margin: 0; letter-spacing: 1px; font-weight: 700; }
    .stat-card  { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-left: 4px solid #6f4e37; }
    .stat-card .number { font-size: 2rem; font-weight: 700; color: #6f4e37; }
    .stat-card .label  { font-size: 0.8rem; color: #888; text-transform: uppercase; letter-spacing: 1px; }
    .card-section { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    .section-heading { color: #6f4e37; font-weight: 700; border-bottom: 2px solid #f0e6dc; padding-bottom: 10px; margin-bottom: 20px; }
    .table thead { background: #6f4e37; color: white; }
    .table thead th { border: none; font-weight: 500; font-size: 0.85rem; letter-spacing: 1px; }
    .table tbody tr:hover { background: #faf5f0; }
    .badge-pending   { background: #fff3cd; color: #856404; border-radius: 20px; padding: 4px 12px; font-size: 0.78rem; font-weight: 600; }
    .badge-confirmed { background: #d1e7dd; color: #0f5132; border-radius: 20px; padding: 4px 12px; font-size: 0.78rem; font-weight: 600; }
    .badge-cancelled { background: #f8d7da; color: #842029; border-radius: 20px; padding: 4px 12px; font-size: 0.78rem; font-weight: 600; }
    .btn-coffee  { background: #6f4e37; color: white; border: none; border-radius: 8px; padding: 10px 20px; font-weight: 600; transition: 0.2s; }
    .btn-coffee:hover { background: #5a3e2b; color: white; }
    .form-control:focus, .form-select:focus { border-color: #6f4e37; box-shadow: 0 0 0 3px rgba(111,78,55,0.15); }
    .alert-success { background: #d1e7dd; border-color: #badbcc; color: #0f5132; border-radius: 10px; }
  </style>
</head>
<body>

<!-- TOP BAR -->
<div class="topbar">
  <h4><i class="fas fa-coffee me-2"></i>Sip Happens — Orders Panel</h4>
  <a href="../index.php" class="btn btn-sm btn-outline-light rounded-pill">
    <i class="fas fa-arrow-left me-1"></i> Back to Website
  </a>
</div>

<div class="container-fluid py-4 px-4">

  <!-- Flash message (Bootstrap Alert) -->
  <?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
    <i class="fas fa-check-circle me-2"></i>
    <?= $_GET['msg'] === 'added' ? 'Order added successfully!' : 'Order deleted.' ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <!-- ── STATS ROW (Bootstrap grid) ───────────────────────── -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="stat-card">
        <div class="number"><?= $total_orders ?></div>
        <div class="label">Total Orders</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="stat-card">
        <div class="number">₱<?= number_format($total_revenue, 0) ?></div>
        <div class="label">Total Revenue</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="stat-card">
        <div class="number"><?= $pending_count ?></div>
        <div class="label">Pending Orders</div>
      </div>
    </div>
  </div>

  <div class="row g-4">

    <!-- ── ADD ORDER FORM ───────────────────────────────────── -->
    <!--
      This form submits POST to orders.php with action=add
      PHP then runs INSERT INTO orders (...)
    -->
    <div class="col-lg-4">
      <div class="card-section">
        <h5 class="section-heading"><i class="fas fa-plus me-2"></i>Add New Order</h5>

        <form method="POST" action="orders.php">
          <!-- Hidden field tells PHP which action to run -->
          <input type="hidden" name="action" value="add">

          <div class="mb-3">
            <label class="form-label small fw-bold">Customer Name</label>
            <input type="text" name="customer_name" class="form-control" placeholder="e.g. Juan dela Cruz" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Coffee Item</label>
            <!-- PHP loops through menu_items to fill this dropdown -->
            <select name="menu_item_id" class="form-select" required>
              <option value="">Select item...</option>
              <?php foreach ($menuItems as $m): ?>
              <option value="<?= $m['id'] ?>">
                <?= htmlspecialchars($m['name']) ?> — ₱<?= number_format($m['price'], 0) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Quantity</label>
            <input type="number" name="quantity" class="form-control" value="1" min="1" max="20" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Payment Method</label>
            <select name="payment_method" class="form-select" required>
              <option value="">Select...</option>
              <option>GCash</option>
              <option>Maya</option>
              <option>BPI</option>
              <option>Cash</option>
            </select>
          </div>

          <div class="mb-4">
            <label class="form-label small fw-bold">Status</label>
            <select name="status" class="form-select">
              <option value="Pending">Pending</option>
              <option value="Confirmed">Confirmed</option>
              <option value="Cancelled">Cancelled</option>
            </select>
          </div>

          <button type="submit" class="btn-coffee w-100">
            <i class="fas fa-plus me-2"></i>Add Order
          </button>
        </form>
      </div>
    </div>

    <!-- ── VIEW & DELETE ORDERS TABLE ───────────────────────── -->
    <!--
      This table shows all rows fetched from the orders table.
      Each row has a Delete button that links to ?delete=ID
      PHP then runs DELETE FROM orders WHERE id = ?
    -->
    <div class="col-lg-8">
      <div class="card-section">
        <h5 class="section-heading"><i class="fas fa-list me-2"></i>All Orders</h5>

        <?php if (empty($orders)): ?>
          <p class="text-muted text-center py-4">No orders yet. Add one on the left!</p>
        <?php else: ?>
        <!-- Bootstrap responsive table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>Customer</th>
                <th>Item</th>
                <th>Qty</th>
                <th>Payment</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $order): ?>
              <tr>
                <td class="fw-bold" style="color:#6f4e37;">#<?= $order['id'] ?></td>
                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                <td><?= htmlspecialchars($order['item_name'] ?? '—') ?></td>
                <td><?= $order['quantity'] ?></td>
                <td><?= htmlspecialchars($order['payment_method']) ?></td>
                <td class="fw-bold" style="color:#6f4e37;">₱<?= number_format($order['total_price'], 0) ?></td>
                <td>
                  <!-- Status badge color changes based on status value -->
                  <?php if ($order['status'] === 'Confirmed'): ?>
                    <span class="badge-confirmed">Confirmed</span>
                  <?php elseif ($order['status'] === 'Cancelled'): ?>
                    <span class="badge-cancelled">Cancelled</span>
                  <?php else: ?>
                    <span class="badge-pending">Pending</span>
                  <?php endif; ?>
                </td>
                <td class="small text-muted"><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                <td>
                  <!--
                    DELETE LINK:
                    Clicking this adds ?delete=ID to the URL.
                    PHP reads $_GET['delete'] and runs:
                    DELETE FROM orders WHERE id = ?
                  -->
                  <a href="orders.php?delete=<?= $order['id'] ?>"
                     class="btn btn-sm btn-outline-danger rounded-pill"
                     onclick="return confirm('Delete this order?')">
                    <i class="fas fa-trash"></i>
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

  </div><!-- end row -->
</div><!-- end container -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Auto-dismiss the flash alert after 3 seconds
  setTimeout(() => {
    const alert = document.querySelector('.alert');
    if (alert) bootstrap.Alert.getOrCreateInstance(alert).close();
  }, 3000);
</script>
</body>
</html>
