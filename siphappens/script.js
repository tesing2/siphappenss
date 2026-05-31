document.addEventListener('DOMContentLoaded', function () {

  async function post(data) {
    const form = new FormData();
    Object.entries(data).forEach(([k, v]) => form.append(k, v));
    const res = await fetch('includes/handlers.php', { method: 'POST', body: form });
    return res.json();
  }

  function getModal(id) {
    return bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
  }

  const registerForm = document.getElementById('registerForm');
  if (registerForm) {
    registerForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const msg = document.getElementById('registerMessage');
      msg.textContent = 'Registering...';
      msg.style.color = '#888';

      const res = await post({
        action:    'register',
        full_name: document.getElementById('fullName').value,
        username:  document.getElementById('regUsername').value,
        password:  document.getElementById('regPassword').value,
        confirm:   document.getElementById('regConfirmPassword').value,
      });

      msg.textContent = res.message;
      msg.style.color = res.success ? 'green' : 'red';

      if (res.success) {
        setTimeout(() => {
          getModal('registerModal').hide();
          getModal('loginModal').show();
        }, 1200);
      }
    });
  }

  const loginForm = document.getElementById('loginForm');
  if (loginForm) {
    loginForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const msg = document.getElementById('loginMessage');
      msg.textContent = 'Logging in...';
      msg.style.color = '#888';

      const res = await post({
        action:   'login',
        username: document.getElementById('username').value,
        password: document.getElementById('password').value,
      });

      if (res.success) {
        getModal('loginModal').hide();
        window.location.reload();
      } else {
        msg.textContent = res.message;
        msg.style.color = 'red';
      }
    });
  }

  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', async function (e) {
      e.preventDefault();
      await post({ action: 'logout' });
      window.location.reload();
    });
  }

  let currentPrice = 0;
  let currentQty   = 1;

  document.querySelectorAll('.order-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      const id    = this.dataset.id;
      const name  = this.dataset.name;
      const price = parseFloat(this.dataset.price);

      currentPrice = price;
      currentQty   = 1;

      document.getElementById('productId').value              = id;
      document.getElementById('productName').textContent      = name;
      document.getElementById('productPrice').textContent     = price.toFixed(0);
      document.getElementById('quantity').textContent         = '1';
      document.getElementById('totalPrice').textContent       = price.toFixed(0);
      document.getElementById('orderMessage').textContent     = '';

      getModal('orderModal').show();
    });
  });

  document.getElementById('minusQty')?.addEventListener('click', function () {
    if (currentQty > 1) {
      currentQty--;
      document.getElementById('quantity').textContent   = currentQty;
      document.getElementById('totalPrice').textContent = (currentPrice * currentQty).toFixed(0);
    }
  });

  document.getElementById('plusQty')?.addEventListener('click', function () {
    currentQty++;
    document.getElementById('quantity').textContent   = currentQty;
    document.getElementById('totalPrice').textContent = (currentPrice * currentQty).toFixed(0);
  });

  document.getElementById('checkoutBtn')?.addEventListener('click', async function () {
    const msg           = document.getElementById('orderMessage');
    const menu_item_id  = document.getElementById('productId').value;
    const payment       = document.getElementById('paymentMethod').value;
    const customer_name = document.getElementById('customerName').value || 'Guest';

    if (!payment) {
      msg.textContent = 'Please select a payment method.';
      msg.style.color = 'red';
      return;
    }

    msg.textContent = 'Placing order...';
    msg.style.color = '#888';

    const res = await post({
      action:         'order',
      menu_item_id:   menu_item_id,
      quantity:       currentQty,
      payment_method: payment,
      customer_name:  customer_name,
    });

    msg.textContent = res.message;
    msg.style.color = res.success ? 'green' : 'red';

    if (res.success) {
      setTimeout(() => getModal('orderModal').hide(), 1500);
    }
  });

  document.getElementById('switchToLogin')?.addEventListener('click', function (e) {
    e.preventDefault();
    getModal('registerModal').hide();
    setTimeout(() => getModal('loginModal').show(), 400);
  });

  document.getElementById('switchToRegister')?.addEventListener('click', function (e) {
    e.preventDefault();
    getModal('loginModal').hide();
    setTimeout(() => getModal('registerModal').show(), 400);
  });

  document.getElementById('contactForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const msg = document.getElementById('contactMsg');
    msg.textContent = '✅ Message sent! We\'ll get back to you soon.';
  });

});
