<?php
session_start();
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header('Location: admin_dashboard.php'); exit;
}
$error = $_GET['error'] ?? '';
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
  <title>Admin Login – Action Figure Store</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"/>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap');

    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Montserrat', sans-serif; }

    body {
      min-height: 100vh;
      background: #0d0d1a;
      display: flex; align-items: center; justify-content: center;
      overflow: hidden; position: relative;
    }

    body::before, body::after {
      content: ''; position: absolute; border-radius: 50%;
      filter: blur(80px); opacity: 0.3;
      animation: pulse 6s ease-in-out infinite alternate;
      pointer-events: none;
    }
    body::before {
      width: 500px; height: 500px;
      background: radial-gradient(circle, #512da8, transparent);
      top: -100px; left: -100px;
    }
    body::after {
      width: 400px; height: 400px;
      background: radial-gradient(circle, #e040fb, transparent);
      bottom: -80px; right: -80px; animation-delay: 3s;
    }
    @keyframes pulse {
      from { transform: scale(1);   opacity: 0.25; }
      to   { transform: scale(1.2); opacity: 0.4;  }
    }

    .particles { position: absolute; inset: 0; pointer-events: none; z-index: 0; }
    .dot {
      position: absolute; width: 3px; height: 3px;
      background: rgba(200,170,255,0.4); border-radius: 50%;
      animation: float linear infinite;
    }
    @keyframes float {
      0%   { transform: translateY(100vh) scale(0); opacity: 0; }
      10%  { opacity: 1; }
      90%  { opacity: 0.6; }
      100% { transform: translateY(-20px) scale(1); opacity: 0; }
    }

    /* Flash message */
    .flash {
      position: fixed; top: 20px; left: 50%;
      transform: translateX(-50%);
      padding: 12px 28px; border-radius: 8px;
      font-size: 13px; z-index: 9999;
      font-weight: 600; white-space: nowrap;
      animation: fadeOut 0.5s ease 3.5s forwards;
      border: 1px solid #e040fb; color: #f48fb1;
      background: #1a1a2e;
    }
    @keyframes fadeOut { to { opacity: 0; pointer-events: none; } }

    .admin-card {
      position: relative; z-index: 10;
      background: rgba(255,255,255,0.04);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 24px;
      padding: 50px 52px;
      width: 420px; max-width: 94vw;
      box-shadow: 0 25px 60px rgba(0,0,0,0.6);
    }

    .shield-wrap {
      width: 72px; height: 72px;
      background: linear-gradient(135deg, #512da8 0%, #e040fb 100%);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 22px;
      animation: shieldGlow 3s ease-in-out infinite alternate;
    }
    @keyframes shieldGlow {
      from { box-shadow: 0 0 25px rgba(224,64,251,0.3), 0 0 50px rgba(81,45,168,0.15); }
      to   { box-shadow: 0 0 40px rgba(224,64,251,0.6), 0 0 80px rgba(81,45,168,0.35); }
    }
    .shield-wrap i { font-size: 32px; color: #fff; }

    .admin-card h1 {
      text-align: center; color: #fff;
      font-size: 26px; font-weight: 700;
      letter-spacing: 0.5px; margin-bottom: 6px;
    }
    .admin-card .subtitle {
      text-align: center; color: #8888aa;
      font-size: 12.5px; margin-bottom: 32px;
    }
    .admin-badge-top {
      display: block; text-align: center;
      font-size: 10px; font-weight: 700;
      letter-spacing: 2px; text-transform: uppercase;
      color: #e040fb; margin-bottom: 6px;
    }

    .input-group { position: relative; margin-bottom: 6px; }
    .input-group i.icon-left {
      position: absolute; left: 14px; top: 50%;
      transform: translateY(-50%);
      color: #6655aa; font-size: 14px; pointer-events: none;
    }
    .input-group input {
      width: 100%;
      background: rgba(255,255,255,0.06);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 10px;
      padding: 13px 14px 13px 40px;
      color: #fff; font-size: 13.5px;
      font-family: 'Montserrat', sans-serif;
      outline: none;
      transition: border-color 0.3s, background 0.3s, box-shadow 0.3s;
    }
    .input-group input::placeholder { color: #55557a; }
    .input-group input:focus {
      border-color: #8b5cf6;
      background: rgba(139,92,246,0.1);
      box-shadow: 0 0 0 3px rgba(139,92,246,0.15);
    }

    .eye-toggle {
      position: absolute; right: 14px; top: 50%;
      transform: translateY(-50%);
      color: #55557a; cursor: pointer; font-size: 14px;
      transition: color 0.2s;
    }
    .eye-toggle:hover { color: #c792ea; }

    .field-error {
      font-size: 11px; color: #e040fb;
      margin: 3px 0 10px 4px; min-height: 13px;
    }

    .login-btn {
      width: 100%; padding: 13px;
      background: linear-gradient(135deg, #512da8 0%, #8b5cf6 100%);
      border: none; border-radius: 10px;
      color: #fff; font-size: 14px; font-weight: 700;
      font-family: 'Montserrat', sans-serif;
      letter-spacing: 0.5px; cursor: pointer;
      transition: all 0.3s ease; margin-top: 6px;
    }
    .login-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(139,92,246,0.5);
    }

    .divider {
      display: flex; align-items: center; gap: 12px;
      margin: 22px 0 20px;
    }
    .divider span { color: #33335a; font-size: 11px; white-space: nowrap; }
    .divider::before, .divider::after {
      content: ''; flex: 1; height: 1px; background: rgba(255,255,255,0.07);
    }

    .back-link {
      display: flex; align-items: center; justify-content: center; gap: 7px;
      color: #7766bb; font-size: 12.5px; text-decoration: none;
      transition: color 0.2s; margin-top: 20px;
    }
    .back-link:hover { color: #c792ea; }
  </style>
</head>
<body>

  <?php if ($error): ?>
    <div class="flash"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="particles" id="particles"></div>

  <div class="admin-card">
    <div class="shield-wrap">
      <i class="fa-solid fa-shield-halved"></i>
    </div>

    <span class="admin-badge-top">⚡ Admin Access Only</span>
    <h1>Admin Login</h1>
    <p class="subtitle">Action Figure Store — Control Panel</p>

    <form action="php/login.php" method="POST">
      <input type="hidden" name="role" value="admin"/>

      <div class="input-group">
        <i class="icon-left fa-solid fa-user-tie"></i>
        <input type="email" name="email" id="admin_email" placeholder="Admin Email" autocomplete="off" required/>
      </div>
      <div id="err_admin_email" class="field-error"></div>

      <div class="input-group">
        <i class="icon-left fa-solid fa-lock"></i>
        <input type="password" name="password" id="admin_password" placeholder="Password" required/>
        <span class="eye-toggle" onclick="togglePw()">
          <i class="fa-solid fa-eye" id="eyeIcon"></i>
        </span>
      </div>
      <div id="err_admin_password" class="field-error"></div>

      <button type="submit" class="login-btn">
        <i class="fa-solid fa-right-to-bracket"></i> &nbsp; Sign In to Admin Panel
      </button>
    </form>

    <div class="divider"><span>secure connection</span></div>

    <a href="index.php" class="back-link">
      <i class="fa-solid fa-arrow-left"></i> Back to User Login
    </a>
  </div>

  <script>
    // Floating particles
    (function () {
      const c = document.getElementById('particles');
      for (let i = 0; i < 35; i++) {
        const dot = document.createElement('div');
        dot.className = 'dot';
        dot.style.left = Math.random() * 100 + 'vw';
        dot.style.width = (Math.random() * 3 + 1.5) + 'px';
        dot.style.height = dot.style.width;
        dot.style.animationDuration = (Math.random() * 14 + 8) + 's';
        dot.style.animationDelay    = (Math.random() * 10) + 's';
        c.appendChild(dot);
      }
    })();

    function togglePw() {
      const input = document.getElementById('admin_password');
      const icon  = document.getElementById('eyeIcon');
      input.type = input.type === 'password' ? 'text' : 'password';
      icon.className = input.type === 'password' ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
    }

    // Auto-dismiss flash
    const flash = document.querySelector('.flash');
    if (flash) setTimeout(() => flash.remove(), 4000);
  </script>
</body>
</html>
