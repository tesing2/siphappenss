<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$pdo    = getDB();
$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('
    SELECT o.id,
           o.quantity,
           o.payment_method,
           o.total_price,
           o.status,
           o.created_at,
           m.name  AS item_name,
           m.image AS item_image,
           m.price AS item_price
    FROM   orders o
    JOIN   menu_items m ON m.id = o.menu_item_id
    WHERE  o.user_id = ?
    ORDER  BY o.created_at DESC
');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$now = time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Orders — Sip Happens</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
  <link rel="stylesheet" href="../style.css"/>
  <style>
    body { background: #faf7f4; }
    .top-nav {
      background: #fff;
      padding: 14px 32px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 2px 10px rgba(0,0,0,0.07);
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .top-nav .logo-wrap {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
    }
    .top-nav .logo-wrap img { height: 36px; }
    .top-nav .logo-wrap span {
      font-size: 1.2rem;
      font-weight: 700;
      color: #6f4e37;
    }
    .top-nav .back-btn {
      background: transparent;
      border: 2px solid #6f4e37;
      color: #6f4e37;
      border-radius: 8px;
      padding: 7px 18px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: 0.2s;
    }
    .top-nav .back-btn:hover { background: #6f4e37; color: #fff; }
    .page-header {
      text-align: center;
      padding: 40px 16px 10px;
    }
    .page-header h1 {
      color: #6f4e37;
      font-weight: 700;
      font-size: 2rem;
    }
    .page-header p { color: #888; font-size: 15px; }
    .orders-wrapper {
      max-width: 780px;
      margin: 0 auto;
      padding: 20px 16px 60px;
    }
    .order-card {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 2px 14px rgba(0,0,0,0.07);
      margin-bottom: 20px;
      overflow: hidden;
      transition: transform 0.2s;
    }
    .order-card:hover { transform: translateY(-2px); }
    .order-card-body {
      display: flex;
      align-items: center;
      gap: 18px;
      padding: 18px 20px;
    }
    .order-img {
      width: 80px;
      height: 80px;
      object-fit: cover;
      border-radius: 12px;
      flex-shrink: 0;
    }
    .order-info { flex: 1; }
    .order-info h5 {
      color: #333;
      font-weight: 700;
      margin: 0 0 4px;
      font-size: 1.05rem;
    }
    .order-meta {
      font-size: 13px;
      color: #888;
      margin: 0;
      line-height: 1.7;
    }
    .order-total {
      font-size: 1.1rem;
      font-weight: 700;
      color: #6f4e37;
      margin: 6px 0 0;
    }
    .order-footer {
      border-top: 1px solid #f0ebe6;
      padding: 12px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
    }
    .badge-status {
      padding: 5px 14px;
      border-radius: 20px;
      font-size: 13px;
      font-weight: 600;
    }
    .badge-pending    { background: #fff3cd; color: #856404; }
    .badge-confirmed  { background: #d1e7dd; color: #0a5a2f; }
    .badge-cancelled  { background: #f8d7da; color: #842029; }
    .badge-ready      { background: #cfe2ff; color: #084298; }
    .btn-cancel {
      background: transparent;
      border: 2px solid #dc3545;
      color: #dc3545;
      border-radius: 8px;
      padding: 6px 16px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: 0.2s;
    }
    .btn-cancel:hover { background: #dc3545; color: #fff; }
    .btn-cancel:disabled { opacity: 0.4; cursor: not-allowed; }
    .cancel-timer {
      font-size: 12px;
      color: #e67e22;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .cancel-timer.expired { color: #aaa; }
    .empty-state {
      text-align: center;
      padding: 80px 20px;
      color: #aaa;
    }
    .empty-state i { font-size: 3.5rem; margin-bottom: 16px; color: #ddd; }
    .empty-state p { font-size: 16px; }
    .empty-state a {
      display: inline-block;
      margin-top: 16px;
      background: #6f4e37;
      color: #fff;
      padding: 10px 28px;
      border-radius: 10px;
      text-decoration: none;
      font-weight: 600;
      transition: 0.2s;
    }
    .empty-state a:hover { background: #5a3e2b; }
    #toast {
      position: fixed;
      bottom: 24px;
      left: 50%;
      transform: translateX(-50%) translateY(60px);
      background: #333;
      color: #fff;
      padding: 12px 28px;
      border-radius: 30px;
      font-size: 14px;
      font-weight: 600;
      opacity: 0;
      transition: all 0.3s;
      z-index: 9999;
      pointer-events: none;
    }
    #toast.show {
      opacity: 1;
      transform: translateX(-50%) translateY(0);
    }
  </style>
</head>
<body>

  <nav class="top-nav">
    <a href="../index.php" class="logo-wrap">
      <img src="../coffee_images/siplogo.png" alt="Sip Happens">
      <span>Sip Happens</span>
    </a>
    <a href="../index.php" class="back-btn">
      <i class="fas fa-arrow-left me-1"></i> Back to Menu
    </a>
  </nav>

  <div class="page-header">
    <h1><i class="fas fa-receipt me-2"></i>My Orders</h1>
    <p>Hello, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong> — here are all your orders.</p>
  </div>

  <div class="orders-wrapper">
    <?php if (empty($orders)): ?>
      <div class="empty-state">
        <i class="fas fa-coffee"></i>
        <p>You haven't placed any orders yet.</p>
        <a href="../index.php#menu">Browse Menu</a>
      </div>
    <?php else: ?>
      <?php foreach ($orders as $o):
        $createdTs  = strtotime($o['created_at']);
        $secondsAgo = $now - $createdTs;
        $canCancel  = ($o['status'] === 'Pending') && ($secondsAgo < 300);
        $secsLeft   = max(0, 300 - $secondsAgo);
        $badgeClass = match($o['status']) {
          'Confirmed' => 'badge-confirmed',
          'Cancelled' => 'badge-cancelled',
          'Ready'     => 'badge-ready',
          default     => 'badge-pending',
        };
      ?>
      <div class="order-card" id="order-<?= $o['id'] ?>">
        <div class="order-card-body">
          <img src="../<?= htmlspecialchars($o['item_image']) ?>"
               alt="<?= htmlspecialchars($o['item_name']) ?>"
               class="order-img">
          <div class="order-info">
            <h5><?= htmlspecialchars($o['item_name']) ?></h5>
            <p class="order-meta">
              <i class="fas fa-times-circle me-1"></i>Qty: <?= $o['quantity'] ?> &nbsp;|&nbsp;
              <i class="fas fa-credit-card me-1"></i><?= htmlspecialchars($o['payment_method']) ?>
              <br>
              <i class="fas fa-clock me-1"></i>
              <?= date('M j, Y — g:i A', $createdTs) ?>
            </p>
            <p class="order-total">₱<?= number_format($o['total_price'], 2) ?></p>
          </div>
        </div>
        <div class="order-footer">
          <span class="badge-status <?= $badgeClass ?>"><?= $o['status'] ?></span>
          <div class="d-flex align-items-center gap-3">
            <?php if ($o['status'] === 'Pending'): ?>
              <?php if ($canCancel): ?>
                <span class="cancel-timer" id="timer-<?= $o['id'] ?>" data-seconds="<?= $secsLeft ?>">
                  <i class="fas fa-hourglass-half"></i>
                  Cancel within <span class="countdown"><?= gmdate('i:s', $secsLeft) ?></span>
                </span>
              <?php else: ?>
                <span class="cancel-timer expired">
                  <i class="fas fa-lock"></i> Cancel window expired
                </span>
              <?php endif; ?>
              <button class="btn-cancel"
                      id="cancel-btn-<?= $o['id'] ?>"
                      data-id="<?= $o['id'] ?>"
                      onclick="cancelOrder(<?= $o['id'] ?>)"
                      <?= $canCancel ? '' : 'disabled' ?>>
                <i class="fas fa-times me-1"></i>Cancel
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div id="toast"></div>

  <script>
  document.querySelectorAll('[id^="timer-"]').forEach(timerEl => {
    const orderId   = timerEl.id.replace('timer-', '');
    let   seconds   = parseInt(timerEl.dataset.seconds, 10);
    const display   = timerEl.querySelector('.countdown');
    const cancelBtn = document.getElementById('cancel-btn-' + orderId);

    const interval = setInterval(() => {
      seconds--;
      if (seconds <= 0) {
        clearInterval(interval);
        if (cancelBtn) cancelBtn.disabled = true;
        timerEl.classList.add('expired');
        timerEl.innerHTML = '<i class="fas fa-lock"></i> Cancel window expired';
      } else {
        const m = String(Math.floor(seconds / 60)).padStart(2, '0');
        const s = String(seconds % 60).padStart(2, '0');
        display.textContent = m + ':' + s;
      }
    }, 1000);
  });

  function cancelOrder(orderId) {
    if (!confirm('Are you sure you want to cancel this order?')) return;

    const btn = document.getElementById('cancel-btn-' + orderId);
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Cancelling...';

    const form = new FormData();
    form.append('action', 'cancel_order');
    form.append('order_id', orderId);

    fetch('../includes/handlers.php', { method: 'POST', body: form })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          const card  = document.getElementById('order-' + orderId);
          const badge = card.querySelector('.badge-status');
          badge.className   = 'badge-status badge-cancelled';
          badge.textContent = 'Cancelled';
          const footer = card.querySelector('.order-footer > div');
          if (footer) footer.remove();
          showToast('Order cancelled successfully.');
        } else {
          showToast(data.message || 'Could not cancel order.');
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-times me-1"></i>Cancel';
        }
      })
      .catch(() => {
        showToast('Something went wrong. Try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-times me-1"></i>Cancel';
      });
  }

  function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
  }
  </script>
</body>
</html>
