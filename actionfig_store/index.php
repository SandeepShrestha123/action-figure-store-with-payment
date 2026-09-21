<?php
session_start();
// If already logged in and NOT requesting logout, redirect to dashboard
if (isset($_SESSION['user_role']) && !isset($_GET['logout'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin_dashboard.php'); exit;
    } else {
        header('Location: user_dashboard.php'); exit;
    }
}
// If ?logout is in URL, destroy session and show login page fresh
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}
$error   = $_GET['error']   ?? '';
$success = $_GET['success'] ?? '';
$tab     = $_GET['tab']     ?? '';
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
  <title>Action Figure Store – Login</title>
  <link rel="stylesheet" href="style.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"/>
  <style>
    .sign-up form {
      padding: 16px 32px 20px;
      justify-content: flex-start;
      overflow-y: auto;
      gap: 0;
    }
    .sign-up form h1            { margin-top: 14px; margin-bottom: 2px; }
    .sign-up form .social-icons { margin: 8px 0 4px; }
    .sign-up form span          { margin-bottom: 4px; font-size: 12px; color: #666; }
    .sign-up form input         { margin: 4px 0; padding: 8px 13px; font-size: 12.5px; }
    .sign-up form button[type="submit"] { margin-top: 8px; margin-bottom: 10px; }

    .form-row { display: flex; gap: 8px; width: 100%; }
    .form-row input { flex: 1; min-width: 0; }

    .form-section-label {
      width: 100%; text-align: left;
      font-size: 10.5px; font-weight: 700;
      letter-spacing: 0.8px; text-transform: uppercase;
      color: #512da8; margin: 8px 0 2px;
    }

    input.input-error {
      border: 2px solid #c62828 !important;
      background-color: #fff5f5 !important;
    }
    .field-error {
      width: 100%; text-align: left;
      font-size: 10.5px; color: #c62828;
      margin: -2px 0 3px 2px; min-height: 14px;
    }

    .admin-login-btn {
      display: flex; align-items: center; justify-content: center; gap: 9px;
      width: 100%; padding: 9px 13px;
      background: #1a1a2e; color: #c792ea;
      border: 1px solid #6a3fa0;
      border-radius: 8px; font-size: 12.5px;
      font-family: 'Montserrat', sans-serif;
      font-weight: 600; cursor: pointer;
      transition: all 0.3s ease; letter-spacing: 0.3px;
      margin: 8px 0 4px; text-decoration: none;
    }
    .admin-login-btn:hover {
      background: #512da8; color: #fff;
      border-color: #512da8;
      box-shadow: 0 0 18px rgba(81,45,168,0.5);
      transform: translateY(-2px);
    }
    .admin-login-btn i { font-size: 14px; }

    /* Flash message */
    .flash {
      position: fixed; top: 20px; left: 50%;
      transform: translateX(-50%);
      padding: 12px 28px; border-radius: 8px;
      font-size: 13px; z-index: 9999;
      font-family: 'Montserrat', sans-serif;
      font-weight: 600; white-space: nowrap;
      animation: fadeOut 0.5s ease 3.5s forwards;
    }
    .flash.success { background: #2e7d32; color: #fff; }
    .flash.error   { background: #c62828; color: #fff; }
    @keyframes fadeOut { to { opacity: 0; pointer-events: none; } }
  </style>
</head>
<body>

  <?php if ($error): ?>
    <div class="flash error"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="flash success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="container <?= $tab === 'register' ? 'active' : '' ?>" id="container">

    <!-- ══════════════  SIGN UP FORM  ══════════════ -->
    <div class="form-container sign-up">
      <form action="php/register.php" method="POST">
        <h1>Create Account</h1>
        <div class="social-icons">
          <a href="#" class="icon"><i class="fa-brands fa-google-plus-g"></i></a>
          <a href="#" class="icon"><i class="fa-brands fa-facebook"></i></a>
          <a href="#" class="icon"><i class="fa-brands fa-github"></i></a>
          <a href="#" class="icon"><i class="fa-brands fa-linkedin-in"></i></a>
        </div>
        <span>or fill in your details below</span>

        <div class="form-section-label">Personal Info</div>

        <input type="text"  name="full_name" id="reg_fullname" placeholder="Full Name *" required/>
        <div id="err_fullname" class="field-error"></div>

        <div class="form-row">
          <div style="flex:1;display:flex;flex-direction:column;">
            <input type="email" name="email" id="reg_email" placeholder="Email *" required/>
            <div id="err_email" class="field-error"></div>
          </div>
          <div style="flex:1;display:flex;flex-direction:column;">
            <input type="tel" name="phone" id="reg_phone" placeholder="Phone Number"/>
            <div id="err_phone" class="field-error"></div>
          </div>
        </div>

        <input type="password" name="password" id="reg_password" placeholder="Password * (min 8 chars)" required/>
        <div id="err_password" class="field-error"></div>

        <div class="form-section-label">Location</div>
        <input type="text" name="address" id="reg_address" placeholder="Street Address"/>
        <div class="form-row">
          <input type="text" name="city"    id="reg_city"    placeholder="City"/>
          <input type="text" name="country" id="reg_country" placeholder="Country"/>
        </div>

        <button type="submit" id="signupBtn">Sign Up</button>
      </form>
    </div>

    <!-- ══════════════  SIGN IN FORM  ══════════════ -->
    <div class="form-container sign-in">
      <form action="php/login.php" method="POST">
        <h1>Sign In</h1>
        <div class="social-icons">
          <a href="#" class="icon"><i class="fa-brands fa-google-plus-g"></i></a>
          <a href="#" class="icon"><i class="fa-brands fa-facebook"></i></a>
          <a href="#" class="icon"><i class="fa-brands fa-github"></i></a>
          <a href="#" class="icon"><i class="fa-brands fa-linkedin-in"></i></a>
        </div>
        <span>or use your email &amp; password</span>

        <input type="hidden" name="role" value="user"/>
        <input type="email"    name="email"    placeholder="Email"    required/>
        <input type="password" name="password" placeholder="Password" required/>

        <a href="admin_login.php" class="admin-login-btn">
          <i class="fa-solid fa-shield-halved"></i>
          Are you an Admin? Click here to login
        </a>

        <a href="#">Forgot Your Password?</a>
        <button type="submit">Sign In</button>
      </form>
    </div>

    <!-- ══════════════  TOGGLE PANEL  ══════════════ -->
    <div class="toggle-container">
      <div class="toggle">
        <div class="toggle-panel toggle-left">
          <img src="nika-sungod.gif" alt="Character" class="toggle-character left-character"/>
          <h1>Hello Friend!</h1>
          <p>Enter your personal details to use all site features</p>
          <button type="button" id="login">Sign In</button>
        </div>
        <div class="toggle-panel toggle-right">
          <img src="nika-sungod.gif" alt="Character" class="toggle-character right-character"/>
          <h1>Welcome Back!</h1>
          <p>Register with your personal details to use all site features</p>
          <button type="button" id="register">Sign Up</button>
        </div>
      </div>
    </div>

  </div>

  <script>
    const container = document.getElementById("container");
    const leftCharacter  = document.querySelector('.left-character');
    const rightCharacter = document.querySelector('.right-character');

    document.getElementById("register").addEventListener("click", () => {
      container.classList.add("active");
    });
    document.getElementById("login").addEventListener("click", () => {
      container.classList.remove("active");
    });

    // Client-side validation (extra layer on top of PHP)
    const REGEX = {
      fullName : /^[A-Za-z\s]{3,60}$/,
      email    : /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
      phone    : /^[0-9+\-\s]{7,15}$/,
      password : /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d@$!%*?&]{8,}$/
    };

    function setError(inputId, errId, message) {
      const input = document.getElementById(inputId);
      const err   = document.getElementById(errId);
      if (!input || !err) return;
      if (message) {
        input.classList.add('input-error');
        err.textContent = '⚠ ' + message;
      } else {
        input.classList.remove('input-error');
        err.textContent = '';
      }
    }

    document.getElementById('reg_fullname').addEventListener('blur', function () {
      setError('reg_fullname', 'err_fullname',
        !REGEX.fullName.test(this.value.trim()) ? 'Only letters & spaces, 3–60 characters.' : '');
    });
    document.getElementById('reg_email').addEventListener('blur', function () {
      setError('reg_email', 'err_email',
        !REGEX.email.test(this.value.trim()) ? 'Enter a valid email address.' : '');
    });
    document.getElementById('reg_phone').addEventListener('blur', function () {
      const v = this.value.trim();
      setError('reg_phone', 'err_phone',
        v && !REGEX.phone.test(v) ? 'Valid phone: 7–15 digits, can include + or -.' : '');
    });
    document.getElementById('reg_password').addEventListener('blur', function () {
      setError('reg_password', 'err_password',
        !REGEX.password.test(this.value) ? 'Min 8 chars, must include at least 1 letter and 1 number.' : '');
    });

    // Auto-dismiss flash message
    const flash = document.querySelector('.flash');
    if (flash) setTimeout(() => flash.remove(), 4000);
  </script>
</body>
</html>
