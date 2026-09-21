<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php'); exit;
}

require_once 'php/db_connect.php';
$conn      = getConnection();
$adminName = htmlspecialchars($_SESSION['user_name']);
$tab       = $_GET['tab']     ?? 'customers';
$error     = $_GET['error']   ?? '';
$success   = $_GET['success'] ?? '';

// ── Fetch customers ───────────────────────────────────────
$customers = $conn->query("SELECT id, full_name, email, phone, address, city, country, created_at FROM users ORDER BY created_at DESC");

// ── Fetch orders ──────────────────────────────────────────
$orders = $conn->query("
    SELECT o.id, u.full_name AS customer, u.phone, u.address, u.city,
           p.name AS product, p.category, p.price, o.quantity,
           o.total_price, o.status, o.ordered_at
    FROM orders o
    JOIN users u    ON o.user_id    = u.id
    JOIN products p ON o.product_id = p.id
    ORDER BY o.ordered_at DESC
");

// ── Fetch products ────────────────────────────────────────
$products = $conn->query("SELECT * FROM products ORDER BY category, name");

// ── Category list ─────────────────────────────────────────
$categories = [
    'Avengers',
    'Naruto',
    'One Piece',
    'Dragon Ball',
    'DC Comics',
    'Demon Slayer',
    'My Hero Academia',
    'Jujutsu Kaisen',
    'Attack on Titan',
    'Death Note',
    'Tom and Jerry',
    'Bleach',
    'Solo Leveling',
    'Other'
];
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
  <title>Admin Dashboard – Action Figure Store</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"/>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap');
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Montserrat',sans-serif; }

    body { background:#0f0f1a; color:#e0e0e0; min-height:100vh; display:flex; flex-direction:column; }

    /* ── TOP NAV ── */
    .topnav {
      background: linear-gradient(135deg,#1a1a2e,#16213e);
      border-bottom: 1px solid rgba(255,255,255,0.08);
      padding: 0 32px;
      display: flex; align-items: center; justify-content: space-between;
      height: 64px; position: sticky; top:0; z-index:100;
    }
    .topnav .brand { display:flex; align-items:center; gap:12px; }
    .topnav .brand .logo {
      width:38px; height:38px; border-radius:10px;
      background: linear-gradient(135deg,#512da8,#e040fb);
      display:flex; align-items:center; justify-content:center;
    }
    .topnav .brand .logo i { color:#fff; font-size:18px; }
    .topnav .brand span { font-size:16px; font-weight:700; color:#fff; }
    .topnav .admin-info { display:flex; align-items:center; gap:16px; }
    .topnav .admin-info span { font-size:13px; color:#aaa; }
    .topnav .admin-info strong { color:#e040fb; }
    .logout-btn {
      display:flex; align-items:center; gap:6px;
      background:rgba(255,255,255,0.08); color:#ddd;
      padding:8px 18px; border-radius:8px;
      font-size:12.5px; font-weight:600; text-decoration:none;
      border:1px solid rgba(255,255,255,0.12);
      transition:all 0.2s;
    }
    .logout-btn:hover { background:rgba(255,255,255,0.14); color:#fff; }

    /* ── TAB NAV ── */
    .tabnav {
      background:#12122a; border-bottom:1px solid rgba(255,255,255,0.07);
      display:flex; gap:4px; padding:0 32px;
    }
    .tabnav a {
      display:flex; align-items:center; gap:8px;
      padding:14px 20px; font-size:13px; font-weight:600;
      color:#888; text-decoration:none;
      border-bottom:3px solid transparent;
      transition:all 0.2s;
    }
    .tabnav a:hover { color:#ddd; }
    .tabnav a.active { color:#c792ea; border-bottom-color:#8b5cf6; }

    /* ── MAIN CONTENT ── */
    .main { flex:1; padding:32px; max-width:1300px; width:100%; margin:0 auto; }

    /* ── FLASH ── */
    .flash {
      padding:12px 20px; border-radius:10px; margin-bottom:22px;
      font-size:13px; font-weight:600; display:flex; align-items:center; gap:10px;
    }
    .flash.success { background:rgba(46,125,50,0.2); border:1px solid #2e7d32; color:#81c784; }
    .flash.error   { background:rgba(198,40,40,0.2); border:1px solid #c62828; color:#ef9a9a; }

    /* ── STAT CARDS ── */
    .stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:16px; margin-bottom:28px; }
    .stat-card {
      background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08);
      border-radius:14px; padding:20px 24px;
      display:flex; align-items:center; gap:16px;
    }
    .stat-icon {
      width:46px; height:46px; border-radius:12px;
      display:flex; align-items:center; justify-content:center; font-size:20px;
    }
    .stat-icon.purple { background:rgba(81,45,168,0.3); color:#b39ddb; }
    .stat-icon.pink   { background:rgba(224,64,251,0.2); color:#f48fb1; }
    .stat-icon.green  { background:rgba(46,125,50,0.2);  color:#81c784; }
    .stat-icon.blue   { background:rgba(13,71,161,0.3);  color:#90caf9; }
    .stat-label { font-size:11px; color:#777; text-transform:uppercase; letter-spacing:0.5px; }
    .stat-value { font-size:26px; font-weight:700; color:#fff; margin-top:2px; }

    /* ── SECTION TITLE ── */
    .section-title {
      font-size:18px; font-weight:700; color:#fff;
      margin-bottom:18px; display:flex; align-items:center; gap:10px;
    }
    .section-title i { color:#8b5cf6; }

    /* ── TABLE ── */
    .table-wrap {
      background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.07);
      border-radius:14px; overflow:hidden;
    }
    table { width:100%; border-collapse:collapse; }
    thead { background:rgba(255,255,255,0.05); }
    th {
      padding:13px 16px; text-align:left;
      font-size:11px; font-weight:700; color:#888;
      text-transform:uppercase; letter-spacing:0.5px;
    }
    td { padding:13px 16px; font-size:13px; color:#ccc; border-top:1px solid rgba(255,255,255,0.05); }
    tr:hover td { background:rgba(255,255,255,0.03); }
    .empty-row td { text-align:center; color:#555; padding:30px; }

    /* status badge */
    .status {
      display:inline-block; padding:3px 10px; border-radius:20px;
      font-size:11px; font-weight:700; text-transform:uppercase;
    }
    .status.pending  { background:rgba(255,152,0,0.2); color:#ffb74d; }
    .status.complete { background:rgba(46,125,50,0.2); color:#81c784; }
    .status.failed   { background:rgba(211,47,47,0.2);  color:#e57373; }

    /* ── PRODUCT GRID (admin view) ── */
    .product-grid {
      display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:16px;
      margin-bottom:28px;
    }
    .product-card {
      background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08);
      border-radius:14px; overflow:hidden;
    }
    .product-card img {
      width:100%; height:160px; object-fit:cover;
      background:#1a1a2e;
    }
    .product-card .no-img {
      width:100%; height:160px; background:#1a1a2e;
      display:flex; align-items:center; justify-content:center;
      color:#333; font-size:36px;
    }
    .product-card .pc-body { padding:12px 14px; }
    .product-card .pc-cat {
      font-size:10px; font-weight:700; color:#8b5cf6;
      text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px;
    }
    .product-card .pc-name { font-size:13.5px; font-weight:700; color:#fff; margin-bottom:4px; }
    .product-card .pc-price { font-size:13px; color:#81c784; font-weight:600; margin-bottom:10px; }

    /* ── Product action buttons ── */
    .pc-actions { display:flex; gap:8px; padding:0 14px 14px; }
    .pc-btn {
      flex:1; padding:7px 0; border:none; border-radius:8px;
      font-size:12px; font-weight:700; font-family:'Montserrat',sans-serif;
      cursor:pointer; display:flex; align-items:center; justify-content:center; gap:5px;
      transition:all 0.2s;
    }
    .pc-btn.delete { background:rgba(239,83,80,0.12); color:#ef9a9a; border:1px solid rgba(239,83,80,0.3); }
    .pc-btn.delete:hover { background:rgba(239,83,80,0.3); color:#fff; }

    /* ── Modals ── */
    .modal-overlay {
      display:none; position:fixed; inset:0;
      background:rgba(0,0,0,0.65); z-index:1000;
      align-items:center; justify-content:center;
    }
    .modal-overlay.open { display:flex; }
    .confirm-modal {
      background:#1a1a2e; border:1px solid rgba(239,83,80,0.3);
      border-radius:18px; padding:36px; width:380px; max-width:96vw;
      box-shadow:0 24px 60px rgba(0,0,0,0.5); text-align:center;
    }
    .confirm-modal .warn-icon { font-size:42px; color:#ef5350; margin-bottom:14px; }
    .confirm-modal h3 { font-size:18px; color:#fff; margin-bottom:8px; }
    .confirm-modal p  { font-size:13px; color:#888; margin-bottom:24px; line-height:1.6; }
    .confirm-btns { display:flex; gap:12px; justify-content:center; }
    .confirm-btns button { padding:11px 28px; border-radius:9px; font-size:13.5px; font-weight:700; font-family:'Montserrat',sans-serif; cursor:pointer; border:none; }
    .btn-cancel-del { background:rgba(255,255,255,0.08); color:#ccc; }
    .btn-cancel-del:hover { background:rgba(255,255,255,0.15); }
    .btn-confirm-del { background:#c62828; color:#fff; }
    .btn-confirm-del:hover { background:#e53935; }

    /* ── ADD PRODUCT FORM ── */
    .add-form-wrap {
      background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08);
      border-radius:16px; padding:28px 32px; margin-bottom:28px;
    }
    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .form-group { display:flex; flex-direction:column; gap:6px; }
    .form-group.full { grid-column:1/-1; }
    .form-group label { font-size:11.5px; font-weight:600; color:#999; letter-spacing:0.3px; }
    .form-group input,
    .form-group select,
    .form-group textarea {
      background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.1);
      border-radius:9px; padding:11px 14px; color:#fff;
      font-size:13.5px; font-family:'Montserrat',sans-serif;
      outline:none; transition:all 0.25s;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      border-color:#8b5cf6; background:rgba(139,92,246,0.1);
      box-shadow:0 0 0 3px rgba(139,92,246,0.12);
    }
    .form-group select option { background:#1a1a2e; }
    .form-group textarea { resize:vertical; min-height:80px; }
    .form-group input[type="file"] { padding:8px 14px; color:#aaa; }

    .add-btn {
      background: linear-gradient(135deg,#512da8,#8b5cf6);
      color:#fff; border:none; border-radius:10px;
      padding:12px 32px; font-size:14px; font-weight:700;
      font-family:'Montserrat',sans-serif; cursor:pointer;
      transition:all 0.3s; margin-top:8px;
      display:flex; align-items:center; gap:8px;
    }
    .add-btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(139,92,246,0.4); }
  </style>
</head>
<body>

<!-- ── TOP NAV ── -->
<nav class="topnav">
  <div class="brand">
    <div class="logo"><i class="fa-solid fa-shield-halved"></i></div>
    <span>Action Figure Store — Admin</span>
  </div>
  <div class="admin-info">
    <span>Logged in as <strong><?= $adminName ?></strong></span>
    <a href="php/logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  </div>
</nav>

<!-- ── TAB NAV ── -->
<div class="tabnav">
  <a href="admin_dashboard.php?tab=customers" class="<?= $tab==='customers'?'active':'' ?>">
    <i class="fa-solid fa-users"></i> Customers
  </a>
  <a href="admin_dashboard.php?tab=orders" class="<?= $tab==='orders'?'active':'' ?>">
    <i class="fa-solid fa-bag-shopping"></i> Orders
  </a>
  <a href="admin_dashboard.php?tab=products" class="<?= $tab==='products'?'active':'' ?>">
    <i class="fa-solid fa-boxes-stacked"></i> Products
  </a>
</div>

<!-- ── MAIN ── -->
<div class="main">

  <?php if ($error):   ?><div class="flash error"><i class="fa-solid fa-circle-xmark"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="flash success"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <?php
  // ── Count stats ───────────────────────────────────────
  $totalUsers    = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
  $totalProducts = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
  $totalOrders   = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
  $totalRevenue  = $conn->query("SELECT SUM(total_price) as s FROM orders")->fetch_assoc()['s'] ?? 0;
  ?>

  <!-- Stat Cards -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-icon purple"><i class="fa-solid fa-users"></i></div>
      <div><div class="stat-label">Customers</div><div class="stat-value"><?= $totalUsers ?></div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fa-solid fa-boxes-stacked"></i></div>
      <div><div class="stat-label">Products</div><div class="stat-value"><?= $totalProducts ?></div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon pink"><i class="fa-solid fa-bag-shopping"></i></div>
      <div><div class="stat-label">Orders</div><div class="stat-value"><?= $totalOrders ?></div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fa-solid fa-nepalese-rupee-sign"></i></div>
      <div><div class="stat-label">Revenue (NPR)</div><div class="stat-value">Rs <?= number_format($totalRevenue,0) ?></div></div>
    </div>
  </div>

  <!-- ════════════  CUSTOMERS TAB  ════════════ -->
  <?php if ($tab === 'customers'): ?>
  <div class="section-title"><i class="fa-solid fa-users"></i> Registered Customers</div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Full Name</th><th>Email</th><th>Phone</th>
          <th>Address</th><th>City</th><th>Country</th><th>Joined</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($customers->num_rows === 0): ?>
          <tr class="empty-row"><td colspan="8">No customers registered yet.</td></tr>
        <?php else: $i=1; while($c=$customers->fetch_assoc()): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><strong style="color:#fff"><?= htmlspecialchars($c['full_name']) ?></strong></td>
          <td><?= htmlspecialchars($c['email']) ?></td>
          <td><?= htmlspecialchars($c['phone'] ?: '—') ?></td>
          <td><?= htmlspecialchars($c['address'] ?: '—') ?></td>
          <td><?= htmlspecialchars($c['city'] ?: '—') ?></td>
          <td><?= htmlspecialchars($c['country'] ?: '—') ?></td>
          <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
        </tr>
        <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>

  <!-- ════════════  ORDERS TAB  ════════════ -->
  <?php elseif ($tab === 'orders'): ?>
  <div class="section-title"><i class="fa-solid fa-bag-shopping"></i> Customer Orders</div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Customer</th><th>Phone</th><th>Address</th>
          <th>Product</th><th>Category</th><th>Qty</th>
          <th>Total (NPR)</th><th>Status</th><th>Ordered At</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($orders->num_rows === 0): ?>
          <tr class="empty-row"><td colspan="10">No orders yet.</td></tr>
        <?php else: $i=1; while($o=$orders->fetch_assoc()): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><strong style="color:#fff"><?= htmlspecialchars($o['customer']) ?></strong></td>
          <td><?= htmlspecialchars($o['phone'] ?: '—') ?></td>
          <td><?= htmlspecialchars(($o['address']?$o['address'].',':'') . ' ' . $o['city']) ?></td>
          <td><?= htmlspecialchars($o['product']) ?></td>
          <td><?= htmlspecialchars($o['category']) ?></td>
          <td><?= $o['quantity'] ?></td>
          <td>Rs <?= number_format($o['total_price'],2) ?></td>
          <?php
            $statusLower = strtolower($o['status']);
            $badgeClass  = $statusLower === 'pending' ? 'pending' : ($statusLower === 'failed' ? 'failed' : 'complete');
          ?>
          <td><span class="status <?= $badgeClass ?>"><?= htmlspecialchars($o['status']) ?></span></td>
          <td><?= date('d M Y, h:i A', strtotime($o['ordered_at'])) ?></td>
        </tr>
        <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>

  <!-- ════════════  PRODUCTS TAB  ════════════ -->
  <?php elseif ($tab === 'products'): ?>

  <!-- Add Product Form -->
  <div class="section-title"><i class="fa-solid fa-circle-plus"></i> Add New Action Figure</div>
  <div class="add-form-wrap">
    <form action="php/add_product.php" method="POST" enctype="multipart/form-data">
      <div class="form-grid">

        <div class="form-group">
          <label>Character / Product Name *</label>
          <input type="text" name="name" placeholder="e.g. Monkey D. Luffy" required/>
        </div>

        <div class="form-group">
          <label>Category *</label>
          <select name="category" required>
            <option value="" disabled selected>Select category</option>
            <?php foreach($categories as $cat): ?>
            <option value="<?= $cat ?>"><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Price (NPR) *</label>
          <input type="number" name="price" placeholder="e.g. 3500" step="0.01" min="0" required/>
        </div>

        <div class="form-group">
          <label>Product Photo</label>
          <input type="file" name="image" accept="image/*"/>
        </div>

        <div class="form-group full">
          <label>Description</label>
          <textarea name="description" placeholder="Brief description of this action figure..."></textarea>
        </div>

      </div>
      <button type="submit" class="add-btn">
        <i class="fa-solid fa-plus"></i> Add Product
      </button>
    </form>
  </div>

  <!-- Product List -->
  <div class="section-title"><i class="fa-solid fa-boxes-stacked"></i> All Products</div>
  <?php
  $productRows = $conn->query("SELECT * FROM products ORDER BY category, name");
  if ($productRows->num_rows === 0):
  ?>
    <p style="color:#555; font-size:14px;">No products added yet. Use the form above to add your first product.</p>
  <?php else: ?>
  <div class="product-grid">
    <?php while($p = $productRows->fetch_assoc()): ?>
    <div class="product-card">
      <?php if ($p['image']): ?>
        <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>"/>
      <?php else: ?>
        <div class="no-img"><i class="fa-solid fa-image"></i></div>
      <?php endif; ?>
      <div class="pc-body">
        <div class="pc-cat"><?= htmlspecialchars($p['category']) ?></div>
        <div class="pc-name"><?= htmlspecialchars($p['name']) ?></div>
        <div class="pc-price">Rs <?= number_format($p['price'],2) ?></div>
      </div>
      <div class="pc-actions">
        <button class="pc-btn delete" onclick="openDeleteModal(<?= $p['id'] ?>, '<?= addslashes(htmlspecialchars($p['name'])) ?>')">
          <i class="fa-solid fa-trash"></i> Delete
        </button>
      </div>
    </div>
    <?php endwhile; ?>
  </div>
  <?php endif; ?>

  <?php endif; ?>

</div><!-- /.main -->

<!-- ══════  DELETE CONFIRM MODAL  ══════ -->
<div class="modal-overlay" id="deleteModal">
  <div class="confirm-modal">
    <div class="warn-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <h3>Delete Product?</h3>
    <p id="deleteMsg">This action cannot be undone.</p>
    <form action="php/delete_product.php" method="POST">
      <input type="hidden" name="product_id" id="delete_id"/>
      <div class="confirm-btns">
        <button type="button" class="btn-cancel-del" onclick="closeDeleteModal()">Cancel</button>
        <button type="submit" class="btn-confirm-del"><i class="fa-solid fa-trash"></i> Delete</button>
      </div>
    </form>
  </div>
</div>

<script>
// Delete modal
function openDeleteModal(id, name) {
  document.getElementById('delete_id').value = id;
  document.getElementById('deleteMsg').textContent = 'Are you sure you want to delete "' + name + '"? This cannot be undone.';
  document.getElementById('deleteModal').classList.add('open');
}
function closeDeleteModal() { document.getElementById('deleteModal').classList.remove('open'); }

// Close modals on overlay click
document.getElementById('deleteModal').addEventListener('click', function(e){ if(e.target===this) closeDeleteModal(); });
</script>

<?php $conn->close(); ?>
</body>
</html>
