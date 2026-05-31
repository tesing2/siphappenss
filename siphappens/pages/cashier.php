<?php
// ============================================================
//  pages/cashier.php — Cashier Panel
//
//  This page is for staff/cashier use only.
//  Actions:
//    - VIEW   → SELECT all orders with JOIN to menu_items
//    - CONFIRM  → UPDATE orders SET status='Confirmed'
//    - CANCEL   → UPDATE orders SET status='Cancelled'
//    - DELETE   → DELETE FROM orders WHERE id = ?
// ============================================================

session_start();
require_once '../includes/config.php';

$pdo = getDB();

// ── CONFIRM an order ────────────────────────────────────────
if (isset($_GET['confirm'])) {
    $id = (int) $_GET['confirm'];
    $pdo->prepare("UPDATE orders SET status='Confirmed' WHERE id = ?")->execute([$id]);
    header('Location: cashier.php?msg=confirmed');
    exit;
}

// ── CANCEL an order ─────────────────────────────────────────
if (isset($_GET['cancel'])) {
    $id = (int) $_GET['cancel'];
    $pdo->prepare("UPDATE orders SET status='Cancelled' WHERE id = ?")->execute([$id]);
    header('Location: cashier.php?msg=cancelled');
    exit;
}

// ── DELETE an order ─────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
    header('Location: cashier.php?msg=deleted');
    exit;
}

// ── VIEW all orders ─────────────────────────────────────────
$orders = $pdo->query('
    SELECT
        o.id,
        o.customer_name,
        o.quantity,
        o.payment_method,
        o.total_price,
        o.status,
        o.created_at,
        m.name AS item_name,
        m.price AS item_price
    FROM orders o
    LEFT JOIN menu_items m ON o.menu_item_id = m.id
    ORDER BY o.created_at DESC
')->fetchAll();

// Stats
$total_orders    = count($orders);
$total_revenue   = array_sum(array_column($orders, 'total_price'));
$pending_count   = count(array_filter($orders, fn($o) => $o['status'] === 'Pending'));
$confirmed_count = count(array_filter($orders, fn($o) => $o['status'] === 'Confirmed'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cashier Panel — Sip Happens</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

  <style>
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
    .btn-confirm { background: #198754; color: white; border: none; border-radius: 6px; padding: 5px 12px; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
    .btn-confirm:hover { background: #157347; color: white; }
    .btn-cancel  { background: #ffc107; color: #333; border: none; border-radius: 6px; padding: 5px 12px; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
    .btn-cancel:hover  { background: #e0a800; }
    .btn-delete  { background: #dc3545; color: white; border: none; border-radius: 6px; padding: 5px 12px; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
    .btn-delete:hover  { background: #b02a37; color: white; }
    .filter-tab { cursor: pointer; padding: 6px 18px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; border: 2px solid #6f4e37; color: #6f4e37; background: transparent; transition: 0.2s; }
    .filter-tab.active, .filter-tab:hover { background: #6f4e37; color: white; }
  </style>
</head>
<body>

<!-- TOP BAR -->
<div class="topbar">
  <h4><i class="fas fa-cash-register me-2"></i>Sip Happens — Cashier Panel</h4>
  <a href="../index.php" class="btn btn-sm btn-outline-light rounded-pill">
    <i class="fas fa-arrow-left me-1"></i> Back to Website
  </a>
</div>

<div class="container-fluid py-4 px-4">

  <!-- Flash messages -->
  <?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
    <i class="fas fa-check-circle me-2"></i>
    <?php
      $msgs = [
        'confirmed' => 'Order marked as Confirmed!',
        'cancelled' => 'Order marked as Cancelled.',
        'deleted'   => 'Order deleted.',
      ];
      echo $msgs[$_GET['msg']] ?? 'Done.';
    ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>

  <!-- STATS -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="stat-card">
        <div class="number"><?= $total_orders ?></div>
        <div class="label">Total Orders</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card">
        <div class="number">₱<?= number_format($total_revenue, 0) ?></div>
        <div class="label">Total Revenue</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card">
        <div class="number" style="color:#856404;"><?= $pending_count ?></div>
        <div class="label">Pending Orders</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card">
        <div class="number" style="color:#0f5132;"><?= $confirmed_count ?></div>
        <div class="label">Confirmed Orders</div>
      </div>
    </div>
  </div>

  <!-- ORDERS TABLE -->
  <div class="card-section">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <h5 class="section-heading mb-0" style="border:none;padding:0;">
        <i class="fas fa-list me-2"></i>All Orders
      </h5>
      <!-- Filter tabs -->
      <div class="d-flex gap-2 flex-wrap">
        <button class="filter-tab active" onclick="filterOrders('all', this)">All</button>
        <button class="filter-tab" onclick="filterOrders('Pending', this)">Pending</button>
        <button class="filter-tab" onclick="filterOrders('Confirmed', this)">Confirmed</button>
        <button class="filter-tab" onclick="filterOrders('Cancelled', this)">Cancelled</button>
      </div>
    </div>

    <?php if (empty($orders)): ?>
      <p class="text-muted text-center py-4">No orders yet.</p>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="ordersTable">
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
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
          <tr data-status="<?= $order['status'] ?>">
            <td class="fw-bold" style="color:#6f4e37;">#<?= $order['id'] ?></td>
            <td><?= htmlspecialchars($order['customer_name']) ?></td>
            <td><?= htmlspecialchars($order['item_name'] ?? '—') ?></td>
            <td><?= $order['quantity'] ?></td>
            <td><?= htmlspecialchars($order['payment_method']) ?></td>
            <td class="fw-bold" style="color:#6f4e37;">₱<?= number_format($order['total_price'], 0) ?></td>
            <td>
              <?php if ($order['status'] === 'Confirmed'): ?>
                <span class="badge-confirmed">Confirmed</span>
              <?php elseif ($order['status'] === 'Cancelled'): ?>
                <span class="badge-cancelled">Cancelled</span>
              <?php else: ?>
                <span class="badge-pending">Pending</span>
              <?php endif; ?>
            </td>
            <td class="small text-muted"><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></td>
            <td>
              <div class="d-flex gap-1 flex-wrap">
                <?php if ($order['status'] !== 'Confirmed'): ?>
                <a href="cashier.php?confirm=<?= $order['id'] ?>"
                   class="btn-confirm"
                   onclick="return confirm('Confirm this order?')">
                  <i class="fas fa-check me-1"></i>Confirm
                </a>
                <?php endif; ?>

                <?php if ($order['status'] !== 'Cancelled'): ?>
                <a href="cashier.php?cancel=<?= $order['id'] ?>"
                   class="btn-cancel"
                   onclick="return confirm('Cancel this order?')">
                  <i class="fas fa-times me-1"></i>Cancel
                </a>
                <?php endif; ?>

                <a href="cashier.php?delete=<?= $order['id'] ?>"
                   class="btn-delete"
                   onclick="return confirm('Permanently delete this order?')">
                  <i class="fas fa-trash"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Auto-dismiss flash alert
  setTimeout(() => {
    const alert = document.querySelector('.alert');
    if (alert) bootstrap.Alert.getOrCreateInstance(alert).close();
  }, 3000);

  // Filter rows by status
  function filterOrders(status, btn) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');

    document.querySelectorAll('#ordersTable tbody tr').forEach(row => {
      if (status === 'all' || row.dataset.status === status) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }
</script>
</body>
</html>
