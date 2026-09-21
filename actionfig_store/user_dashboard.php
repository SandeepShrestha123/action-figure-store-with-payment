<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'user') {
    header('Location: index.php'); exit;
}

require_once 'php/db_connect.php';
$conn     = getConnection();
$userName = htmlspecialchars($_SESSION['user_name']);
$error    = $_GET['error']   ?? '';
$success  = $_GET['success'] ?? '';
$currentTab = $_GET['tab'] ?? 'shop';

// ── Categories ────────────────────────────────────────────
$activeCategory = $_GET['category'] ?? '';
$catResult = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");
$allCategories = [];
while ($row = $catResult->fetch_assoc()) $allCategories[] = $row['category'];

// ── Products ──────────────────────────────────────────────
if ($activeCategory) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY name");
    $stmt->bind_param('s', $activeCategory);
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query("SELECT * FROM products ORDER BY category, name");
}

// ── My Orders ─────────────────────────────────────────────
$userId = $_SESSION['user_id'];
$stmt2  = $conn->prepare("
    SELECT o.id, p.name AS product, p.category, p.image,
           o.quantity, o.total_price, o.status, o.ordered_at
    FROM orders o JOIN products p ON o.product_id = p.id
    WHERE o.user_id = ? ORDER BY o.ordered_at DESC
");
$stmt2->bind_param('i', $userId); $stmt2->execute();
$myOrders = $stmt2->get_result();

// ── Cart ──────────────────────────────────────────────────
$stmt3 = $conn->prepare("
    SELECT c.id AS cart_id, c.quantity, p.id AS product_id,
           p.name, p.category, p.price, p.image
    FROM cart c JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ? ORDER BY c.added_at DESC
");
$stmt3->bind_param('i', $userId); $stmt3->execute();
$cartItems  = $stmt3->get_result();
$cartCount  = $conn->query("SELECT SUM(quantity) as t FROM cart WHERE user_id=$userId")->fetch_assoc()['t'] ?? 0;
$cartTotal  = $conn->query("SELECT SUM(c.quantity * p.price) as t FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=$userId")->fetch_assoc()['t'] ?? 0;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png"/>
  <link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png"/>
  <link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png"/>
  <link rel="manifest" href="site.webmanifest"/>
  <link rel="shortcut icon" href="favicon.ico"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Shop – Action Figure Store</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"/>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap');
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Montserrat',sans-serif; }
    body { background:#f2f2f8; color:#222; min-height:100vh; display:flex; flex-direction:column; }

    /* NAV */
    .topnav {
      background:#fff; border-bottom:2px solid #ebebf5;
      padding:0 32px; height:64px;
      display:flex; align-items:center; justify-content:space-between;
      position:sticky; top:0; z-index:100;
      box-shadow:0 2px 12px rgba(81,45,168,0.06);
    }
    .brand { display:flex; align-items:center; gap:12px; text-decoration:none; }
    .brand .logo {
      width:38px; height:38px; border-radius:10px;
      background:linear-gradient(135deg,#512da8,#949eea);
      display:flex; align-items:center; justify-content:center;
    }
    .brand .logo i { color:#fff; font-size:17px; }
    .brand span { font-size:16px; font-weight:800; color:#512da8; }
    .nav-right { display:flex; align-items:center; gap:14px; }
    .nav-right span { font-size:13px; color:#666; }
    .nav-right strong { color:#512da8; }
    .logout-btn {
      display:flex; align-items:center; gap:6px;
      background:#512da8; color:#fff;
      padding:8px 18px; border-radius:8px;
      font-size:12.5px; font-weight:600; text-decoration:none; transition:all 0.2s;
    }
    .logout-btn:hover { background:#6a3fc4; transform:translateY(-1px); }

    /* TABS */
    .tabnav {
      background:#fff; border-bottom:1px solid #ebebf5;
      display:flex; gap:4px; padding:0 32px;
    }
    .tabnav a {
      display:flex; align-items:center; gap:7px;
      padding:13px 18px; font-size:13px; font-weight:600;
      color:#888; text-decoration:none;
      border-bottom:3px solid transparent; transition:all 0.2s; position:relative;
    }
    .tabnav a:hover { color:#512da8; }
    .tabnav a.active { color:#512da8; border-bottom-color:#512da8; }
    .tab-badge {
      background:#512da8; color:#fff;
      font-size:10px; font-weight:700;
      padding:2px 6px; border-radius:10px; margin-left:2px;
    }

    /* MAIN */
    .main { flex:1; padding:32px; max-width:1300px; width:100%; margin:0 auto; }

    /* FLASH */
    .flash {
      padding:13px 20px; border-radius:10px; margin-bottom:22px;
      font-size:13px; font-weight:600; display:flex; align-items:center; gap:10px;
    }
    .flash.success { background:#e8f5e9; border:1px solid #a5d6a7; color:#2e7d32; }
    .flash.error   { background:#ffebee; border:1px solid #ef9a9a; color:#c62828; }

    /* CATEGORY PILLS */
    .cat-bar { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:28px; }
    .cat-pill {
      display:flex; align-items:center; gap:7px;
      padding:9px 18px; border-radius:30px; font-size:13px; font-weight:600;
      text-decoration:none; transition:all 0.2s;
      background:#fff; color:#555; border:2px solid #e0e0e0;
    }
    .cat-pill:hover { border-color:#512da8; color:#512da8; }
    .cat-pill.active { background:#512da8; color:#fff; border-color:#512da8; }

    /* SECTION TITLE */
    .section-title {
      font-size:18px; font-weight:700; color:#333;
      margin-bottom:20px; display:flex; align-items:center; gap:10px;
    }
    .section-title i { color:#512da8; }

    /* PRODUCT GRID */
    .product-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(210px,1fr)); gap:20px; }

    /* Product card — entire card is a link */
    .product-card {
      background:#fff; border-radius:16px; overflow:hidden;
      box-shadow:0 4px 16px rgba(81,45,168,0.08);
      transition:all 0.25s; display:flex; flex-direction:column;
      text-decoration:none; color:inherit; cursor:pointer;
    }
    .product-card:hover { transform:translateY(-5px); box-shadow:0 12px 30px rgba(81,45,168,0.18); }

    .product-card img { width:100%; height:260px; object-fit:cover; object-position:top; background:#eee; }
    .no-img {
      width:100%; height:260px; background:#ede7f6;
      display:flex; align-items:center; justify-content:center;
      color:#b39ddb; font-size:48px;
    }
    .pc-body { padding:14px 16px; flex:1; display:flex; flex-direction:column; }
    .pc-cat { font-size:10px; font-weight:700; color:#8b5cf6; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:5px; }
    .pc-name { font-size:14px; font-weight:700; color:#222; margin-bottom:5px; }
    .pc-desc { font-size:11.5px; color:#888; line-height:1.5; margin-bottom:10px; flex:1; }
    .pc-price { font-size:16px; font-weight:800; color:#512da8; margin-bottom:12px; }

    /* View detail button */
    .view-btn {
      width:100%; padding:10px; border:2px solid #512da8; border-radius:8px;
      background:#fff; color:#512da8; font-size:13px; font-weight:700;
      font-family:'Montserrat',sans-serif;
      display:flex; align-items:center; justify-content:center; gap:7px;
      transition:all 0.2s;
    }
    .product-card:hover .view-btn { background:#512da8; color:#fff; }

    /* CART TAB */
    .cart-wrap { display:flex; flex-direction:column; gap:16px; }
    .cart-item {
      background:#fff; border-radius:14px; padding:18px 20px;
      display:flex; align-items:center; gap:18px;
      box-shadow:0 2px 10px rgba(81,45,168,0.06);
    }
    .cart-item img { width:70px; height:80px; object-fit:cover; object-position:top; border-radius:10px; background:#eee; }
    .cart-no-img {
      width:70px; height:80px; border-radius:10px; background:#ede7f6;
      display:flex; align-items:center; justify-content:center; color:#b39ddb; font-size:24px;
    }
    .cart-info { flex:1; }
    .cart-info .ci-cat { font-size:10px; font-weight:700; color:#8b5cf6; text-transform:uppercase; letter-spacing:0.5px; }
    .cart-info .ci-name { font-size:14px; font-weight:700; color:#222; margin:3px 0; }
    .cart-info .ci-price { font-size:13px; color:#512da8; font-weight:700; }
    .cart-info .ci-qty  { font-size:12px; color:#888; margin-top:2px; }
    .cart-actions { display:flex; flex-direction:column; gap:8px; align-items:flex-end; }
    .cart-subtotal { font-size:15px; font-weight:800; color:#512da8; }
    .remove-btn {
      background:#fff0f0; color:#c62828; border:1px solid #ffcdd2;
      border-radius:7px; padding:5px 12px; font-size:12px; font-weight:600;
      cursor:pointer; font-family:'Montserrat',sans-serif; transition:all 0.2s;
    }
    .remove-btn:hover { background:#ffebee; }

    .cart-summary {
      background:#fff; border-radius:14px; padding:20px 24px;
      box-shadow:0 2px 10px rgba(81,45,168,0.06);
      display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px;
    }
    .cart-summary .total-label { font-size:13px; color:#888; font-weight:600; }
    .cart-summary .total-val { font-size:26px; font-weight:800; color:#512da8; }
    .checkout-btn {
      background:linear-gradient(135deg,#512da8,#7c4dff); color:#fff;
      border:none; border-radius:10px; padding:13px 32px;
      font-size:14px; font-weight:700; cursor:pointer;
      font-family:'Montserrat',sans-serif;
      display:flex; align-items:center; gap:8px; transition:all 0.2s;
    }
    .checkout-btn:hover { transform:translateY(-2px); box-shadow:0 6px 20px rgba(81,45,168,0.4); }

    /* ORDERS TABLE */
    .table-wrap { background:#fff; border:1px solid #ebebf5; border-radius:14px; overflow:hidden; box-shadow:0 2px 10px rgba(81,45,168,0.05); }
    table { width:100%; border-collapse:collapse; }
    thead { background:#f5f3ff; }
    th { padding:13px 16px; text-align:left; font-size:11px; font-weight:700; color:#888; text-transform:uppercase; letter-spacing:0.5px; }
    td { padding:13px 16px; font-size:13px; color:#444; border-top:1px solid #f0f0f0; }
    .empty-row td { text-align:center; color:#bbb; padding:30px; }
    .status { display:inline-block; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; }
    .status.pending  { background:#fff8e1; color:#f57c00; }
    .status.complete { background:#e8f5e9; color:#2e7d32; }

    /* FOOTER */
    footer { background:#1a1a2e; color:#aaa; padding:40px 32px 24px; margin-top:auto; }
    .footer-inner { max-width:1300px; margin:0 auto; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; }
    .footer-inner p { font-size:12.5px; color:#555; }
    .footer-links { display:flex; gap:18px; }
    .footer-links a { font-size:12.5px; color:#666; text-decoration:none; transition:color 0.2s; }
    .footer-links a:hover { color:#c792ea; }
    .footer-socials { display:flex; gap:10px; }
    .footer-socials a {
      width:30px; height:30px; border-radius:7px; background:rgba(255,255,255,0.06);
      display:flex; align-items:center; justify-content:center; color:#888; font-size:13px;
      text-decoration:none; transition:all 0.2s;
    }
    .footer-socials a:hover { background:#512da8; color:#fff; }
  </style>
</head>
<body>

<!-- NAV -->
<nav class="topnav">
  <a href="user_dashboard.php" class="brand">
    <div class="logo"><i class="fa-solid fa-store"></i></div>
    <span>Action Figure Store</span>
  </a>
  <div class="nav-right">
    <span>Welcome, <strong><?= $userName ?></strong></span>
    <a href="#" style="color:#512da8;font-size:18px;text-decoration:none;" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
    <a href="#" style="color:#512da8;font-size:18px;text-decoration:none;" title="Twitter"><i class="fa-brands fa-x-twitter"></i></a>
    <a href="php/logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  </div>
</nav>

<!-- TABS -->
<div class="tabnav">
  <a href="user_dashboard.php?tab=shop" class="<?= $currentTab==='shop'?'active':'' ?>">
    <i class="fa-solid fa-store"></i> Shop
  </a>
  <a href="user_dashboard.php?tab=cart" class="<?= $currentTab==='cart'?'active':'' ?>">
    <i class="fa-solid fa-cart-shopping"></i> My Cart
    <?php if ($cartCount > 0): ?><span class="tab-badge"><?= $cartCount ?></span><?php endif; ?>
  </a>
  <a href="user_dashboard.php?tab=orders" class="<?= $currentTab==='orders'?'active':'' ?>">
    <i class="fa-solid fa-bag-shopping"></i> My Orders
  </a>
</div>

<!-- MAIN -->
<div class="main">

  <?php if ($error):   ?><div class="flash error"><i class="fa-solid fa-circle-xmark"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="flash success"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <!-- ════  SHOP TAB  ════ -->
  <?php if ($currentTab === 'shop'): ?>

    <?php if (!empty($allCategories)): ?>
    <div class="cat-bar">
      <a href="user_dashboard.php?tab=shop" class="cat-pill <?= !$activeCategory?'active':'' ?>">
        <i class="fa-solid fa-border-all"></i> All
      </a>
      <?php foreach ($allCategories as $cat): ?>
      <a href="user_dashboard.php?tab=shop&category=<?= urlencode($cat) ?>"
         class="cat-pill <?= $activeCategory===$cat?'active':'' ?>">
        <i class="fa-solid fa-star"></i> <?= htmlspecialchars($cat) ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="section-title">
      <i class="fa-solid fa-boxes-stacked"></i>
      <?= $activeCategory ? htmlspecialchars($activeCategory).' Figures' : 'All Action Figures' ?>
    </div>

    <?php if ($products->num_rows === 0): ?>
      <p style="color:#aaa;font-size:14px;text-align:center;margin-top:60px;">
        <i class="fa-solid fa-box-open" style="font-size:40px;display:block;margin-bottom:14px;color:#ddd"></i>
        No products yet. Check back soon!
      </p>
    <?php else: ?>
    <div class="product-grid">
      <?php while ($p = $products->fetch_assoc()): ?>
      <!-- Entire card is a link to detail page, opens in same tab -->
      <a class="product-card" href="product_detail.php?id=<?= $p['id'] ?>">
        <?php if ($p['image']): ?>
          <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>"/>
        <?php else: ?>
          <div class="no-img"><i class="fa-solid fa-person-running"></i></div>
        <?php endif; ?>
        <div class="pc-body">
          <div class="pc-cat"><?= htmlspecialchars($p['category']) ?></div>
          <div class="pc-name"><?= htmlspecialchars($p['name']) ?></div>
          <div class="pc-desc"><?= htmlspecialchars(substr($p['description'] ?: 'Premium action figure.', 0, 70)) ?>...</div>
          <div class="pc-price">Rs <?= number_format($p['price'], 2) ?></div>
          <div class="view-btn"><i class="fa-solid fa-eye"></i> View Details</div>
        </div>
      </a>
      <?php endwhile; ?>
    </div>
    <?php endif; ?>

  <!-- ════  CART TAB  ════ -->
  <?php elseif ($currentTab === 'cart'): ?>
    <div class="section-title"><i class="fa-solid fa-cart-shopping"></i> My Cart</div>

    <?php if ($cartItems->num_rows === 0): ?>
      <p style="color:#aaa;font-size:14px;text-align:center;margin-top:60px;">
        <i class="fa-solid fa-cart-shopping" style="font-size:40px;display:block;margin-bottom:14px;color:#ddd"></i>
        Your cart is empty. <a href="user_dashboard.php?tab=shop" style="color:#512da8">Browse products →</a>
      </p>
    <?php else: ?>
    <div class="cart-wrap">
      <?php while ($ci = $cartItems->fetch_assoc()): ?>
      <div class="cart-item">
        <?php if ($ci['image']): ?>
          <img src="<?= htmlspecialchars($ci['image']) ?>" alt="<?= htmlspecialchars($ci['name']) ?>"/>
        <?php else: ?>
          <div class="cart-no-img"><i class="fa-solid fa-person-running"></i></div>
        <?php endif; ?>
        <div class="cart-info">
          <div class="ci-cat"><?= htmlspecialchars($ci['category']) ?></div>
          <div class="ci-name"><?= htmlspecialchars($ci['name']) ?></div>
          <div class="ci-price">Rs <?= number_format($ci['price'], 2) ?></div>
          <div class="ci-qty">Qty: <?= $ci['quantity'] ?></div>
        </div>
        <div class="cart-actions">
          <span class="cart-subtotal">Rs <?= number_format($ci['price'] * $ci['quantity'], 2) ?></span>
          <form action="php/remove_from_cart.php" method="POST">
            <input type="hidden" name="cart_id" value="<?= $ci['cart_id'] ?>"/>
            <button type="submit" class="remove-btn"><i class="fa-solid fa-trash"></i> Remove</button>
          </form>
        </div>
      </div>
      <?php endwhile; ?>

      <!-- Cart summary & checkout -->
      <div class="cart-summary">
        <div>
          <div class="total-label">Cart Total</div>
          <div class="total-val">Rs <?= number_format($cartTotal, 2) ?></div>
        </div>
        <form action="php/checkout_cart.php" method="POST">
          <button type="submit" class="checkout-btn">
            <i class="fa-solid fa-bolt"></i> Checkout All
          </button>
        </form>
      </div>
    </div>
    <?php endif; ?>

  <!-- ════  ORDERS TAB  ════ -->
  <?php elseif ($currentTab === 'orders'): ?>
    <div class="section-title"><i class="fa-solid fa-bag-shopping"></i> My Orders</div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>#</th><th>Product</th><th>Category</th><th>Qty</th><th>Total (NPR)</th><th>Status</th><th>Ordered At</th></tr>
        </thead>
        <tbody>
          <?php if ($myOrders->num_rows === 0): ?>
            <tr class="empty-row"><td colspan="7">No orders yet.</td></tr>
          <?php else: $i=1; while($o=$myOrders->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><strong><?= htmlspecialchars($o['product']) ?></strong></td>
            <td><?= htmlspecialchars($o['category']) ?></td>
            <td><?= $o['quantity'] ?></td>
            <td>Rs <?= number_format($o['total_price'],2) ?></td>
            <td><span class="status <?= strtolower($o['status'])==='pending'?'pending':'complete' ?>"><?= htmlspecialchars($o['status']) ?></span></td>
            <td><?= date('d M Y, h:i A', strtotime($o['ordered_at'])) ?></td>
          </tr>
          <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

</div>

<!-- FOOTER -->
<footer>
  <div class="footer-inner">
    <p>© <?= date('Y') ?> Action Figure Store. All rights reserved.</p>
    <div class="footer-links">
      <a href="user_dashboard.php?tab=shop">Shop</a>
      <a href="user_dashboard.php?tab=orders">My Orders</a>
      <a href="user_dashboard.php?tab=cart">Cart</a>
    </div>
    <div class="footer-socials">
      <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
      <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
      <a href="#"><i class="fa-brands fa-instagram"></i></a>
      <a href="#"><i class="fa-brands fa-tiktok"></i></a>
    </div>
  </div>
</footer>

<?php $conn->close(); ?>
</body>
</html>
