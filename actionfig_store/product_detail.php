<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'user') {
    header('Location: index.php'); exit;
}

require_once 'php/db_connect.php';
$conn = getConnection();

$product_id = intval($_GET['id'] ?? 0);
if (!$product_id) { header('Location: user_dashboard.php'); exit; }

$stmt = $conn->prepare('SELECT * FROM products WHERE id = ?');
$stmt->bind_param('i', $product_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) { header('Location: user_dashboard.php'); exit; }
$p = $result->fetch_assoc();
$stmt->close();

// Back URL — go back to same category if available
$backUrl = 'user_dashboard.php?tab=shop' . ($p['category'] ? '&category=' . urlencode($p['category']) : '');

$error   = $_GET['error']   ?? '';
$success = $_GET['success'] ?? '';

$userName = htmlspecialchars($_SESSION['user_name']);
$conn->close();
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
  <title><?= htmlspecialchars($p['name']) ?> – Action Figure Store</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"/>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap');
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Montserrat',sans-serif; }

    body { background:#f4f4f8; color:#222; min-height:100vh; display:flex; flex-direction:column; }

    /* ══════════  TOP NAV  ══════════ */
    .topnav {
      background:#fff;
      border-bottom:2px solid #ebebf5;
      padding:0 40px; height:64px;
      display:flex; align-items:center; justify-content:space-between;
      position:sticky; top:0; z-index:200;
      box-shadow:0 2px 12px rgba(81,45,168,0.07);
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

    .nav-btn {
      display:flex; align-items:center; gap:6px;
      padding:8px 16px; border-radius:8px;
      font-size:12.5px; font-weight:600; text-decoration:none;
      transition:all 0.2s; border:none; cursor:pointer;
      font-family:'Montserrat',sans-serif;
    }
    .nav-btn.home  { background:#f0ebff; color:#512da8; }
    .nav-btn.home:hover { background:#e0d7f5; }
    .nav-btn.cart  { background:#512da8; color:#fff; position:relative; }
    .nav-btn.cart:hover { background:#6a3fc4; transform:translateY(-1px); }
    .nav-btn.logout { background:#fff; color:#888; border:1px solid #ddd; }
    .nav-btn.logout:hover { background:#f5f5f5; }

    /* Cart badge */
    .cart-count {
      position:absolute; top:-6px; right:-6px;
      background:#e040fb; color:#fff;
      width:18px; height:18px; border-radius:50%;
      font-size:10px; font-weight:700;
      display:flex; align-items:center; justify-content:center;
    }

    /* ══════════  BREADCRUMB  ══════════ */
    .breadcrumb {
      background:#fff; border-bottom:1px solid #ebebf5;
      padding:10px 40px;
      display:flex; align-items:center; gap:8px;
      font-size:12.5px; color:#888;
    }
    .breadcrumb a { color:#512da8; text-decoration:none; }
    .breadcrumb a:hover { text-decoration:underline; }
    .breadcrumb i { font-size:10px; color:#ccc; }

    /* ══════════  FLASH  ══════════ */
    .flash {
      padding:13px 40px; font-size:13px; font-weight:600;
      display:flex; align-items:center; gap:10px;
    }
    .flash.success { background:#e8f5e9; color:#2e7d32; border-bottom:1px solid #a5d6a7; }
    .flash.error   { background:#ffebee; color:#c62828; border-bottom:1px solid #ef9a9a; }

    /* ══════════  MAIN DETAIL LAYOUT  ══════════ */
    .detail-wrap {
      max-width:1100px; width:100%; margin:36px auto;
      padding:0 32px; flex:1;
    }

    /* Back button */
    .back-btn {
      display:inline-flex; align-items:center; gap:7px;
      color:#512da8; font-size:13px; font-weight:600;
      text-decoration:none; margin-bottom:24px;
      padding:8px 16px; border-radius:8px;
      background:#f0ebff; transition:all 0.2s;
    }
    .back-btn:hover { background:#e0d7f5; transform:translateX(-3px); }

    /* Product layout: left image, right info */
    .detail-layout {
      display:grid; grid-template-columns:1fr 1fr; gap:48px;
      background:#fff; border-radius:20px;
      padding:40px; box-shadow:0 4px 24px rgba(81,45,168,0.09);
    }

    /* ── Left: Image section ── */
    .img-section { display:flex; flex-direction:column; gap:0; }

    .main-img-wrap {
      width:100%; aspect-ratio:3/4;
      border-radius:14px; overflow:hidden;
      background:#f0ebff;
      display:flex; align-items:center; justify-content:center;
      position:relative;
    }
    .main-img-wrap img {
      width:100%; height:100%; object-fit:cover; object-position:top;
      transition:transform 0.4s ease;
    }
    .main-img-wrap img:hover { transform:scale(1.04); }
    .no-img-big {
      width:100%; aspect-ratio:3/4; border-radius:14px;
      background:#ede7f6; display:flex; align-items:center; justify-content:center;
      color:#b39ddb; font-size:80px;
    }

    /* ── Right: Info section ── */
    .info-section { display:flex; flex-direction:column; gap:0; padding-top:8px; }

    .cat-tag {
      display:inline-block; background:#f0ebff; color:#7c4dff;
      font-size:11px; font-weight:700; letter-spacing:0.8px;
      text-transform:uppercase; padding:5px 14px; border-radius:20px;
      margin-bottom:14px; width:fit-content;
    }

    .product-title {
      font-size:26px; font-weight:800; color:#1a1a2e;
      line-height:1.3; margin-bottom:10px;
    }

    .product-price {
      font-size:32px; font-weight:800; color:#512da8;
      margin-bottom:20px;
    }
    .product-price span { font-size:16px; font-weight:600; color:#888; }

    .divider { height:1px; background:#f0f0f5; margin:20px 0; }

    /* Description */
    .desc-label {
      font-size:12px; font-weight:700; color:#999;
      text-transform:uppercase; letter-spacing:0.8px; margin-bottom:8px;
    }
    .desc-text {
      font-size:13.5px; color:#555; line-height:1.8; margin-bottom:22px;
    }

    /* Details list */
    .detail-list { margin-bottom:24px; }
    .detail-row {
      display:flex; justify-content:space-between; align-items:center;
      padding:9px 0; border-bottom:1px solid #f4f4f8;
      font-size:13px;
    }
    .detail-row .dl { color:#888; font-weight:600; }
    .detail-row .dv { color:#333; font-weight:500; }

    /* Quantity selector */
    .qty-row {
      display:flex; align-items:center; gap:12px; margin-bottom:20px;
    }
    .qty-label { font-size:13px; font-weight:600; color:#666; }
    .qty-ctrl {
      display:flex; align-items:center;
      border:1.5px solid #ddd; border-radius:9px; overflow:hidden;
    }
    .qty-ctrl button {
      width:36px; height:36px; border:none; background:#f5f5f5;
      font-size:16px; cursor:pointer; transition:background 0.2s;
      font-family:'Montserrat',sans-serif;
    }
    .qty-ctrl button:hover { background:#e8e0f5; color:#512da8; }
    .qty-ctrl input {
      width:50px; height:36px; border:none; border-left:1.5px solid #ddd; border-right:1.5px solid #ddd;
      text-align:center; font-size:14px; font-weight:700;
      font-family:'Montserrat',sans-serif; outline:none; color:#222;
    }

    /* Action buttons */
    .action-btns { display:flex; flex-direction:column; gap:12px; }

    .btn-cart {
      width:100%; padding:14px;
      background:#fff; color:#512da8;
      border:2px solid #512da8; border-radius:11px;
      font-size:14px; font-weight:700;
      font-family:'Montserrat',sans-serif; cursor:pointer;
      display:flex; align-items:center; justify-content:center; gap:9px;
      transition:all 0.25s;
    }
    .btn-cart:hover { background:#f0ebff; transform:translateY(-2px); }

    .btn-buy {
      width:100%; padding:14px;
      background:linear-gradient(135deg,#512da8,#7c4dff);
      color:#fff; border:none; border-radius:11px;
      font-size:14px; font-weight:700;
      font-family:'Montserrat',sans-serif; cursor:pointer;
      display:flex; align-items:center; justify-content:center; gap:9px;
      transition:all 0.25s;
      box-shadow:0 4px 16px rgba(81,45,168,0.3);
    }
    .btn-buy:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(81,45,168,0.45); }

    /* Buy Modal */
    .modal-overlay {
      display:none; position:fixed; inset:0;
      background:rgba(0,0,0,0.45); z-index:500;
      align-items:center; justify-content:center;
    }
    .modal-overlay.open { display:flex; }
    .modal {
      background:#fff; border-radius:18px; padding:36px;
      width:380px; max-width:94vw;
      box-shadow:0 20px 60px rgba(0,0,0,0.2);
    }
    .modal h3 { font-size:18px; color:#222; margin-bottom:6px; }
    .modal .mprice { font-size:22px; font-weight:800; color:#512da8; margin-bottom:20px; }
    .modal label { font-size:12px; font-weight:600; color:#666; display:block; margin-bottom:6px; }
    .modal input[type="number"] {
      width:100%; padding:10px 14px; border:1.5px solid #ddd; border-radius:8px;
      font-size:14px; font-family:'Montserrat',sans-serif; outline:none;
      transition:border-color 0.2s; margin-bottom:14px;
    }
    .modal input[type="number"]:focus { border-color:#512da8; }
    .total-line { font-size:13px; color:#666; margin-bottom:20px; }
    .total-line strong { color:#512da8; }
    .modal-btns { display:flex; gap:10px; }
    .modal-btns button {
      flex:1; padding:11px; border-radius:9px; font-size:13.5px;
      font-weight:700; font-family:'Montserrat',sans-serif; cursor:pointer; border:none;
    }
    .modal-btns .confirm { background:#512da8; color:#fff; }
    .modal-btns .confirm:hover { background:#6a3fc4; }
    .modal-btns .cancel  { background:#f0f0f0; color:#555; }
    .modal-btns .cancel:hover { background:#e0e0e0; }

    /* ══════════  FOOTER  ══════════ */
    footer {
      background:#1a1a2e; color:#aaa;
      padding:48px 40px 28px; margin-top:60px;
    }
    .footer-grid {
      max-width:1100px; margin:0 auto;
      display:grid; grid-template-columns:2fr 1fr 1fr 1fr; gap:40px;
      margin-bottom:40px;
    }
    .footer-brand .logo-wrap {
      display:flex; align-items:center; gap:10px; margin-bottom:14px;
    }
    .footer-brand .flogo {
      width:36px; height:36px; border-radius:8px;
      background:linear-gradient(135deg,#512da8,#949eea);
      display:flex; align-items:center; justify-content:center;
    }
    .footer-brand .flogo i { color:#fff; font-size:16px; }
    .footer-brand .fname { font-size:15px; font-weight:800; color:#fff; }
    .footer-brand p { font-size:12.5px; line-height:1.7; color:#666; max-width:240px; }

    .footer-col h4 {
      font-size:12px; font-weight:700; color:#fff;
      text-transform:uppercase; letter-spacing:0.8px; margin-bottom:14px;
    }
    .footer-col a {
      display:block; font-size:12.5px; color:#666;
      text-decoration:none; margin-bottom:9px; transition:color 0.2s;
    }
    .footer-col a:hover { color:#c792ea; }

    .footer-bottom {
      max-width:1100px; margin:0 auto;
      border-top:1px solid rgba(255,255,255,0.07);
      padding-top:22px; display:flex; align-items:center; justify-content:space-between;
      font-size:12px; color:#555;
    }
    .footer-socials { display:flex; gap:12px; }
    .footer-socials a {
      width:32px; height:32px; border-radius:8px;
      background:rgba(255,255,255,0.06);
      display:flex; align-items:center; justify-content:center;
      color:#888; text-decoration:none; font-size:14px; transition:all 0.2s;
    }
    .footer-socials a:hover { background:#512da8; color:#fff; }

    /* ══════════  RESPONSIVE  ══════════ */
    @media (max-width: 768px) {
      .detail-layout { grid-template-columns:1fr; gap:24px; padding:24px; }
      .footer-grid   { grid-template-columns:1fr 1fr; gap:28px; }
      .topnav { padding:0 20px; }
      .breadcrumb { padding:10px 20px; }
      .detail-wrap { padding:0 16px; margin:20px auto; }
    }
    @media (max-width: 480px) {
      .footer-grid { grid-template-columns:1fr; }
      .product-title { font-size:20px; }
      .product-price { font-size:26px; }
    }
  </style>
</head>
<body>

<!-- ══════════  TOP NAV  ══════════ -->
<nav class="topnav">
  <a href="user_dashboard.php" class="brand">
    <div class="logo"><i class="fa-solid fa-store"></i></div>
    <span>Action Figure Store</span>
  </a>
  <div class="nav-right">
    <span>Hi, <strong><?= $userName ?></strong></span>
    <a href="#" style="color:#512da8;font-size:18px;text-decoration:none;" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
    <a href="#" style="color:#512da8;font-size:18px;text-decoration:none;" title="Twitter"><i class="fa-brands fa-x-twitter"></i></a>
    <a href="user_dashboard.php?tab=shop" class="nav-btn home">
      <i class="fa-solid fa-house"></i> Home
    </a>
    <a href="user_dashboard.php?tab=cart" class="nav-btn cart">
      <i class="fa-solid fa-cart-shopping"></i> Cart
    </a>
    <a href="php/logout.php" class="nav-btn logout">
      <i class="fa-solid fa-right-from-bracket"></i> Logout
    </a>
  </div>
</nav>

<!-- ══════════  BREADCRUMB  ══════════ -->
<div class="breadcrumb">
  <a href="user_dashboard.php?tab=shop">Shop</a>
  <i class="fa-solid fa-chevron-right"></i>
  <a href="user_dashboard.php?tab=shop&category=<?= urlencode($p['category']) ?>"><?= htmlspecialchars($p['category']) ?></a>
  <i class="fa-solid fa-chevron-right"></i>
  <span style="color:#333"><?= htmlspecialchars($p['name']) ?></span>
</div>

<?php if ($error):   ?><div class="flash error"><i class="fa-solid fa-circle-xmark"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="flash success"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>

<!-- ══════════  PRODUCT DETAIL  ══════════ -->
<div class="detail-wrap">

  <!-- Back button -->
  <a href="<?= htmlspecialchars($backUrl) ?>" class="back-btn">
    <i class="fa-solid fa-arrow-left"></i> Back to <?= htmlspecialchars($p['category']) ?>
  </a>

  <div class="detail-layout">

    <!-- LEFT: Image -->
    <div class="img-section">
      <?php if ($p['image']): ?>
        <div class="main-img-wrap">
          <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>"/>
        </div>
      <?php else: ?>
        <div class="no-img-big"><i class="fa-solid fa-person-running"></i></div>
      <?php endif; ?>
    </div>

    <!-- RIGHT: Info -->
    <div class="info-section">
      <span class="cat-tag"><?= htmlspecialchars($p['category']) ?></span>
      <h1 class="product-title"><?= htmlspecialchars($p['name']) ?></h1>
      <div class="product-price">
        Rs <?= number_format($p['price'], 2) ?> <span>NPR</span>
      </div>

      <div class="divider"></div>

      <!-- Description -->
      <div class="desc-label">Description</div>
      <div class="desc-text">
        <?= nl2br(htmlspecialchars($p['description'] ?: 'Premium quality action figure. Perfect for collectors and fans.')) ?>
      </div>

      <!-- Details -->
      <div class="detail-list">
        <div class="detail-row">
          <span class="dl">Category</span>
          <span class="dv"><?= htmlspecialchars($p['category']) ?></span>
        </div>
        <div class="detail-row">
          <span class="dl">Product ID</span>
          <span class="dv">#<?= str_pad($p['id'], 4, '0', STR_PAD_LEFT) ?></span>
        </div>
        <div class="detail-row">
          <span class="dl">Added On</span>
          <span class="dv"><?= date('d M Y', strtotime($p['created_at'])) ?></span>
        </div>
        <div class="detail-row">
          <span class="dl">Availability</span>
          <span class="dv" style="color:#2e7d32; font-weight:700;">✓ In Stock</span>
        </div>
      </div>

      <div class="divider"></div>

      <!-- Quantity -->
      <div class="qty-row">
        <span class="qty-label">Quantity:</span>
        <div class="qty-ctrl">
          <button type="button" onclick="changeQty(-1)">−</button>
          <input type="number" id="qtyInput" value="1" min="1" max="99" readonly/>
          <button type="button" onclick="changeQty(1)">+</button>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="action-btns">

        <!-- Add to Cart -->
        <form action="php/add_to_cart.php" method="POST" id="cartForm">
          <input type="hidden" name="product_id" value="<?= $p['id'] ?>"/>
          <input type="hidden" name="redirect" value="../product_detail.php?id=<?= $p['id'] ?>"/>
          <input type="hidden" name="quantity"   id="cartQty" value="1"/>
          <button type="submit" class="btn-cart">
            <i class="fa-solid fa-cart-plus"></i> Add to Cart
          </button>
        </form>

        <!-- Buy Now -->
        <button class="btn-buy" onclick="openBuyModal()">
          <i class="fa-solid fa-bolt"></i> Buy Now
        </button>

      </div>
    </div>

  </div>
</div>

<!-- ══════════  BUY NOW MODAL  ══════════ -->
<div class="modal-overlay" id="buyModal">
  <div class="modal">
    <h3><?= htmlspecialchars($p['name']) ?></h3>
    <div class="mprice">Rs <?= number_format($p['price'], 2) ?></div>
    <form action="php/place_order.php" method="POST">
      <input type="hidden" name="product_id" value="<?= $p['id'] ?>"/>
      <label>Quantity</label>
      <input type="number" name="quantity" id="modalQty" value="1" min="1" max="99" oninput="updateTotal()" required/>
      <div class="total-line">Total: <strong id="modalTotal">Rs <?= number_format($p['price'], 2) ?></strong></div>
      <div class="modal-btns">
        <button type="button" class="cancel" onclick="closeBuyModal()">Cancel</button>
        <button type="submit" class="confirm"><i class="fa-solid fa-check"></i> Confirm Order</button>
      </div>
    </form>
  </div>
</div>

<!-- ══════════  FOOTER  ══════════ -->
<footer>
  <div class="footer-grid">

    <div class="footer-brand">
      <div class="logo-wrap">
        <div class="flogo"><i class="fa-solid fa-store"></i></div>
        <span class="fname">Action Figure Store</span>
      </div>
      <p>Your one-stop destination for premium action figures from anime, manga, and pop culture.</p>
    </div>

    <div class="footer-col">
      <h4>Shop</h4>
      <a href="user_dashboard.php?tab=shop">All Figures</a>
      <a href="user_dashboard.php?tab=shop&category=Avengers">Avengers</a>
      <a href="user_dashboard.php?tab=shop&category=Naruto">Naruto</a>
      <a href="user_dashboard.php?tab=shop&category=One+Piece">One Piece</a>
      <a href="user_dashboard.php?tab=shop&category=Dragon+Ball">Dragon Ball</a>
    </div>

    <div class="footer-col">
      <h4>Account</h4>
      <a href="user_dashboard.php?tab=shop">Home</a>
      <a href="user_dashboard.php?tab=orders">My Orders</a>
      <a href="user_dashboard.php?tab=cart">My Cart</a>
      <a href="php/logout.php">Logout</a>
    </div>

    <div class="footer-col">
      <h4>Follow Us</h4>
      <a href="#"><i class="fa-brands fa-facebook" style="margin-right:7px"></i>Facebook</a>
      <a href="#"><i class="fa-brands fa-x-twitter" style="margin-right:7px"></i>Twitter</a>
      <a href="#"><i class="fa-brands fa-instagram" style="margin-right:7px"></i>Instagram</a>
      <a href="#"><i class="fa-brands fa-tiktok" style="margin-right:7px"></i>TikTok</a>
      <a href="#"><i class="fa-brands fa-youtube" style="margin-right:7px"></i>YouTube</a>
    </div>

  </div>

  <div class="footer-bottom">
    <span>© <?= date('Y') ?> Action Figure Store. All rights reserved.</span>
    <div class="footer-socials">
      <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
      <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
      <a href="#"><i class="fa-brands fa-instagram"></i></a>
      <a href="#"><i class="fa-brands fa-tiktok"></i></a>
    </div>
  </div>
</footer>

<script>
// ── Quantity control ──────────────────────────────────────
function changeQty(delta) {
  const input = document.getElementById('qtyInput');
  let val = parseInt(input.value) + delta;
  if (val < 1)  val = 1;
  if (val > 99) val = 99;
  input.value = val;
  document.getElementById('cartQty').value = val;
}

// ── Buy modal ─────────────────────────────────────────────
const _price = <?= $p['price'] ?>;

function openBuyModal() {
  const qty = parseInt(document.getElementById('qtyInput').value) || 1;
  document.getElementById('modalQty').value = qty;
  updateTotal();
  document.getElementById('buyModal').classList.add('open');
}
function closeBuyModal() {
  document.getElementById('buyModal').classList.remove('open');
}
function updateTotal() {
  const qty   = parseInt(document.getElementById('modalQty').value) || 1;
  const total = (_price * qty).toLocaleString('en-IN', {minimumFractionDigits:2});
  document.getElementById('modalTotal').textContent = 'Rs ' + total;
}
document.getElementById('buyModal').addEventListener('click', function(e) {
  if (e.target === this) closeBuyModal();
});
</script>

</body>
</html>
