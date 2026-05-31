<?php
session_start();
require_once 'includes/config.php';

$pdo = getDB();
$menuItems = $pdo->query('SELECT * FROM menu_items ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sip Happens</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
  <link rel="stylesheet" href="style.css"/>
  <style>
    .sip-modal .modal-content {
      background: #fff;
      border-radius: 15px;
      border: none;
      box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    }
    .sip-modal .modal-title { color: #6f4e37; font-weight: 700; }
    .sip-modal .form-control, .sip-modal .form-select {
      border-color: #ddd;
      border-radius: 8px;
      padding: 12px;
      font-size: 15px;
      transition: 0.3s;
    }
    .sip-modal .form-control:focus, .sip-modal .form-select:focus {
      border-color: #6f4e37;
      box-shadow: 0 0 5px rgba(111,78,55,0.3);
    }
    .sip-modal .btn-sip {
      background: #6f4e37;
      color: white;
      border: none;
      border-radius: 8px;
      padding: 12px;
      font-size: 16px;
      width: 100%;
      transition: 0.3s;
    }
    .sip-modal .btn-sip:hover { background: #5a3e2b; color: white; }
    .demo-badge {
      background: rgba(111,78,55,0.1);
      border: 1px solid #6f4e37;
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 13px;
      color: #6f4e37;
      margin-bottom: 16px;
    }
    .quantity-box { display: flex; align-items: center; gap: 12px; }
    .quantity-box button {
      width: 36px; height: 36px;
      border-radius: 50%;
      border: 2px solid #6f4e37;
      background: transparent;
      color: #6f4e37;
      font-size: 18px;
      font-weight: bold;
      cursor: pointer;
      transition: 0.2s;
    }
    .quantity-box button:hover { background: #6f4e37; color: white; }
    .quantity-box span { font-size: 20px; font-weight: bold; color: #333; min-width: 24px; text-align: center; }
    .modal-price { color: #6f4e37; font-weight: 600; font-size: 17px; }
    .total-text { color: #6f4e37; font-weight: 700; font-size: 20px; margin: 12px 0; }
  </style>
</head>

<div class="modal fade sip-modal" id="registerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-2">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title">Create Account</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 pb-4">
        <form id="registerForm">
          <div class="mb-3">
            <input type="text" id="fullName" class="form-control" placeholder="Full Name" required>
          </div>
          <div class="mb-3">
            <input type="text" id="regUsername" class="form-control" placeholder="Username" required>
          </div>
          <div class="mb-3">
            <input type="password" id="regPassword" class="form-control" placeholder="Password" required>
          </div>
          <div class="mb-3">
            <input type="password" id="regConfirmPassword" class="form-control" placeholder="Confirm Password" required>
          </div>
          <button type="submit" class="btn-sip">Register</button>
        </form>
        <p id="registerMessage" class="mt-3 text-center small fw-bold"></p>
        <p class="text-center mt-1 small" style="color:#888;">
          Already have an account?
          <a href="#" style="color:#6f4e37;" id="switchToLogin">Login here</a>
        </p>
      </div>
    </div>
  </div>
</div>

<div class="modal fade sip-modal" id="loginModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-2">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title">Login</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 pb-4">
        <div class="demo-badge">
          <i class="fas fa-circle-info me-1"></i>
          <strong>Demo account</strong> — Username: <code>demo</code> &nbsp;|&nbsp; Password: <code>demo123</code>
        </div>
        <form id="loginForm">
          <div class="mb-3">
            <input type="text" id="username" class="form-control" placeholder="Username" required>
          </div>
          <div class="mb-3">
            <input type="password" id="password" class="form-control" placeholder="Password" required>
          </div>
          <button type="submit" class="btn-sip">Login</button>
        </form>
        <p id="loginMessage" class="mt-3 text-center small fw-bold"></p>
        <p class="text-center mt-1 small" style="color:#888;">
          No account?
          <a href="#" style="color:#6f4e37;" id="switchToRegister">Register here</a>
        </p>
      </div>
    </div>
  </div>
</div>

<div class="modal fade sip-modal" id="orderModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-2">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title" id="productName">Coffee Name</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 pb-4">
        <input type="hidden" id="productId">
        <p class="modal-price mb-3">Price: ₱<span id="productPrice">0</span></p>
        <div class="mb-3">
          <label class="form-label small text-muted">Your Name</label>
          <input type="text" id="customerName" class="form-control"
                 value="<?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>"
                 placeholder="Enter your name">
        </div>
        <div class="mb-3 d-flex align-items-center gap-3">
          <span class="small text-muted">Qty:</span>
          <div class="quantity-box">
            <button id="minusQty">-</button>
            <span id="quantity">1</span>
            <button id="plusQty">+</button>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small text-muted">Payment Method</label>
          <select id="paymentMethod" class="form-select">
            <option value="">Select Payment</option>
            <option>GCash</option>
            <option>Maya</option>
            <option>BPI</option>
            <option>Cash</option>
          </select>
        </div>
        <h5 class="total-text">Total: ₱<span id="totalPrice">0</span></h5>
        <button class="btn-sip" id="checkoutBtn">
          <i class="fas fa-check me-2"></i>Confirm Order
        </button>
        <p id="orderMessage" class="mt-3 text-center small fw-bold"></p>
      </div>
    </div>
  </div>
</div>

<body>
  <header>
    <nav class="navbar navbar-expand-lg section-content py-3">
      <a href="#" class="nav-logo navbar-brand d-flex align-items-center gap-2">
        <img src="coffee_images/siplogo.png" alt="Sip Happens" class="logo-image">
        <span class="logo-text">Sip Happens</span>
      </a>
      <button class="navbar-toggler border-0 shadow-none" type="button"
              data-bs-toggle="collapse" data-bs-target="#mainNav">
        <i class="fas fa-bars" style="color:#6f4e37;font-size:1.4rem;"></i>
      </button>
      <div class="collapse navbar-collapse justify-content-end" id="mainNav">
        <ul class="navbar-nav align-items-center gap-2">
          <li class="nav-item"><a href="#"       class="nav-link">Home</a></li>
          <li class="nav-item"><a href="#about"  class="nav-link">About</a></li>
          <li class="nav-item"><a href="#menu"   class="nav-link">Menu</a></li>
          <li class="nav-item"><a href="#gallery" class="nav-link">Gallery</a></li>

          <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item">
              <a href="pages/my-orders.php" class="nav-link fw-bold" style="color:#6f4e37;">
                <i class="fas fa-receipt me-1"></i>My Orders
              </a>
            </li>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle fw-bold" href="#"
                 style="color:#6f4e37;" data-bs-toggle="dropdown">
                <i class="fas fa-user-circle me-1"></i>
                <?= htmlspecialchars($_SESSION['full_name']) ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li>
                  <a class="dropdown-item text-danger" href="#" id="logoutBtn">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                  </a>
                </li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item" id="authButtons">
              <button class="btn btn-sm me-1 px-3 py-2"
                      style="border:2px solid #6f4e37;color:#6f4e37;border-radius:8px;"
                      data-bs-toggle="modal" data-bs-target="#loginModal">
                Login
              </button>
              <button class="btn btn-sm px-3 py-2"
                      style="background:#6f4e37;color:white;border-radius:8px;"
                      data-bs-toggle="modal" data-bs-target="#registerModal">
                Register
              </button>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </nav>
  </header>

  <main>
    <section class="hero-section">
      <div class="section-content">
        <div class="hero-details">
          <h2 class="title">Sip Happens</h2>
          <h3 class="subtitle">Sip Happens — refined taste.</h3>
          <p class="description">
            Discover handcrafted coffee, cozy vibes, and refreshing drinks made to brighten your day.
          </p>
          <div class="buttons">
            <a href="#menu"    class="button order-now">Explore Menu</a>
            <a href="#contact" class="button contact-us">Contact Us</a>
          </div>
        </div>
        <div class="hero-image-wrapper">
          <img src="coffee_images/cover.png" alt="Coffee Cover" class="hero-image">
        </div>
      </div>
    </section>

    <section class="about-section" id="about">
      <div class="section-content">
        <div class="about-image-wrapper">
          <img src="coffee_images/about us.jpg" alt="About" class="about-image">
        </div>
        <div class="about-details">
          <h2 class="section-title">About Us</h2>
          <p class="text">
            Sip Happens is more than coffee; it is a refined ritual. Each cup is an invitation to indulge
            in the artistry of flavor, crafted from the world's most exquisite beans and perfected with passion.
            From the velvet touch of a rich espresso to the delicate balance of a matcha blend, every sip is
            designed to awaken sophistication and linger as a memory of elegance.
          </p>
          <div class="social-link-list">
            <a href="#" class="social-link"><i class="fa-brands fa-facebook"></i></a>
            <a href="#" class="social-link"><i class="fa-brands fa-instagram"></i></a>
            <a href="#" class="social-link"><i class="fa-brands fa-x-twitter"></i></a>
          </div>
        </div>
      </div>
    </section>

    <section class="menu-section" id="menu">
      <h2 class="section-title">Our Menu</h2>
      <div class="container mb-4">
        <div class="alert alert-warning d-flex align-items-center gap-2 py-2" role="alert"
             style="background:rgba(111,78,55,0.1);border-color:#6f4e37;color:#6f4e37;border-radius:10px;">
          <i class="fas fa-coffee"></i>
          <span>
            <?php if (isset($_SESSION['user_id'])): ?>
              Welcome back, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>! Ready to order?
            <?php else: ?>
              <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal" style="color:#6f4e37;font-weight:600;">Login</a>
              to place orders and track your purchases!
            <?php endif; ?>
          </span>
        </div>
      </div>
      <div class="section-content">
        <ul class="menu-list">
          <?php foreach ($menuItems as $item): ?>
          <li class="menu-item">
            <img src="<?= htmlspecialchars($item['image']) ?>"
                 alt="<?= htmlspecialchars($item['name']) ?>"
                 class="menu-image">
            <div class="menu-details">
              <h3 class="name"><?= htmlspecialchars($item['name']) ?></h3>
              <p class="text"><?= htmlspecialchars($item['description']) ?></p>
              <p class="price">₱<?= number_format($item['price'], 0) ?></p>
            </div>
            <div class="menu-actions">
              <button class="order-btn"
                      data-id="<?= $item['id'] ?>"
                      data-name="<?= htmlspecialchars($item['name']) ?>"
                      data-price="<?= $item['price'] ?>">
                Order
              </button>
              <?php if ($item['is_bestseller']): ?>
                <span class="best-seller">Best Seller</span>
              <?php endif; ?>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="gallery-section" id="gallery">
      <h2 class="section-title">Gallery</h2>
      <div class="section-content">
        <ul class="gallery-list">
          <?php foreach ($menuItems as $item): ?>
          <li class="gallery-item">
            <img src="<?= htmlspecialchars($item['image']) ?>"
                 class="gallery-image"
                 alt="<?= htmlspecialchars($item['name']) ?>">
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="contact-section" id="contact">
      <h2 class="section-title">Contact Us</h2>
      <div class="section-content">
        <ul class="contact-info-list">
          <li class="contact-info"><i class="fa-solid fa-location-dot"></i><p>Tabing Dagat, Philippines</p></li>
          <li class="contact-info"><i class="fa-solid fa-envelope"></i><p>siphappens@gmail.com</p></li>
          <li class="contact-info"><i class="fa-solid fa-phone"></i><p>0912-345-6789</p></li>
          <li class="contact-info"><i class="fa-solid fa-clock"></i><p>Open Daily • 9:00 AM - 10:00 PM</p></li>
        </ul>
        <form class="contact-form" id="contactForm">
          <input type="text"  id="cName"    placeholder="Your Name"    class="form-input" required>
          <input type="email" id="cEmail"   placeholder="Your Email"   class="form-input" required>
          <textarea           id="cMessage" placeholder="Your Message" class="form-input" required></textarea>
          <button type="submit" class="button submit-button">Send Message</button>
          <p id="contactMsg" class="mt-2 small text-center fw-bold" style="color:#6f4e37;"></p>
        </form>
      </div>
    </section>

    <footer class="footer-section">
      <div class="section-content">
        <p class="copyright-text">© 2026 Sip Happens</p>
        <div class="social-link-list">
          <a href="#" class="social-link"><i class="fa-brands fa-facebook"></i></a>
          <a href="#" class="social-link"><i class="fa-brands fa-instagram"></i></a>
          <a href="#" class="social-link"><i class="fa-brands fa-x-twitter"></i></a>
        </div>
      </div>
    </footer>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script src="script.js"></script>
</body>
</html>
