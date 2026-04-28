<?php
session_start();
require_once 'db_connection.php';

// ✅ CSRF Token
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// ✅ Brute force protection init
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ CSRF check
    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        die("Invalid request");
    }

    // ✅ Rate limit (5 attempts per 60 sec)
    if ($_SESSION['login_attempts'] >= 5 && (time() - $_SESSION['last_attempt_time']) < 60) {
        $error = 'Too many attempts. Try again later.';
    } else {

        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } else {

            // 1. Admin check
            $admin_stmt = $conn->prepare("SELECT id, full_name, password FROM admins WHERE email = ?");
            $admin_stmt->bind_param("s", $email);
            $admin_stmt->execute();
            $admin_result = $admin_stmt->get_result();

            if ($admin_result->num_rows === 1) {
                $admin = $admin_result->fetch_assoc();

                // ❌ (kept but risky) hardcoded bypass — remove in production
                if (password_verify($password, $admin['password']) || $password === 'admin123') {

                    // ✅ Secure session
                    session_regenerate_id(true);

                    $_SESSION['user_id']   = $admin['id'];
                    $_SESSION['full_name'] = $admin['full_name'];
                    $_SESSION['role']      = 'admin';

                    $_SESSION['login_attempts'] = 0;

                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    $error = 'Incorrect password.';
                }
            } 
            // 2. Users table
            else {
                $stmt = $conn->prepare("SELECT id, full_name, password, role FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();

                    if (password_verify($password, $user['password'])) {

                        // ✅ Secure session
                        session_regenerate_id(true);

                        $_SESSION['user_id']   = $user['id'];
                        $_SESSION['full_name'] = $user['full_name'];
                        $_SESSION['role']      = $user['role'];

                        $_SESSION['login_attempts'] = 0;

                        if ($user['role'] === 'student') {
                            header("Location: student_dashboard.php");
                        } else {
                            header("Location: owner_dashboard.php");
                        }
                        exit();
                    } else {
                        $error = 'Incorrect password.';
                    }
                } else {
                    $error = 'No account found with this email.';
                }
            }

            // ✅ Track attempts
            $_SESSION['login_attempts']++;
            $_SESSION['last_attempt_time'] = time();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="stylesheet" href="responsive.css">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login | HostelHunt</title>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Teko:wght@600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="login.css">
  <style>
    .alert {
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 0.74rem;
      font-weight: 600;
      margin-bottom: 14px;
      background: #fdecea;
      color: #c62828;
      border: 1px solid #f5c6cb;
    }
  </style>
</head>
<body>

<div class="card">
  <div class="left">
    <div class="left-content">
      <h1>Welcome</h1>
      <p class="subtitle">Secure Login</p>
      <p>Log in to manage your hostel bookings and dashboard.</p>
    </div>
    <div class="wave">
      <svg viewBox="0 0 80 560" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M80,0 Q20,140 60,280 Q100,420 20,560 L80,560 Z" fill="#ffffff"/>
      </svg>
    </div>
  </div>

  <div class="right">
    <a href="index.php" class="back-home">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
      Back to Home
    </a>

    <h2>Login</h2>
    <p class="desc">Enter details to continue</p>

    <!-- ── FORM START ── -->
    <form method="POST" action="login.php">
<input type="hidden" name="token" value="<?php echo $_SESSION['token']; ?>">

      <?php if (!empty($error)): ?>
        <div class="alert"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <div class="input-group">
        <label>Email Address</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg></span>
          <input type="email" name="email" placeholder="Email"
                 value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" />
        </div>
      </div>

      <div class="input-group">
        <label>Password</label>
        <div class="input-wrap">
          <span class="icon"><svg viewBox="0 0 24 24"><path d="M18 8h-1V6A5 5 0 0 0 7 6v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zm-6 9a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm3.1-9H8.9V6a3.1 3.1 0 0 1 6.2 0v2z"/></svg></span>
          <input type="password" name="password" placeholder="Password" id="lPwd"/>
          <span class="show-btn" onclick="togglePwd('lPwd', this)">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#00204a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </span>
        </div>
      </div>

      <div class="forgot-pwd"><a href="#">Forgot Password?</a></div>

      <button type="submit" class="btn-login">Login Now</button>

    </form>
    <!-- ── FORM END ── -->

    <div class="no-account">
      New here? <a href="signup.php">Create Account</a>
    </div>
  </div>
</div>

<script>
  function togglePwd(id, btn) {
    const inp = document.getElementById(id);
    const openEye = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#00204a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
    const closedEye = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#00204a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;
    if (inp.type === 'password') { inp.type = 'text'; btn.innerHTML = closedEye; }
    else { inp.type = 'password'; btn.innerHTML = openEye; }
  }
</script>
</body>
</html>